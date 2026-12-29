<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Intern;
use App\Models\OfficialCorrespondence;
use App\Models\Personnel;
use App\Models\TtoCollaboration;
use App\Models\TtoIpRecord;
use App\Models\TtoSupportRequest;
use App\Models\TtoTraining;
use App\Models\TtoVenture;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $hasAssets = class_exists(Asset::class) && Schema::hasTable('assets');
        $hasPersonnel = class_exists(Personnel::class) && Schema::hasTable('personnel');
        $hasInterns = class_exists(Intern::class) && Schema::hasTable('interns');
        $hasDocs = class_exists(Document::class) && Schema::hasTable('documents');
        $hasTto = Schema::hasTable('tto_trainings');
        $hasCorr = Schema::hasTable('official_correspondences');

        // 8 Gerçek TTO KPI Kartı (Stok Yönetimi aktif dashboard'dan kaldırıldı)
        $stats = [
            'trainings' => $hasTto ? TtoTraining::count() : 0,
            'support_open' => $hasTto ? TtoSupportRequest::whereNotIn('status', ['tamamlandi', 'reddedildi'])->count() : 0,
            'ventures' => $hasTto ? TtoVenture::count() : 0,
            'collaborations' => $hasTto ? TtoCollaboration::count() : 0,
            'ip_records' => $hasTto ? TtoIpRecord::count() : 0,
            'asset_total' => $hasAssets ? Asset::count() : 0,
            'personnel_active' => $hasPersonnel ? Personnel::active()->count() : 0,
            'pending_approvals' => $hasDocs ? Document::where('approval_status', 'onay_bekliyor')->count() : 0,
        ];

        // 1. Grafik: 5 Ana TTO Modülü Dağılımı
        $ttoChart = null;
        if ($hasTto && ($stats['trainings'] + $stats['support_open'] + $stats['ventures'] + $stats['collaborations'] + $stats['ip_records']) > 0) {
            $ttoChart = [
                'type' => 'bar',
                'clickUrls' => [
                    route('egitim.index'),
                    route('destek.index'),
                    route('girisimcilik.index'),
                    route('usi.index'),
                    route('fsmh.index'),
                ],
                'data' => [
                    'labels' => ['Eğitim', 'Açık Destek', 'Girişimcilik', 'ÜSİ', 'FSMH'],
                    'datasets' => [[
                        'label' => 'Kayıt Sayısı',
                        'data' => [
                            $stats['trainings'],
                            $stats['support_open'],
                            $stats['ventures'],
                            $stats['collaborations'],
                            $stats['ip_records'],
                        ],
                    ]],
                ],
            ];
        }

        // 2. Grafik: Demirbaş kategorileri (tıklanınca kategoriye göre filtreler)
        $assetChart = null;
        if ($hasAssets && $user->can('demirbas.view')) {
            $rows = Asset::query()
                ->selectRaw("COALESCE(NULLIF(category, ''), 'Diğer') as cat, COUNT(*) as total")
                ->groupBy('cat')->orderByDesc('total')->limit(8)->get();
            if ($rows->isNotEmpty()) {
                $assetChart = [
                    'type' => 'doughnut',
                    'clickUrls' => $rows->pluck('cat')->map(fn ($c) => $c === 'Diğer' ? route('demirbas.index') : route('demirbas.index', ['category' => $c]))->all(),
                    'data' => [
                        'labels' => $rows->pluck('cat')->all(),
                        'datasets' => [['label' => 'Demirbaş', 'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
                    ],
                ];
            }
        }

        // 3. Grafik: Personel departman dağılımı (tıklanınca departmana göre filtreler)
        $personnelChart = null;
        if ($hasPersonnel && $user->can('personel.view')) {
            $rows = Personnel::active()
                ->selectRaw("COALESCE(NULLIF(department, ''), 'Belirtilmemiş') as dept, COUNT(*) as total")
                ->groupBy('dept')->orderByDesc('total')->limit(8)->get();
            if ($rows->isNotEmpty()) {
                $personnelChart = [
                    'type' => 'bar',
                    'clickUrls' => $rows->pluck('dept')->map(fn ($d) => $d === 'Belirtilmemiş' ? route('personel.index', ['status' => 'aktif']) : route('personel.index', ['department' => $d, 'status' => 'aktif']))->all(),
                    'data' => [
                        'labels' => $rows->pluck('dept')->all(),
                        'datasets' => [['label' => 'Aktif Personel', 'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
                    ],
                ];
            }
        }

        // 4. Grafik: Stajyer durumları (tıklanınca duruma göre filtreler)
        $internChart = null;
        if ($hasInterns && $user->can('stajyer.view')) {
            $statusLabels = [
                'basvuru_alindi' => 'Başvuru Alındı', 'degerlendiriliyor' => 'Değerlendiriliyor',
                'kabul_edildi' => 'Kabul Edildi', 'reddedildi' => 'Reddedildi',
                'staj_basladi' => 'Staj Başladı', 'devam_ediyor' => 'Devam Ediyor',
                'tamamlandi' => 'Tamamlandı', 'ayrildi' => 'Ayrıldı',
            ];
            $rows = Intern::selectRaw('status, COUNT(*) as total')->groupBy('status')->orderByDesc('total')->get();
            if ($rows->isNotEmpty()) {
                $internChart = [
                    'type' => 'doughnut',
                    'clickUrls' => $rows->pluck('status')->map(fn ($s) => route('stajyer.index', ['status' => $s]))->all(),
                    'data' => [
                        'labels' => $rows->pluck('status')->map(fn ($s) => $statusLabels[$s] ?? $s)->all(),
                        'datasets' => [['label' => 'Stajyer', 'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all()]],
                    ],
                ];
            }
        }

        // Onay bekleyen belgeler (kart sayısı ile liste tutarlı)
        $pendingDocs = ($hasDocs && $user->can('dosya.approve'))
            ? Document::with('uploader')->where('approval_status', 'onay_bekliyor')->latest('id')->limit(6)->get()
            : collect();

        // Garanti süresi yaklaşan demirbaşlar (gerçek DB dinamik)
        $expiringQuery = ($hasAssets && $user->can('demirbas.view'))
            ? Asset::where('status', '!=', 'hurda')
                ->whereNotNull('warranty_end_date')
                ->whereBetween('warranty_end_date', [Carbon::today(), Carbon::today()->addDays(30)])
            : null;
        $expiringAssetsCount = $expiringQuery ? (clone $expiringQuery)->count() : 0;
        $expiringAssets = $expiringQuery ? $expiringQuery->orderBy('warranty_end_date')->limit(6)->get() : collect();

        // Geciken yazışmalar
        $overdueQuery = ($hasCorr && $user->can('correspondence.view'))
            ? OfficialCorrespondence::visibleTo($user)->overdue()
            : null;
        $overdueCount = $overdueQuery ? (clone $overdueQuery)->count() : 0;
        $overdueCorrespondences = $overdueQuery ? $overdueQuery->orderBy('due_date')->limit(6)->get() : collect();

        $recentLogs = $user->can('log.view') ? AuditLog::latest('id')->limit(8)->get() : collect();
        $notifications = $user->notifications()->latest()->limit(6)->get();

        return view('dashboard', compact(
            'stats', 'ttoChart', 'assetChart', 'personnelChart', 'internChart',
            'pendingDocs', 'expiringAssets', 'expiringAssetsCount', 'overdueCorrespondences', 'overdueCount', 'recentLogs', 'notifications'
        ));
    }
}
