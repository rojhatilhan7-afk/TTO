@extends('layouts.app')
@section('title', $item->record_no.' · '.$item->title)
@section('content')
<x-page-header :title="$item->record_no.' · '.$item->title" :subtitle="(\App\Models\TtoIpRecord::ipTypes()[$item->ip_type] ?? $item->ip_type).' · '.(\App\Models\TtoIpRecord::statuses()[$item->status] ?? $item->status)">
    <x-slot:actions>
        @can('fsmh.update')<a href="{{ route('fsmh.edit', $item) }}" class="btn btn-light"><i class="bi bi-pencil"></i>Düzenle</a>@endcan
        @can('fsmh.delete')<x-delete-form :action="route('fsmh.destroy', $item)" label="Sil" class="btn btn-outline-danger" message="FSMH kaydı silinecek." />@endcan
    </x-slot:actions>
</x-page-header>
<div class="vstack gap-3">
    <div class="card"><div class="card-header">Başvuru ve Tescil Künyesi</div><div class="card-body"><dl class="row meta-list mb-0">
        <dt class="col-sm-3">Buluşçular</dt><dd class="col-sm-9">{{ $item->inventors }}</dd>
        <dt class="col-sm-3">Başvuru No / Kurum</dt><dd class="col-sm-9">{{ $item->application_no ?: '—' }} · {{ $item->registry_office ?: '—' }}</dd>
        <dt class="col-sm-3">Vekil</dt><dd class="col-sm-9">{{ $item->attorney_name ?: '—' }}</dd>
        <dt class="col-sm-3">İlişkili Girişim / Firma</dt><dd class="col-sm-9">@if($item->venture)<a href="{{ route('girisimcilik.show', $item->venture) }}">{{ $item->venture->name }}</a>@else — @endif / {{ $item->organization?->name ?? '—' }}</dd>
        <dt class="col-sm-3">Lisanslama / Ticarileştirme</dt><dd class="col-sm-9">{{ $item->licensing_status ?: '—' }} @if($item->commercialization_note)<div class="small text-muted">{{ $item->commercialization_note }}</div>@endif</dd>
    </dl></div></div>
    @include('tto._documents_card', ['documents' => $documents, 'uploadPermission' => 'fsmh.belge.upload', 'downloadPermission' => 'fsmh.belge.download', 'uploadRoute' => route('fsmh.belge.store', $item)])
</div>
@endsection
