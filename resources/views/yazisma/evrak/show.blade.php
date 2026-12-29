@extends('layouts.app')
@section('title', $item->register_no.' · '.$item->subject)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item"><a href="{{ route($item->direction === 'incoming' ? 'yazisma.evrak.gelen' : 'yazisma.evrak.giden') }}">{{ $item->direction === 'incoming' ? 'Gelen Evrak' : 'Giden Evrak' }}</a></li>
    <li class="breadcrumb-item active">{{ $item->register_no }}</li>
@endsection

@section('content')
<x-page-header :title="$item->register_no.' · '.$item->subject" :subtitle="($item->direction === 'incoming' ? 'Gelen Evrak' : 'Giden Evrak').' · '.$item->institution">
    <x-slot:actions>
        @can('correspondence.delete')<x-delete-form :action="route('yazisma.evrak.destroy', $item)" label="Sil" class="btn btn-outline-danger" message="Evrak kaydı silinecek." />@endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-3">
    <div class="col-lg-8 vstack gap-3">
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span>Evrak Künyesi</span><x-badge tone="secondary">{{ $statuses[$item->status] ?? $item->status }}</x-badge></div>
            <div class="card-body">
                <dl class="row meta-list mb-0">
                    <dt class="col-sm-4">Evrak Numarası</dt><dd class="col-sm-8 fw-bold">{{ $item->register_no }}</dd>
                    <dt class="col-sm-4">Evrak Tarihi</dt><dd class="col-sm-8">{{ $item->document_date->format('d.m.Y') }}</dd>
                    <dt class="col-sm-4">Kurum / Kişi</dt><dd class="col-sm-8">{{ $item->institution }} {{ $item->sender_or_recipient ? '· '.$item->sender_or_recipient : '' }}</dd>
                    <dt class="col-sm-4">Evrak Türü / Birim</dt><dd class="col-sm-8">{{ $item->document_type ?: '—' }} / {{ $item->unit ?: '—' }}</dd>
                    <dt class="col-sm-4">İlgili Personel</dt><dd class="col-sm-8">{{ $item->relatedPersonnel?->full_name ?? '—' }}</dd>
                    @if($item->correspondence)
                        <dt class="col-sm-4">İlişkili Yazışma</dt>
                        <dd class="col-sm-8"><a href="{{ route($item->correspondence->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item->correspondence) }}">{{ $item->correspondence->tracking_no }} · {{ $item->correspondence->subject }}</a></dd>
                    @endif
                    @if($item->result_note)<dt class="col-sm-4">Sonuç</dt><dd class="col-sm-8">{{ $item->result_note }}</dd>@endif
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Ekli Belgeler ({{ $item->documents->count() }})</div>
            <div class="list-group list-group-flush">
                @forelse ($item->documents as $doc)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div><a href="{{ route('dosya.show', $doc) }}" class="fw-medium">{{ $doc->original_name }}</a></div>
                        @can('dosya.download')<a href="{{ route('dosya.indir', $doc) }}" class="btn btn-sm btn-light"><i class="bi bi-download"></i></a>@endcan
                    </div>
                @empty
                    <div class="card-body"><x-empty icon="bi-folder2" title="Ekli belge yok" /></div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @can('correspondence.update')
        <div class="card">
            <div class="card-header">Durum Güncelle</div>
            <form method="POST" action="{{ route('yazisma.evrak.durum', $item) }}" class="card-body vstack gap-2">
                @csrf
                <select name="status" class="form-select">@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected($item->status === $k)>{{ $v }}</option>@endforeach</select>
                <textarea name="result_note" class="form-control" rows="3" placeholder="Sonuç notu">{{ $item->result_note }}</textarea>
                <button class="btn btn-primary btn-sm" type="submit">Kaydet</button>
            </form>
        </div>
        @endcan
    </div>
</div>
@endsection
