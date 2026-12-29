@extends('layouts.app')
@section('title', $item->exists ? 'Projeyi Düzenle' : 'Yeni Proje')
@section('content')
<x-page-header :title="$item->exists ? $item->project_no.' — Düzenle' : 'Yeni Proje Kaydı'" />
<div class="card" style="max-width: 960px">
    <form method="POST" action="{{ $item->exists ? route('proje.update', $item) : route('proje.store') }}" class="card-body">
        @csrf @if($item->exists) @method('PUT') @endif
        <div class="row g-3">
            <x-field name="project_no" label="Proje Numarası" :value="$item->project_no" placeholder="Otomatik üretilir" />
            <x-field name="status" type="select" label="Durum" :options="$statuses" :value="$item->status" required />
            <x-field name="title" label="Proje Adı" :value="$item->title" col="col-12" required />
            <x-field name="project_type" label="Proje Türü (Ar-Ge / TÜBİTAK / AB)" :value="$item->project_type" />
            <x-field name="program_name" label="Proje Programı" :value="$item->program_name" />
            <x-field name="applicant_name" label="Başvuru Sahibi" :value="$item->applicant_name" />
            <x-field name="coordinator_name" label="Proje Yürütücüsü" :value="$item->coordinator_name" />
            <x-field name="institution" label="İlgili Kurum" :value="$item->institution" />
            <x-field name="duration_months" type="number" label="Proje Süresi (Ay)" :value="$item->duration_months" />
            <x-field name="start_date" type="date" label="Başlangıç Tarihi" :value="$item->start_date?->format('Y-m-d')" col="col-md-4" />
            <x-field name="end_date" type="date" label="Bitiş Tarihi" :value="$item->end_date?->format('Y-m-d')" col="col-md-4" />
            <x-field name="total_budget" type="number" step="0.01" label="Toplam Bütçe (TL)" :value="$item->total_budget" col="col-md-4" />
            <x-field name="grant_amount" type="number" step="0.01" label="Destek Miktarı (TL)" :value="$item->grant_amount" />
            <x-field name="co_financing" type="number" step="0.01" label="Eş Finansman (TL)" :value="$item->co_financing" />
            <x-field name="partners" type="textarea" label="Ortak Kuruluşlar" :value="$item->partners" col="col-12" rows="2" />
            <x-field name="objective" type="textarea" label="Proje Amacı" :value="$item->objective" col="col-12" rows="3" />
            <x-field name="summary" type="textarea" label="Proje Özeti" :value="$item->summary" col="col-12" rows="4" />
            <x-field name="expected_outputs" type="textarea" label="Çıktılar" :value="$item->expected_outputs" col="col-md-6" rows="2" />
            <x-field name="expected_results" type="textarea" label="Beklenen Sonuçlar" :value="$item->expected_results" col="col-md-6" rows="2" />
        </div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Kaydet</button><a href="{{ route('proje.index') }}" class="btn btn-light">Vazgeç</a></div>
    </form>
</div>
@endsection
