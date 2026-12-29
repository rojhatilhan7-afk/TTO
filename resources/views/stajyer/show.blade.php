@extends('layouts.app')
@section('title', $stajyer->full_name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('stajyer.index') }}">Stajyer Takibi</a></li>
    <li class="breadcrumb-item active">{{ $stajyer->full_name }}</li>
@endsection

@section('content')
<x-page-header :title="$stajyer->full_name" :subtitle="$stajyer->university.' · '.$stajyer->department">
    <x-slot:actions>
        @if ($stajyer->status === 'tamamlandi')
            <a href="{{ route('stajyer.tamamlama-belgesi', $stajyer) }}" target="_blank" class="btn btn-success">
                <i class="bi bi-file-earmark-pdf me-1"></i>Tamamlama Belgesi (PDF)
            </a>
        @endif
        @can('stajyer.update')
            <a href="{{ route('stajyer.edit', $stajyer) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1"></i>Düzenle</a>
        @endcan
        @can('stajyer.delete')
            <x-delete-form :action="route('stajyer.destroy', $stajyer)" message="Stajyer kaydı silinecek: {{ $stajyer->full_name }}" label="Sil" class="btn btn-outline-danger" />
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-flag" label="Durum" :value="$stajyer->status_label" :tone="$stajyer->status_tone" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-calendar2-check" label="Devam Oranı" :value="$attendanceSummary['rate'] !== null ? '%'.$attendanceSummary['rate'] : '—'" tone="primary" :hint="$attendanceSummary['total'].' kayıt'" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-journal-text" label="Faaliyet Sayısı" :value="$stajyer->activities->count()" tone="info" :hint="number_format($totalActivityHours, 1, ',', '.').' saat'" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card icon="bi-calendar-range" label="Staj Süresi" :value="$stajyer->start_date && $stajyer->end_date ? ($stajyer->start_date->diffInDays($stajyer->end_date) + 1).' gün' : '—'" tone="secondary" :hint="$stajyer->start_date?->format('d.m.Y').' – '.$stajyer->end_date?->format('d.m.Y')" />
    </div>
</div>

{{-- Hızlı Durum Geçişi --}}
@can('stajyer.update')
    @if (! empty($allowedTransitions))
        <div class="card mb-4">
            <div class="card-body">
                <h6 class="section-title mb-3">Durum Akışı ve Karar İşlemleri</h6>
                <form method="POST" action="{{ route('stajyer.durum', $stajyer) }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1" for="decision_note">Karar / Geçiş Notu (isteğe bağlı)</label>
                        <input type="text" name="decision_note" id="decision_note" class="form-control form-control-sm" value="{{ old('decision_note', $stajyer->decision_note) }}" placeholder="Kabul, ret veya durum değişikliği açıklaması…">
                    </div>
                    <div class="col-md-6 d-flex flex-wrap gap-2">
                        @foreach ($allowedTransitions as $nextStatus)
                            @php
                                $btnClass = match ($nextStatus) {
                                    'kabul_edildi', 'tamamlandi', 'devam_ediyor' => 'btn-success',
                                    'reddedildi' => 'btn-danger',
                                    'ayrildi' => 'btn-warning',
                                    default => 'btn-primary',
                                };
                            @endphp
                            <button type="submit" name="status" value="{{ $nextStatus }}" class="btn btn-sm {{ $btnClass }}">
                                {{ $statuses[$nextStatus] ?? $nextStatus }}
                            </button>
                        @endforeach
                    </div>
                </form>
            </div>
        </div>
    @endif
@endcan

