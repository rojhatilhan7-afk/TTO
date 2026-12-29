@extends('layouts.app')
@section('title', 'Personel Yönetimi')

@section('content')
<x-page-header title="Personel Yönetimi" subtitle="Kurum personel kayıtlarını, görev geçmişlerini ve zimmet bilgilerini yönetin.">
    <x-slot:actions>
        @can('personel.create')
            <a href="{{ route('personel.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Yeni Personel</a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-people" label="Toplam Personel" :value="$stats['total']" tone="primary" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-person-check" label="Aktif" :value="$stats['aktif']" tone="success" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-calendar-check" label="İzinli" :value="$stats['izinli']" tone="info" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-person-dash" label="Pasif / Ayrıldı" :value="$stats['pasif']" tone="secondary" /></div>
</div>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Ad, soyad, departman, unvan ara…">
        <select name="department" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm departmanlar</option>
            @foreach ($departments as $dep)
                <option value="{{ $dep }}" @selected(request('department') === $dep)>{{ $dep }}</option>
            @endforeach
        </select>
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm durumlar</option>
            @foreach ($statuses as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
        @if (request()->hasAny(['q', 'department', 'status']) && (request('q') || request('department') || request('status')))
            <a href="{{ route('personel.index') }}" class="btn btn-outline-secondary">Temizle</a>
        @endif
    </form>

    <div class="table-responsive">
        <table class="table table-modern table-hover align-middle">
            <thead>
                <tr>
                    <th>Personel</th>
                    <th>Departman / Unvan</th>
                    <th>İletişim</th>
                    <th>Başlangıç</th>
                    <th>Durum</th>
                    <th class="text-end">İşlem</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($personnel as $p)
                <tr>
                    <td>
                        <a href="{{ route('personel.show', $p) }}" class="d-flex align-items-center gap-2 text-decoration-none">
                            @if ($p->photo_path)
                                <img src="{{ route('personel.foto', $p) }}" alt="{{ $p->full_name }}" class="rounded-circle object-fit-cover" style="width:36px;height:36px;">
                            @else
                                <span class="avatar">{{ $p->initials }}</span>
                            @endif
                            <div>
                                <div class="fw-semibold">{{ $p->full_name }}</div>
                                @if ($p->duty)<small class="text-muted">{{ $p->duty }}</small>@endif
                            </div>
                        </a>
                    </td>
                    <td>
                        <div>{{ $p->department ?: '—' }}</div>
                        @if ($p->title)<small class="text-muted">{{ $p->title }}</small>@endif
                    </td>
                    <td>
                        <div>{{ $p->email ?: '—' }}</div>
                        @if ($p->phone)<small class="text-muted">{{ $p->phone }}</small>@endif
                    </td>
                    <td class="text-muted">{{ $p->start_date?->format('d.m.Y') ?? '—' }}</td>
                    <td><x-badge :tone="$p->status_tone">{{ $p->status_label }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('personel.show', $p) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Profili Görüntüle"><i class="bi bi-eye"></i></a>
                        @can('personel.update')
                            <a href="{{ route('personel.edit', $p) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Düzenle"><i class="bi bi-pencil"></i></a>
                        @endcan
                        @can('personel.delete')
                            <x-delete-form :action="route('personel.destroy', $p)" message="Personel kaydı silinecek: {{ $p->full_name }}" />
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <x-empty icon="bi-people" title="Personel kaydı bulunamadı" text="Filtreleri değiştirin veya yeni bir personel ekleyin.">
                            @can('personel.create')
                                <a href="{{ route('personel.create') }}" class="btn btn-primary btn-sm mt-2"><i class="bi bi-plus-lg me-1"></i>Yeni Personel</a>
                            @endcan
                        </x-empty>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($personnel->hasPages())
        <div class="card-footer">{{ $personnel->links() }}</div>
    @endif
</div>
@endsection
