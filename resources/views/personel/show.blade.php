@extends('layouts.app')
@section('title', $personel->full_name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('personel.index') }}">Personel Yönetimi</a></li>
    <li class="breadcrumb-item active">{{ $personel->full_name }}</li>
@endsection

@section('content')
<x-page-header :title="$personel->full_name" :subtitle="collect([$personel->department, $personel->title])->filter()->implode(' · ')">
    <x-slot:actions>
        @can('personel.update')
            <a href="{{ route('personel.edit', $personel) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i>Düzenle</a>
        @endcan
        @can('personel.delete')
            <x-delete-form :action="route('personel.destroy', $personel)" message="Personel kaydı silinecek: {{ $personel->full_name }}" label="Sil" class="btn btn-outline-danger" />
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="card mb-4">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        @if ($personel->photo_path)
            <img src="{{ route('personel.foto', $personel) }}" alt="{{ $personel->full_name }}" class="rounded-circle object-fit-cover" style="width:72px;height:72px;">
        @else
            <span class="avatar" style="width:72px;height:72px;font-size:1.5rem;">{{ $personel->initials }}</span>
        @endif
        <div class="flex-grow-1">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h5 class="mb-0">{{ $personel->full_name }}</h5>
                <x-badge :tone="$personel->status_tone">{{ $personel->status_label }}</x-badge>
            </div>
            <div class="text-muted small">
                {{ collect([$personel->department, $personel->title, $personel->duty])->filter()->implode(' · ') ?: 'Görev bilgisi girilmemiş' }}
            </div>
            <div class="d-flex flex-wrap gap-3 mt-2 small text-muted">
                @if ($personel->email)<span><i class="bi bi-envelope me-1"></i>{{ $personel->email }}</span>@endif
                @if ($personel->phone)<span><i class="bi bi-telephone me-1"></i>{{ $personel->phone }}</span>@endif
                @if ($personel->start_date)<span><i class="bi bi-calendar3 me-1"></i>Başlangıç: {{ $personel->start_date->format('d.m.Y') }}</span>@endif
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header border-bottom-0 pb-0">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-genel" type="button" role="tab">
                    <i class="bi bi-person-vcard me-1"></i>Genel Bilgiler
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-gorev" type="button" role="tab">
                    <i class="bi bi-briefcase me-1"></i>Görev Geçmişi ({{ $personel->positionHistories->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-demirbas" type="button" role="tab">
                    <i class="bi bi-laptop me-1"></i>Zimmetli Demirbaşlar ({{ $assets->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-belge" type="button" role="tab">
                    <i class="bi bi-folder2-open me-1"></i>İlişkili Belgeler ({{ $documents->count() }})
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-gecmis" type="button" role="tab">
                    <i class="bi bi-clock-history me-1"></i>İşlem Geçmişi ({{ $logs->count() }})
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body tab-content">
        {{-- 1. Genel Bilgiler --}}
        <div class="tab-pane fade show active" id="tab-genel" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-6">
                    <h6 class="section-title mb-3">Kurumsal Bilgiler</h6>
                    <dl class="meta-list">
                        <dt>Ad Soyad</dt><dd>{{ $personel->full_name }}</dd>
                        <dt>Departman</dt><dd>{{ $personel->department ?: '—' }}</dd>
                        <dt>Unvan</dt><dd>{{ $personel->title ?: '—' }}</dd>
                        <dt>Görev</dt><dd>{{ $personel->duty ?: '—' }}</dd>
                        <dt>Durum</dt><dd><x-badge :tone="$personel->status_tone">{{ $personel->status_label }}</x-badge></dd>
                        <dt>İşe Başlama</dt><dd>{{ $personel->start_date?->format('d.m.Y') ?? '—' }}</dd>
                        <dt>Ayrılış Tarihi</dt><dd>{{ $personel->end_date?->format('d.m.Y') ?? '—' }}</dd>
                        <dt>Bağlı Kullanıcı</dt><dd>{{ $personel->user?->name ?? '—' }}</dd>
                        <dt>E-posta</dt><dd>{{ $personel->email ?: '—' }}</dd>
                        <dt>Telefon</dt><dd>{{ $personel->phone ?: '—' }}</dd>
                    </dl>
                    @if ($personel->notes)
                        <div class="mt-3 p-3 rounded" style="background:var(--tto-surface-2)">
                            <div class="small text-muted mb-1">Notlar</div>
                            <div style="white-space: pre-line;">{{ $personel->notes }}</div>
                        </div>
                    @endif
                </div>

                @can('personel.sensitive')
                    <div class="col-lg-6">
                        <h6 class="section-title mb-3"><i class="bi bi-shield-lock me-1"></i>Hassas Kişisel Bilgiler</h6>
                        <dl class="meta-list">
                            <dt>T.C. Kimlik No</dt>
                            <dd>
                                @if ($personel->national_id)
                                    <span title="Maskeli: {{ $personel->masked_national_id }}">{{ $personel->national_id }}</span>
                                @else
                                    —
                                @endif
                            </dd>
                            <dt>Doğum Tarihi</dt><dd>{{ $personel->birth_date?->format('d.m.Y') ?? '—' }}</dd>
                            <dt>Acil Durum İletişim</dt><dd>{{ $personel->emergency_contact ?: '—' }}</dd>
                            <dt>Adres</dt><dd style="white-space: pre-line;">{{ $personel->address ?: '—' }}</dd>
                        </dl>
                    </div>
                @endcan
            </div>
        </div>

        {{-- 2. Görev Geçmişi --}}
        <div class="tab-pane fade" id="tab-gorev" role="tabpanel">
            @if ($personel->positionHistories->isEmpty())
                <x-empty icon="bi-briefcase" title="Görev geçmişi kaydı yok" />
            @else
                <div class="table-responsive">
                    <table class="table table-modern table-hover">
                        <thead>
                            <tr>
                                <th>Departman</th>
                                <th>Unvan</th>
                                <th>Görev</th>
                                <th>Başlangıç</th>
                                <th>Bitiş</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($personel->positionHistories as $h)
                            <tr>
                                <td>{{ $h->department ?: '—' }}</td>
                                <td>{{ $h->title ?: '—' }}</td>
                                <td>{{ $h->duty ?: '—' }}</td>
                                <td>{{ $h->start_date?->format('d.m.Y') ?? '—' }}</td>
                                <td>
                                    @if ($h->end_date)
                                        {{ $h->end_date->format('d.m.Y') }}
                                    @else
                                        <x-badge tone="success">Devam ediyor</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- 3. Zimmetli Demirbaşlar --}}
        <div class="tab-pane fade" id="tab-demirbas" role="tabpanel">
            @if ($assets->isEmpty())
                <x-empty icon="bi-laptop" title="Zimmetli demirbaş bulunmuyor" text="Bu personele atanmış aktif bir demirbaş kaydı yok." />
            @else
                <div class="table-responsive">
                    <table class="table table-modern table-hover">
                        <thead>
                            <tr>
                                <th>Demirbaş</th>
                                <th>Kod / Seri No</th>
                                <th>Durum</th>
                                <th class="text-end">Detay</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($assets as $asset)
                            <tr>
                                <td class="fw-semibold">{{ $asset->name ?? $asset->title ?? ('Demirbaş #'.$asset->id) }}</td>
                                <td class="text-muted">{{ $asset->asset_code ?? $asset->code ?? $asset->serial_number ?? '—' }}</td>
                                <td><x-badge tone="primary">{{ $asset->status ?? 'Zimmetli' }}</x-badge></td>
                                <td class="text-end">
                                    @if (Route::has('demirbas.show'))
                                        <a href="{{ route('demirbas.show', $asset) }}" class="btn btn-sm btn-outline-secondary">Görüntüle</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- 4. İlişkili Belgeler --}}
        <div class="tab-pane fade" id="tab-belge" role="tabpanel">
            @if (Route::has('dosya.index'))
                <div class="d-flex justify-content-end mb-3">
                    <a href="{{ route('dosya.index', ['attachable_type' => 'personel', 'attachable_id' => $personel->id]) }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-upload me-1"></i>Belge Ekle / Yönet
                    </a>
                </div>
            @endif
            @if ($documents->isEmpty())
                <x-empty icon="bi-folder2-open" title="İlişkili belge bulunmuyor" text="Bu personele eklenmiş belge kaydı yok." />
            @else
                <div class="table-responsive">
                    <table class="table table-modern table-hover">
                        <thead>
                            <tr>
                                <th>Belge Adı</th>
                                <th>Tarih</th>
                                <th class="text-end">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($documents as $doc)
                            <tr>
                                <td class="fw-semibold">{{ $doc->title ?? $doc->original_name ?? ('Belge #'.$doc->id) }}</td>
                                <td class="text-muted">{{ $doc->created_at?->format('d.m.Y H:i') ?? '—' }}</td>
                                <td class="text-end">
                                    @if (Route::has('dosya.download'))
                                        <a href="{{ route('dosya.download', $doc) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download me-1"></i>İndir</a>
                                    @elseif (Route::has('dosya.show'))
                                        <a href="{{ route('dosya.show', $doc) }}" class="btn btn-sm btn-outline-secondary">Görüntüle</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- 5. İşlem Geçmişi --}}
        <div class="tab-pane fade" id="tab-gecmis" role="tabpanel">
            @if ($logs->isEmpty())
                <x-empty icon="bi-clock-history" title="İşlem geçmişi bulunmuyor" />
            @else
                <div class="table-responsive">
                    <table class="table table-modern table-hover">
                        <thead>
                            <tr>
                                <th>Tarih</th>
                                <th>Kullanıcı</th>
                                <th>İşlem</th>
                                <th>Açıklama</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="text-muted text-nowrap">{{ $log->created_at?->format('d.m.Y H:i') }}</td>
                                <td>{{ $log->user_name }}</td>
                                <td><x-badge tone="secondary">{{ $log->action_label }}</x-badge></td>
                                <td>{{ $log->description }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
