@extends('layouts.app')
@section('title', $category->exists ? 'Kategoriyi Düzenle: '.$category->name : 'Yeni Veri Kategorisi')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('veri.index') }}">Veri Yönetimi</a></li>
    <li class="breadcrumb-item"><a href="{{ route('veri.kategoriler.index') }}">Kategoriler</a></li>
    <li class="breadcrumb-item active">{{ $category->exists ? $category->name : 'Yeni' }}</li>
@endsection
@section('content')
<x-page-header :title="$category->exists ? $category->name : 'Yeni Veri Kategorisi'" subtitle="Kategori bilgilerini ve dinamik alan tanımlarını yönetin.">
    <x-slot:actions>
        <a href="{{ route('veri.kategoriler.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kategoriler</a>
        @if ($category->exists)
            <a href="{{ route('veri.kayit.index', ['kategori' => $category->id]) }}" class="btn btn-outline-primary">
                <i class="bi bi-table me-1"></i>Kayıtları Gör
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header fw-semibold">Kategori Bilgileri</div>
            <form method="POST" action="{{ $category->exists ? route('veri.kategoriler.update', $category) : route('veri.kategoriler.store') }}" class="card-body">
                @csrf
                @if ($category->exists) @method('PUT') @endif

                <div class="row g-3">
                    <x-field name="name" label="Kategori Adı" :value="$category->name" col="col-12" required />
                    <x-field name="slug" label="Kısa Ad (Slug)" :value="$category->slug" col="col-12"
                             :required="$category->exists"
                             help="Boş bırakırsanız addan otomatik üretilir (ör. proje-verileri)." />
                    <x-field name="icon" label="Bootstrap İkon Sınıfı" :value="$category->icon ?: 'bi-database'" col="col-12"
                             help="Örn: bi-database, bi-kanban, bi-award, bi-calendar-event" />
                    <x-field name="description" type="textarea" label="Açıklama" :value="$category->description" col="col-12" rows="3" />
                    <x-field name="is_active" type="checkbox" label="Kategori aktif" :value="$category->is_active" col="col-12" />
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary">Kaydet</button>
                    <a href="{{ route('veri.kategoriler.index') }}" class="btn btn-outline-secondary">Vazgeç</a>
                </div>
            </form>
        </div>
    </div>

    @if ($category->exists)
        <div class="col-lg-7">
            {{-- Mevcut Alanlar --}}
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Dinamik Alanlar ({{ $category->fields->count() }})</span>
                    <small class="text-muted">Alan anahtarı (key) oluşturulduktan sonra değiştirilemez.</small>
                </div>
                @if ($category->fields->isEmpty())
                    <div class="card-body">
                        <x-empty icon="bi-input-cursor-text" title="Henüz alan tanımlanmadı" text="Aşağıdaki formdan bu kategoriye özel alanlar ekleyebilirsiniz." />
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-modern align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width:70px;">Sıra</th>
                                    <th>Etiket / Anahtar</th>
                                    <th>Tip</th>
                                    <th>Özellikler</th>
                                    <th class="text-end">İşlem</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($category->fields as $field)
                                    <tr>
                                        <td>
                                            <input type="number" form="reorder-form" name="orders[{{ $field->id }}]" value="{{ $field->sort_order }}" class="form-control form-control-sm" min="0" style="width:65px;">
                                        </td>
                                        <td>
                                            <div class="fw-semibold">{{ $field->label }}</div>
                                            <code class="small">{{ $field->key }}</code>
                                            @if ($field->type === 'select' && !empty($field->options))
                                                <div class="small text-muted mt-1">{{ implode(', ', $field->options) }}</div>
                                            @endif
                                        </td>
                                        <td><x-badge tone="secondary">{{ $fieldTypes[$field->type] ?? $field->type }}</x-badge></td>
                                        <td class="small">
                                            @if ($field->is_required)<x-badge tone="danger">Zorunlu</x-badge>@endif
                                            @if ($field->show_in_list)<x-badge tone="info">Listede</x-badge>@endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" data-bs-toggle="modal" data-bs-target="#editFieldModal{{ $field->id }}" title="Düzenle">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <x-delete-form :action="route('veri.alanlar.destroy', [$category, $field])" message="Alan silinecek: {{ $field->label }}" />
                                        </td>
                                    </tr>

                                    {{-- Alan Düzenleme Modali --}}
                                    <div class="modal fade" id="editFieldModal{{ $field->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <form method="POST" action="{{ route('veri.alanlar.update', [$category, $field]) }}" class="modal-content">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header">
                                                    <h6 class="modal-title">Alanı Düzenle: {{ $field->label }}</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="row g-3">
                                                        <div class="col-12">
                                                            <label class="form-label">Alan Anahtarı (Değiştirilemez)</label>
                                                            <input type="text" class="form-control" value="{{ $field->key }}" disabled>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label">Etiket <span class="text-danger">*</span></label>
                                                            <input type="text" name="label" class="form-control" value="{{ $field->label }}" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label">Tip <span class="text-danger">*</span></label>
                                                            <select name="type" class="form-select">
                                                                @foreach ($fieldTypes as $tKey => $tLabel)
                                                                    <option value="{{ $tKey }}" @selected($field->type === $tKey)>{{ $tLabel }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label">Seçenekler (Seçim listesi için her satırda veya virgülle)</label>
                                                            <textarea name="options_text" class="form-control" rows="2">{{ is_array($field->options) ? implode(', ', $field->options) : '' }}</textarea>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label">Sıra</label>
                                                            <input type="number" name="sort_order" class="form-control" value="{{ $field->sort_order }}" min="0">
                                                        </div>
                                                        <div class="col-md-4 d-flex align-items-end">
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="is_required" value="0">
                                                                <input class="form-check-input" type="checkbox" name="is_required" value="1" id="req_{{ $field->id }}" @checked($field->is_required)>
                                                                <label class="form-check-label" for="req_{{ $field->id }}">Zorunlu</label>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-4 d-flex align-items-end">
                                                            <div class="form-check form-switch">
                                                                <input type="hidden" name="show_in_list" value="0">
                                                                <input class="form-check-input" type="checkbox" name="show_in_list" value="1" id="list_{{ $field->id }}" @checked($field->show_in_list)>
                                                                <label class="form-check-label" for="list_{{ $field->id }}">Listede göster</label>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Vazgeç</button>
                                                    <button type="submit" class="btn btn-primary btn-sm">Güncelle</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer d-flex justify-content-end">
                        <form id="reorder-form" method="POST" action="{{ route('veri.alanlar.sirala', $category) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-arrow-down-up me-1"></i>Sıralamayı Kaydet
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            {{-- Yeni Alan Ekle --}}
            <div class="card">
                <div class="card-header fw-semibold">Yeni Dinamik Alan Ekle</div>
                <form method="POST" action="{{ route('veri.alanlar.store', $category) }}" class="card-body">
                    @csrf
                    <div class="row g-3">
                        <x-field name="label" label="Alan Etiketi" col="col-md-6" placeholder="Örn: Destek Kurumu" required />
                        <x-field name="key" label="Anahtar (Key)" col="col-md-6" placeholder="Otomatik (ör. destek_kurumu)" help="Boş bırakırsanız etiketten üretilir; sonra değiştirilemez." />
                        <x-field name="type" type="select" label="Alan Tipi" :options="$fieldTypes" value="text" col="col-md-6" required />
                        <x-field name="sort_order" type="number" label="Sıra No" col="col-md-6" placeholder="Otomatik" />
                        <x-field name="options_text" type="textarea" label="Seçenekler (Sadece Seçim Listesi için)" col="col-12" rows="2" placeholder="Seçenek 1, Seçenek 2, Seçenek 3" />
                        <x-field name="is_required" type="checkbox" label="Zorunlu alan" :value="false" col="col-md-6" />
                        <x-field name="show_in_list" type="checkbox" label="Liste tablosunda sütun olarak göster" :value="true" col="col-md-6" />
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Alan Ekle</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