<div class="row g-4">
    {{-- Sol sütun: Genel bilgiler + Devam özeti --}}
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header"><h6 class="mb-0">Stajyer Bilgileri</h6></div>
            <div class="card-body">
                <dl class="meta-list">
                    <dt>Ad Soyad</dt><dd>{{ $stajyer->full_name }}</dd>
                    <dt>Üniversite</dt><dd>{{ $stajyer->university }}</dd>
                    <dt>Fakülte</dt><dd>{{ $stajyer->faculty ?: '—' }}</dd>
                    <dt>Bölüm</dt><dd>{{ $stajyer->department }}</dd>
                    <dt>Sınıf</dt><dd>{{ $stajyer->grade ?: '—' }}</dd>
                    <dt>Staj Türü</dt><dd><x-badge tone="secondary">{{ $stajyer->type_label }}</x-badge></dd>
                    <dt>Tarih Aralığı</dt><dd>{{ $stajyer->start_date?->format('d.m.Y') }} – {{ $stajyer->end_date?->format('d.m.Y') }}</dd>
                    <dt>Sorumlu</dt>
                    <dd>
                        @if ($stajyer->supervisor)
                            <a href="{{ route('personel.show', $stajyer->supervisor) }}">{{ $stajyer->supervisor->full_name }}</a>
                        @else
                            —
                        @endif
                    </dd>
                    <dt>Görev Alanı</dt><dd>{{ $stajyer->duty_area ?: '—' }}</dd>
                    <dt>E-posta</dt><dd>{{ $stajyer->email ?: '—' }}</dd>
                    <dt>Telefon</dt><dd>{{ $stajyer->phone ?: '—' }}</dd>
                    <dt>Durum</dt><dd><x-badge :tone="$stajyer->status_tone">{{ $stajyer->status_label }}</x-badge></dd>
                </dl>

                @if ($stajyer->decision_note)
                    <div class="mt-3 p-3 rounded" style="background:var(--tto-surface-2)">
                        <div class="small text-muted mb-1">Karar Notu</div>
                        <div style="white-space: pre-line;">{{ $stajyer->decision_note }}</div>
                    </div>
                @endif

                @if ($stajyer->notes)
                    <div class="mt-3 p-3 rounded" style="background:var(--tto-surface-2)">
                        <div class="small text-muted mb-1">Notlar</div>
                        <div style="white-space: pre-line;">{{ $stajyer->notes }}</div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Devam Özeti --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Devam Özeti</h6>
                <a href="{{ route('stajyer.devam') }}" class="btn btn-sm btn-outline-secondary">Devam Çizelgesi</a>
            </div>
            <div class="card-body">
                <div class="row text-center g-2 mb-3">
                    <div class="col-3"><div class="p-2 rounded" style="background:var(--tto-surface-2)"><div class="fw-bold text-success">{{ $attendanceSummary['geldi'] }}</div><small class="text-muted">Geldi</small></div></div>
                    <div class="col-3"><div class="p-2 rounded" style="background:var(--tto-surface-2)"><div class="fw-bold text-warning">{{ $attendanceSummary['gec'] }}</div><small class="text-muted">Geç</small></div></div>
                    <div class="col-3"><div class="p-2 rounded" style="background:var(--tto-surface-2)"><div class="fw-bold text-info">{{ $attendanceSummary['izinli'] }}</div><small class="text-muted">İzinli</small></div></div>
                    <div class="col-3"><div class="p-2 rounded" style="background:var(--tto-surface-2)"><div class="fw-bold text-danger">{{ $attendanceSummary['gelmedi'] }}</div><small class="text-muted">Gelmedi</small></div></div>
                </div>
                @if ($stajyer->attendances->isEmpty())
                    <x-empty icon="bi-calendar-x" title="Devam kaydı yok" />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-modern mb-0">
                            <thead><tr><th>Tarih</th><th>Durum</th><th>Not</th></tr></thead>
                            <tbody>
                            @foreach ($stajyer->attendances->take(10) as $att)
                                <tr>
                                    <td class="text-nowrap">{{ $att->date?->format('d.m.Y') }}</td>
                                    <td><x-badge :tone="$att->status_tone">{{ $att->status_label }}</x-badge></td>
                                    <td class="text-muted small">{{ $att->note ?: '—' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Sağ sütun: Faaliyetler + Belgeler + İşlem Geçmişi --}}
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">Faaliyet Kayıtları</h6>
                <span class="small text-muted">Toplam {{ number_format($totalActivityHours, 1, ',', '.') }} saat</span>
            </div>
            <div class="card-body">
                @can('stajyer.update')
                    <form method="POST" action="{{ route('stajyer.faaliyet.store', $stajyer) }}" class="p-3 rounded mb-4" style="background:var(--tto-surface-2)">
                        @csrf
                        <div class="row g-2">
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Tarih *</label>
                                <input type="date" name="date" class="form-control form-control-sm @error('date') is-invalid @enderror" value="{{ old('date', today()->toDateString()) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small mb-1">Faaliyet Başlığı *</label>
                                <input type="text" name="title" class="form-control form-control-sm @error('title') is-invalid @enderror" value="{{ old('title') }}" placeholder="Yapılan çalışma…" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-1">Süre (Saat)</label>
                                <input type="number" name="hours" step="0.5" min="0" max="999" class="form-control form-control-sm @error('hours') is-invalid @enderror" value="{{ old('hours') }}" placeholder="Örn. 4">
                            </div>
                            <div class="col-12">
                                <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Açıklama (isteğe bağlı)…">{{ old('description') }}</textarea>
                            </div>
                            <div class="col-12 text-end">
                                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Faaliyet Ekle</button>
                            </div>
                        </div>
                    </form>
                @endcan

                @if ($stajyer->activities->isEmpty())
                    <x-empty icon="bi-journal-text" title="Faaliyet kaydı bulunmuyor" />
                @else
                    <div class="table-responsive">
                        <table class="table table-modern table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Tarih</th>
                                    <th>Faaliyet</th>
                                    <th class="text-end">Saat</th>
                                    @can('stajyer.update')<th class="text-end">İşlem</th>@endcan
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($stajyer->activities as $act)
                                <tr>
                                    <td class="text-nowrap text-muted">{{ $act->date?->format('d.m.Y') }}</td>
                                    <td>
                                        <div class="fw-semibold">{{ $act->title }}</div>
                                        @if ($act->description)<small class="text-muted">{{ $act->description }}</small>@endif
                                    </td>
                                    <td class="text-end text-nowrap">{{ $act->hours !== null ? number_format((float) $act->hours, 1, ',', '.') : '—' }}</td>
                                    @can('stajyer.update')
                                        <td class="text-end">
                                            <x-delete-form :action="route('stajyer.faaliyet.destroy', [$stajyer, $act])" message="Faaliyet kaydı silinecek: {{ $act->title }}" />
                                        </td>
                                    @endcan
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Belge Arşivi --}}
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0">İlişkili Belgeler ({{ $documents->count() }})</h6>
                @if (Route::has('dosya.index'))
                    <a href="{{ route('dosya.index', ['attachable_type' => 'stajyer', 'attachable_id' => $stajyer->id]) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-upload me-1"></i>Belge Ekle / Yönet
                    </a>
                @endif
            </div>
            <div class="card-body">
                @if ($documents->isEmpty())
                    <x-empty icon="bi-folder2-open" title="İlişkili belge bulunmuyor" />
                @else
                    <div class="table-responsive">
                        <table class="table table-modern table-sm mb-0">
                            <thead><tr><th>Belge</th><th>Tarih</th><th class="text-end">İşlem</th></tr></thead>
                            <tbody>
                            @foreach ($documents as $doc)
                                <tr>
                                    <td class="fw-semibold">{{ $doc->title ?? $doc->original_name ?? ('Belge #'.$doc->id) }}</td>
                                    <td class="text-muted">{{ $doc->created_at?->format('d.m.Y') }}</td>
                                    <td class="text-end">
                                        @if (Route::has('dosya.download'))
                                            <a href="{{ route('dosya.download', $doc) }}" class="btn btn-sm btn-outline-secondary">İndir</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- İşlem Geçmişi --}}
        <div class="card">
            <div class="card-header"><h6 class="mb-0">İşlem Geçmişi</h6></div>
            <div class="card-body">
                @if ($logs->isEmpty())
                    <x-empty icon="bi-clock-history" title="İşlem geçmişi bulunmuyor" />
                @else
                    <div class="table-responsive">
                        <table class="table table-modern table-sm mb-0">
                            <thead><tr><th>Tarih</th><th>Kullanıcı</th><th>Açıklama</th></tr></thead>
                            <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="text-muted text-nowrap">{{ $log->created_at?->format('d.m.Y H:i') }}</td>
                                    <td>{{ $log->user_name }}</td>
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
</div>
@endsection
