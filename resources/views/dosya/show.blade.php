@extends('layouts.app')
@section('title', $document->name)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dosya.index') }}">Dosyalar</a></li>
    @if ($document->folder)
        @foreach ($document->folder->breadcrumbs() as $bc)
            <li class="breadcrumb-item"><a href="{{ route('dosya.index', ['klasor' => $bc->id]) }}">{{ $bc->name }}</a></li>
        @endforeach
    @endif
    <li class="breadcrumb-item active">{{ \Illuminate\Support\Str::limit($document->name, 40) }}</li>
@endsection
@section('content')
<x-page-header :title="$document->name" :subtitle="$document->original_name.' · v'.$document->current_version.' · '.$document->formatted_size">
    <x-slot:actions>
        @if ($document->isPreviewable())
            <a href="{{ route('dosya.onizle', $document) }}" target="_blank" class="btn btn-outline-secondary">
                <i class="bi bi-eye me-1"></i>Yeni Sekmede Aç
            </a>
        @endif
        @can('dosya.download')
            <a href="{{ route('dosya.indir', $document) }}" class="btn btn-primary">
                <i class="bi bi-download me-1"></i>İndir
            </a>
        @endcan
        @can('dosya.update')
            <form method="POST" action="{{ route('dosya.arsivle', $document) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-secondary">
                    <i class="bi {{ $document->status === 'arsiv' ? 'bi-arrow-counterclockwise' : 'bi-archive' }} me-1"></i>
                    {{ $document->status === 'arsiv' ? 'Arşivden Geri Al' : 'Arşivle' }}
                </button>
            </form>
        @endcan
        @can('dosya.delete')
            <x-delete-form :action="route('dosya.destroy', $document)" class="btn btn-outline-danger" label="Sil" message="Belge ve tüm sürümleri kalıcı olarak silinecek: {{ $document->name }}" />
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Önizleme --}}
        <div class="card mb-4">
            <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
                <span>Belge Önizleme</span>
                <span class="small text-muted">{{ strtoupper($document->extension) }}</span>
            </div>
            <div class="card-body">
                @if ($document->isPreviewable())
                    @if (in_array(strtolower($document->extension), ['png', 'jpg', 'jpeg', 'gif', 'webp'], true))
                        <div class="text-center p-2 rounded" style="background: var(--tto-surface-2);">
                            <img src="{{ route('dosya.onizle', $document) }}" alt="{{ $document->name }}" class="img-fluid rounded" style="max-height: 520px;">
                        </div>
                    @else
                        <iframe src="{{ route('dosya.onizle', $document) }}" class="w-100 rounded border" style="height: 540px; background: var(--tto-surface-2);" title="{{ $document->name }}"></iframe>
                    @endif
                @else
                    <x-empty icon="{{ $document->icon_class }}" title="Tarayıcı önizlemesi bu dosya türü için desteklenmiyor" text="Dosyayı görüntülemek için indirebilirsiniz." />
                @endif
            </div>
        </div>

        {{-- Sürüm Geçmişi --}}
        <div class="card">
            <div class="card-header fw-semibold">Sürüm Geçmişi ({{ $document->versions->count() }})</div>
            <div class="table-responsive">
                <table class="table table-modern mb-0">
                    <thead>
                        <tr>
                            <th>Sürüm</th>
                            <th>Dosya Adı</th>
                            <th>Boyut</th>
                            <th>Yükleyen</th>
                            <th>Not</th>
                            <th>Tarih</th>
                            <th class="text-end">İndir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($document->versions as $ver)
                            <tr>
                                <td>
                                    <x-badge :tone="$ver->version === $document->current_version ? 'primary' : 'secondary'">
                                        v{{ $ver->version }}
                                    </x-badge>
                                </td>
                                <td class="small">{{ $ver->original_name }}</td>
                                <td class="text-muted small">{{ $ver->formatted_size }}</td>
                                <td class="text-muted small">{{ $ver->uploader?->name ?? '—' }}</td>
                                <td class="text-muted small">{{ $ver->note ?: '—' }}</td>
                                <td class="text-muted small">{{ $ver->created_at?->format('d.m.Y H:i') }}</td>
                                <td class="text-end">
                                    @can('dosya.download')
                                        <a href="{{ route('dosya.surum.indir', [$document, $ver]) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="v{{ $ver->version }} İndir">
                                            <i class="bi bi-download"></i>
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Belge Bilgileri --}}
        <div class="card mb-4">
            <div class="card-header fw-semibold">Belge Bilgileri</div>
            <div class="card-body">
                <dl class="meta-list mb-0">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <dt class="text-muted">Durum</dt>
                        <dd class="mb-0">
                            @if ($document->status === 'arsiv')
                                <x-badge tone="warning">Arşiv</x-badge>
                            @else
                                <x-badge tone="success">Aktif</x-badge>
                            @endif
                        </dd>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <dt class="text-muted">Klasör</dt>
                        <dd class="mb-0">
                            @if ($document->folder)
                                <a href="{{ route('dosya.index', ['klasor' => $document->folder->id]) }}">{{ $document->folder->name }}</a>
                            @else
                                Ana Dizin
                            @endif
                        </dd>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <dt class="text-muted">Boyut</dt>
                        <dd class="mb-0">{{ $document->formatted_size }}</dd>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <dt class="text-muted">MIME</dt>
                        <dd class="mb-0 small"><code>{{ $document->mime }}</code></dd>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <dt class="text-muted">Yükleyen</dt>
                        <dd class="mb-0">{{ $document->uploader?->name ?? '—' }}</dd>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <dt class="text-muted">Yüklenme</dt>
                        <dd class="mb-0 small">{{ $document->created_at?->format('d.m.Y H:i') }}</dd>
                    </div>
                    @if ($document->attachable_type && $document->attachable_id)
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <dt class="text-muted">Bağlı Kayıt</dt>
                            <dd class="mb-0 small">
                                <x-badge tone="info">
                                    {{ ucfirst($document->attachable_type) }} #{{ $document->attachable_id }}
                                    @if ($attachedModel)
                                        · {{ $attachedModel->full_name ?? $attachedModel->name ?? $attachedModel->title ?? '' }}
                                    @endif
                                </x-badge>
                            </dd>
                        </div>
                    @endif
                    @if ($document->description)
                        <div class="pt-2">
                            <dt class="text-muted mb-1">Açıklama</dt>
                            <dd class="mb-0 small">{{ $document->description }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        {{-- Yeni Sürüm Yükle --}}
        @can('dosya.upload')
            <div class="card mb-4">
                <div class="card-header fw-semibold">Yeni Sürüm Yükle</div>
                <form method="POST" action="{{ route('dosya.surum.store', $document) }}" enctype="multipart/form-data" class="card-body">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Dosya <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control form-control-sm @error('file') is-invalid @enderror" required>
                        @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Değişiklik Notu</label>
                        <input type="text" name="note" class="form-control form-control-sm" placeholder="Örn: Güncellenmiş imzalı nüsha">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-cloud-arrow-up me-1"></i>v{{ $document->current_version + 1 }} Olarak Yükle
                    </button>
                </form>
            </div>
        @endcan

        {{-- Belge Düzenle / Taşı --}}
        @can('dosya.update')
            <div class="card">
                <div class="card-header fw-semibold">Düzenle / Klasöre Taşı</div>
                <form method="POST" action="{{ route('dosya.update', $document) }}" class="card-body">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Belge Adı <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $document->name) }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Klasör</label>
                        <select name="folder_id" class="form-select form-select-sm">
                            <option value="">Ana Dizin (Kök)</option>
                            @foreach ($allFolders as $af)
                                <option value="{{ $af->id }}" @selected(old('folder_id', $document->folder_id) == $af->id)>{{ $af->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Açıklama</label>
                        <textarea name="description" rows="2" class="form-control form-control-sm">{{ old('description', $document->description) }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100">Güncelle</button>
                </form>
            </div>
        @endcan
    </div>
</div>
@endsection
