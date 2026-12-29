@extends('layouts.app')
@section('title', $item->request_no.' · '.$item->title)
@section('content')
<x-page-header :title="$item->request_no.' · '.$item->title" :subtitle="$item->requester_name.' · '.(\App\Models\TtoSupportRequest::categories()[$item->category] ?? $item->category)">
    <x-slot:actions>
        @can('destek.update')<a href="{{ route('destek.edit', $item) }}" class="btn btn-light"><i class="bi bi-pencil"></i>Düzenle</a>@endcan
        @can('destek.delete')<x-delete-form :action="route('destek.destroy', $item)" label="Sil" class="btn btn-outline-danger" message="Talep silinecek." />@endcan
    </x-slot:actions>
</x-page-header>
<div class="vstack gap-3">
    <div class="card"><div class="card-header d-flex justify-content-between"><span>Talep Detayları</span><x-badge tone="secondary">{{ $statuses[$item->status] ?? $item->status }}</x-badge></div>
        <div class="card-body"><dl class="row meta-list mb-0">
            <dt class="col-sm-3">Başvuran</dt><dd class="col-sm-9">{{ $item->requester_name }} ({{ $item->requester_email ?: '—' }})</dd>
            <dt class="col-sm-3">İlişkili Firma</dt><dd class="col-sm-9">{{ $item->organization?->name ?? '—' }}</dd>
            <dt class="col-sm-3">Sorumlu Personel</dt><dd class="col-sm-9">{{ $item->responsible?->full_name ?? 'Atanmamış' }}</dd>
            <dt class="col-sm-3">Açıklama</dt><dd class="col-sm-9">{{ $item->description ?: '—' }}</dd>
            @if($item->evaluation_note)<dt class="col-sm-3">Değerlendirme</dt><dd class="col-sm-9">{{ $item->evaluation_note }}</dd>@endif
            @if($item->result_note)<dt class="col-sm-3">Sonuç</dt><dd class="col-sm-9">{{ $item->result_note }}</dd>@endif
        </dl></div>
    </div>
    @include('tto._documents_card', ['documents' => $documents, 'uploadPermission' => 'destek.belge.upload', 'downloadPermission' => 'destek.belge.download', 'uploadRoute' => route('destek.belge.store', $item)])
</div>
@endsection
