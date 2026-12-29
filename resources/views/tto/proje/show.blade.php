@extends('layouts.app')
@section('title', $item->project_no.' · '.$item->title)
@section('content')
<x-page-header :title="$item->project_no.' · '.$item->title" :subtitle="($item->program_name ?: 'Proje').' · '.(\App\Models\TtoProject::statuses()[$item->status] ?? $item->status)">
    <x-slot:actions>
        @can('proje.update')<a href="{{ route('proje.edit', $item) }}" class="btn btn-light"><i class="bi bi-pencil"></i>Düzenle</a>@endcan
        @can('proje.delete')<x-delete-form :action="route('proje.destroy', $item)" label="Sil" class="btn btn-outline-danger" message="Proje silinecek." />@endcan
    </x-slot:actions>
</x-page-header>
<div class="row g-3">
    <div class="col-lg-8 vstack gap-3">
        <div class="card"><div class="card-header">Proje Künyesi</div><div class="card-body"><dl class="row meta-list mb-0">
            <dt class="col-sm-4">Yürütücü / Kurum</dt><dd class="col-sm-8">{{ $item->coordinator_name ?: '—' }} · {{ $item->institution ?: '—' }}</dd>
            <dt class="col-sm-4">Tarih / Süre</dt><dd class="col-sm-8">{{ $item->start_date?->format('d.m.Y') ?? '—' }} – {{ $item->end_date?->format('d.m.Y') ?? '—' }} {{ $item->duration_months ? "({$item->duration_months} ay)" : '' }}</dd>
            <dt class="col-sm-4">Bütçe / Destek</dt><dd class="col-sm-8">{{ $item->total_budget !== null ? number_format((float)$item->total_budget, 2, ',', '.').' TL' : '—' }} / {{ $item->grant_amount !== null ? number_format((float)$item->grant_amount, 2, ',', '.').' TL' : '—' }}</dd>
            @if($item->sourceDocument)<dt class="col-sm-4">Kaynak Belge</dt><dd class="col-sm-8"><a href="{{ route('dosya.show', $item->sourceDocument) }}">{{ $item->sourceDocument->original_name }}</a></dd>@endif
            @if($item->objective)<dt class="col-sm-4">Amaç</dt><dd class="col-sm-8" style="white-space:pre-wrap">{{ $item->objective }}</dd>@endif
            @if($item->summary)<dt class="col-sm-4">Özet</dt><dd class="col-sm-8" style="white-space:pre-wrap">{{ $item->summary }}</dd>@endif
        </dl></div></div>

        <div class="card"><div class="card-header">İş Paketleri ({{ $item->workPackages->count() }})</div>
            <div class="list-group list-group-flush">
                @forelse($item->workPackages as $wp)
                    <div class="list-group-item">
                        <div class="fw-medium">{{ $wp->code ? $wp->code.' · ' : '' }}{{ $wp->title }}</div>
                        @if($wp->activities)<div class="small text-muted">{{ $wp->activities }}</div>@endif
                    </div>
                @empty
                    <div class="card-body"><x-empty icon="bi-list-task" title="İş paketi yok" /></div>
                @endforelse
            </div>
        </div>

        @include('tto._documents_card', ['documents' => $documents, 'uploadPermission' => 'proje.belge.upload', 'downloadPermission' => 'proje.belge.download', 'uploadRoute' => route('proje.belge.store', $item)])
    </div>
    <div class="col-lg-4">
        @can('proje.update')
        <div class="card"><div class="card-header">İş Paketi Ekle</div>
            <form method="POST" action="{{ route('proje.ispaketi.store', $item) }}" class="card-body vstack gap-2">
                @csrf
                <input type="text" name="code" class="form-control" placeholder="Kod (Örn: İP-1)">
                <input type="text" name="title" class="form-control" placeholder="İş Paketi Başlığı *" required>
                <textarea name="activities" class="form-control" rows="2" placeholder="Faaliyetler"></textarea>
                <textarea name="deliverables" class="form-control" rows="2" placeholder="Çıktılar"></textarea>
                <button class="btn btn-primary btn-sm" type="submit">Ekle</button>
            </form>
        </div>
        @endcan
    </div>
</div>
@endsection
