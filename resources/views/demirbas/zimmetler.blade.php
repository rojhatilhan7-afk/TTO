@extends('layouts.app')
@section('title', 'Zimmet Kayıtları')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('demirbas.index') }}">Demirbaş Yönetimi</a></li>
    <li class="breadcrumb-item active">Zimmet Kayıtları</li>
@endsection
@section('content')
<x-page-header title="Zimmet Kayıtları" subtitle="Tüm aktif ve iade edilmiş demirbaş zimmetlerinin listesi.">
    <x-slot:actions>
        <a href="{{ route('demirbas.index') }}" class="btn btn-light"><i class="bi bi-laptop me-1"></i>Demirbaşlara Dön</a>
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Demirbaş veya personel ara…">
        <select name="personnel_id" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm personeller</option>
            @foreach ($personnel as $p)
                <option value="{{ $p->id }}" @selected((string) request('personnel_id') === (string) $p->id)>{{ $p->full_name }}</option>
            @endforeach
        </select>
        <select name="state" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm durumlar</option>
            <option value="aktif" @selected(request('state') === 'aktif')>Aktif Zimmet</option>
            <option value="iade" @selected(request('state') === 'iade')>İade Edildi</option>
        </select>
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
        @if (request()->hasAny(['q', 'personnel_id', 'state']))
            <a href="{{ route('demirbas.zimmetler') }}" class="btn btn-light"><i class="bi bi-x-lg"></i></a>
        @endif
    </form>

    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead>
                <tr>
                    <th>Demirbaş</th>
                    <th>Personel</th>
                    <th>Zimmet Tarihi</th>
                    <th>İade Tarihi</th>
                    <th>Teslim Eden</th>
                    <th class="text-end">Tutanak</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($assignments as $a)
                <tr>
                    <td>
                        @if ($a->asset)
                            <a href="{{ route('demirbas.show', $a->asset) }}" class="fw-semibold text-decoration-none">{{ $a->asset->name }}</a>
                            <div class="small text-muted"><code>{{ $a->asset->asset_no }}</code></div>
                        @else
                            —
                        @endif
                    </td>
                    <td class="fw-semibold">{{ $a->personnel?->full_name ?? '—' }}</td>
                    <td class="small text-nowrap">{{ $a->assigned_at?->format('d.m.Y H:i') }}</td>
                    <td class="small text-nowrap">
                        @if ($a->returned_at)
                            {{ $a->returned_at->format('d.m.Y H:i') }}
                        @else
                            <x-badge tone="primary">Aktif</x-badge>
                        @endif
                    </td>
                    <td class="small">{{ $a->assignedBy?->name ?? '—' }}</td>
                    <td class="text-end text-nowrap">
                        @if ($a->asset)
                            <a href="{{ route('demirbas.tutanak', [$a->asset, $a]) }}" class="btn btn-sm btn-outline-secondary btn-icon" target="_blank" title="PDF Tutanak"><i class="bi bi-file-earmark-pdf"></i></a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-person-badge" title="Zimmet kaydı bulunamadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($assignments->hasPages())
        <div class="card-footer">{{ $assignments->links() }}</div>
    @endif
</div>
@endsection
