@extends('layouts.app')
@section('title', 'Profilim')
@section('content')
<x-page-header title="Profilim" subtitle="Hesap bilgilerinizi ve parolanızı güncelleyin." />
<div class="card" style="max-width: 760px">
    <form method="POST" action="{{ route('profil.update') }}" class="card-body">
        @csrf @method('PUT')
        <div class="d-flex align-items-center gap-3 mb-4">
            <span class="avatar avatar-lg">{{ $user->initials }}</span>
            <div><div class="fw-semibold fs-6">{{ $user->name }}</div><div class="text-muted">{{ $user->email }} · {{ $user->role?->name }}</div></div>
        </div>
        <div class="row g-3">
            <x-field name="name" label="Ad Soyad" :value="$user->name" required />
            <x-field name="phone" label="Telefon" :value="$user->phone" />
        </div>
        <hr class="my-4">
        <div class="section-title">Parola değiştir</div>
        <div class="row g-3">
            <x-field name="current_password" type="password" label="Mevcut parola" col="col-md-4" autocomplete="current-password" />
            <x-field name="password" type="password" label="Yeni parola" col="col-md-4" autocomplete="new-password" />
            <x-field name="password_confirmation" type="password" label="Yeni parola (tekrar)" col="col-md-4" autocomplete="new-password" />
        </div>
        <button class="btn btn-primary mt-4" type="submit">Kaydet</button>
    </form>
</div>
@endsection
