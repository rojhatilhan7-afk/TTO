@extends('layouts.app')
@section('title', $currentFolder ? $currentFolder->name.' · Dosyalar' : 'Dosya ve Belge Yönetimi')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dosya.index') }}">Dosyalar</a></li>
    @foreach ($breadcrumbs as $bc)
        @if ($loop->last)
            <li class="breadcrumb-item active">{{ $bc->name }}</li>
        @else
            <li class="breadcrumb-item"><a href="{{ route('dosya.index', ['klasor' => $bc->id]) }}">{{ $bc->name }}</a></li>
        @endif
    @endforeach
@endsection
@section('content')
<x-page-header :title="$currentFolder ? $currentFolder->name : 'Dosya ve Belge Yönetimi'" subtitle="Kurumsal belge arşivi, klasör yapısı ve sürüm geçmişi.">
    <x-slot:actions>
        <div class="btn-group" role="group" aria-label="Görünüm">
            <button type="button" class="btn btn-outline-secondary" data-view-toggle="grid" title="Izgara Görünümü"><i class="bi bi-grid"></i></button>
            <button type="button" class="btn btn-outline-secondary" data-view-toggle="list" title="Liste Görünümü"><i class="bi bi-list-ul"></i></button>
        </div>
        @can('dosya.upload')
            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#newFolderModal">
                <i class="bi bi-folder-plus me-1"></i>Yeni Klasör
            </button>
            <button type="button" class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#uploadDropzoneWrap">
                <i class="bi bi-cloud-arrow-up me-1"></i>Dosya Yükle
            </button>
        @endcan
    </x-slot:actions>
</x-page-header>

@if ($attachableType && $attachableId)
    <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <i class="bi bi-link-45deg me-1"></i>
            <strong>İlişkili kayıt filtresi:</strong> {{ ucfirst($attachableType) }} #{{ $attachableId }}
            @if ($attachedLabel) ({{ $attachedLabel }}) @endif
            — Bu ekrandan yüklenen yeni belgeler otomatik olarak bu kayda bağlanır.
        </div>
        <a href="{{ route('dosya.index') }}" class="btn btn-sm btn-outline-secondary">Filtreyi Kaldır</a>
    </div>
@endif

{{-- Sürükle-Bırak Çoklu Yükleme Alanı --}}
@can('dosya.upload')
    <div class="collapse {{ $errors->has('files') || $errors->has('file') ? 'show' : '' }} mb-4" id="uploadDropzoneWrap">
        <div class="card">
            <form method="POST" action="{{ route('dosya.store') }}" enctype="multipart/form-data" class="card-body" id="multiUploadForm">
                @csrf
                @if ($currentFolder)
                    <input type="hidden" name="folder_id" value="{{ $currentFolder->id }}">
                @endif
                @if ($attachableType && $attachableId)
                    <input type="hidden" name="attachable_type" value="{{ $attachableType }}">
                    <input type="hidden" name="attachable_id" value="{{ $attachableId }}">
                @endif

                <div id="dropzoneArea" class="p-4 text-center rounded-3 border border-2 border-dashed mb-3"
                     style="background: var(--tto-surface-2); border-color: var(--tto-border) !important; cursor: pointer;">
                    <i class="bi bi-cloud-arrow-up fs-2 text-primary d-block mb-2"></i>
                    <div class="fw-semibold">Dosyaları buraya sürükleyip bırakın veya seçmek için tıklayın</div>
                    <div class="text-muted small mt-1">
                        En fazla 20 MB · İzin verilen türler: PDF, Word, Excel, PowerPoint, CSV, TXT, PNG/JPG/GIF/WEBP, ZIP
                    </div>
                    <input type="file" name="files[]" id="dropzoneInput" multiple class="d-none">
                    <div id="selectedFilesList" class="small text-primary mt-2"></div>
                </div>

                @error('files')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                @error('files.*')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

                <div class="row g-2 align-items-end">
                    <div class="col-md-8">
                        <label class="form-label small mb-1">Açıklama (isteğe bağlı)</label>
                        <input type="text" name="description" value="{{ old('description') }}" class="form-control form-control-sm" placeholder="Belge hakkında kısa not…">
                    </div>
                    <div class="col-md-4 text-end">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="bi bi-upload me-1"></i>Seçilen Dosyaları Yükle
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endcan

