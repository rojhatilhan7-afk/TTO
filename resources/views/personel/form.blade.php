@extends('layouts.app')
@section('title', $personel->exists ? 'Personeli Düzenle' : 'Yeni Personel')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('personel.index') }}">Personel Yönetimi</a></li>
    @if ($personel->exists)
        <li class="breadcrumb-item"><a href="{{ route('personel.show', $personel) }}">{{ $personel->full_name }}</a></li>
        <li class="breadcrumb-item active">Düzenle</li>
    @else
        <li class="breadcrumb-item active">Yeni Personel</li>
    @endif
@endsection

@section('content')
<x-page-header :title="$personel->exists ? 'Personeli Düzenle: '.$personel->full_name : 'Yeni Personel'" subtitle="Temel personel bilgileri ve görev tanımı." />

<div class="card" style="max-width: 960px">
    <form method="POST" action="{{ $personel->exists ? route('personel.update', $personel) : route('personel.store') }}" enctype="multipart/form-data" class="card-body">
        @csrf
        @if ($personel->exists) @method('PUT') @endif

        <h6 class="section-title mb-3">Temel Bilgiler</h6>
        <div class="row g-3">
            <x-field name="first_name" label="Ad" :value="$personel->first_name" required />
            <x-field name="last_name" label="Soyad" :value="$personel->last_name" required />
            <x-field name="email" type="email" label="E-posta" :value="$personel->email" />
            <x-field name="phone" label="Telefon" :value="$personel->phone" />
            <x-field name="department" label="Departman / Birim" :value="$personel->department" />
            <x-field name="title" label="Unvan" :value="$personel->title" />
            <x-field name="duty" label="Görev" :value="$personel->duty" />
            <x-field name="status" type="select" label="Durum" :options="$statuses" :value="$personel->status ?? 'aktif'" required />
            <x-field name="start_date" type="date" label="İşe Başlama Tarihi" :value="$personel->start_date?->format('Y-m-d')" />
            <x-field name="end_date" type="date" label="Ayrılış Tarihi" :value="$personel->end_date?->format('Y-m-d')" />
            <x-field name="user_id" type="select" label="Bağlı Sistem Kullanıcısı" :options="$users" :value="$personel->user_id" empty="Bağlı değil" />

            <div class="col-md-6">
                <label class="form-label" for="f_photo">Profil Fotoğrafı</label>
                <input type="file" name="photo" id="f_photo" class="form-control @error('photo') is-invalid @enderror" accept=".jpg,.jpeg,.png,.webp">
                @error('photo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                <div class="form-text">JPG, PNG veya WEBP, en fazla 2 MB.</div>
                @if ($personel->exists && $personel->photo_path)
                    <div class="d-flex align-items-center gap-3 mt-2">
                        <img src="{{ route('personel.foto', $personel) }}" alt="{{ $personel->full_name }}" class="rounded-circle object-fit-cover" style="width:44px;height:44px;">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="remove_photo">
                            <label class="form-check-label small" for="remove_photo">Mevcut fotoğrafı kaldır</label>
                        </div>
                    </div>
                @endif
            </div>

            <x-field name="notes" type="textarea" label="Notlar" :value="$personel->notes" col="col-12" />
        </div>

        @can('personel.sensitive')
            <hr class="my-4">
            <h6 class="section-title mb-3"><i class="bi bi-shield-lock me-1"></i>Hassas Kişisel Bilgiler</h6>
            <div class="row g-3">
                <x-field name="national_id" label="T.C. Kimlik No" :value="$personel->national_id" help="Veritabanında şifreli olarak saklanır." />
                <x-field name="birth_date" type="date" label="Doğum Tarihi" :value="$personel->birth_date?->format('Y-m-d')" />
                <x-field name="emergency_contact" label="Acil Durum İletişim" :value="$personel->emergency_contact" col="col-12" placeholder="Ad Soyad · Yakınlık · Telefon" />
                <x-field name="address" type="textarea" label="Adres" :value="$personel->address" col="col-12" />
            </div>
        @endcan

        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Kaydet</button>
            <a href="{{ $personel->exists ? route('personel.show', $personel) : route('personel.index') }}" class="btn btn-light">Vazgeç</a>
        </div>
    </form>
</div>
@endsection
