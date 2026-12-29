@extends('layouts.app')
@section('title', 'Destek Talepleri')
@section('content')
<x-page-header title="Destek Talepleri" subtitle="Akademisyen, firma ve girişimcilerin destek başvuruları.">
    <x-slot:actions>@can('destek.create')<a href="{{ route('destek.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Talep</a>@endcan</x-slot:actions>
</x-page-header>
<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="No, başlık veya başvuran ara…">
        <select name="category" class="form-select"><option value="">Tüm kategoriler</option>@foreach($categories as $k => $v)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="status" class="form-select"><option value="">Tüm durumlar</option>@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-primary">Filtrele</button>
    </form>
    <div class="table-responsive"><table class="table table-modern table-hover">
        <thead><tr><th>Talep No / Başlık</th><th>Başvuran</th><th>Kategori</th><th>Sorumlu</th><th>Öncelik</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
        <tbody>
        @forelse($items as $r)
            <tr>
                <td><a href="{{ route('destek.show', $r) }}" class="fw-semibold">{{ $r->request_no }} · {{ $r->title }}</a></td>
                <td class="small">{{ $r->requester_name }}</td>
                <td><x-badge tone="secondary">{{ $categories[$r->category] ?? $r->category }}</x-badge></td>
                <td class="small">{{ $r->responsible?->full_name ?? '—' }}</td>
                <td><x-badge :tone="in_array($r->priority, ['acil','yuksek']) ? 'danger' : 'secondary'">{{ $priorities[$r->priority] ?? $r->priority }}</x-badge></td>
                <td><x-badge :tone="$r->status === 'tamamlandi' ? 'success' : 'secondary'">{{ $statuses[$r->status] ?? $r->status }}</x-badge></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('destek.show', $r) }}" class="btn btn-sm btn-light">Detay</a>
                    @can('destek.update')<a href="{{ route('destek.edit', $r) }}" class="btn btn-sm btn-light btn-icon"><i class="bi bi-pencil"></i></a>@endcan
                    @can('destek.delete')<x-delete-form :action="route('destek.destroy', $r)" message="Talep silinecek." />@endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty icon="bi-headset" title="Destek talebi yok" /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif
</div>
@endsection
