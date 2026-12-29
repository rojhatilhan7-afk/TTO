@extends('layouts.app')
@section('title', 'Stajyer Takibi')

@section('content')
<x-page-header title="Stajyer Takibi" subtitle="Staj başvurularını, süreç durumlarını, devam çizelgesini ve faaliyetleri yönetin.">
    <x-slot:actions>
        <a href="{{ route('stajyer.devam') }}" class="btn btn-outline-secondary"><i class="bi bi-calendar2-check me-1"></i>Devam Çizelgesi</a>
        <a href="{{ route('stajyer.takvim') }}" class="btn btn-outline-secondary"><i class="bi bi-calendar3 me-1"></i>Staj Takvimi</a>
        @can('stajyer.create')
            <a href="{{ route('stajyer.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Yeni Stajyer</a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-mortarboard" label="Toplam Stajyer" :value="$stats['total']" tone="primary" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-person-workspace" label="Aktif Stajyer" :value="$stats['active']" tone="success" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-hourglass-split" label="Yaklaşan Bitiş (≤7 gün)" :value="$stats['ending_soon']" tone="warning" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card icon="bi-award" label="Tamamlanan" :value="$stats['completed']" tone="info" /></div>
</div>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Ad, üniversite, bölüm, görev alanı ara…">
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm durumlar</option>
            @foreach ($statuses as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="type" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm türler</option>
            @foreach ($types as $key => $label)
                <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="supervisor_id" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm sorumlular</option>
            @foreach ($supervisors as $id => $name)
                <option value="{{ $id }}" @selected((string) request('supervisor_id') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
        @if (request()->hasAny(['q', 'status', 'type', 'supervisor_id']) && (request('q') || request('status') || request('type') || request('supervisor_id')))
            <a href="{{ route('stajyer.index') }}" class="btn btn-outline-secondary">Temizle</a>
        @endif
    </form>

    <div class="table-responsive">
        <table class="table table-modern table-hover align-middle">
            <thead>
                <tr>
                    <th>Stajyer</th>
                    <th>Üniversite / Bölüm</th>
                    <th>Tür</th>
                    <th>Tarih Aralığı</th>
                    <th>Sorumlu</th>
                    <th>Durum</th>
                    <th class="text-end">İşlem</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($interns as $intern)
                <tr>
                    <td>
                        <a href="{{ route('stajyer.show', $intern) }}" class="fw-semibold text-decoration-none">{{ $intern->full_name }}</a>
                        @if ($intern->duty_area)
                            <div><small class="text-muted">{{ $intern->duty_area }}</small></div>
                        @endif
                    </td>
                    <td>
                        <div>{{ $intern->university }}</div>
                        <small class="text-muted">{{ $intern->department }}@if($intern->grade) · {{ $intern->grade }}@endif</small>
                    </td>
                    <td><x-badge tone="secondary">{{ $intern->type_label }}</x-badge></td>
                    <td class="text-nowrap">
                        <div>{{ $intern->start_date?->format('d.m.Y') }} – {{ $intern->end_date?->format('d.m.Y') }}</div>
                        @if ($intern->isEndingSoon())
                            <x-badge tone="warning" icon="bi-clock me-1">Bitiş yaklaşıyor</x-badge>
                        @endif
                    </td>
                    <td>{{ $intern->supervisor?->full_name ?? '—' }}</td>
                    <td><x-badge :tone="$intern->status_tone">{{ $intern->status_label }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('stajyer.show', $intern) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Detay"><i class="bi bi-eye"></i></a>
                        @can('stajyer.update')
                            <a href="{{ route('stajyer.edit', $intern) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Düzenle"><i class="bi bi-pencil"></i></a>
                        @endcan
                        @can('stajyer.delete')
                            <x-delete-form :action="route('stajyer.destroy', $intern)" message="Stajyer kaydı silinecek: {{ $intern->full_name }}" />
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-empty icon="bi-mortarboard" title="Stajyer kaydı bulunamadı" text="Yeni bir stajyer başvurusu veya kaydı ekleyin.">
                            @can('stajyer.create')
                                <a href="{{ route('stajyer.create') }}" class="btn btn-primary btn-sm mt-2"><i class="bi bi-plus-lg me-1"></i>Yeni Stajyer</a>
                            @endcan
                        </x-empty>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($interns->hasPages())
        <div class="card-footer">{{ $interns->links() }}</div>
    @endif
</div>
@endsection
