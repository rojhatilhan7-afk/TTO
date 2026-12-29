<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Personnel;
use App\Models\StudioDocument;
use App\Models\StudioDocumentVersion;
use App\Models\StudioTemplate;
use App\Models\TtoProject;
use App\Models\TtoTraining;
use App\Models\TtoTrainingParticipant;
use App\Services\Studio\StudioExportService;
use App\Services\Studio\StudioTemplateSeederService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudioController extends Controller
{
    public function index(Request $request)
    {
        StudioTemplateSeederService::ensureDefaults();

        $documents = StudioDocument::with(['creator', 'template', 'approver'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', '%'.$request->q.'%')
                ->orWhere('document_no', 'like', '%'.$request->q.'%')))
            ->when($request->filled('doc_type'), fn ($q) => $q->where('doc_type', $request->doc_type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('updated_at')
            ->paginate(15)->withQueryString();

        $templates = StudioTemplate::where('is_active', true)->orderByDesc('is_system')->orderBy('name')->get();
        $user = $request->user();

        // Yetkili olunan modüllerden otomatik belge üretme seçenekleri
        $sources = [
            'trainings' => $user->can('egitim.view') ? TtoTraining::latest('id')->limit(30)->get(['id', 'code', 'title']) : collect(),
            'participants' => $user->can('egitim.view') ? TtoTrainingParticipant::with('training:id,code,title')->latest('id')->limit(30)->get() : collect(),
            'projects' => $user->can('proje.view') ? TtoProject::latest('id')->limit(30)->get(['id', 'project_no', 'title']) : collect(),
            'assets' => $user->can('demirbas.view') ? Asset::latest('id')->limit(30)->get(['id', 'asset_no', 'name']) : collect(),
            'personnel' => $user->can('personel.view') ? Personnel::orderBy('first_name')->limit(30)->get(['id', 'first_name', 'last_name', 'department']) : collect(),
        ];

        return view('studyo.index', [
            'documents' => $documents,
            'templates' => $templates,
            'docTypes' => StudioDocument::docTypes(),
            'statuses' => StudioDocument::statuses(),
            'sources' => $sources,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'doc_type' => ['required', 'in:'.implode(',', array_keys(StudioDocument::docTypes()))],
            'template_id' => ['nullable', 'exists:studio_templates,id'],
        ]);

        $docNo = 'BLG-'.now()->format('Y').'-'.strtoupper(Str::random(5));
        $bodyHtml = '<p>Belge içeriğinizi buraya yazın…</p>';
        $pageSettings = ['size' => 'a4', 'orientation' => 'portrait', 'margin_mm' => 20, 'show_page_numbers' => true, 'font_family' => 'DejaVu Sans'];

        if (! empty($data['template_id'])) {
            $tpl = StudioTemplate::find($data['template_id']);
            if ($tpl) {
                $bodyHtml = StudioTemplateSeederService::applyPlaceholders($tpl->body_html, [
                    'kurum_adi' => 'Teknoloji Transfer Ofisi',
                    'belge_no' => $docNo,
                    'tarih' => now()->format('d.m.Y'),
                    'personel_adi' => $request->user()->name,
                    'yetkili_kisi' => $request->user()->name,
                    'imza_alani' => $request->user()->name,
                    'proje_adi' => $data['title'],
                    'egitim_adi' => $data['title'],
                    'katilimci_adi' => 'Katılımcı Adı Soyadı',
                ]);
                $pageSettings = $tpl->page_settings_json ?: $pageSettings;
            }
        }

        $doc = DB::transaction(function () use ($data, $docNo, $bodyHtml, $pageSettings, $request) {
            $d = StudioDocument::create([
                'document_no' => $docNo,
                'title' => $data['title'],
                'doc_type' => $data['doc_type'],
                'template_id' => $data['template_id'] ?? null,
                'body_html' => $this->sanitizeHtml($bodyHtml),
                'header_text' => 'Teknoloji Transfer Ofisi · '.$docNo,
                'footer_text' => 'TTO Management Belge Stüdyosu',
                'page_settings_json' => $pageSettings,
                'status' => 'taslak',
                'current_version' => 1,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);

            StudioDocumentVersion::create([
                'studio_document_id' => $d->id,
                'version' => 1,
                'title' => $d->title,
                'body_html' => $d->body_html,
                'page_settings_json' => $d->page_settings_json,
                'change_note' => 'İlk sürüm oluşturuldu',
                'created_by' => $request->user()->id,
            ]);

            return $d;
        });

        return redirect()->route('studyo.edit', $doc)->with('success', "Belge oluşturuldu: {$doc->document_no}");
    }

    /** Mevcut veritabanı kaydından (Eğitim, Katılımcı, Proje, Demirbaş, Personel) yetki kontrollü otomatik belge üretir. */
    public function generateFromRecord(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source_module' => ['required', 'in:egitim,katilimci,proje,demirbas,personel'],
            'source_record_id' => ['required', 'integer'],
        ]);

        $user = $request->user();
        $docNo = 'BLG-'.now()->format('Y').'-'.strtoupper(Str::random(5));

        [$title, $docType, $bodyHtml] = match ($data['source_module']) {
            'egitim' => (function () use ($user, $data, $docNo) {
                abort_unless($user->can('egitim.view'), 403);
                $t = TtoTraining::with('participants')->findOrFail($data['source_record_id']);
                $rows = $t->participants->map(fn ($p) => '<tr><td>'.e($p->full_name).'</td><td>'.e($p->email ?: '—').'</td><td>'.e($p->institution ?: '—').'</td><td>'.e($p->registration_status ?: 'kesin_kayit').'</td></tr>')->implode('');
                $html = '<h1>Eğitim Raporu: '.e($t->title).'</h1>'
                    .'<p><strong>Belge No:</strong> '.e($docNo).' · <strong>Eğitim Kodu:</strong> '.e($t->code).' · <strong>Tarih:</strong> '.e($t->start_date?->format('d.m.Y')).'</p>'
                    .'<p><strong>Eğitmen:</strong> '.e($t->trainer_name ?: '—').' · <strong>Yer:</strong> '.e($t->location ?: '—').' · <strong>Kontenjan:</strong> '.e($t->capacity ?: '—').'</p>'
                    .'<h2>Katılımcı Listesi ('.$t->participants->count().')</h2>'
                    .'<table border="1" cellpadding="6" cellspacing="0" style="width:100%;border-collapse:collapse;"><thead><tr><th>Ad Soyad</th><th>E-Posta</th><th>Kurum/Birim</th><th>Kayıt Durumu</th></tr></thead><tbody>'.($rows ?: '<tr><td colspan="4">Katılımcı kaydı yok</td></tr>').'</tbody></table>';

                return ["Eğitim Belgesi — {$t->title}", 'egitim_belgesi', $html];
            })(),
            'katilimci' => (function () use ($user, $data, $docNo) {
                abort_unless($user->can('egitim.view'), 403);
                $p = TtoTrainingParticipant::with('training')->findOrFail($data['source_record_id']);
                $html = '<div style="text-align:center;border:2px solid #1e293b;padding:32px;">'
                    .'<h3>Teknoloji Transfer Ofisi</h3><h1>KATILIM BELGESİ</h1>'
                    .'<p>Sayın <strong>'.e($p->full_name).'</strong> ('.e($p->institution ?: 'Kurum').'),</p>'
                    .'<p><strong>'.e($p->training?->title ?? 'Eğitim Programı').'</strong> eğitimine katılımınızdan dolayı bu belge düzenlenmiştir.</p>'
                    .'<p><strong>Belge No:</strong> '.e($docNo).' · <strong>Tarih:</strong> '.now()->format('d.m.Y').'</p>'
                    .'<div style="margin-top:40px;"><strong>'.e($user->name).'</strong><br>TTO Yetkilisi</div></div>';

                return ["Katılım Belgesi — {$p->full_name}", 'katilim_belgesi', $html];
            })(),
            'proje' => (function () use ($user, $data, $docNo) {
                abort_unless($user->can('proje.view'), 403);
                $pr = TtoProject::with('workPackages')->findOrFail($data['source_record_id']);
                $html = '<h1>Proje Raporu: '.e($pr->title).'</h1>'
                    .'<p><strong>Proje No:</strong> '.e($pr->project_no).' · <strong>Belge No:</strong> '.e($docNo).' · <strong>Program:</strong> '.e($pr->program_name ?: '—').'</p>'
                    .'<p><strong>Yürütücü:</strong> '.e($pr->coordinator_name ?: '—').' · <strong>Kurum:</strong> '.e($pr->institution ?: '—').'</p>'
                    .'<p><strong>Toplam Bütçe:</strong> '.($pr->total_budget !== null ? number_format((float) $pr->total_budget, 2, ',', '.').' ₺' : '—').' · <strong>Destek:</strong> '.($pr->grant_amount !== null ? number_format((float) $pr->grant_amount, 2, ',', '.').' ₺' : '—').'</p>'
                    .'<h2>Proje Amacı</h2><p>'.e($pr->objective ?: 'Belirtilmemiş').'</p>'
                    .'<h2>Proje Özeti</h2><p>'.e($pr->summary ?: 'Belirtilmemiş').'</p>';

                return ["Proje Raporu — {$pr->project_no}", 'proje_raporu', $html];
            })(),
            'demirbas' => (function () use ($user, $data, $docNo) {
                abort_unless($user->can('demirbas.view'), 403);
                $a = Asset::with('personnel')->findOrFail($data['source_record_id']);
                $html = '<h1>Demirbaş Envanter Raporu</h1>'
                    .'<p><strong>Belge No:</strong> '.e($docNo).' · <strong>Tarih:</strong> '.now()->format('d.m.Y').'</p>'
                    .'<table border="1" cellpadding="6" cellspacing="0" style="width:100%;border-collapse:collapse;"><tbody>'
                    .'<tr><th>Demirbaş Kodu</th><td>'.e($a->asset_no).'</td></tr>'
                    .'<tr><th>Ürün Adı</th><td>'.e($a->name).'</td></tr>'
                    .'<tr><th>Marka / Model</th><td>'.e(trim(($a->brand ?? '').' '.($a->model ?? '')) ?: '—').'</td></tr>'
                    .'<tr><th>Seri No</th><td>'.e($a->serial_number ?: '—').'</td></tr>'
                    .'<tr><th>Birim / Konum</th><td>'.e(trim(($a->unit ?? '').' / '.($a->location ?? ''), ' /') ?: '—').'</td></tr>'
                    .'<tr><th>Sorumlu Personel</th><td>'.e($a->personnel?->full_name ?? '—').'</td></tr>'
                    .'<tr><th>Garanti Durumu</th><td>'.e($a->warranty_status_label).' ('.e($a->warranty_end_date?->format('d.m.Y') ?? '—').')</td></tr>'
                    .'</tbody></table>';

                return ["Demirbaş Raporu — {$a->asset_no}", 'rapor', $html];
            })(),
            'personel' => (function () use ($user, $data, $docNo) {
                abort_unless($user->can('personel.view'), 403);
                $pe = Personnel::findOrFail($data['source_record_id']);
                $html = '<h1>Personel Görevlendirme Yazısı</h1>'
                    .'<p><strong>Belge No:</strong> '.e($docNo).' · <strong>Tarih:</strong> '.now()->format('d.m.Y').'</p>'
                    .'<p>Teknoloji Transfer Ofisi <strong>'.e($pe->department ?: 'İlgili Birim').'</strong> bünyesinde <strong>'.e($pe->title ?: 'Personel').'</strong> olarak görev yapan Sayın <strong>'.e($pe->full_name).'</strong>, işbu yazı ile ilgili faaliyet kapsamında görevlendirilmiştir.</p>'
                    .'<div style="margin-top:40px;text-align:right;"><strong>'.e($user->name).'</strong><br>TTO Yöneticisi</div>';

                return ["Görevlendirme — {$pe->full_name}", 'gorevlendirme', $html];
            })(),
        };

        $doc = DB::transaction(function () use ($docNo, $title, $docType, $bodyHtml, $data, $user) {
            $d = StudioDocument::create([
                'document_no' => $docNo,
                'title' => $title,
                'doc_type' => $docType,
                'source_module' => $data['source_module'],
                'source_record_id' => $data['source_record_id'],
                'body_html' => $this->sanitizeHtml($bodyHtml),
                'header_text' => 'Teknoloji Transfer Ofisi · '.$docNo,
                'footer_text' => 'TTO Management Belge Stüdyosu',
                'page_settings_json' => ['size' => 'a4', 'orientation' => 'portrait', 'margin_mm' => 20, 'show_page_numbers' => true, 'font_family' => 'DejaVu Sans'],
                'status' => 'taslak',
                'current_version' => 1,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            StudioDocumentVersion::create([
                'studio_document_id' => $d->id,
                'version' => 1,
                'title' => $d->title,
                'body_html' => $d->body_html,
                'page_settings_json' => $d->page_settings_json,
                'change_note' => "Veritabanı kaydından ({$data['source_module']} #{$data['source_record_id']}) otomatik oluşturuldu",
                'created_by' => $user->id,
            ]);

            return $d;
        });

        return redirect()->route('studyo.edit', $doc)->with('success', 'Mevcut verilerden otomatik belge oluşturuldu.');
    }

    public function edit(StudioDocument $belge)
    {
        $belge->load(['versions.creator', 'creator', 'approver', 'archivedDocument']);

        return view('studyo.editor', [
            'doc' => $belge,
            'docTypes' => StudioDocument::docTypes(),
            'statuses' => StudioDocument::statuses(),
        ]);
    }

    public function update(Request $request, StudioDocument $belge): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'doc_type' => ['required', 'in:'.implode(',', array_keys(StudioDocument::docTypes()))],
            'body_html' => ['nullable', 'string'],
            'header_text' => ['nullable', 'string', 'max:255'],
            'footer_text' => ['nullable', 'string', 'max:255'],
            'page_size' => ['nullable', 'in:a4,a5,letter'],
            'orientation' => ['nullable', 'in:portrait,landscape'],
            'margin_mm' => ['nullable', 'integer', 'min:5', 'max:50'],
            'show_page_numbers' => ['sometimes', 'boolean'],
            'font_family' => ['nullable', 'string', 'max:60'],
            'change_note' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:taslak,incelemede,onay_bekliyor,arsivlendi'],
        ]);

        $sanitized = $this->sanitizeHtml($data['body_html'] ?? '');
        $pageSettings = [
            'size' => $data['page_size'] ?? ($belge->page_settings_json['size'] ?? 'a4'),
            'orientation' => $data['orientation'] ?? ($belge->page_settings_json['orientation'] ?? 'portrait'),
            'margin_mm' => (int) ($data['margin_mm'] ?? ($belge->page_settings_json['margin_mm'] ?? 20)),
            'show_page_numbers' => $request->boolean('show_page_numbers', true),
            'font_family' => $data['font_family'] ?? ($belge->page_settings_json['font_family'] ?? 'DejaVu Sans'),
        ];

        $wasApproved = $belge->status === 'onaylandi';
        $nextVersion = $belge->current_version + 1;
        $nextStatus = $wasApproved ? 'onay_bekliyor' : ($data['status'] ?? $belge->status);

        DB::transaction(function () use ($belge, $data, $sanitized, $pageSettings, $nextVersion, $nextStatus, $wasApproved, $request) {
            $belge->update([
                'title' => $data['title'],
                'doc_type' => $data['doc_type'],
                'body_html' => $sanitized,
                'header_text' => $data['header_text'] ?? null,
                'footer_text' => $data['footer_text'] ?? null,
                'page_settings_json' => $pageSettings,
                'current_version' => $nextVersion,
                'status' => $nextStatus,
                'updated_by' => $request->user()->id,
                'approved_by' => $wasApproved ? null : $belge->approved_by,
                'approved_at' => $wasApproved ? null : $belge->approved_at,
            ]);

            StudioDocumentVersion::create([
                'studio_document_id' => $belge->id,
                'version' => $nextVersion,
                'title' => $belge->title,
                'body_html' => $belge->body_html,
                'page_settings_json' => $pageSettings,
                'change_note' => ! empty($data['change_note']) ? $data['change_note'] : ($wasApproved ? 'Onaylı belgede değişiklik — yeni sürüm onaya sunuldu' : 'Belge güncellendi'),
                'created_by' => $request->user()->id,
            ]);
        });

        return redirect()->route('studyo.edit', $belge)
            ->with('success', $wasApproved ? "Onaylı belge değiştirildiği için v{$nextVersion} oluşturuldu ve yeniden onaya alındı." : "Belge kaydedildi (v{$nextVersion}).");
    }

    /** Otomatik kaydetme (yeni sürüm üretmeden taslak gövdesini günceller). */
    public function autosave(Request $request, StudioDocument $belge): JsonResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:200'],
            'body_html' => ['nullable', 'string'],
        ]);

        if ($belge->status === 'onaylandi') {
            return response()->json(['saved' => false, 'message' => 'Onaylı belgelerde değişiklik için Kaydet butonunu kullanın (yeni sürüm oluşturulur).']);
        }

        $belge->update([
            'title' => $data['title'] ?: $belge->title,
            'body_html' => $this->sanitizeHtml($data['body_html'] ?? $belge->body_html),
            'updated_by' => $request->user()->id,
        ]);

        return response()->json(['saved' => true, 'at' => now()->format('H:i:s')]);
    }

    public function approve(Request $request, StudioDocument $belge): RedirectResponse
    {
        abort_if($belge->created_by === $request->user()->id && ! $request->user()->isSuperAdmin(), 403, 'Kendi oluşturduğunuz belgeyi onaylayamazsınız.');

        $belge->update([
            'status' => 'onaylandi',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        AuditLog::record('studyo', 'approve', "Stüdyo belgesi onaylandı: {$belge->document_no}", $belge);

        return back()->with('success', 'Belge onaylandı.');
    }

    public function reject(Request $request, StudioDocument $belge): RedirectResponse
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:500']]);
        $belge->update([
            'status' => 'reddedildi',
            'rejection_reason' => $data['rejection_reason'],
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        AuditLog::record('studyo', 'reject', "Stüdyo belgesi reddedildi ({$belge->document_no}): {$data['rejection_reason']}", $belge);

        return back()->with('warning', 'Belge reddedildi.');
    }

    public function restoreVersion(Request $request, StudioDocument $belge, StudioDocumentVersion $surum): RedirectResponse
    {
        abort_unless($surum->studio_document_id === $belge->id, 404);
        $nextVersion = $belge->current_version + 1;

        DB::transaction(function () use ($belge, $surum, $nextVersion, $request) {
            $belge->update([
                'title' => $surum->title,
                'body_html' => $surum->body_html,
                'page_settings_json' => $surum->page_settings_json ?: $belge->page_settings_json,
                'current_version' => $nextVersion,
                'status' => 'taslak',
                'updated_by' => $request->user()->id,
            ]);
            StudioDocumentVersion::create([
                'studio_document_id' => $belge->id,
                'version' => $nextVersion,
                'title' => $surum->title,
                'body_html' => $surum->body_html,
                'page_settings_json' => $surum->page_settings_json,
                'change_note' => "v{$surum->version} sürümü geri yüklendi",
                'created_by' => $request->user()->id,
            ]);
        });

        AuditLog::record('studyo', 'restore', "Stüdyo belgesi v{$surum->version} sürümüne geri yüklendi: {$belge->document_no}", $belge);

        return back()->with('success', "v{$surum->version} sürümü v{$nextVersion} olarak geri yüklendi.");
    }

    public function export(StudioDocument $belge, string $format, StudioExportService $exporter)
    {
        abort_unless(in_array($format, ['pdf', 'docx', 'xlsx', 'html'], true), 404);
        AuditLog::record('studyo', 'export', "Stüdyo belgesi ({$format}) dışa aktarıldı: {$belge->document_no}", $belge);

        return match ($format) {
            'pdf' => $exporter->toPdfResponse($belge),
            'docx' => $exporter->toDocxResponse($belge),
            'xlsx' => $exporter->toXlsxResponse($belge),
            'html' => $exporter->toHtmlResponse($belge),
        };
    }

    public function archive(Request $request, StudioDocument $belge, StudioExportService $exporter): RedirectResponse
    {
        $doc = $exporter->archiveToPrivateDocuments($belge, $request->user());
        AuditLog::record('studyo', 'archive', "Stüdyo belgesi merkezi arşive kaydedildi: {$belge->document_no} → Document #{$doc->id}", $belge);

        return back()->with('success', "Belge PDF olarak merkezi dosya arşivine kaydedildi (Belge #{$doc->id}).");
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'doc_type' => ['required', 'in:'.implode(',', array_keys(StudioDocument::docTypes()))],
            'description' => ['nullable', 'string', 'max:500'],
            'body_html' => ['required', 'string'],
        ]);

        StudioTemplate::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']).'-'.strtolower(Str::random(4)),
            'doc_type' => $data['doc_type'],
            'description' => $data['description'] ?? null,
            'body_html' => $this->sanitizeHtml($data['body_html']),
            'is_system' => false,
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Yeni kurumsal belge şablonu oluşturuldu.');
    }

    public function destroy(StudioDocument $belge): RedirectResponse
    {
        $belge->delete();

        return redirect()->route('studyo.index')->with('success', 'Belge silindi.');
    }

    private function sanitizeHtml(string $html): string
    {
        $clean = preg_replace('/<(script|iframe|object|embed|form|meta|link)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        $clean = preg_replace('/<(script|iframe|object|embed|meta|link)\b[^>]*\/?>/is', '', $clean) ?? $clean;
        $clean = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;

        return $clean;
    }
}
