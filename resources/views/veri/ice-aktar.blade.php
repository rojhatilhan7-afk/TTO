@extends('layouts.app')
@section('title', 'Veri İçe Aktar')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('veri.index') }}">Veri Yönetimi</a></li>
    <li class="breadcrumb-item active">İçe Aktar</li>
@endsection
@section('content')
<x-page-header title="Excel / CSV İçe Aktar" subtitle="Kategori şablonuna uygun .xlsx veya .csv dosyası yükleyerek toplu kayıt ekleyin.">
    <x-slot:actions>
        <a href="{{ route('veri.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Veri Yönetimi</a>
    </x-slot:actions>
</x-page-header>

@if (session('import_errors'))
    <div class="alert alert-warning">
        <h6 class="alert-heading mb-2"><i class="bi bi-exclamation-triangle me-1"></i>Doğrulama Hatası Olan Satırlar</h6>
        <ul class="mb-0 small">
            @foreach (session('import_errors') as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header fw-semibold">Dosya Yükle</div>
            <form method="POST" action="{{ route('veri.ice-aktar') }}" enctype="multipart/form-data" class="card-body">
                @csrf
                <div class="mb-3">
                    <label for="import-cat" class="form-label">Hedef Kategori <span class="text-danger">*</span></label>
                    <select id="import-cat" name="data_category_id" class="form-select @error('data_category_id') is-invalid @enderror" required>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('data_category_id', $selectedCategory?->id) == $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('data_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="import-file" class="form-label">Excel (.xlsx) veya CSV Dosyası <span class="text-danger">*</span></label>
                    <input type="file" id="import-file" name="file" accept=".xlsx,.csv" class="form-control @error('file') is-invalid @enderror" required>
                    <div class="form-text">En fazla 5 MB. İlk satır sütun başlıkları (<code>Başlık</code> + alan etiketleri veya anahtarları) olmalıdır.</div>
                    @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-upload me-1"></i>İçe Aktar
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header fw-semibold">Kategori Şablonları (CSV)</div>
            <div class="list-group list-group-flush">
                @forelse ($categories as $cat)
                    <div class="list-group-item d-flex justify-content-between align-items-center" style="background: transparent;">
                        <div>
                            <div class="fw-semibold small">{{ $cat->name }}</div>
                            <div class="text-muted" style="font-size: 0.78rem;">
                                Başlık{{ $cat->fields->isNotEmpty() ? ', '.$cat->fields->pluck('label')->implode(', ') : '' }}
                            </div>
                        </div>
                        <a href="{{ route('veri.sablon', $cat) }}" class="btn btn-sm btn-outline-secondary text-nowrap">
                            <i class="bi bi-download me-1"></i>Şablon
                        </a>
                    </div>
                @empty
                    <div class="p-3"><x-empty icon="bi-collection" title="Kategori yok" /></div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
