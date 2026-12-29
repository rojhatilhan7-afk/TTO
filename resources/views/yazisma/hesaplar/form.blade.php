@extends('layouts.app')
@section('title', $account->exists ? 'E-Posta Hesabını Düzenle' : 'Yeni E-Posta Hesabı')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item"><a href="{{ route('yazisma.hesaplar.index') }}">Hesaplar</a></li>
    <li class="breadcrumb-item active">{{ $account->exists ? 'Düzenle' : 'Yeni' }}</li>
@endsection

@section('content')
<x-page-header :title="$account->exists ? 'E-Posta Hesabını Düzenle' : 'Yeni E-Posta Hesabı'" subtitle="Sağlayıcı bilgileri şifrelenerek saklanır." />
<div class="card" style="max-width: 880px">
    <form method="POST" action="{{ $account->exists ? route('yazisma.hesaplar.update', $account) : route('yazisma.hesaplar.store') }}" class="card-body">
        @csrf @if($account->exists) @method('PUT') @endif
        <div class="row g-3">
            <x-field name="name" label="Hesap Adı" :value="$account->name" placeholder="Örn: TTO Kurumsal İletişim" required />
            <x-field name="email" type="email" label="E-Posta Adresi" :value="$account->email" required />
            <x-field name="provider" type="select" label="Sağlayıcı Türü" :options="$providers" :value="$account->provider" required />
            <x-field name="sync_interval_minutes" type="number" label="Senkronizasyon Sıklığı (dk)" :value="$account->sync_interval_minutes" min="5" max="1440" required />
            <x-field name="username" label="Kullanıcı Adı" :value="$account->username" />
            <x-field name="password" type="password" label="Parola / Uygulama Şifresi" :help="$account->exists ? 'Değiştirmek istemiyorsanız boş bırakın.' : 'Veritabanında şifreli saklanır.'" autocomplete="new-password" />
            <x-field name="imap_host" label="IMAP Sunucusu" :value="$account->imap_host" col="col-md-5" />
            <x-field name="imap_port" type="number" label="IMAP Port" :value="$account->imap_port" col="col-md-3" />
            <x-field name="imap_encryption" type="select" label="IMAP Şifreleme" :options="['ssl' => 'SSL', 'tls' => 'TLS', 'none' => 'Yok']" :value="$account->imap_encryption" col="col-md-4" />
            <x-field name="smtp_host" label="SMTP Sunucusu" :value="$account->smtp_host" col="col-md-5" />
            <x-field name="smtp_port" type="number" label="SMTP Port" :value="$account->smtp_port" col="col-md-3" />
            <x-field name="smtp_encryption" type="select" label="SMTP Şifreleme" :options="['tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'Yok']" :value="$account->smtp_encryption" col="col-md-4" />
            <x-field name="is_active" type="select" label="Durum" :options="[1 => 'Aktif', 0 => 'Pasif']" :value="$account->is_active ? 1 : 0" required />
        </div>
        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary" type="submit">Kaydet</button>
            <a href="{{ route('yazisma.hesaplar.index') }}" class="btn btn-light">Vazgeç</a>
        </div>
    </form>
</div>
@endsection
