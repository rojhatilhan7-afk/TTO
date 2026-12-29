@extends('layouts.app')
@section('title', $user->exists ? 'Kullanıcıyı Düzenle' : 'Yeni Kullanıcı')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('kullanici.index') }}">Kullanıcı Yönetimi</a></li>
    <li class="breadcrumb-item active">{{ $user->exists ? 'Düzenle' : 'Yeni' }}</li>
@endsection
@section('content')
<x-page-header :title="$user->exists ? 'Kullanıcıyı Düzenle' : 'Yeni Kullanıcı'" />
<div class="card" style="max-width: 860px">
    <form method="POST" action="{{ $user->exists ? route('kullanici.update', $user) : route('kullanici.store') }}" class="card-body">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div class="row g-3">
            <x-field name="name" label="Ad Soyad" :value="$user->name" required />
            <x-field name="email" type="email" label="E-posta" :value="$user->email" required />
            <x-field name="phone" label="Telefon" :value="$user->phone" />
            <x-field name="role_id" type="select" label="Rol" :options="$roles->pluck('name', 'id')" :value="$user->role_id" required />
            <x-field name="password" type="password" label="Parola" :help="$user->exists ? 'Değiştirmek istemiyorsanız boş bırakın.' : 'En az 8 karakter, harf ve rakam içermeli.'" :required="! $user->exists" autocomplete="new-password" />
            <x-field name="password_confirmation" type="password" label="Parola (tekrar)" autocomplete="new-password" />
            <div class="col-md-6">
                <label class="form-label">Hesap durumu</label>
                <select name="is_active" class="form-select">
                    <option value="1" @selected(old('is_active', $user->is_active) == 1)>Aktif</option>
                    <option value="0" @selected(old('is_active', $user->is_active) == 0)>Pasif</option>
                </select>
            </div>
        </div>
        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary" type="submit">Kaydet</button>
            <a href="{{ route('kullanici.index') }}" class="btn btn-light">Vazgeç</a>
        </div>
    </form>
</div>
@endsection