{{-- Filtre Çubuğu --}}
<div class="card mb-4">
    <form method="GET" action="{{ route('dosya.index') }}" class="filter-bar">
        @if ($currentFolder)
            <input type="hidden" name="klasor" value="{{ $currentFolder->id }}">
        @endif
        @if ($attachableType && $attachableId)
            <input type="hidden" name="attachable_type" value="{{ $attachableType }}">
            <input type="hidden" name="attachable_id" value="{{ $attachableId }}">
        @endif
        <input type="search" name="q" value="{{ $q }}" class="form-control search-input" placeholder="Belge adı veya açıklama ara…">
        <select name="tur" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm türler</option>
            <option value="pdf" @selected($type === 'pdf')>PDF</option>
            <option value="belge" @selected($type === 'belge')>Word / Metin</option>
            <option value="tablo" @selected($type === 'tablo')>Excel / CSV</option>
            <option value="sunum" @selected($type === 'sunum')>PowerPoint</option>
            <option value="gorsel" @selected($type === 'gorsel')>Görsel</option>
            <option value="arsiv" @selected($type === 'arsiv')>ZIP Arşiv</option>
        </select>
        <select name="durum" class="form-select" onchange="this.form.submit()">
            <option value="aktif" @selected($status === 'aktif')>Aktif</option>
            <option value="arsiv" @selected($status === 'arsiv')>Arşiv</option>
            <option value="tumu" @selected($status === 'tumu')>Tümü</option>
        </select>
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
        @if ($q !== '' || $type !== '' || $status !== 'aktif')
            <a href="{{ route('dosya.index', $currentFolder ? ['klasor' => $currentFolder->id] : []) }}" class="btn btn-outline-secondary" title="Temizle"><i class="bi bi-x-lg"></i></a>
        @endif
    </form>
</div>

