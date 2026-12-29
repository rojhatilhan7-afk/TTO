@extends('layouts.app')
@section('title', $role->exists ? 'Rolü Düzenle' : 'Yeni Rol')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('rol.index') }}">Rol ve Yetkiler</a></li>
    <li class="breadcrumb-item active">{{ $role->exists ? 'Düzenle' : 'Yeni' }}</li>
@endsection
@section('content')
<x-page-header :title="$role->exists ? $role->name.' — Yetkiler' : 'Yeni Rol'" />
<form method="POST" action="{{ $role->exists ? route('rol.update', $role) : route('rol.store') }}">
    @csrf
    @if ($role->exists) @method('PUT') @endif
    <div class="card mb-3"><div class="card-body"><div class="row g-3">
        <x-field name="name" label="Rol adı" :value="$role->name" required />
        <x-field name="description" label="Açıklama" :value="$role->description" />
    </div></div></div>

    <div class="row g-3">
        @foreach ($modules as $module => $def)
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>{{ $def['label'] }}</span>
                        <button type="button" class="btn btn-sm btn-link p-0" onclick="this.closest('.card').querySelectorAll('input[type=checkbox]').forEach(c => c.checked = !c.checked)">Tümünü seç / kaldır</button>
                    </div>
                    <div class="card-body">
                        @foreach ($def['permissions'] as $action => $label)
                            @php($key = "$module.$action")
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $key }}" id="p_{{ $module }}_{{ $action }}" @checked(in_array($key, old('permissions', $selected)))>
                                <label class="form-check-label" for="p_{{ $module }}_{{ $action }}">{{ $label }} <code class="small text-muted">{{ $key }}</code></label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary" type="submit">Kaydet</button>
        <a href="{{ route('rol.index') }}" class="btn btn-light">Vazgeç</a>
    </div>
</form>
@endsection
