@extends('layouts.app')
@section('title', 'Yazışma Dashboard')
@section('breadcrumb')
    <li class="breadcrumb-item">Kurumsal Yazışma Merkezi</li>
    <li class="breadcrumb-item active">Dashboard</li>
@endsection

@section('content')
<x-page-header title="Kurumsal Yazışma Merkezi" subtitle="E-postalar, resmî yazılar, davet mektupları ve evrak kayıt süreçlerinin merkezi takibi.">
    <x-slot:actions>
        @can('correspondence.create')
            <a href="{{ route('yazisma.evrak.create') }}" class="btn btn-light"><i class="bi bi-journal-plus"></i>Yeni Evrak Kaydı</a>
            <a href="{{ route('yazisma.gonderilen.create') }}" class="btn btn-light"><i class="bi bi-file-earmark-text"></i>Resmî Yazı</a>
            <a href="{{ route('yazisma.eposta.create') }}" class="btn btn-primary"><i class="bi bi-send"></i>Yeni E-Posta</a>
        @endcan
    </x-slot:actions>
</x-page-header>

{{-- 8 Gerçek İstatistik Kartı --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-inbox" label="Toplam Gelen E-Posta" :value="number_format($stats['incoming_emails'], 0, ',', '.')" :href="route('yazisma.eposta.gelen')" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-send" label="Toplam Gönderilen E-Posta" :value="number_format($stats['outgoing_emails'], 0, ',', '.')" :href="route('yazisma.eposta.giden')" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-hourglass-split" label="Cevap Bekleyen Resmî Yazı" :value="number_format($stats['awaiting_official'], 0, ',', '.')" tone="warning" :href="route('yazisma.bekleyen')" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-check2-circle" label="Sonuçlandırılmış Resmî Yazı" :value="number_format($stats['completed_official'], 0, ',', '.')" tone="success" :href="route('yazisma.arsiv')" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-envelope-open" label="Bekleyen Davet Mektubu" :value="number_format($stats['pending_invites'], 0, ',', '.')" :href="route('yazisma.davet.index')" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-person-check" label="Onaylanan Davetler" :value="number_format($stats['accepted_invites'], 0, ',', '.')" tone="success" :href="route('yazisma.davet.index')" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-exclamation-octagon" label="Gecikmiş Yazışmalar" :value="number_format($stats['overdue_total'], 0, ',', '.')" :tone="$stats['overdue_total'] > 0 ? 'danger' : 'success'" :href="route('yazisma.geciken')" /></div>
    <div class="col-6 col-md-4 col-xl-3"><x-stat-card icon="bi-calendar-event" label="Bugün Yapılması Gerekenler" :value="number_format($stats['due_today'], 0, ',', '.')" tone="warning" :href="route('yazisma.bekleyen')" /></div>
</div>

{{-- 4 Grafik --}}
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Aylık Gelen / Giden Yazışmalar</span><small class="text-muted fw-normal">Son 6 ay</small></div>
            <div class="card-body">
                @if ($monthlyChart)<div class="chart-box"><canvas data-chart='@json($monthlyChart)'></canvas></div>
                @else<x-empty icon="bi-bar-chart" title="Henüz yazışma hareketi yok" />@endif
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Resmî Yazı Durum Dağılımı</div>
            <div class="card-body">
                @if ($statusChart)<div class="chart-box"><canvas data-chart='@json($statusChart)'></canvas></div>
                @else<x-empty icon="bi-pie-chart" title="Resmî yazı kaydı yok" />@endif
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">Kurumlara Göre Yazışma Dağılımı</div>
            <div class="card-body">
                @if ($institutionChart)<div class="chart-box"><canvas data-chart='@json($institutionChart)'></canvas></div>
                @else<x-empty icon="bi-building" title="Kurum verisi yok" />@endif
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Aylık Sonuçlandırılan İşlemler</div>
            <div class="card-body">
                @if ($completedChart)<div class="chart-box"><canvas data-chart='@json($completedChart)'></canvas></div>
                @else<x-empty icon="bi-graph-up" title="Sonuçlandırılan kayıt yok" />@endif
            </div>
        </div>
    </div>
</div>

{{-- Son Gelenler, Son Gönderilenler, Yaklaşan Son Tarihler, Gecikenler --}}
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Son Gelen E-Postalar</span><a href="{{ route('yazisma.eposta.gelen') }}" class="small fw-normal text-muted">Tümü</a></div>
            <div class="list-group list-group-flush">
                @forelse ($recentIncoming as $e)
                    <a href="{{ route('yazisma.eposta.show', $e) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="{{ $e->is_read ? '' : 'fw-semibold' }} text-truncate">{{ $e->subject }}</div>
                            <small class="text-muted">{{ $e->from_name ? "{$e->from_name} <{$e->from_address}>" : $e->from_address }}</small>
                        </div>
                        <small class="text-muted text-nowrap">{{ ($e->received_at ?? $e->created_at)->format('d.m.Y') }}</small>
                    </a>
                @empty
                    <x-empty icon="bi-inbox" title="Gelen e-posta yok" />
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Son Gönderilen Resmî Yazılar</span><a href="{{ route('yazisma.gonderilen.index') }}" class="small fw-normal text-muted">Tümü</a></div>
            <div class="list-group list-group-flush">
                @forelse ($recentOutgoing as $item)
                    <a href="{{ route('yazisma.gonderilen.show', $item) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="fw-medium text-truncate">{{ $item->tracking_no }} · {{ $item->subject }}</div>
                            <small class="text-muted">{{ $item->institution }}</small>
                        </div>
                        <x-badge tone="secondary">{{ $item->status_label }}</x-badge>
                    </a>
                @empty
                    <x-empty icon="bi-file-earmark-text" title="Gönderilen resmî yazı yok" />
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Yaklaşan Son Tarihler (14 Gün)</span><a href="{{ route('yazisma.bekleyen') }}" class="small fw-normal text-muted">Tümü</a></div>
            <div class="list-group list-group-flush">
                @forelse ($upcomingDeadlines as $item)
                    <a href="{{ route($item->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="fw-medium text-truncate">{{ $item->tracking_no }} · {{ $item->subject }}</div>
                            <small class="text-muted">{{ $item->institution }} · {{ $item->responsible?->full_name ?? 'Atanmamış' }}</small>
                        </div>
                        <x-badge tone="warning">{{ $item->due_date->format('d.m.Y') }}</x-badge>
                    </a>
                @empty
                    <x-empty icon="bi-calendar-check" title="Yaklaşan son tarih yok" />
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Geciken Cevaplar</span><a href="{{ route('yazisma.geciken') }}" class="small fw-normal text-muted">Tümü</a></div>
            <div class="list-group list-group-flush">
                @forelse ($overdueItems as $item)
                    <a href="{{ route($item->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="fw-medium text-truncate">{{ $item->tracking_no }} · {{ $item->subject }}</div>
                            <small class="text-muted">{{ $item->institution }}</small>
                        </div>
                        <x-badge tone="danger">{{ $item->overdue_days }} gün gecikti</x-badge>
                    </a>
                @empty
                    <x-empty icon="bi-check-circle" title="Gecikmiş yazışma yok" />
                @endforelse
            </div>
        </div>
    </div>
</div>

@if ($recentLogs->isNotEmpty())
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center"><span>Son Yazışma İşlemleri</span>@can('log.view')<a href="{{ route('log.index', ['module' => 'yazisma']) }}" class="small fw-normal text-muted">Tüm geçmiş</a>@endcan</div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Tarih</th><th>Kullanıcı</th><th>İşlem</th><th>Açıklama</th></tr></thead>
            <tbody>
                @foreach ($recentLogs as $log)
                    <tr>
                        <td class="text-nowrap text-muted">{{ $log->created_at->format('d.m.Y H:i') }}</td>
                        <td class="text-nowrap">{{ $log->user_name }}</td>
                        <td><x-badge tone="secondary">{{ $log->action_label }}</x-badge></td>
                        <td>{{ $log->description }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
