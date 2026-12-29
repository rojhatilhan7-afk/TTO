@extends('layouts.app')
@section('title', 'Fikrî ve Sınai Mülkiyet Dashboard')
@section('content')
<x-page-header title="Fikrî ve Sınai Mülkiyet (FSMH)" subtitle="Buluş bildirimleri, patent, faydalı model, marka, tasarım başvuruları, lisanslama ve ticarileştirme.">
    <x-slot:actions>
        @can('fsmh.bulus.view')<a href="{{ route('fsmh.index') }}" class="btn btn-light">Tüm Kayıtlar</a>@endcan
        @can('fsmh.create')<a href="{{ route('fsmh.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Bildirim / Başvuru</a>@endcan
    </x-slot:actions>
</x-page-header>
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-lightbulb" label="Toplam FSMH Kaydı" :value="$stats['total']" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-file-earmark-medical" label="Patent Başvurusu" :value="$stats['patents']" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-patch-check" label="Tescil Edilen" :value="$stats['registered']" tone="success" /></div>
    <div class="col-6 col-lg-3"><x-stat-card icon="bi-currency-dollar" label="Lisanslı / Ticarileşen" :value="$stats['licensed']" tone="success" /></div>
</div>
<div class="row g-3">
    <div class="col-lg-5"><div class="card h-100"><div class="card-header">Başvuru Türü Dağılımı</div><div class="card-body">@if($typeChart)<div class="chart-box"><canvas data-chart='@json($typeChart)'></canvas></div>@else<x-empty icon="bi-pie-chart" title="FSMH verisi yok" />@endif</div></div></div>
    <div class="col-lg-7"><div class="card h-100"><div class="card-header">Yaklaşan Son Tarihler</div><div class="list-group list-group-flush">
        @forelse($deadlines as $ip)
            <a href="{{ route('fsmh.show', $ip) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                <div><div class="fw-medium">{{ $ip->record_no }} · {{ $ip->title }}</div><small class="text-muted">{{ $ip->registry_office ?: '—' }} · {{ $ip->application_no ?: '—' }}</small></div>
                <x-badge tone="warning">{{ $ip->deadline_date->format('d.m.Y') }}</x-badge>
            </a>
        @empty
            <div class="card-body"><x-empty icon="bi-calendar-check" title="Yaklaşan son tarih yok" /></div>
        @endforelse
    </div></div></div>
</div>
@endsection