{{-- Klasörler --}}
@if ($folders->isNotEmpty())
    <h6 class="section-title mb-2">Klasörler</h6>
    <div class="row g-3 mb-4">
        @foreach ($folders as $folder)
            <div class="col-sm-6 col-md-4 col-xl-3">
                <div class="card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between gap-2 py-3">
                        <a href="{{ route('dosya.index', ['klasor' => $folder->id]) }}" class="d-flex align-items-center gap-2 text-decoration-none min-w-0 flex-grow-1">
                            <i class="bi bi-folder-fill fs-4 text-warning flex-shrink-0"></i>
                            <div class="min-w-0">
                                <div class="fw-semibold text-truncate text-body">{{ $folder->name }}</div>
                                <small class="text-muted">{{ $folder->children_count }} klasör · {{ $folder->documents_count }} belge</small>
                            </div>
                        </a>
                        @if (auth()->user()->can('dosya.update') || auth()->user()->can('dosya.delete'))
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary btn-icon" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @can('dosya.update')
                                        <li>
                                            <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#editFolderModal{{ $folder->id }}">
                                                <i class="bi bi-pencil me-2"></i>Yeniden Adlandır / Taşı
                                            </button>
                                        </li>
                                    @endcan
                                    @can('dosya.delete')
                                        <li>
                                            <form method="POST" action="{{ route('dosya.klasor.destroy', $folder) }}" data-confirm="Klasör silinecek: {{ $folder->name }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger" data-no-lock>
                                                    <i class="bi bi-trash me-2"></i>Sil
                                                </button>
                                            </form>
                                        </li>
                                    @endcan
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Klasör Düzenleme Modali --}}
            @can('dosya.update')
                <div class="modal fade" id="editFolderModal{{ $folder->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-sm">
                        <form method="POST" action="{{ route('dosya.klasor.update', $folder) }}" class="modal-content">
                            @csrf
                            @method('PUT')
                            <div class="modal-header">
                                <h6 class="modal-title">Klasörü Düzenle</h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">Klasör Adı <span class="text-danger">*</span></label>
                                    <input type="text" name="name" value="{{ $folder->name }}" class="form-control" required>
                                </div>
                                <div>
                                    <label class="form-label">Üst Klasör</label>
                                    <select name="parent_id" class="form-select">
                                        <option value="">Ana Dizin (Kök)</option>
                                        @foreach ($allFolders as $af)
                                            @if ($af->id !== $folder->id)
                                                <option value="{{ $af->id }}" @selected($folder->parent_id === $af->id)>{{ $af->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Vazgeç</button>
                                <button type="submit" class="btn btn-primary btn-sm">Kaydet</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endcan
        @endforeach
    </div>
@endif

{{-- Belgeler --}}
<h6 class="section-title mb-2">Belgeler</h6>

@if ($documents->isEmpty())
    <div class="card">
        <div class="card-body">
            <x-empty icon="bi-folder2-open" title="Belge bulunamadı" text="Bu klasörde henüz belge yok veya filtrenizle eşleşen sonuç bulunamadı." />
        </div>
    </div>
@else
    {{-- Grid Görünümü --}}
    <div id="docsGridView" class="row g-3">
        @foreach ($documents as $doc)
            <div class="col-sm-6 col-md-4 col-xl-3">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <a href="{{ route('dosya.show', $doc) }}" class="text-decoration-none">
                                <i class="bi {{ $doc->icon_class }} fs-2"></i>
                            </a>
                            <div class="d-flex gap-1">
                                <x-badge tone="secondary">v{{ $doc->current_version }}</x-badge>
                                @if ($doc->status === 'arsiv')
                                    <x-badge tone="warning">Arşiv</x-badge>
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('dosya.show', $doc) }}" class="fw-semibold text-truncate text-decoration-none text-body mb-1" title="{{ $doc->name }}">
                            {{ $doc->name }}
                        </a>
                        <div class="small text-muted text-truncate mb-3">{{ $doc->original_name }}</div>

                        <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center small text-muted">
                            <span>{{ $doc->formatted_size }}</span>
                            <div class="d-flex gap-1">
                                @if ($doc->isPreviewable())
                                    <a href="{{ route('dosya.onizle', $doc) }}" target="_blank" class="btn btn-sm btn-outline-secondary btn-icon" title="Önizle"><i class="bi bi-eye"></i></a>
                                @endif
                                @can('dosya.download')
                                    <a href="{{ route('dosya.indir', $doc) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="İndir"><i class="bi bi-download"></i></a>
                                @endcan
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Liste Görünümü --}}
    <div id="docsListView" class="card d-none">
        <div class="table-responsive">
            <table class="table table-modern table-hover">
                <thead>
                    <tr>
                        <th>Belge</th>
                        <th>Tür</th>
                        <th>Boyut</th>
                        <th>Sürüm</th>
                        <th>Durum</th>
                        <th>Yükleyen</th>
                        <th>Tarih</th>
                        <th class="text-end">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($documents as $doc)
                        <tr>
                            <td>
                                <a href="{{ route('dosya.show', $doc) }}" class="d-flex align-items-center gap-2 text-decoration-none">
                                    <i class="bi {{ $doc->icon_class }} fs-5"></i>
                                    <div>
                                        <div class="fw-semibold text-body">{{ $doc->name }}</div>
                                        <small class="text-muted">{{ $doc->original_name }}</small>
                                    </div>
                                </a>
                            </td>
                            <td><code>{{ strtoupper($doc->extension) }}</code></td>
                            <td class="text-muted">{{ $doc->formatted_size }}</td>
                            <td><x-badge tone="secondary">v{{ $doc->current_version }}</x-badge></td>
                            <td>
                                @if ($doc->status === 'arsiv')
                                    <x-badge tone="warning">Arşiv</x-badge>
                                @else
                                    <x-badge tone="success">Aktif</x-badge>
                                @endif
                            </td>
                            <td class="text-muted">{{ $doc->uploader?->name ?? '—' }}</td>
                            <td class="text-muted small">{{ $doc->updated_at?->format('d.m.Y H:i') }}</td>
                            <td class="text-end text-nowrap">
                                @if ($doc->isPreviewable())
                                    <a href="{{ route('dosya.onizle', $doc) }}" target="_blank" class="btn btn-sm btn-outline-secondary btn-icon" title="Önizle"><i class="bi bi-eye"></i></a>
                                @endif
                                @can('dosya.download')
                                    <a href="{{ route('dosya.indir', $doc) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="İndir"><i class="bi bi-download"></i></a>
                                @endcan
                                @can('dosya.update')
                                    <form method="POST" action="{{ route('dosya.arsivle', $doc) }}" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary btn-icon" title="{{ $doc->status === 'arsiv' ? 'Arşivden Geri Al' : 'Arşivle' }}">
                                            <i class="bi {{ $doc->status === 'arsiv' ? 'bi-arrow-counterclockwise' : 'bi-archive' }}"></i>
                                        </button>
                                    </form>
                                @endcan
                                @can('dosya.delete')
                                    <x-delete-form :action="route('dosya.destroy', $doc)" message="Belge ve tüm sürümleri kalıcı olarak silinecek: {{ $doc->name }}" />
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($documents->hasPages())
        <div class="mt-3">{{ $documents->links() }}</div>
    @endif
