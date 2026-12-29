@extends('layouts.app')
@section('title', 'Üniversite-Sanayi İş Birliği Dashboard')
@section('content')
<x-page-header title="Üniversite-Sanayi İş Birliği" subtitle="Firma kayıtları, akademisyen eşleştirme, sanayi problemleri, ortak projeler ve protokoller.">
    <x-slot:actions>
        @can('usi.firma.view')<a href="{{ route('usi.firmalar.index') }}" class="btn btn-light">Firmalar</a>@endcan
        @can('usi.create')<a href="{{ route('usi.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni İş Birliği</a>@endcan
    </x-slot:actions>
</x-page-header>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-buildings" label="Kayıtlı Firma" :value="$stats['organizations']" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-diagram-3" label="Toplam İş Birliği" :value="$stats['total']" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-play-circle" label="Aktif Proje" :value="$stats['active_projects']" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-check2-circle" label="Tamamlanan" :value="$stats['completed']" tone="success" /></div>
</div>
<div class="row g-3">
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">İş Birliği Türleri</div><div class="card-body">@if($typeChart)<div class="chart-box"><canvas data-chart='@json($typeChart)'></canvas></div>@else<x-empty icon="bi-bar-chart" title="İş birliği kaydı yok" />@endif</div></div></div>
    <div class="col-lg-7"><div class="card h-100"><div class="card-header">Son İş Birlikleri</div><div class="list-group list-group-flush">
        @forelse($recent as $c)
            <a href="{{ route('usi.show', $c) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                <div><div class="fw-medium">{{ $c->code }} · {{ $c->title }}</div><small class="text-muted">{{ $c->organization?->name }} · {{ $c->academic_name ?: '—' }}</small></div>
                <x-badge tone="secondary">{{ \App\Models\TtoCollaboration::statuses()[$c->status] ?? $c->status }}</x-badge>
            </a>
        @empty
            <div class="card-body"><x-empty icon="bi-buildings" title="İş birliği kaydı yok" /></div>
        @endforelse
    </div></div></div>
</div>
@endsection
