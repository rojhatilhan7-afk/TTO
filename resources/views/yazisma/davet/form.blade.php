@extends('layouts.app')
@section('title', 'Yeni Davet Mektubu')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item"><a href="{{ route('yazisma.davet.index') }}">Davet Mektupları</a></li>
    <li class="breadcrumb-item active">Yeni</li>
@endsection

@section('content')
<x-page-header title="Yeni Davet Mektubu" subtitle="Davet metnini hazırladıktan sonra katılımcıları ekleyip onay ekranıyla gönderebilirsiniz." />
<div class="card" style="max-width: 900px">
    <form method="POST" action="{{ route('yazisma.davet.store') }}" class="card-body">
        @csrf
        <div class="row g-3">
            <x-field name="title" label="Davet Başlığı" required />
            <x-field name="event_name" label="Etkinlik Adı" required />
            <x-field name="event_date" type="date" label="Etkinlik Tarihi" />
            <x-field name="invitation_date" type="date" label="Davet Tarihi" :value="now()->format('Y-m-d')" />
            <x-field name="email_account_id" type="select" label="Gönderici E-Posta Hesabı" :options="$accounts->mapWithKeys(fn($a) => [$a->id => $a->name.' ('.$a->email.')'])" />
            <x-field name="event_ref" label="Etkinlik Kodu / Referans" />
            <x-field name="subject" label="E-Posta Konusu" col="col-12" required />
            <x-field name="body" type="textarea" label="Davet Metni" col="col-12" rows="7" required />
        </div>
        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary" type="submit">Oluştur</button>
            <a href="{{ route('yazisma.davet.index') }}" class="btn btn-light">Vazgeç</a>
        </div>
    </form>
</div>
@endsection
