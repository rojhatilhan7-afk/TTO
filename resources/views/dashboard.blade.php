@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<x-page-header title="Dashboard" subtitle="Teknoloji Transfer Ofisi operasyonel özeti ve anlık durum.">
    <x-slot:actions>
        @if (\Illuminate\Support\Facades\Route::has('rapor.index') && auth()->user()->can('rapor.view'))
            <a href="{{ route('rapor.index') }}" class="btn btn-light"><i class="bi bi-bar-chart-line"></i>Raporlar</a>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('yazisma.dashboard') && auth()->user()->can('correspondence.view'))
            <a href="{{ route('yazisma.dashboard') }}" class="btn btn-primary"><i class="bi bi-envelope-paper"></i>Yazışma Merkezi</a>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- 8 Gerçek TTO KPI Kartı --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-mortarboard" label="Eğitim ve Farkındalık" :value="number_format($stats['trainings'], 0, ',', '.')" :href="auth()->user()->can('egitim.dashboard.view') ? route('egitim.dashboard') : null" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-headset" label="Açık Destek Talepleri" :value="number_format($stats['support_open'], 0, ',', '.')" :href="auth()->user()->can('destek.dashboard.view') ? route('destek.dashboard') : null" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-rocket-takeoff" label="Girişimcilik Projeleri" :value="number_format($stats['ventures'], 0, ',', '.')" :href="auth()->user()->can('girisimcilik.dashboard.view') ? route('girisimcilik.dashboard') : null" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-buildings" label="ÜSİ İş Birlikleri" :value="number_format($stats['collaborations'], 0, ',', '.')" :href="auth()->user()->can('usi.dashboard.view') ? route('usi.dashboard') : null" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-lightbulb" label="Fikrî ve Sınai Mülkiyet" :value="number_format($stats['ip_records'], 0, ',', '.')" :href="auth()->user()->can('fsmh.dashboard.view') ? route('fsmh.dashboard') : null" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-laptop" label="Toplam Demirbaş" :value="number_format($stats['asset_total'], 0, ',', '.')" :href="auth()->user()->can('demirbas.view') ? route('demirbas.index') : null" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-people" label="Aktif Personel" :value="number_format($stats['personnel_active'], 0, ',', '.')" tone="success" :href="auth()->user()->can('personel.view') ? route('personel.index') : null" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-file-earmark-check" label="Onay Bekleyen Belgeler" :value="number_format($stats['pending_approvals'], 0, ',', '.')" :tone="$stats['pending_approvals'] > 0 ? 'warning' : 'success'" :href="auth()->user()->can('dosya.approve') ? route('dosya.onay.index') : null" /></div>
</div>

{{-- Hızlı İşlemler --}}
<div class="card mb-4">
    <div class="card-body py-3 d-flex flex-wrap align-items-center gap-2">
        <span class="section-title mb-0 me-2">Hızlı İşlemler:</span>
        @can('egitim.create')<a href="{{ route('egitim.create') }}" class="btn btn-sm btn-light"><i class="bi bi-mortarboard"></i>Yeni Eğitim</a>@endcan
        @can('destek.create')<a href="{{ route('destek.create') }}" class="btn btn-sm btn-light"><i class="bi bi-headset"></i>Destek Talebi</a>@endcan
        @can('girisimcilik.create')<a href="{{ route('girisimcilik.create') }}" class="btn btn-sm btn-light"><i class="bi bi-rocket-takeoff"></i>Yeni Girişim</a>@endcan
        @can('usi.create')<a href="{{ route('usi.create') }}" class="btn btn-sm btn-light"><i class="bi bi-buildings"></i>Yeni ÜSİ</a>@endcan
        @can('fsmh.create')<a href="{{ route('fsmh.create') }}" class="btn btn-sm btn-light"><i class="bi bi-lightbulb"></i>Yeni FSMH</a>@endcan
        @can('demirbas.create')<a href="{{ route('demirbas.create') }}" class="btn btn-sm btn-light"><i class="bi bi-laptop"></i>Demirbaş Ekle</a>@endcan
        @can('correspondence.create')<a href="{{ route('yazisma.eposta.create') }}" class="btn btn-sm btn-light"><i class="bi bi-send"></i>Yeni E-Posta</a>@endcan
    </div>
