@extends('layouts.app')
@section('title', $item->exists ? 'Eğitimi Düzenle' : 'Yeni Eğitim Oluştur')
@section('content')
<x-page-header :title="$item->exists ? $item->code.' — Düzenle' : 'Yeni Eğitim / Etkinlik Oluştur'" />
<div class="card" style="max-width: 920px">
    <form method="POST" action="{{ $item->exists ? route('egitim.update', $item) : route('egitim.store') }}" class="card-body">
        @csrf @if($item->exists) @method('PUT') @endif
        <div class="row g-3">
            <x-field name="code" label="Eğitim Kodu" :value="$item->code" placeholder="Otomatik üretilir" />
            <x-field name="type" type="select" label="Eğitim Türü" :options="$types" :value="$item->type" required />
            <x-field name="title" label="Başlık" :value="$item->title" col="col-12" required />
            <x-field name="trainer_name" label="Eğitmen / Konuşmacı" :value="$item->trainer_name" />
            <x-field name="trainer_institution" label="Eğitmen Kurumu" :value="$item->trainer_institution" />
            <x-field name="location" label="Yer / Salon / Online" :value="$item->location" />
            <x-field name="responsible_personnel_id" type="select" label="Sorumlu Personel" :options="$personnel->pluck('full_name', 'id')" :value="$item->responsible_personnel_id" />
            <x-field name="start_date" type="date" label="Başlangıç Tarihi" :value="$item->start_date?->format('Y-m-d')" col="col-md-4" required />
            <x-field name="end_date" type="date" label="Bitiş Tarihi" :value="$item->end_date?->format('Y-m-d')" col="col-md-4" />
            <x-field name="duration_hours" type="number" step="0.5" label="Süre (Saat)" :value="$item->duration_hours" col="col-md-4" />
            <x-field name="capacity" type="number" label="Kontenjan" :value="$item->capacity" />
            <x-field name="status" type="select" label="Durum" :options="$statuses" :value="$item->status" required />
            <x-field name="description" type="textarea" label="Açıklama" :value="$item->description" col="col-12" rows="3" />
            <x-field name="result_summary" type="textarea" label="Sonuç Özeti" :value="$item->result_summary" col="col-12" rows="2" />
        </div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Kaydet</button><a href="{{ route('egitim.index') }}" class="btn btn-light">Vazgeç</a></div>
    </form>
</div>
@endsection
