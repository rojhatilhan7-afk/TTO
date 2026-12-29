@extends('layouts.app')
@section('title', $item->exists ? 'FSMH Kaydını Düzenle' : 'Yeni Buluş / FSMH Başvurusu')
@section('content')
<x-page-header :title="$item->exists ? $item->record_no.' — Düzenle' : 'Yeni Buluş Bildirimi / FSMH Başvurusu'" />
<div class="card" style="max-width: 940px">
    <form method="POST" action="{{ $item->exists ? route('fsmh.update', $item) : route('fsmh.store') }}" class="card-body">
        @csrf @if($item->exists) @method('PUT') @endif
        <div class="row g-3">
            <x-field name="record_no" label="Kayıt No" :value="$item->record_no" placeholder="Otomatik üretilir" />
            <x-field name="ip_type" type="select" label="Fikrî Mülkiyet Türü" :options="$ipTypes" :value="$item->ip_type" required />
            <x-field name="title" label="Buluş / Başvuru Başlığı" :value="$item->title" col="col-12" required />
            <x-field name="inventors" type="textarea" label="Buluşçular / Akademisyenler" :value="$item->inventors" col="col-12" rows="2" required />
            <x-field name="status" type="select" label="Durum" :options="$statuses" :value="$item->status" required />
            <x-field name="application_no" label="Resmî Başvuru No" :value="$item->application_no" />
            <x-field name="application_date" type="date" label="Başvuru Tarihi" :value="$item->application_date?->format('Y-m-d')" />
            <x-field name="deadline_date" type="date" label="Son İşlem / Rüçhan Tarihi" :value="$item->deadline_date?->format('Y-m-d')" />
            <x-field name="attorney_name" label="Patent Vekili" :value="$item->attorney_name" />
            <x-field name="registry_office" label="Kurum (TÜRKPATENT / EPO / WIPO)" :value="$item->registry_office" />
            <x-field name="venture_id" type="select" label="İlişkili Girişim Projesi" :options="$ventures->pluck('name', 'id')" :value="$item->venture_id" />
            <x-field name="organization_id" type="select" label="İlişkili Firma" :options="$organizations->pluck('name', 'id')" :value="$item->organization_id" />
            <x-field name="responsible_personnel_id" type="select" label="Sorumlu TTO Personeli" :options="$personnel->pluck('full_name', 'id')" :value="$item->responsible_personnel_id" />
            <x-field name="licensing_status" label="Lisanslama Durumu" :value="$item->licensing_status" />
            <x-field name="evaluation_note" type="textarea" label="Değerlendirme Notu" :value="$item->evaluation_note" col="col-12" rows="2" />
            <x-field name="commercialization_note" type="textarea" label="Ticarileştirme Notu" :value="$item->commercialization_note" col="col-12" rows="2" />
        </div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Kaydet</button><a href="{{ route('fsmh.index') }}" class="btn btn-light">Vazgeç</a></div>
    </form>
</div>
@endsection
