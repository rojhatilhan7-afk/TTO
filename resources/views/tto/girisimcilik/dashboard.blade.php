@extends('layouts.app')
@section('title', 'Girişimcilik Dashboard')
@section('content')
<x-page-header title="Girişimcilik" subtitle="Girişimciler, iş fikirleri, kuluçka / ön kuluçka süreçleri, mentorluk ve yatırım takibi.">
    <x-slot:actions>
        @can('girisimcilik.girisim.view')<a href="{{ route('girisimcilik.index') }}" class="btn btn-light">Tüm Girişimler</a>@endcan
        @can('girisimcilik.create')<a href="{{ route('girisimcilik.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Girişim</a>@endcan
    </x-slot:actions>
</x-page-header>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-rocket-takeoff" label="Toplam Girişim" :value="$stats['total']" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-layers" label="Ön Kuluçka / Kuluçka" :value="$stats['incubation']" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-currency-exchange" label="Yatırım Süreci" :value="$stats['investment']" tone="success" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-chat-dots" label="Mentorluk Oturumu" :value="$stats['mentorings']" /></div>
</div>
<div class="row g-3">
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">Aşama Dağılımı</div><div class="card-body">@if($stageChart)<div class="chart-box"><canvas data-chart='@json($stageChart)'></canvas></div>@else<x-empty icon="bi-pie-chart" title="Girişim verisi yok" />@endif</div></div></div>
    <div class="col-lg-7"><div class="card h-100"><div class="card-header">Son Girişimler</div><div class="list-group list-group-flush">
        @forelse($recent as $v)
            <a href="{{ route('girisimcilik.show', $v) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                <div><div class="fw-medium">{{ $v->code }} · {{ $v->name }}</div><small class="text-muted">{{ $v->founder_name }} · {{ $v->sector ?: '—' }}</small></div>
                <x-badge tone="secondary">{{ \App\Models\TtoVenture::stages()[$v->stage] ?? $v->stage }}</x-badge>
            </a>
        @empty
            <div class="card-body"><x-empty icon="bi-rocket-takeoff" title="Girişim kaydı yok" /></div>
        @endforelse
    </div></div></div>
</div>
@endsection
