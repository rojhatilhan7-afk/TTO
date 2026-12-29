@extends('layouts.app')
@section('title', $item->exists ? 'Ürünü Düzenle' : 'Yeni Stok Ürünü')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('stok.index') }}">Stok Yönetimi</a></li>
    @if ($item->exists)
        <li class="breadcrumb-item"><a href="{{ route('stok.show', $item) }}">{{ $item->name }}</a></li>
    @endif
    <li class="breadcrumb-item active">{{ $item->exists ? 'Düzenle' : 'Yeni Ürün' }}</li>
@endsection
@section('content')
<x-page-header :title="$item->exists ? 'Stok Ürününü Düzenle' : 'Yeni Stok Ürünü'" />

<div class="card" style="max-width: 960px">
    <form method="POST" action="{{ $item->exists ? route('stok.update', $item) : route('stok.store') }}" class="card-body">
        @csrf
        @if ($item->exists) @method('PUT') @endif

        <div class="section-title">Temel Bilgiler</div>
        <div class="row g-3 mb-4">
            <x-field name="name" label="Ürün Adı" :value="$item->name" required />
            <x-field name="code" label="Ürün Kodu" :value="$item->code" placeholder="Örn: STK-001" required />
            <x-field name="barcode" label="Barkod" :value="$item->barcode" />
            <x-field name="category" label="Kategori" :value="$item->category" placeholder="Örn: Kırtasiye, Elektronik" />
            <x-field name="brand" label="Marka" :value="$item->brand" />
            <x-field name="model" label="Model" :value="$item->model" />
            <x-field name="supplier" label="Tedarikçi" :value="$item->supplier" />
            <x-field name="unit" label="Birim" :value="$item->unit ?: 'Adet'" placeholder="Adet, Kutu, Kg, Metre…" required />
        </div>

        <div class="section-title">Stok Seviyeleri ve Fiyat</div>
        <div class="row g-3 mb-4">
            <x-field name="min_stock" type="number" step="0.01" min="0" label="Minimum Stok (Kritik Eşik)" :value="$item->min_stock" col="col-md-4" />
            <x-field name="max_stock" type="number" step="0.01" min="0" label="Maksimum Stok" :value="$item->max_stock" col="col-md-4" />
            <div class="col-md-4">
                <label class="form-label">Durum</label>
                <select name="is_active" class="form-select">
                    <option value="1" @selected(old('is_active', $item->is_active) == 1)>Aktif</option>
                    <option value="0" @selected(old('is_active', $item->is_active) == 0)>Pasif</option>
                </select>
            </div>
            <x-field name="unit_price" type="number" step="0.01" min="0" label="Birim Fiyat" :value="$item->unit_price" suffix="₺" col="col-md-6" />
            <x-field name="vat_rate" type="number" step="0.01" min="0" max="100" label="KDV Oranı" :value="$item->vat_rate" suffix="%" col="col-md-6" />
        </div>

        @if (! $item->exists)
            <div class="section-title">Açılış Stoğu (İsteğe Bağlı)</div>
            <div class="row g-3 mb-4">
                <x-field name="initial_quantity" type="number" step="0.01" min="0" label="Başlangıç Miktarı" help="0'dan büyükse seçilen depoya otomatik açılış giriş hareketi oluşturulur." />
                <x-field name="warehouse_id" type="select" label="Depo" :options="$warehouses->pluck('name', 'id')" empty="Depo seçiniz" />
            </div>
        @endif

        <div class="row g-3">
            <x-field name="description" type="textarea" label="Açıklama" :value="$item->description" col="col-12" />
        </div>

        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary" type="submit">Kaydet</button>
            <a href="{{ $item->exists ? route('stok.show', $item) : route('stok.index') }}" class="btn btn-light">Vazgeç</a>
        </div>
    </form>
</div>
@endsection
