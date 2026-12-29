@extends('layouts.app')
@section('title', 'Rol ve Yetkiler')
@section('content')
<x-page-header title="Rol ve Yetkiler" subtitle="Roller modül ve işlem bazında yetkilendirilir; yetkiler sunucu tarafında zorunlu olarak denetlenir.">
    <x-slot:actions>
        @can('rol.manage')<a href="{{ route('rol.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Yeni Rol</a>@endcan
    </x-slot:actions>
</x-page-header>
<div class="row g-3">
    @foreach ($roles as $role)
        <div class="col-md-6 col-xl-3">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="stat-icon tone-primary"><i class="bi bi-shield-check"></i></span>
                        @if ($role->is_system)<x-badge tone="secondary">Sistem</x-badge>@endif
                    </div>
                    <h6 class="mb-1">{{ $role->name }}</h6>
                    <p class="text-muted small flex-grow-1">{{ $role->description }}</p>
                    <div class="small text-muted mb-3"><i class="bi bi-people me-1"></i>{{ $role->users_count }} kullanıcı · <i class="bi bi-key me-1"></i>{{ $role->slug === 'super-admin' ? 'Tüm' : $role->permissions_count }} yetki</div>
                    @can('rol.manage')
                        <div class="d-flex gap-2">
                            @if ($role->slug !== 'super-admin')<a href="{{ route('rol.edit', $role) }}" class="btn btn-sm btn-outline-secondary flex-grow-1">Yetkileri Düzenle</a>@endif
                            @unless ($role->is_system)<x-delete-form :action="route('rol.destroy', $role)" message="Rol silinecek: {{ $role->name }}" />@endunless
                        </div>
                    @endcan
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
