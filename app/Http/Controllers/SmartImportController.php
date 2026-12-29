<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use App\Models\ImportTemplate;
use App\Services\Import\ModuleImportRegistry;
use App\Services\Import\SmartImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SmartImportController extends Controller
{
    public function index(Request $request)
    {
        $batches = ImportBatch::with(['user', 'confirmer'])
            ->when($request->filled('module'), fn ($q) => $q->where('target_module', $request->module))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(15)->withQueryString();

        $templates = ImportTemplate::orderBy('target_module')->orderBy('name')->get();
        $modules = ModuleImportRegistry::modules();
        $preferredModule = $request->query('modul');

        return view('aktarim.index', compact('batches', 'templates', 'modules', 'preferredModule'));
    }

    public function upload(Request $request, SmartImportService $service): RedirectResponse
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'max:'.ImportBatch::MAX_SIZE_KB,
                function (string $attribute, mixed $value, \Closure $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (! in_array($ext, ImportBatch::ALLOWED_EXTENSIONS, true)) {
                        $fail('Desteklenmeyen dosya uzantısı (.'.$ext.'). Desteklenenler: '.strtoupper(implode(', ', ImportBatch::ALLOWED_EXTENSIONS)).'.');
                    }
                    $mime = strtolower((string) $value->getMimeType());
                    if (preg_match('/(php|x-executable|x-msdownload|x-sh|javascript|text\/html)/i', $mime)) {
                        $fail('Güvenlik politikası gereği çalıştırılabilir veya betik dosyaları yüklenemez.');
                    }
                },
            ],
            'target_module' => ['nullable', 'in:'.implode(',', array_keys(ModuleImportRegistry::modules()))],
        ], [
            'file.required' => 'Lütfen analiz edilecek bir dosya seçin.',
            'file.max' => 'Dosya boyutu en fazla 25 MB olabilir.',
        ]);

        try {
            $batch = $service->uploadAndAnalyze($request->file('file'), $request->user(), $request->input('target_module') ?: null);
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()->route('aktarim.show', $batch)->with('success', 'Dosya analiz edildi. Lütfen hedef modül önerisini, sütun eşleştirmesini ve önizlemeyi kontrol edin.');
    }

    public function show(Request $request, ImportBatch $aktarim)
    {
        $modules = ModuleImportRegistry::modules();
        $targetDef = $aktarim->target_module ? ($modules[$aktarim->target_module] ?? null) : null;
        $templates = $aktarim->target_module
            ? ImportTemplate::where('target_module', $aktarim->target_module)->orderBy('name')->get()
            : collect();

        $filterGroup = $request->query('grup', 'all');
        $items = $aktarim->items()
            ->when($filterGroup === 'new', fn ($q) => $q->where('classification', 'new'))
            ->when($filterGroup === 'existing', fn ($q) => $q->where('classification', 'existing_match'))
            ->when($filterGroup === 'issues', fn ($q) => $q->whereIn('classification', ['error', 'duplicate']))
            ->paginate(50)->withQueryString();

        return view('aktarim.show', [
            'batch' => $aktarim,
            'modules' => $modules,
            'targetDef' => $targetDef,
            'templates' => $templates,
            'items' => $items,
            'filterGroup' => $filterGroup,
        ]);
    }

    public function analyze(Request $request, ImportBatch $aktarim, SmartImportService $service): RedirectResponse
    {
        $data = $request->validate([
            'target_module' => ['required', 'in:'.implode(',', array_keys(ModuleImportRegistry::modules()))],
            'selected_sheet' => ['nullable', 'string', 'max:140'],
            'mapping' => ['nullable', 'array'],
            'template_id' => ['nullable', 'exists:import_templates,id'],
            'save_template_name' => ['nullable', 'string', 'max:140'],
        ]);

        $mapping = $data['mapping'] ?? [];
        if (! empty($data['template_id'])) {
            $tpl = ImportTemplate::find($data['template_id']);
            if ($tpl && $tpl->target_module === $data['target_module']) {
                $mapping = $tpl->mapping_json;
            }
        }

        $service->reanalyze(
            $aktarim,
            $data['target_module'],
            $data['selected_sheet'] ?? $aktarim->selected_sheet,
            $mapping,
            $data['save_template_name'] ?? null,
            $request->user()
        );

        return redirect()->route('aktarim.show', $aktarim)->with('success', 'Eşleştirme ve veri kalitesi yeniden analiz edildi.');
    }

    public function execute(Request $request, ImportBatch $aktarim, SmartImportService $service): RedirectResponse
    {
        $request->validate([
            'confirm_import' => ['required', 'accepted'],
            'update_existing' => ['sometimes', 'boolean'],
            'selected_rows' => ['nullable', 'array'],
            'selected_rows.*' => ['integer'],
            'use_queue' => ['sometimes', 'boolean'],
        ], [
            'confirm_import.accepted' => 'Veri aktarımını başlatmak için onay kutusunu işaretlemelisiniz.',
        ]);

        $batch = $service->confirmAndExecute(
            $aktarim,
            $request->user(),
            $request->input('selected_rows', []),
            $request->boolean('update_existing'),
            $request->boolean('use_queue')
        );

        if ($batch->status === 'kuyrukta') {
            return redirect()->route('aktarim.show', $batch)->with('info', 'Büyük dosya kuyruğa alındı. Arka planda işleniyor.');
        }

        return redirect()->route('aktarim.show', $batch)
            ->with('success', "Aktarım tamamlandı: {$batch->imported_count} eklendi, {$batch->updated_count} güncellendi, {$batch->skipped_count} atlandı, {$batch->failed_count} hatalı.");
    }

    public function rollback(Request $request, ImportBatch $aktarim, SmartImportService $service): RedirectResponse
    {
        $res = $service->rollbackBatch($aktarim, $request->user());

        return redirect()->route('aktarim.show', $aktarim)
            ->with('warning', "Aktarım geri alındı: {$res['deleted']} yeni kayıt silindi, {$res['preserved_modified']} sonradan değiştirilmiş kayıt korundu.");
    }

    public function errorReport(ImportBatch $aktarim): StreamedResponse
    {
        $filename = $aktarim->batch_code.'-hata-raporu.csv';

        return new StreamedResponse(function () use ($aktarim) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Sayfa', 'Satır No', 'Sınıf', 'Durum', 'Hatalar', 'Öneriler', 'Ham Veri'], ';');
            foreach ($aktarim->items()->whereIn('classification', ['error', 'duplicate'])->orWhere('action', 'failed')->where('import_batch_id', $aktarim->id)->get() as $it) {
                fputcsv($out, [
                    $it->sheet_name,
                    $it->row_number,
                    $it->classification,
                    $it->action,
                    implode(' | ', $it->errors_json ?? []),
                    implode(' | ', $it->suggestions_json ?? []),
                    json_encode($it->raw_data_json, JSON_UNESCAPED_UNICODE),
                ], ';');
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
