@extends('layouts.app')
@section('title', 'Destek Hizmetleri Dashboard')
@section('content')
<x-page-header title="Destek Hizmetleri" subtitle="Proje hazırlama, fon ve hibe bilgilendirmesi, akademik danışmanlık ve teknik destek.">
    <x-slot:actions>
        @can('destek.talep.view')<a href="{{ route('destek.index') }}" class="btn btn-light">Tüm Talepler</a>@endcan
        @can('destek.create')<a href="{{ route('destek.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Talep</a>@endcan
    </x-slot:actions>
</x-page-header>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-headset" label="Toplam Talep" :value="$stats['total']" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-hourglass-split" label="Açık Talepler" :value="$stats['open']" tone="warning" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-check2-circle" label="Tamamlanan" :value="$stats['completed']" tone="success" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-exclamation-triangle" label="Yüksek / Acil" :value="$stats['urgent']" tone="danger" /></div>
</div>
<div class="row g-3">
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">Kategori Dağılımı</div><div class="card-body">@if($catChart)<div class="chart-box"><canvas data-chart='@json($catChart)'></canvas></div>@else<x-empty icon="bi-bar-chart" title="Talep verisi yok" />@endif</div></div></div>
    <div class="col-lg-7"><div class="card h-100"><div class="card-header">Son Destek Talepleri</div><div class="list-group list-group-flush">
        @forelse($recent as $r)
            <a href="{{ route('destek.show', $r) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                <div><div class="fw-medium">{{ $r->request_no }} · {{ $r->title }}</div><small class="text-muted">{{ $r->requester_name }} · {{ $r->responsible?->full_name ?? 'Atanmamış' }}</small></div>
                <x-badge tone="secondary">{{ \App\Models\TtoSupportRequest::statuses()[$r->status] ?? $r->status }}</x-badge>
            </a>
        @empty
            <div class="card-body"><x-empty icon="bi-headset" title="Destek talebi yok" /></div>
        @endforelse
    </div></div></div>
</div>
@endsection
