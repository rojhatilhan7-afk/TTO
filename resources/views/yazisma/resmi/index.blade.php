@extends('layouts.app')
@section('title', $direction === 'expected' ? 'Beklenen Resmî Yazılar' : 'Gönderilen Resmî Yazılar')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item active">{{ $direction === 'expected' ? 'Beklenen Resmî Yazılar' : 'Gönderilen Resmî Yazılar' }}</li>
@endsection

@section('content')
<x-page-header :title="$direction === 'expected' ? 'Beklenen Resmî Yazılar' : 'Gönderilen Resmî Yazılar'" :subtitle="$direction === 'expected' ? 'Diğer kurumlardan beklenen resmî yazılar ve cevap takibi.' : 'TTO tarafından diğer kurumlara gönderilen resmî yazılar.'">
    <x-slot:actions>
        @can('correspondence.create')
            <a href="{{ route($direction === 'expected' ? 'yazisma.beklenen.create' : 'yazisma.gonderilen.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Kayıt</a>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Takip no, kurum, kişi veya konu ara…">
        <select name="status" class="form-select"><option value="">Tüm durumlar</option>@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="priority" class="form-select"><option value="">Tüm öncelikler</option>@foreach($priorities as $k => $v)<option value="{{ $k }}" @selected(request('priority') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="personnel_id" class="form-select"><option value="">Sorumlu personel</option>@foreach($personnel as $p)<option value="{{ $p->id }}" @selected(request('personnel_id') == $p->id)>{{ $p->full_name }}</option>@endforeach</select>
        <button class="btn btn-primary"><i class="bi bi-funnel"></i>Filtrele</button>
    </form>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Takip No</th><th>Kurum</th><th>Konu</th><th>Sorumlu</th><th>Son Tarih</th><th>Öncelik</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td>
                        <a href="{{ route($direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item) }}" class="fw-semibold">
                            @if($item->is_private)<i class="bi bi-lock-fill text-warning me-1"></i>@endif
                            {{ $item->tracking_no }}
                        </a>
                    </td>
                    <td>{{ $item->institution }}</td>
                    <td>{{ $item->subject }}</td>
                    <td class="small">{{ $item->responsible?->full_name ?? '—' }}</td>
                    <td class="text-nowrap small">
                        @if ($item->due_date)
                            {{ $item->due_date->format('d.m.Y') }}
                            @if ($item->is_overdue)<x-badge tone="danger" class="ms-1">+{{ $item->overdue_days }}g</x-badge>@endif
                        @else — @endif
                    </td>
                    <td><x-badge :tone="in_array($item->priority, ['acil','yuksek']) ? 'danger' : 'secondary'">{{ $priorities[$item->priority] ?? $item->priority }}</x-badge></td>
                    <td><x-badge :tone="$item->status === 'sonuclandirildi' ? 'success' : ($item->is_overdue ? 'danger' : 'secondary')">{{ $item->status_label }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route($direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item) }}" class="btn btn-sm btn-light">Detay</a>
                        @can('correspondence.update')<a href="{{ route($direction === 'expected' ? 'yazisma.beklenen.edit' : 'yazisma.gonderilen.edit', $item) }}" class="btn btn-sm btn-light btn-icon"><i class="bi bi-pencil"></i></a>@endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty icon="bi-file-earmark-text" title="Resmî yazı kaydı bulunamadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif
</div>
@endsection
