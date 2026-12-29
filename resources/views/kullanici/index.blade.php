@extends('layouts.app')
@section('title', 'Kullanıcı Yönetimi')
@section('content')
<x-page-header title="Kullanıcı Yönetimi" subtitle="Sisteme erişebilen kullanıcıları ve rollerini yönetin.">
    <x-slot:actions>
        @can('kullanici.create')<a href="{{ route('kullanici.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Yeni Kullanıcı</a>@endcan
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Ad veya e-posta ara…">
        <select name="role_id" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm roller</option>
            @foreach ($roles as $r)<option value="{{ $r->id }}" @selected(request('role_id') == $r->id)>{{ $r->name }}</option>@endforeach
        </select>
        <button class="btn btn-light"><i class="bi bi-search"></i></button>
    </form>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Kullanıcı</th><th>Rol</th><th>Durum</th><th>Son giriş</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td><div class="d-flex align-items-center gap-2"><span class="avatar">{{ $u->initials }}</span><div><div class="fw-semibold">{{ $u->name }}</div><small class="text-muted">{{ $u->email }}</small></div></div></td>
                    <td><x-badge tone="primary">{{ $u->role?->name ?? '—' }}</x-badge></td>
                    <td>@if($u->is_active)<x-badge tone="success">Aktif</x-badge>@else<x-badge tone="secondary">Pasif</x-badge>@endif</td>
                    <td class="text-muted">{{ $u->last_login_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td class="text-end text-nowrap">
                        @can('kullanici.update')<a href="{{ route('kullanici.edit', $u) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Düzenle"><i class="bi bi-pencil"></i></a>@endcan
                        @can('kullanici.delete')@if($u->id !== auth()->id())<x-delete-form :action="route('kullanici.destroy', $u)" message="Kullanıcı silinecek: {{ $u->name }}" />@endif @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty icon="bi-people" title="Kullanıcı bulunamadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())<div class="card-footer">{{ $users->links() }}</div>@endif
</div>
@endsection
