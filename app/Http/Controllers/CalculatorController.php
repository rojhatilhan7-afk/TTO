<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\CalculationHistory;
use App\Models\StudioDocument;
use App\Models\StudioDocumentVersion;
use App\Models\TtoProject;
use App\Models\TtoTraining;
use App\Services\Calculator\CorporateCalculatorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CalculatorController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $history = CalculationHistory::with('user')
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->latest('id')
            ->limit(25)
            ->get();

        // Canlı veritabanı özetleri (yetkili kullanıcı için)
        $assetSummary = $user->can('demirbas.view')
            ? [
                'count' => Asset::count(),
                'total_value' => (float) Asset::sum('price'),
                'by_category' => Asset::selectRaw("COALESCE(NULLIF(category, ''), 'Diğer') as cat, COUNT(*) as adet, COALESCE(SUM(price), 0) as toplam")
                    ->groupBy('cat')->orderByDesc('toplam')->limit(6)->get(),
            ]
            : null;

        $projects = $user->can('proje.view') ? TtoProject::latest('id')->limit(20)->get(['id', 'project_no', 'title', 'start_date', 'end_date', 'total_budget']) : collect();
        $trainings = $user->can('egitim.view') ? TtoTraining::withCount('participants')->latest('id')->limit(20)->get(['id', 'code', 'title', 'capacity', 'duration_hours']) : collect();

        return view('hesaplama.index', [
            'history' => $history,
            'categories' => CalculationHistory::categories(),
            'assetSummary' => $assetSummary,
            'projects' => $projects,
            'trainings' => $trainings,
            'lastResult' => session('calc_result'),
            'activeTab' => $request->query('sekme', session('calc_tab', 'standart')),
        ]);
    }

    public function compute(Request $request, CorporateCalculatorService $service): RedirectResponse
    {
        $data = $request->validate([
            'category' => ['required', 'in:standart,finansal,proje,egitim,demirbas'],
            'operation' => ['required', 'string', 'max:80'],
            'title' => ['nullable', 'string', 'max:180'],
            'inputs' => ['required', 'array'],
            'source_module' => ['nullable', 'string', 'max:40'],
            'source_record_id' => ['nullable', 'integer'],
        ]);

        try {
            $outputs = $service->compute($data['category'], $data['operation'], $data['inputs']);
        } catch (\Throwable $e) {
            return redirect()->route('hesaplama.index', ['sekme' => $data['category']])
                ->withInput()
                ->withErrors(['calc' => $e->getMessage()]);
        }

        $record = CalculationHistory::create([
            'user_id' => $request->user()->id,
            'category' => $data['category'],
            'operation' => $data['operation'],
            'title' => ! empty($data['title']) ? $data['title'] : (CalculationHistory::categories()[$data['category']].' · '.$data['operation']),
            'inputs_json' => $data['inputs'],
            'outputs_json' => $outputs,
            'expression' => $data['inputs']['expression'] ?? null,
            'source_module' => $data['source_module'] ?? null,
            'source_record_id' => $data['source_record_id'] ?? null,
        ]);

        AuditLog::record('hesaplama', 'create', "Hesaplama yapıldı ({$data['category']}/{$data['operation']})", $record);

        return redirect()->route('hesaplama.index', ['sekme' => $data['category']])
            ->with('calc_result', ['id' => $record->id, 'title' => $record->title, 'outputs' => $outputs])
            ->with('calc_tab', $data['category'])
            ->with('success', 'Hesaplama tamamlandı ve işlem geçmişine kaydedildi.');
    }

    /** Hesaplama sonucunu doğrudan Belge Stüdyosu'nda yeni belgeye aktarır. */
    public function sendToStudio(Request $request, CalculationHistory $kayit): RedirectResponse
    {
        abort_unless($request->user()->can('document-studio.create'), 403);
        abort_unless($kayit->user_id === $request->user()->id || $request->user()->isSuperAdmin(), 403);

        $docNo = 'BLG-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        $rows = '';
        foreach ($kayit->outputs_json as $k => $v) {
            $rows .= '<tr><th>'.e((string) $k).'</th><td>'.e(is_numeric($v) ? number_format((float) $v, 2, ',', '.') : (string) $v).'</td></tr>';
        }
        $html = '<h1>Hesaplama Raporu: '.e($kayit->title).'</h1>'
            .'<p><strong>Belge No:</strong> '.e($docNo).' · <strong>Tarih:</strong> '.now()->format('d.m.Y H:i').'</p>'
            .'<table border="1" cellpadding="6" cellspacing="0" style="width:100%;border-collapse:collapse;"><tbody>'.$rows.'</tbody></table>';

        $doc = StudioDocument::create([
            'document_no' => $docNo,
            'title' => 'Hesaplama Raporu — '.$kayit->title,
            'doc_type' => 'rapor',
            'source_module' => 'hesaplama',
            'source_record_id' => $kayit->id,
            'body_html' => $html,
            'header_text' => 'Teknoloji Transfer Ofisi · Hesaplama Merkezi',
            'footer_text' => 'TTO Management',
            'page_settings_json' => ['size' => 'a4', 'orientation' => 'portrait', 'margin_mm' => 20, 'show_page_numbers' => true, 'font_family' => 'DejaVu Sans'],
            'status' => 'taslak',
            'current_version' => 1,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        StudioDocumentVersion::create([
            'studio_document_id' => $doc->id,
            'version' => 1,
            'title' => $doc->title,
            'body_html' => $doc->body_html,
            'change_note' => "Hesaplama Merkezi (#{$kayit->id}) üzerinden aktarıldı",
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('studyo.edit', $doc)->with('success', 'Hesaplama sonucu Belge Stüdyosu belgesine aktarıldı.');
    }

    public function export(Request $request, string $format)
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        $user = $request->user();
        $rows = CalculationHistory::with('user')
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->latest('id')->limit(200)->get();

        $headers = ['Tarih', 'Kategori', 'İşlem', 'Başlık', 'Sonuçlar'];
        $tableRows = $rows->map(fn ($r) => [
            $r->created_at->format('d.m.Y H:i'),
            CalculationHistory::categories()[$r->category] ?? $r->category,
            $r->operation,
            $r->title,
            collect($r->outputs_json)->map(fn ($v, $k) => "{$k}: {$v}")->implode(' | '),
        ])->all();

        AuditLog::record('hesaplama', 'export', "Hesaplama geçmişi ({$format}) dışa aktarıldı");

        if ($format === 'pdf') {
            return Pdf::loadView('rapor.pdf', [
                'title' => 'TTO Hesaplama Merkezi Geçmiş Raporu',
                'headers' => $headers,
                'rows' => $tableRows,
                'generatedAt' => now()->format('d.m.Y H:i'),
                'generatedBy' => $user->name,
            ])->setPaper('a4', 'landscape')->download('tto-hesaplama-raporu-'.now()->format('Ymd-His').'.pdf');
        }

        return new StreamedResponse(function () use ($headers, $tableRows) {
            $writer = new XlsxWriter();
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues($headers));
            foreach ($tableRows as $r) {
                $writer->addRow(Row::fromValues(array_map('strval', $r)));
            }
            $writer->close();
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="tto-hesaplama-raporu-'.now()->format('Ymd-His').'.xlsx"',
        ]);
    }
}
