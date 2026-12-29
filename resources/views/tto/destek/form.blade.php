@extends('layouts.app')
@section('title', $item->exists ? 'Talebi Düzenle' : 'Yeni Destek Talebi')
@section('content')
<x-page-header :title="$item->exists ? $item->request_no.' — Düzenle' : 'Yeni Destek Talebi'" />
<div class="card" style="max-width: 920px">
    <form method="POST" action="{{ $item->exists ? route('destek.update', $item) : route('destek.store') }}" class="card-body">
        @csrf @if($item->exists) @method('PUT') @endif
        <div class="row g-3">
            <x-field name="request_no" label="Talep No" :value="$item->request_no" placeholder="Otomatik üretilir" />
            <x-field name="category" type="select" label="Destek Kategorisi" :options="$categories" :value="$item->category" required />
            <x-field name="title" label="Talep Başlığı" :value="$item->title" col="col-12" required />
            <x-field name="requester_type" type="select" label="Başvuran Türü" :options="['akademisyen'=>'Akademisyen','firma'=>'Firma','girisimci'=>'Girişimci']" :value="$item->requester_type" required />
            <x-field name="requester_name" label="Başvuran Adı" :value="$item->requester_name" required />
            <x-field name="requester_email" type="email" label="E-posta" :value="$item->requester_email" />
            <x-field name="organization_id" type="select" label="İlişkili Firma" :options="$organizations->pluck('name', 'id')" :value="$item->organization_id" />
            <x-field name="priority" type="select" label="Öncelik" :options="$priorities" :value="$item->priority" col="col-md-4" required />
            <x-field name="status" type="select" label="Durum" :options="$statuses" :value="$item->status" col="col-md-4" required />
            <x-field name="due_date" type="date" label="Hedef Tarih" :value="$item->due_date?->format('Y-m-d')" col="col-md-4" />
            <x-field name="responsible_personnel_id" type="select" label="Sorumlu Personel" :options="$personnel->pluck('full_name', 'id')" :value="$item->responsible_personnel_id" col="col-12" />
            <x-field name="description" type="textarea" label="Talep Açıklaması" :value="$item->description" col="col-12" rows="3" />
            <x-field name="evaluation_note" type="textarea" label="Değerlendirme Notu" :value="$item->evaluation_note" col="col-12" rows="2" />
            <x-field name="result_note" type="textarea" label="Sonuç" :value="$item->result_note" col="col-12" rows="2" />
        </div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Kaydet</button><a href="{{ route('destek.index') }}" class="btn btn-light">Vazgeç</a></div>
    </form>
</div>
@endsection
