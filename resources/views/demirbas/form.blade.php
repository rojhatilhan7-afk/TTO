@extends('layouts.app')
@section('title', $asset->exists ? 'Demirbaşı Düzenle' : 'Yeni Demirbaş')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('demirbas.index') }}">Demirbaş Yönetimi</a></li>
    @if ($asset->exists)
        <li class="breadcrumb-item"><a href="{{ route('demirbas.show', $asset) }}">{{ $asset->asset_no }}</a></li>
    @endif
    <li class="breadcrumb-item active">{{ $asset->exists ? 'Düzenle' : 'Yeni Demirbaş' }}</li>
@endsection
@section('content')
<x-page-header :title="$asset->exists ? 'Demirbaşı Düzenle' : 'Yeni Demirbaş'" />

<div class="card" style="max-width: 960px">
    <form method="POST" action="{{ $asset->exists ? route('demirbas.update', $asset) : route('demirbas.store') }}" enctype="multipart/form-data" class="card-body">
        @csrf
        @if ($asset->exists) @method('PUT') @endif

        <div class="section-title">Demirbaş Kimlik Bilgileri</div>
        <div class="row g-3 mb-4">
            <x-field name="asset_no" label="Demirbaş No" :value="$asset->asset_no" placeholder="Örn: DMB-2026-001" required />
            <x-field name="name" label="Demirbaş Adı" :value="$asset->name" placeholder="Örn: Dell Latitude 5540 Dizüstü" required />
            <x-field name="category" label="Kategori" :value="$asset->category" placeholder="Bilgisayar, Mobilya, Laboratuvar…" />
            <x-field name="serial_number" label="Seri Numarası" :value="$asset->serial_number" />
            <x-field name="brand" label="Marka" :value="$asset->brand" />
            <x-field name="model" label="Model" :value="$asset->model" />
        </div>

        <div class="section-title">Satın Alma, Garanti ve Fatura</div>
        <div class="row g-3 mb-4">
            <x-field name="purchase_date" type="date" label="Satın Alma Tarihi" :value="$asset->purchase_date?->format('Y-m-d')" col="col-md-4" />
            <x-field name="price" type="number" step="0.01" min="0" label="Alış Bedeli" :value="$asset->price" suffix="₺" col="col-md-4" />
            <x-field name="warranty_end_date" type="date" label="Garanti Bitiş Tarihi" :value="$asset->warranty_end_date?->format('Y-m-d')" col="col-md-4" />
            <x-field name="invoice_no" label="Fatura No" :value="$asset->invoice_no" col="col-md-6" />
            <div class="col-md-6">
                <label class="form-label" for="f_invoice">Fatura Dosyası (PDF, JPG, PNG · maks 20 MB)</label>
                <input type="file" name="invoice" id="f_invoice" class="form-control @error('invoice') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png">
                @error('invoice')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @if ($asset->invoice_path)
                    <div class="form-text">Mevcut fatura yüklü. <a href="{{ route('demirbas.fatura', $asset) }}">İndir</a></div>
                @endif
            </div>
        </div>

        <div class="section-title">Konum ve Durum</div>
        <div class="row g-3 mb-4">
            <x-field name="location" label="Konum" :value="$asset->location" placeholder="Bina / Kat / Oda" col="col-md-4" />
            <x-field name="unit" label="Birim" :value="$asset->unit" placeholder="Örn: Fikri Haklar Birimi" col="col-md-4" />
            <x-field name="status" type="select" label="Durum" :options="$statuses" :value="$asset->status" required col="col-md-4" />
            <x-field name="notes" type="textarea" label="Notlar" :value="$asset->notes" col="col-12" />
        </div>

        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary" type="submit">Kaydet</button>
            <a href="{{ $asset->exists ? route('demirbas.show', $asset) : route('demirbas.index') }}" class="btn btn-light">Vazgeç</a>
        </div>
    </form>
</div>
@endsection
