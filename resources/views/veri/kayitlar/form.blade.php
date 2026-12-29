@extends('layouts.app')
@section('title', $record->exists ? 'Kaydı Düzenle' : 'Yeni Veri Kaydı')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('veri.index') }}">Veri Yönetimi</a></li>
    @if ($selectedCategory)
        <li class="breadcrumb-item"><a href="{{ route('veri.kayit.index', ['kategori' => $selectedCategory->id]) }}">{{ $selectedCategory->name }}</a></li>
    @endif
    <li class="breadcrumb-item active">{{ $record->exists ? 'Düzenle' : 'Yeni Kayıt' }}</li>
@endsection
@section('content')
<x-page-header :title="$record->exists ? 'Kaydı Düzenle' : 'Yeni Veri Kaydı'" :subtitle="$selectedCategory ? $selectedCategory->name.' kategorisi için dinamik veri formu.' : 'Önce bir kategori seçin.'" />

@if (! $record->exists && $categories->isNotEmpty())
    <div class="card mb-3" style="max-width: 900px;">
        <form method="GET" action="{{ route('veri.kayit.create') }}" class="card-body d-flex align-items-center gap-3 flex-wrap">
            <label for="cat-select" class="form-label mb-0 fw-semibold">Kategori:</label>
            <select id="cat-select" name="kategori" class="form-select" style="max-width: 340px;" onchange="this.form.submit()">
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($selectedCategory?->id === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
            <small class="text-muted">Kategori değiştiğinde ilgili dinamik alanlar yüklenir.</small>
        </form>
    </div>
@endif

@if (! $selectedCategory)
    <div class="card" style="max-width: 900px;">
        <div class="card-body">
            <x-empty icon="bi-collection" title="Aktif kategori bulunamadı" text="Kayıt ekleyebilmek için önce bir veri kategorisi oluşturun." />
        </div>
    </div>
@else
    <div class="card" style="max-width: 900px;">
        <form method="POST" action="{{ $record->exists ? route('veri.kayit.update', $record) : route('veri.kayit.store') }}" class="card-body">
            @csrf
            @if ($record->exists) @method('PUT') @endif
            <input type="hidden" name="data_category_id" value="{{ $selectedCategory->id }}">

            <div class="row g-3">
                <x-field name="title" label="Kayıt Başlığı" :value="$record->title" col="col-12" required />

                @foreach ($selectedCategory->fields as $field)
                    @php
                        $fieldName = "fields[{$field->key}]";
                        $val = $record->data[$field->key] ?? null;
                        $col = $field->type === 'textarea' ? 'col-12' : 'col-md-6';
                    @endphp

                    @if ($field->type === 'boolean')
                        <x-field :name="$fieldName" type="checkbox" :label="$field->label" :value="(bool) $val" :col="$col" />
                    @elseif ($field->type === 'select')
                        @php($opts = array_combine($field->options ?? [], $field->options ?? []))
                        <x-field :name="$fieldName" type="select" :label="$field->label" :options="$opts" :value="$val" :required="$field->is_required" :col="$col" />
                    @elseif ($field->type === 'number')
                        <x-field :name="$fieldName" type="number" step="any" :label="$field->label" :value="$val" :required="$field->is_required" :col="$col" />
                    @else
                        <x-field :name="$fieldName" :type="$field->type" :label="$field->label" :value="$val" :required="$field->is_required" :col="$col" />
                    @endif
                @endforeach
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Kaydet</button>
                <a href="{{ route('veri.kayit.index', ['kategori' => $selectedCategory->id]) }}" class="btn btn-outline-secondary">Vazgeç</a>
            </div>
        </form>
    </div>
@endif
@endsection