</div>

{{-- Grafikler (Etkileşimli: dilime/çubuğa tıklayınca ilgili filtreli listeye gider) --}}
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>TTO Ana Modülleri Faaliyet Özeti</span>
                @can('rapor.view')<a href="{{ route('rapor.index') }}" class="btn btn-sm btn-light">Detayları Gör</a>@endcan
            </div>
            <div class="card-body">
                @if ($ttoChart)<div class="chart-box"><canvas data-chart='@json($ttoChart)'></canvas></div>
                @else<x-empty icon="bi-bar-chart" title="Henüz kayıt bulunmuyor" text="Eğitim, Destek, Girişimcilik, ÜSİ veya FSMH kayıtları eklendikçe grafik oluşur." />
                    @can('egitim.create')<div class="text-center mt-2"><a href="{{ route('egitim.create') }}" class="btn btn-sm btn-light">Yeni Eğitim Ekle</a></div>@endcan
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Demirbaş Kategorileri</span>
                @can('demirbas.view')<a href="{{ route('demirbas.index') }}" class="btn btn-sm btn-light">Detayları Gör</a>@endcan
            </div>
            <div class="card-body">
                @if ($assetChart)<div class="chart-box"><canvas data-chart='@json($assetChart)'></canvas></div>
                @else<x-empty icon="bi-pie-chart" title="Henüz kayıt bulunmuyor" />
                    @can('demirbas.create')<div class="text-center mt-2"><a href="{{ route('demirbas.create') }}" class="btn btn-sm btn-light">Demirbaş Ekle</a></div>@endcan
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Personel Dağılımı (Departman)</span>
                @can('personel.view')<a href="{{ route('personel.index', ['status' => 'aktif']) }}" class="btn btn-sm btn-light">Detayları Gör</a>@endcan
            </div>
            <div class="card-body">
                @if ($personnelChart)<div class="chart-box"><canvas data-chart='@json($personnelChart)'></canvas></div>
                @else<x-empty icon="bi-people" title="Henüz kayıt bulunmuyor" />
                    @can('personel.create')<div class="text-center mt-2"><a href="{{ route('personel.create') }}" class="btn btn-sm btn-light">Personel Ekle</a></div>@endcan
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Stajyer Durumları</span>
                @can('stajyer.view')<a href="{{ route('stajyer.index') }}" class="btn btn-sm btn-light">Detayları Gör</a>@endcan
            </div>
            <div class="card-body">
                @if ($internChart)<div class="chart-box"><canvas data-chart='@json($internChart)'></canvas></div>
                @else<x-empty icon="bi-person-workspace" title="Henüz kayıt bulunmuyor" />
                    @can('stajyer.create')<div class="text-center mt-2"><a href="{{ route('stajyer.create') }}" class="btn btn-sm btn-light">Stajyer Ekle</a></div>@endcan
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Uyarı Listeleri (Sayılar ve Detayları Gör butonları birebir veritabanıyla tutarlı) --}}
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Onay Bekleyen Belgeler <x-badge :tone="$stats['pending_approvals'] > 0 ? 'warning' : 'secondary'">{{ $stats['pending_approvals'] }}</x-badge></span>
                @can('dosya.approve')<a href="{{ route('dosya.onay.index') }}" class="btn btn-sm btn-light">Detayları Gör</a>@endcan
            </div>
            <div class="list-group list-group-flush">
                @forelse ($pendingDocs as $doc)
                    <a href="{{ route('dosya.onay.index') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <div class="min-w-0"><div class="fw-medium text-truncate">{{ $doc->name }}</div><small class="text-muted">{{ $doc->uploader?->name }} · {{ $doc->created_at->format('d.m.Y') }}</small></div>
                        <x-badge tone="warning">{{ strtoupper($doc->module_key ?: 'GENEL') }}</x-badge>
                    </a>
                @empty
                    <div class="card-body"><x-empty icon="bi-check-circle" title="Henüz kayıt bulunmuyor" text="Onay bekleyen belge bulunmuyor." /></div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Garanti Süresi Yaklaşan Demirbaşlar <x-badge :tone="$expiringAssetsCount > 0 ? 'warning' : 'secondary'">{{ $expiringAssetsCount }}</x-badge></span>
                @can('demirbas.view')<a href="{{ route('demirbas.index', ['warranty_expiring' => 1]) }}" class="btn btn-sm btn-light">Detayları Gör</a>@endcan
            </div>
            <div class="list-group list-group-flush">
                @forelse ($expiringAssets as $asset)
                    <a href="{{ route('demirbas.show', $asset) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <div class="min-w-0"><div class="fw-medium text-truncate">{{ $asset->name }}</div><small class="text-muted">{{ $asset->asset_no }} · {{ $asset->serial_number ?: 'Seri no yok' }}</small></div>
                        <x-badge tone="warning">{{ $asset->warranty_end_date->format('d.m.Y') }}</x-badge>
                    </a>
                @empty
                    <div class="card-body"><x-empty icon="bi-shield-check" title="Henüz kayıt bulunmuyor" text="30 gün içinde garantisi dolacak demirbaş yok." /></div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Geciken Yazışmalar <x-badge :tone="$overdueCount > 0 ? 'danger' : 'secondary'">{{ $overdueCount }}</x-badge></span>
                @can('correspondence.view')<a href="{{ route('yazisma.geciken') }}" class="btn btn-sm btn-light">Detayları Gör</a>@endcan
            </div>
            <div class="list-group list-group-flush">
                @forelse ($overdueCorrespondences as $item)
                    <a href="{{ route($item->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <div class="min-w-0"><div class="fw-medium text-truncate">{{ $item->tracking_no }} · {{ $item->subject }}</div><small class="text-muted">{{ $item->institution }}</small></div>
                        <x-badge tone="danger">+{{ $item->overdue_days }}g</x-badge>
                    </a>
                @empty
                    <div class="card-body"><x-empty icon="bi-check-circle" title="Henüz kayıt bulunmuyor" text="Geciken yazışma bulunmuyor." /></div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Son İşlemler ve Bildirimler --}}
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Son İşlemler</span>@can('log.view')<a href="{{ route('log.index') }}" class="small fw-normal text-muted">Tümü</a>@endcan</div>
            @if ($recentLogs->isNotEmpty())
                <div class="table-responsive"><table class="table table-modern table-hover">
                    <thead><tr><th>Tarih</th><th>Kullanıcı</th><th>Modül</th><th>Açıklama</th></tr></thead>
                    <tbody>
                    @foreach ($recentLogs as $log)
                        <tr><td class="text-nowrap text-muted small">{{ $log->created_at->format('d.m.Y H:i') }}</td><td class="text-nowrap">{{ $log->user_name ?? 'Sistem' }}</td><td><x-badge tone="secondary">{{ ucfirst($log->module) }}</x-badge></td><td class="small">{{ $log->description }}</td></tr>
                    @endforeach
                    </tbody>
                </table></div>
            @else
                <div class="card-body"><x-empty icon="bi-clock-history" title="İşlem kaydı yok" /></div>
            @endif
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Bildirimler</span><a href="{{ route('bildirim.index') }}" class="small fw-normal text-muted">Tümü</a></div>
            <div class="list-group list-group-flush">
                @forelse ($notifications as $n)
                    <a href="{{ route('bildirim.ac', $n->id) }}" class="list-group-item list-group-item-action d-flex gap-2 align-items-start">
                        <span class="stat-icon tone-{{ $n->data['tone'] ?? 'primary' }}" style="width:30px;height:30px;font-size:.88rem;border-radius:6px"><i class="bi {{ $n->data['icon'] ?? 'bi-bell' }}"></i></span>
                        <div class="min-w-0 flex-grow-1"><div class="small {{ $n->read_at ? '' : 'fw-semibold' }}">{{ $n->data['title'] ?? 'Bildirim' }}</div><small class="text-muted">{{ $n->created_at->diffForHumans() }}</small></div>
                    </a>
                @empty
                    <div class="card-body"><x-empty icon="bi-bell-slash" title="Yeni bildirim yok" /></div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
