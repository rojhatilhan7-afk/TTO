@extends('layouts.app')
@section('title', 'Eğitim ve Farkındalık Dashboard')
@section('content')
<x-page-header title="Eğitim ve Farkındalık" subtitle="Eğitim programları, seminerler, konferanslar, workshoplar, katılımcılar ve sertifikalar.">
    <x-slot:actions>
        @can('aktarim.upload')<a href="{{ route('aktarim.index', ['modul' => 'egitim']) }}" class="btn btn-light"><i class="bi bi-file-earmark-spreadsheet"></i>Excel / Dosyadan Eğitim Aktar</a>@endcan
        @can('egitim.liste.view')<a href="{{ route('egitim.index') }}" class="btn btn-light">Tüm Eğitimler</a>@endcan
        @can('egitim.create')<a href="{{ route('egitim.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Eğitim</a>@endcan
    </x-slot:actions>
</x-page-header>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-2"><x-stat-card icon="bi-mortarboard" label="Toplam Eğitim" :value="$stats['total']" /></div>
    <div class="col-6 col-xl-2"><x-stat-card icon="bi-play-circle" label="Aktif / Kayıt Açık" :value="$stats['active']" /></div>
    <div class="col-6 col-xl-2"><x-stat-card icon="bi-check2-circle" label="Tamamlanan" :value="$stats['completed']" tone="success" /></div>
    <div class="col-6 col-xl-2"><x-stat-card icon="bi-people" label="Katılımcı" :value="$stats['participants']" /></div>
    <div class="col-6 col-xl-2"><x-stat-card icon="bi-award" label="Sertifika" :value="$stats['certificates']" tone="success" /></div>
    <div class="col-6 col-xl-2"><x-stat-card icon="bi-file-earmark-check" label="Onay Bekleyen Belge" :value="$stats['pending_docs']" tone="warning" /></div>
</div>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-header">Eğitim Türlerine Göre Dağılım</div><div class="card-body">
            @if($typeChart)<div class="chart-box"><canvas data-chart='@json($typeChart)'></canvas></div>@else<x-empty icon="bi-pie-chart" title="Henüz eğitim kaydı yok" />@endif
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-header">Yaklaşan Eğitimler</div>
            <div class="list-group list-group-flush">
                @forelse($upcoming as $t)
                    <a href="{{ route('egitim.show', $t) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <div><div class="fw-medium">{{ $t->code }} · {{ $t->title }}</div><small class="text-muted">{{ $t->location ?: '—' }} · {{ $t->participants_count }} katılımcı</small></div>
                        <x-badge tone="secondary">{{ $t->start_date->format('d.m.Y') }}</x-badge>
                    </a>
                @empty
                    <div class="card-body"><x-empty icon="bi-calendar" title="Yaklaşan eğitim bulunmuyor" /></div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
