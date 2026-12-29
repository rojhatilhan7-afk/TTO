<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AuditLog;
use App\Models\DataCategory;
use App\Models\DataRecord;
use App\Models\Document;
use App\Models\DocumentRegister;
use App\Models\Email;
use App\Models\ImportBatch;
use App\Models\Intern;
use App\Models\InternAttendance;
use App\Models\InvitationRecipient;
use App\Models\OfficialCorrespondence;
use App\Models\Personnel;
use App\Models\TtoCollaboration;
use App\Models\TtoIpRecord;
use App\Models\TtoProject;
use App\Models\TtoSupportRequest;
use App\Models\TtoTraining;
use App\Models\TtoVenture;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /** @return array<string, array{title: string, icon: string, permission: string, description: string}> */
    public static function definitions(): array
    {
        return [
            'tto_egitim' => ['title' => 'Eğitim ve Farkındalık Raporu', 'icon' => 'bi-mortarboard', 'permission' => 'egitim.rapor.view', 'description' => 'Eğitim sayıları, katılımcılar, sertifikalar ve faaliyet sonuçları'],
            'tto_destek' => ['title' => 'Destek Hizmetleri Raporu', 'icon' => 'bi-headset', 'permission' => 'destek.rapor.view', 'description' => 'Destek talepleri, kategoriler, sorumlu personel ve sonuçlar'],
            'tto_girisimcilik' => ['title' => 'Girişimcilik Raporu', 'icon' => 'bi-rocket-takeoff', 'permission' => 'girisimcilik.rapor.view', 'description' => 'Girişimciler, kuluçka aşamaları, mentorluk ve yatırım süreçleri'],
            'tto_usi' => ['title' => 'Üniversite-Sanayi İş Birliği Raporu', 'icon' => 'bi-buildings', 'permission' => 'usi.rapor.view', 'description' => 'Firmalar, eşleştirmeler, ortak projeler ve tamamlanan iş birlikleri'],
            'tto_fsmh' => ['title' => 'Fikrî ve Sınai Mülkiyet Raporu', 'icon' => 'bi-lightbulb', 'permission' => 'fsmh.rapor.view', 'description' => 'Buluş, patent, faydalı model, marka, tasarım ve lisanslama durumu'],
            'tto_proje' => ['title' => 'Proje Yönetimi ve Başvurular Raporu', 'icon' => 'bi-kanban', 'permission' => 'proje.rapor.view', 'description' => 'Proje başvuruları, yürütücüler, bütçe, destek miktarı ve proje durumları'],
            'demirbas' => ['title' => 'Demirbaş Raporu', 'icon' => 'bi-laptop', 'permission' => 'demirbas.view', 'description' => 'Demirbaş envanteri, konum, garanti ve durum bilgileri'],
            'demirbas_analiz' => ['title' => 'Demirbaş Analiz & Kalite Raporu', 'icon' => 'bi-pie-chart', 'permission' => 'demirbas.view', 'description' => 'Kategori, birim, konum, yıl ve personel dağılımı ile eksik bilgi analizi'],
            'aktarim_gecmisi' => ['title' => 'Excel Veri Aktarım Geçmişi', 'icon' => 'bi-file-earmark-spreadsheet', 'permission' => 'aktarim.view', 'description' => 'Kaynak dosya, satır sayıları ve aktarım sonuçları'],
            'zimmet' => ['title' => 'Zimmet Raporu', 'icon' => 'bi-person-badge', 'permission' => 'demirbas.view', 'description' => 'Aktif ve geçmiş demirbaş zimmet kayıtları'],
            'personel' => ['title' => 'Personel Raporu', 'icon' => 'bi-people', 'permission' => 'personel.view', 'description' => 'Departman, unvan ve görev durumu listesi (hassas veriler hariç)'],
            'stajyer' => ['title' => 'Stajyer Raporu', 'icon' => 'bi-mortarboard', 'permission' => 'stajyer.view', 'description' => 'Stajyer başvuruları, tarihleri ve güncel durumları'],
            'devam' => ['title' => 'Stajyer Devam Raporu', 'icon' => 'bi-calendar-check', 'permission' => 'stajyer.view', 'description' => 'Stajyer bazlı devam, devamsızlık ve izin kayıtları'],
            'dosya' => ['title' => 'Dosya ve Belge Raporu', 'icon' => 'bi-folder2-open', 'permission' => 'dosya.view', 'description' => 'Arşivdeki belgeler, sürümleri ve boyut bilgileri'],
            'veri' => ['title' => 'Kurumsal Veri Raporu', 'icon' => 'bi-database', 'permission' => 'veri.view', 'description' => 'Kategorilere göre kurumsal veri kayıtları'],
            'yazisma_gelen_eposta' => ['title' => 'Gelen E-Posta Raporu', 'icon' => 'bi-inbox', 'permission' => 'correspondence.reports', 'description' => 'Kuruma gelen e-postalar, atama ve durum özeti'],
            'yazisma_giden_eposta' => ['title' => 'Giden E-Posta Raporu', 'icon' => 'bi-send', 'permission' => 'correspondence.reports', 'description' => 'Gönderilen e-postalar ve teslim durumları'],
            'yazisma_gelen_evrak' => ['title' => 'Gelen Evrak Raporu', 'icon' => 'bi-journal-arrow-down', 'permission' => 'correspondence.reports', 'description' => 'Gelen evrak kayıt defteri dökümü'],
            'yazisma_giden_evrak' => ['title' => 'Giden Evrak Raporu', 'icon' => 'bi-journal-arrow-up', 'permission' => 'correspondence.reports', 'description' => 'Giden evrak kayıt defteri dökümü'],
            'yazisma_bekleyen' => ['title' => 'Bekleyen Resmî Yazılar', 'icon' => 'bi-hourglass-split', 'permission' => 'correspondence.reports', 'description' => 'Cevap bekleyen resmî yazılar ve son tarihleri'],
            'yazisma_geciken' => ['title' => 'Gecikmiş Yazışmalar', 'icon' => 'bi-exclamation-octagon', 'permission' => 'correspondence.reports', 'description' => 'Son tarihi geçmiş yazışmalar ve gecikme günleri'],
            'yazisma_davet' => ['title' => 'Davet ve Katılım Raporu', 'icon' => 'bi-envelope-open', 'permission' => 'correspondence.reports', 'description' => 'Davet mektupları ve RSVP katılım yanıtları'],
            'yazisma_kurum' => ['title' => 'Kurum Bazlı Yazışma Raporu', 'icon' => 'bi-building', 'permission' => 'correspondence.reports', 'description' => 'Kurumlara göre toplam, bekleyen ve sonuçlanan yazılar'],
            'yazisma_personel' => ['title' => 'Personel Bazlı Yazışma Raporu', 'icon' => 'bi-person-check', 'permission' => 'correspondence.reports', 'description' => 'Sorumlu personele göre yazışma iş yükü'],
            'yazisma_sonuclanan' => ['title' => 'Sonuçlandırılan Yazışmalar', 'icon' => 'bi-check2-circle', 'permission' => 'correspondence.reports', 'description' => 'Sonuçlandırılmış resmî yazı kayıtları'],
        ];
    }

    public function index(Request $request)
    {
        $defs = collect(self::definitions())
            ->filter(fn ($d) => $request->user()->can($d['permission']))
            ->all();

        $activeType = $request->query('tur');
        $dataset = null;
        if ($activeType && isset($defs[$activeType])) {
            $dataset = $this->buildDataset($activeType, $request);
        }

        $categories = (class_exists(DataCategory::class) && Schema::hasTable('data_categories'))
            ? DataCategory::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('rapor.index', [
            'definitions' => $defs,
            'activeType' => $activeType,
            'dataset' => $dataset,
            'categories' => $categories,
        ]);
    }

    public function export(Request $request, string $tur, string $format)
    {
        $defs = self::definitions();
        abort_unless(isset($defs[$tur]), 404);
        abort_unless($request->user()->can($defs[$tur]['permission']), 403);
        abort_unless(in_array($format, ['pdf', 'xlsx', 'csv'], true), 404);

        $dataset = $this->buildDataset($tur, $request);
        $filename = 'tto-'.$tur.'-raporu-'.now()->format('Ymd-His');

        AuditLog::record('rapor', 'export', "{$dataset['title']} ({$format}) dışa aktarıldı");

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('rapor.pdf', [
                'title' => $dataset['title'],
                'headers' => $dataset['headers'],
                'rows' => $dataset['rows'],
                'generatedAt' => now()->format('d.m.Y H:i'),
                'generatedBy' => $request->user()->name,
            ])->setPaper('a4', 'landscape');

            return $pdf->download($filename.'.pdf');
        }

        if ($format === 'csv') {
            return new StreamedResponse(function () use ($dataset) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // Excel UTF-8 BOM
                fputcsv($out, $dataset['headers'], ';');
                foreach ($dataset['rows'] as $row) {
                    fputcsv($out, $row, ';');
                }
                fclose($out);
            }, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'.csv"',
            ]);
        }

        // XLSX (OpenSpout v4)
        return new StreamedResponse(function () use ($dataset) {
            $writer = new XlsxWriter();
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues($dataset['headers']));
            foreach ($dataset['rows'] as $row) {
                $writer->addRow(Row::fromValues(array_map(fn ($v) => (string) $v, $row)));
            }
            $writer->close();
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.xlsx"',
        ]);
    }

    /** @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>} */
    private function buildDataset(string $type, Request $request): array
    {
        $from = $request->query('from');
        $to = $request->query('to');
        $title = self::definitions()[$type]['title'];

        return match ($type) {
            'tto_egitim' => $this->ttoTrainingReport($title),
            'tto_destek' => $this->ttoSupportReport($title),
            'tto_girisimcilik' => $this->ttoVentureReport($title),
            'tto_usi' => $this->ttoCollaborationReport($title),
            'tto_fsmh' => $this->ttoIpReport($title),
            'tto_proje' => $this->ttoProjectReport($title),
            'demirbas' => $this->assetReport($title),
            'demirbas_analiz' => $this->assetAnalysisReport($title),
            'aktarim_gecmisi' => $this->importHistoryReport($title),
            'zimmet' => $this->assignmentReport($title, $from, $to),
            'personel' => $this->personnelReport($title),
            'stajyer' => $this->internReport($title, $from, $to),
            'devam' => $this->attendanceReport($title, $from, $to),
            'dosya' => $this->documentReport($title, $from, $to),
            'veri' => $this->dataReport($title, $request->query('category_id')),
            'yazisma_gelen_eposta' => $this->emailReport($title, 'incoming', $from, $to, $request->user()),
            'yazisma_giden_eposta' => $this->emailReport($title, 'outgoing', $from, $to, $request->user()),
            'yazisma_gelen_evrak' => $this->registerReport($title, 'incoming', $from, $to, $request->user()),
            'yazisma_giden_evrak' => $this->registerReport($title, 'outgoing', $from, $to, $request->user()),
            'yazisma_bekleyen' => $this->officialReport($title, 'awaiting', $request->user()),
            'yazisma_geciken' => $this->officialReport($title, 'overdue', $request->user()),
            'yazisma_sonuclanan' => $this->officialReport($title, 'completed', $request->user()),
            'yazisma_davet' => $this->invitationReport($title),
            'yazisma_kurum' => $this->institutionSummaryReport($title, $request->user()),
            'yazisma_personel' => $this->personnelCorrespondenceReport($title, $request->user()),
        };
    }

    private function stockReport(string $title): array
    {
        $headers = ['Kod', 'Ürün Adı', 'Kategori', 'Marka / Model', 'Miktar', 'Birim', 'Min. Stok', 'Birim Fiyat (TL)', 'KDV (%)', 'Toplam Değer (TL)', 'Durum'];
        if (! class_exists(StockItem::class) || ! Schema::hasTable('stock_items')) {
            return compact('title', 'headers') + ['rows' => []];
        }
        $rows = StockItem::orderBy('name')->get()->map(fn ($i) => [
            $i->code,
            $i->name,
            $i->category ?? '—',
            trim(($i->brand ?? '').' '.($i->model ?? '')) ?: '—',
            number_format((float) $i->quantity, 2, ',', '.'),
            $i->unit,
            number_format((float) $i->min_stock, 2, ',', '.'),
            number_format((float) $i->unit_price, 2, ',', '.'),
            number_format((float) $i->vat_rate, 0, ',', '.'),
            number_format((float) $i->total_value, 2, ',', '.'),
            ($i->min_stock > 0 && $i->quantity <= $i->min_stock) ? 'Kritik' : ($i->is_active ? 'Normal' : 'Pasif'),
        ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function assetReport(string $title): array
    {
        $headers = ['Demirbaş No', 'Ad', 'Kategori', 'Marka / Model', 'Seri No', 'Konum', 'Sorumlu Personel', 'Garanti Bitiş', 'Fiyat (TL)', 'Durum'];
        if (! class_exists(Asset::class) || ! Schema::hasTable('assets')) {
            return compact('title', 'headers') + ['rows' => []];
        }
        $rows = Asset::with('personnel')->orderBy('asset_no')->get()->map(fn ($a) => [
            $a->asset_no,
            $a->name,
            $a->category ?? '—',
            trim(($a->brand ?? '').' '.($a->model ?? '')) ?: '—',
            $a->serial_number ?? '—',
            $a->location ?? '—',
            $a->personnel?->full_name ?? '—',
            $a->warranty_end_date?->format('d.m.Y') ?? '—',
            $a->price !== null ? number_format((float) $a->price, 2, ',', '.') : '—',
            ucfirst($a->status),
        ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function assignmentReport(string $title, ?string $from, ?string $to): array
    {
        $headers = ['Demirbaş No', 'Demirbaş Adı', 'Personel', 'Zimmet Tarihi', 'İade Tarihi', 'Durum', 'Not'];
        if (! class_exists(AssetAssignment::class) || ! Schema::hasTable('asset_assignments')) {
            return compact('title', 'headers') + ['rows' => []];
        }
        $rows = AssetAssignment::with(['asset', 'personnel'])
            ->when($from, fn ($q) => $q->whereDate('assigned_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('assigned_at', '<=', $to))
            ->latest('assigned_at')
            ->get()
            ->map(fn ($z) => [
                $z->asset?->asset_no ?? '—',
                $z->asset?->name ?? '—',
                $z->personnel?->full_name ?? '—',
                $z->assigned_at?->format('d.m.Y H:i') ?? '—',
                $z->returned_at?->format('d.m.Y H:i') ?? 'Aktif Zimmet',
                $z->returned_at ? 'İade Edildi' : 'Zimmetli',
                $z->delivery_note ?? '—',
            ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function ttoProjectReport(string $title): array
    {
        $headers = ['Proje No', 'Proje Adı', 'Tür / Program', 'Yürütücü', 'Kurum', 'Başlangıç', 'Bitiş', 'Toplam Bütçe', 'Durum'];
        if (! Schema::hasTable('tto_projects')) {
            return compact('title', 'headers') + ['rows' => []];
        }
        $statuses = TtoProject::statuses();
        $rows = TtoProject::orderByDesc('id')->get()->map(fn ($p) => [
            $p->project_no,
            $p->title,
            trim(($p->project_type ?? '').' / '.($p->program_name ?? ''), ' /') ?: '—',
            $p->coordinator_name ?? '—',
            $p->institution ?? '—',
            $p->start_date?->format('d.m.Y') ?? '—',
            $p->end_date?->format('d.m.Y') ?? '—',
            $p->total_budget !== null ? number_format((float) $p->total_budget, 2, ',', '.').' ₺' : '—',
            $statuses[$p->status] ?? $p->status,
        ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function personnelReport(string $title): array
    {
        // Hassas kişisel veriler (TC, adres, doğum tarihi, acil durum) rapora dahil edilmez.
        $headers = ['Ad Soyad', 'Departman', 'Unvan', 'Görev', 'E-posta', 'Telefon', 'Başlangıç', 'Durum'];
        if (! class_exists(Personnel::class) || ! Schema::hasTable('personnel')) {
            return compact('title', 'headers') + ['rows' => []];
        }
        $statuses = Personnel::statuses();
        $rows = Personnel::orderBy('first_name')->orderBy('last_name')->get()->map(fn ($p) => [
            $p->full_name,
            $p->department ?? '—',
            $p->title ?? '—',
            $p->duty ?? '—',
            $p->email ?? '—',
            $p->phone ?? '—',
            $p->start_date?->format('d.m.Y') ?? '—',
            $statuses[$p->status] ?? $p->status,
        ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function internReport(string $title, ?string $from, ?string $to): array
    {
        $headers = ['Ad Soyad', 'Üniversite', 'Bölüm', 'Tür', 'Başlangıç', 'Bitiş', 'Sorumlu', 'Durum'];
        if (! class_exists(Intern::class) || ! Schema::hasTable('interns')) {
            return compact('title', 'headers') + ['rows' => []];
        }
        $rows = Intern::with('supervisor')
            ->when($from, fn ($q) => $q->whereDate('start_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('end_date', '<=', $to))
            ->orderByDesc('start_date')
            ->get()
            ->map(fn ($i) => [
                $i->full_name,
                $i->university,
                $i->department,
                $i->type,
                $i->start_date?->format('d.m.Y') ?? '—',
                $i->end_date?->format('d.m.Y') ?? '—',
                $i->supervisor?->full_name ?? '—',
                $i->status,
            ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function attendanceReport(string $title, ?string $from, ?string $to): array
    {
        $headers = ['Tarih', 'Stajyer', 'Üniversite', 'Durum', 'Not'];
        if (! class_exists(InternAttendance::class) || ! Schema::hasTable('intern_attendances')) {
            return compact('title', 'headers') + ['rows' => []];
        }
        $labels = ['geldi' => 'Geldi', 'gelmedi' => 'Gelmedi', 'izinli' => 'İzinli', 'gec' => 'Geç'];
        $rows = InternAttendance::with('intern')
            ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
            ->orderByDesc('date')
            ->get()
            ->map(fn ($a) => [
                $a->date?->format('d.m.Y') ?? '—',
                $a->intern?->full_name ?? '—',
                $a->intern?->university ?? '—',
                $labels[$a->status] ?? $a->status,
                $a->note ?? '—',
            ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function documentReport(string $title, ?string $from, ?string $to): array
    {
        $headers = ['Belge Adı', 'Orijinal Ad', 'Uzantı', 'Boyut (KB)', 'Sürüm', 'Durum', 'Yükleyen', 'Tarih'];
        if (! class_exists(Document::class) || ! Schema::hasTable('documents')) {
            return compact('title', 'headers') + ['rows' => []];
        }
        $rows = Document::with('uploader')
            ->where('approval_status', 'onaylandi')
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest('id')
            ->get()
            ->map(fn ($d) => [
                $d->name,
                $d->original_name,
                strtoupper((string) $d->extension),
                number_format(((int) $d->size) / 1024, 1, ',', '.'),
                'v'.$d->current_version,
                $d->status === 'aktif' ? 'Aktif' : 'Arşiv',
                $d->uploader?->name ?? '—',
                $d->created_at?->format('d.m.Y H:i') ?? '—',
            ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function dataReport(string $title, $categoryId): array
    {
        $headers = ['Kategori', 'Başlık', 'Durum', 'Özet Veriler', 'Tarih'];
        if (! class_exists(DataRecord::class) || ! Schema::hasTable('data_records')) {
            return compact('title', 'headers') + ['rows' => []];
        }
        $rows = DataRecord::with('category')
            ->when($categoryId, fn ($q) => $q->where('data_category_id', $categoryId))
            ->latest('id')
            ->get()
            ->map(function ($r) {
                $summary = collect($r->data ?? [])
                    ->map(fn ($v, $k) => $k.': '.(is_bool($v) ? ($v ? 'Evet' : 'Hayır') : (string) $v))
                    ->take(4)->implode(' | ');

                return [
                    $r->category?->name ?? '—',
                    $r->title,
                    $r->status === 'aktif' ? 'Aktif' : 'Arşiv',
                    $summary ?: '—',
                    $r->created_at?->format('d.m.Y') ?? '—',
                ];
            })->all();

        return compact('title', 'headers', 'rows');
    }

    private function emailReport(string $title, string $direction, ?string $from, ?string $to, $user): array
    {
        $headers = ['Tarih', $direction === 'incoming' ? 'Gönderen' : 'Alıcılar', 'Konu', 'Durum', 'Teslim Durumu', 'Atanan Personel', 'Proje / Etkinlik'];
        $rows = Email::with('assignedPersonnel')->visibleTo($user)->where('direction', $direction)
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest('id')->get()->map(fn ($e) => [
                ($e->received_at ?? $e->sent_at ?? $e->created_at)?->format('d.m.Y H:i') ?? '—',
                $direction === 'incoming' ? $e->from_address : implode(', ', $e->to_addresses ?? []),
                $e->subject,
                $e->status,
                Email::deliveryStatuses()[$e->delivery_status] ?? $e->delivery_status,
                $e->assignedPersonnel?->full_name ?? '—',
                trim(($e->project_ref ?? '').' / '.($e->event_ref ?? ''), ' /') ?: '—',
            ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function registerReport(string $title, string $direction, ?string $from, ?string $to, $user): array
    {
        $headers = ['Evrak No', 'Evrak Tarihi', 'Kurum', 'Gönderen / Alıcı', 'Konu', 'Birim', 'Durum'];
        $rows = DocumentRegister::visibleTo($user)->where('direction', $direction)
            ->when($from, fn ($q) => $q->whereDate('document_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('document_date', '<=', $to))
            ->latest('id')->get()->map(fn ($r) => [
                $r->register_no,
                $r->document_date?->format('d.m.Y') ?? '—',
                $r->institution,
                $r->sender_or_recipient ?? '—',
                $r->subject,
                $r->unit ?? '—',
                DocumentRegister::statuses()[$r->status] ?? $r->status,
            ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function officialReport(string $title, string $mode, $user): array
    {
        $headers = ['Takip No', 'Tür', 'Kurum', 'Konu', 'Sorumlu', 'Son Tarih', 'Gecikme (Gün)', 'Durum'];
        $query = OfficialCorrespondence::with('responsible')->visibleTo($user);
        if ($mode === 'awaiting') {
            $query->awaitingReply();
        } elseif ($mode === 'overdue') {
            $query->overdue();
        } elseif ($mode === 'completed') {
            $query->where('status', 'sonuclandirildi');
        }
        $rows = $query->latest('id')->get()->map(fn ($c) => [
            $c->tracking_no,
            $c->direction === 'expected' ? 'Beklenen' : 'Gönderilen',
            $c->institution,
            $c->subject,
            $c->responsible?->full_name ?? '—',
            $c->due_date?->format('d.m.Y') ?? '—',
            (string) $c->overdue_days,
            $c->status_label,
        ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function invitationReport(string $title): array
    {
        $headers = ['Etkinlik', 'Tarih', 'Davetli', 'Kurum', 'E-Posta', 'Durum', 'Yanıt Tarihi', 'Not'];
        $rows = InvitationRecipient::with('letter')->latest('id')->get()->map(fn ($r) => [
            $r->letter?->event_name ?? '—',
            $r->letter?->event_date?->format('d.m.Y') ?? '—',
            $r->full_name,
            $r->institution ?? '—',
            $r->email,
            $r->status_label,
            $r->rsvp_responded_at?->format('d.m.Y H:i') ?? '—',
            $r->rsvp_note ?? '—',
        ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function institutionSummaryReport(string $title, $user): array
    {
        $headers = ['Kurum', 'Toplam Yazışma', 'Cevap Bekleyen', 'Geciken', 'Sonuçlandırılan'];
        $items = OfficialCorrespondence::visibleTo($user)->get()->groupBy('institution');
        $rows = $items->map(fn ($group, $inst) => [
            $inst,
            (string) $group->count(),
            (string) $group->whereIn('status', ['talep_gonderildi', 'cevap_bekleniyor', 'kismi_cevap_alindi', 'cevap_bekliyor'])->count(),
            (string) $group->filter(fn ($c) => $c->is_overdue)->count(),
            (string) $group->where('status', 'sonuclandirildi')->count(),
        ])->values()->all();

        return compact('title', 'headers', 'rows');
    }

    private function personnelCorrespondenceReport(string $title, $user): array
    {
        $headers = ['Personel', 'Sorumlu Olduğu Yazı', 'Sonuçlandırılan', 'Geciken', 'Atanan E-Posta'];
        $officials = OfficialCorrespondence::with('responsible')->visibleTo($user)->whereNotNull('responsible_personnel_id')->get()->groupBy('responsible_personnel_id');
        $emails = Email::visibleTo($user)->whereNotNull('assigned_personnel_id')->get()->groupBy('assigned_personnel_id');
        $personnelIds = $officials->keys()->merge($emails->keys())->unique();
        $people = Personnel::whereIn('id', $personnelIds)->get()->keyBy('id');

        $rows = $personnelIds->map(function ($id) use ($people, $officials, $emails) {
            $off = $officials->get($id, collect());
            $em = $emails->get($id, collect());

            return [
                $people->get($id)?->full_name ?? "Personel #{$id}",
                (string) $off->count(),
                (string) $off->where('status', 'sonuclandirildi')->count(),
                (string) $off->filter(fn ($c) => $c->is_overdue)->count(),
                (string) $em->count(),
            ];
        })->values()->all();

        return compact('title', 'headers', 'rows');
    }

    private function ttoTrainingReport(string $title): array
    {
        $headers = ['Kod', 'Başlık', 'Tür', 'Başlangıç', 'Eğitmen', 'Katılımcı', 'Sertifika', 'Durum'];
        $rows = TtoTraining::withCount([
            'participants',
            'participants as certified_count' => fn ($q) => $q->whereNotNull('certificate_no'),
        ])->orderByDesc('start_date')->get()->map(fn ($t) => [
            $t->code, $t->title, TtoTraining::types()[$t->type] ?? $t->type,
            $t->start_date?->format('d.m.Y') ?? '—', $t->trainer_name ?? '—',
            (string) $t->participants_count, (string) $t->certified_count,
            TtoTraining::statuses()[$t->status] ?? $t->status,
        ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function ttoSupportReport(string $title): array
    {
        $headers = ['Talep No', 'Başlık', 'Başvuran', 'Kategori', 'Öncelik', 'Sorumlu', 'Durum'];
        $rows = TtoSupportRequest::with('responsible')->latest('id')->get()->map(fn ($r) => [
            $r->request_no, $r->title, $r->requester_name,
            TtoSupportRequest::categories()[$r->category] ?? $r->category,
            TtoSupportRequest::priorities()[$r->priority] ?? $r->priority,
            $r->responsible?->full_name ?? '—',
            TtoSupportRequest::statuses()[$r->status] ?? $r->status,
        ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function ttoVentureReport(string $title): array
    {
        $headers = ['Kod', 'Girişim Adı', 'Kurucu', 'Sektör', 'Aşama', 'Mentorluk', 'FSMH', 'Yatırım Durumu'];
        $rows = TtoVenture::withCount(['mentorings', 'ipRecords'])->latest('id')->get()->map(fn ($v) => [
            $v->code, $v->name, $v->founder_name, $v->sector ?? '—',
            TtoVenture::stages()[$v->stage] ?? $v->stage,
            (string) $v->mentorings_count, (string) $v->ip_records_count,
            $v->investment_status ?? '—',
        ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function ttoCollaborationReport(string $title): array
    {
        $headers = ['Kod', 'Başlık', 'Firma', 'Akademisyen', 'Tür', 'Bütçe (TL)', 'Durum'];
        $rows = TtoCollaboration::with('organization')->latest('id')->get()->map(fn ($c) => [
            $c->code, $c->title, $c->organization?->name ?? '—', $c->academic_name ?? '—',
            TtoCollaboration::types()[$c->type] ?? $c->type,
            $c->budget !== null ? number_format((float) $c->budget, 2, ',', '.') : '—',
            TtoCollaboration::statuses()[$c->status] ?? $c->status,
        ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function ttoIpReport(string $title): array
    {
        $headers = ['Kayıt No', 'Başlık', 'Tür', 'Buluşçular', 'Başvuru No', 'Son Tarih', 'Lisanslama', 'Durum'];
        $rows = TtoIpRecord::latest('id')->get()->map(fn ($ip) => [
            $ip->record_no, $ip->title, TtoIpRecord::ipTypes()[$ip->ip_type] ?? $ip->ip_type,
            $ip->inventors, $ip->application_no ?? '—',
            $ip->deadline_date?->format('d.m.Y') ?? '—',
            $ip->licensing_status ?? '—',
            TtoIpRecord::statuses()[$ip->status] ?? $ip->status,
        ])->all();

        return compact('title', 'headers', 'rows');
    }

    private function assetAnalysisReport(string $title): array
    {
        $headers = ['Analiz Boyutu', 'Grup / Kalem', 'Kayıt Sayısı', 'Toplam Değer (TL)', 'Ortalama Değer (TL)', 'Eksik Bilgi Notu'];
        $assets = Asset::with('personnel')->get();
        $rows = [];

        $totalValue = (float) $assets->sum('price');
        $avgValue = $assets->count() > 0 ? $totalValue / $assets->count() : 0;
        $missingSerial = $assets->whereNull('serial_number')->count();
        $missingLocation = $assets->whereNull('location')->count();

        $rows[] = ['Genel Özet', 'Tüm Demirbaşlar', (string) $assets->count(), number_format($totalValue, 2, ',', '.'), number_format($avgValue, 2, ',', '.'), "Seri no eksik: {$missingSerial}, Konum eksik: {$missingLocation}"];

        foreach ($assets->groupBy(fn ($a) => $a->category ?: 'Belirtilmemiş') as $cat => $grp) {
            $sum = (float) $grp->sum('price');
            $rows[] = ['Kategori Dağılımı', $cat, (string) $grp->count(), number_format($sum, 2, ',', '.'), number_format($grp->count() ? $sum / $grp->count() : 0, 2, ',', '.'), '—'];
        }
        foreach ($assets->groupBy(fn ($a) => $a->unit ?: 'Belirtilmemiş') as $unit => $grp) {
            $sum = (float) $grp->sum('price');
            $rows[] = ['Birim Dağılımı', $unit, (string) $grp->count(), number_format($sum, 2, ',', '.'), number_format($grp->count() ? $sum / $grp->count() : 0, 2, ',', '.'), '—'];
        }
        foreach ($assets->groupBy(fn ($a) => $a->purchase_date?->format('Y') ?? 'Tarihsiz') as $year => $grp) {
            $sum = (float) $grp->sum('price');
            $rows[] = ['Edinim Yılı', (string) $year, (string) $grp->count(), number_format($sum, 2, ',', '.'), number_format($grp->count() ? $sum / $grp->count() : 0, 2, ',', '.'), '—'];
        }

        return compact('title', 'headers', 'rows');
    }

    private function importHistoryReport(string $title): array
    {
        $headers = ['Aktarım Kodu', 'Dosya Adı', 'Modül', 'Yükleyen', 'Tarih', 'Okunan', 'Eklenen', 'Güncellenen', 'Hatalı', 'Durum'];
        if (! Schema::hasTable('import_batches')) {
            return compact('title', 'headers') + ['rows' => []];
        }
        $rows = ImportBatch::with('user')->latest('id')->get()->map(fn ($b) => [
            $b->batch_code, $b->original_name, strtoupper((string) $b->target_module),
            $b->user?->name ?? '—', $b->created_at?->format('d.m.Y H:i') ?? '—',
            (string) $b->total_rows, (string) $b->imported_count, (string) $b->updated_count,
            (string) $b->failed_count, $b->status_label,
        ])->all();

        return compact('title', 'headers', 'rows');
    }
}
