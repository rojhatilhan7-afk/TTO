@extends('layouts.app')
@section('title', $stajyer->exists ? 'Stajyeri Düzenle' : 'Yeni Stajyer')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('stajyer.index') }}">Stajyer Takibi</a></li>
    @if ($stajyer->exists)
        <li class="breadcrumb-item"><a href="{{ route('stajyer.show', $stajyer) }}">{{ $stajyer->full_name }}</a></li>
        <li class="breadcrumb-item active">Düzenle</li>
    @else
        <li class="breadcrumb-item active">Yeni Stajyer</li>
    @endif
@endsection

@section('content')
<x-page-header :title="$stajyer->exists ? 'Stajyeri Düzenle: '.$stajyer->full_name : 'Yeni Stajyer'" subtitle="Stajyer akademik bilgileri, tarih aralığı ve sorumlu ataması." />

<div class="card" style="max-width: 960px">
    <form method="POST" action="{{ $stajyer->exists ? route('stajyer.update', $stajyer) : route('stajyer.store') }}" class="card-body">
        @csrf
        @if ($stajyer->exists) @method('PUT') @endif

        <h6 class="section-title mb-3">Stajyer Bilgileri</h6>
        <div class="row g-3">
            <x-field name="full_name" label="Ad Soyad" :value="$stajyer->full_name" required />
            <x-field name="university" label="Üniversite" :value="$stajyer->university" required />
            <x-field name="faculty" label="Fakülte / Yüksekokul" :value="$stajyer->faculty" />
            <x-field name="department" label="Bölüm" :value="$stajyer->department" required />
            <x-field name="grade" label="Sınıf" :value="$stajyer->grade" placeholder="Örn. 3. Sınıf" />
            <x-field name="type" type="select" label="Staj Türü" :options="$types" :value="$stajyer->type ?? 'zorunlu'" required />
            <x-field name="email" type="email" label="E-posta" :value="$stajyer->email" />
            <x-field name="phone" label="Telefon" :value="$stajyer->phone" />
        </div>

        <hr class="my-4">
        <h6 class="section-title mb-3">Staj Planı ve Durum</h6>
        <div class="row g-3">
            <x-field name="start_date" type="date" label="Başlangıç Tarihi" :value="$stajyer->start_date?->format('Y-m-d')" required />
            <x-field name="end_date" type="date" label="Bitiş Tarihi" :value="$stajyer->end_date?->format('Y-m-d')" required />
            <x-field name="supervisor_id" type="select" label="Sorumlu Personel" :options="$supervisors" :value="$stajyer->supervisor_id" empty="Seçilmedi" />
            <x-field name="duty_area" label="Görev / Birim Alanı" :value="$stajyer->duty_area" />
            <x-field name="status" type="select" label="Durum" :options="$statuses" :value="$stajyer->status ?? 'basvuru_alindi'" required />
            <x-field name="decision_note" type="textarea" label="Karar Notu" :value="$stajyer->decision_note" col="col-12" rows="2" />
            <x-field name="notes" type="textarea" label="Genel Notlar" :value="$stajyer->notes" col="col-12" />
        </div>

        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Kaydet</button>
            <a href="{{ $stajyer->exists ? route('stajyer.show', $stajyer) : route('stajyer.index') }}" class="btn btn-light">Vazgeç</a>
        </div>
    </form>
</div>
@endsection
