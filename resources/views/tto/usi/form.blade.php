@extends('layouts.app')
@section('title', $item->exists ? 'İş Birliğini Düzenle' : 'Yeni İş Birliği')
@section('content')
<x-page-header :title="$item->exists ? $item->code.' — Düzenle' : 'Yeni Üniversite-Sanayi İş Birliği'" />
<div class="card" style="max-width: 940px">
    <form method="POST" action="{{ $item->exists ? route('usi.update', $item) : route('usi.store') }}" class="card-body">
        @csrf @if($item->exists) @method('PUT') @endif
        <div class="row g-3">
            <x-field name="code" label="Kod" :value="$item->code" placeholder="Otomatik üretilir" />
            <x-field name="type" type="select" label="Tür" :options="$types" :value="$item->type" required />
            <x-field name="title" label="Başlık / Proje Adı" :value="$item->title" col="col-12" required />
            <x-field name="organization_id" type="select" label="Firma" :options="$organizations->pluck('name', 'id')" :value="$item->organization_id" required />
            <x-field name="status" type="select" label="Durum" :options="$statuses" :value="$item->status" required />
            <x-field name="academic_name" label="Akademisyen Adı" :value="$item->academic_name" />
            <x-field name="academic_department" label="Fakülte / Bölüm" :value="$item->academic_department" />
            <x-field name="responsible_personnel_id" type="select" label="Sorumlu TTO Personeli" :options="$personnel->pluck('full_name', 'id')" :value="$item->responsible_personnel_id" />
            <x-field name="support_request_id" type="select" label="İlişkili Destek Talebi" :options="$supportRequests->mapWithKeys(fn($s) => [$s->id => $s->request_no.' · '.$s->title])" :value="$item->support_request_id" />
            <x-field name="start_date" type="date" label="Başlangıç" :value="$item->start_date?->format('Y-m-d')" col="col-md-4" />
            <x-field name="end_date" type="date" label="Bitiş" :value="$item->end_date?->format('Y-m-d')" col="col-md-4" />
            <x-field name="budget" type="number" step="0.01" label="Bütçe (TL)" :value="$item->budget" col="col-md-4" />
            <x-field name="description" type="textarea" label="Açıklama / Sanayi Problemi" :value="$item->description" col="col-12" rows="3" />
            <x-field name="result_note" type="textarea" label="Sonuç" :value="$item->result_note" col="col-12" rows="2" />
        </div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Kaydet</button><a href="{{ route('usi.index') }}" class="btn btn-light">Vazgeç</a></div>
    </form>
</div>
@endsection
