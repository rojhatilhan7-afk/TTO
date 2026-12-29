@extends('layouts.app')
@section('title', $item->code.' · '.$item->title)
@section('content')
<x-page-header :title="$item->code.' · '.$item->title" :subtitle="($item->organization?->name ?? '—').' · '.(\App\Models\TtoCollaboration::statuses()[$item->status] ?? $item->status)">
    <x-slot:actions>
        @can('usi.update')<a href="{{ route('usi.edit', $item) }}" class="btn btn-light"><i class="bi bi-pencil"></i>Düzenle</a>@endcan
        @can('usi.delete')<x-delete-form :action="route('usi.destroy', $item)" label="Sil" class="btn btn-outline-danger" message="İş birliği silinecek." />@endcan
    </x-slot:actions>
</x-page-header>
<div class="row g-3">
    <div class="col-lg-8 vstack gap-3">
        <div class="card"><div class="card-header">İş Birliği Bilgileri</div><div class="card-body"><dl class="row meta-list mb-0">
            <dt class="col-sm-4">Firma</dt><dd class="col-sm-8">{{ $item->organization?->name }}</dd>
            <dt class="col-sm-4">Akademisyen</dt><dd class="col-sm-8">{{ $item->academic_name ?: '—' }} {{ $item->academic_department ? '('.$item->academic_department.')' : '' }}</dd>
            <dt class="col-sm-4">İlişkili Destek Talebi</dt><dd class="col-sm-8">@if($item->supportRequest)<a href="{{ route('destek.show', $item->supportRequest) }}">{{ $item->supportRequest->request_no }} · {{ $item->supportRequest->title }}</a>@else — @endif</dd>
            <dt class="col-sm-4">Açıklama</dt><dd class="col-sm-8">{{ $item->description ?: '—' }}</dd>
        </dl></div></div>

        <div class="card"><div class="card-header">Görüşme ve Toplantılar ({{ $item->meetings->count() }})</div>
            <div class="list-group list-group-flush">
                @forelse($item->meetings as $m)
                    <div class="list-group-item">
                        <div class="fw-medium">{{ $m->meeting_date->format('d.m.Y H:i') }} · {{ $m->location ?: 'Online / Ofis' }}</div>
                        <div class="small mt-1">{{ $m->summary }}</div>
                        @if($m->decisions)<small class="text-muted">Kararlar: {{ $m->decisions }}</small>@endif
                    </div>
                @empty
                    <div class="card-body"><x-empty icon="bi-calendar-event" title="Toplantı kaydı yok" /></div>
                @endforelse
            </div>
        </div>

        @include('tto._documents_card', ['documents' => $documents, 'uploadPermission' => 'usi.belge.upload', 'downloadPermission' => 'usi.belge.download', 'uploadRoute' => route('usi.belge.store', $item)])
    </div>
    <div class="col-lg-4">
        @can('usi.toplanti.create')
        <div class="card"><div class="card-header">Görüşme / Toplantı Ekle</div>
            <form method="POST" action="{{ route('usi.toplanti.store', $item) }}" class="card-body vstack gap-2">
                @csrf
                <input type="datetime-local" name="meeting_date" value="{{ now()->format('Y-m-d\TH:i') }}" class="form-control" required>
                <input type="text" name="location" class="form-control" placeholder="Yer / Platform">
                <input type="text" name="participants" class="form-control" placeholder="Katılımcılar">
                <textarea name="summary" class="form-control" rows="2" placeholder="Görüşme özeti *" required></textarea>
                <textarea name="decisions" class="form-control" rows="2" placeholder="Alınan kararlar"></textarea>
                <button class="btn btn-primary btn-sm" type="submit">Kaydet</button>
            </form>
        </div>
        @endcan
    </div>
</div>
@endsection