@endif

{{-- Yeni Klasör Modali --}}
@can('dosya.upload')
    <div class="modal fade" id="newFolderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm">
            <form method="POST" action="{{ route('dosya.klasor.store') }}" class="modal-content">
                @csrf
                @if ($currentFolder)
                    <input type="hidden" name="parent_id" value="{{ $currentFolder->id }}">
                @endif
                <div class="modal-header">
                    <h6 class="modal-title">Yeni Klasör</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Klasör Adı <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="Örn: Sözleşmeler" required autofocus>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Vazgeç</button>
                    <button type="submit" class="btn btn-primary btn-sm">Oluştur</button>
                </div>
            </form>
        </div>
    </div>
@endcan
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Grid / Liste görünümü (localStorage)
    const gridEl = document.getElementById('docsGridView');
    const listEl = document.getElementById('docsListView');
    const toggleBtns = document.querySelectorAll('[data-view-toggle]');
    const storageKey = 'tto_dosya_view';

    const applyView = (mode) => {
        if (gridEl && listEl) {
            gridEl.classList.toggle('d-none', mode === 'list');
            listEl.classList.toggle('d-none', mode !== 'list');
        }
        toggleBtns.forEach(btn => {
            btn.classList.toggle('active', btn.dataset.viewToggle === mode);
        });
    };

    applyView(localStorage.getItem(storageKey) || 'grid');
    toggleBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const mode = btn.dataset.viewToggle;
            localStorage.setItem(storageKey, mode);
            applyView(mode);
        });
    });

    // Çoklu sürükle-bırak yükleme
    const dropzone = document.getElementById('dropzoneArea');
    const fileInput = document.getElementById('dropzoneInput');
    const filesList = document.getElementById('selectedFilesList');

    if (dropzone && fileInput) {
        const renderFiles = () => {
            if (!fileInput.files || fileInput.files.length === 0) {
                filesList.textContent = '';
                return;
            }
            const names = Array.from(fileInput.files).map(f => f.name);
            filesList.textContent = names.length + ' dosya seçildi: ' + names.join(', ');
        };

        dropzone.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', renderFiles);

        ['dragenter', 'dragover'].forEach(ev => {
            dropzone.addEventListener(ev, (e) => {
                e.preventDefault();
                dropzone.style.opacity = '0.8';
            });
        });
        ['dragleave', 'drop'].forEach(ev => {
            dropzone.addEventListener(ev, (e) => {
                e.preventDefault();
                dropzone.style.opacity = '1';
            });
        });
        dropzone.addEventListener('drop', (e) => {
            if (e.dataTransfer && e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                renderFiles();
            }
        });
    }
});
</script>
@endpush
