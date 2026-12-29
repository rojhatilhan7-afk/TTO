@extends('layouts.app')
@section('title', $direction === 'incoming' ? 'Yeni Gelen Evrak Kaydı' : 'Yeni Giden Evrak Kaydı')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item"><a href="{{ route($direction === 'incoming' ? 'yazisma.evrak.gelen' : 'yazisma.evrak.giden') }}">{{ $direction === 'incoming' ? 'Gelen Evrak' : 'Giden Evrak' }}</a></li>
    <li class="breadcrumb-item active">Yeni</li>
@endsection

@section('content')
<x-page-header :title="$direction === 'incoming' ? 'Yeni Gelen Evrak Kaydı' : 'Yeni Giden Evrak Kaydı'" subtitle="Evrak numarası boş bırakılırsa kurumun numaralandırma ayarına göre çakışmasız otomatik üretilir." />
<div class="card" style="max-width: 960px">
    <form method="POST" action="{{ route('yazisma.evrak.store') }}" enctype="multipart/form-data" class="card-body">
        @csrf
        <input type="hidden" name="direction" value="{{ $direction }}">
        <div class="row g-3">
            <x-field name="register_no" label="Evrak Kayıt Numarası" placeholder="Boş bırakılırsa otomatik üretilir" />
            <x-field name="document_date" type="date" label="Evrak Tarihi" :value="now()->format('Y-m-d')" required />
            <x-field name="institution" :label="$direction === 'incoming' ? 'Gönderen Kurum' : 'Alıcı Kurum'" required />
            <x-field name="sender_or_recipient" :label="$direction === 'incoming' ? 'Gönderen Kişi' : 'Alıcı Kişi'" />
            <x-field name="subject" label="Konu" col="col-12" required />
            <x-field name="document_type" label="Evrak Türü" placeholder="Örn: Resmî Yazı, Protokol, Tutanak" />
            <x-field name="unit" label="İlgili Birim" />
            <x-field name="received_or_sent_at" type="datetime-local" :label="$direction === 'incoming' ? 'Teslim Alınma Tarihi' : 'Gönderim Tarihi'" />
            <x-field name="related_personnel_id" type="select" label="İlgili Personel" :options="$personnel->pluck('full_name', 'id')" />
            @if ($direction === 'outgoing')
                <x-field name="prepared_by_id" type="select" label="Hazırlayan Personel" :options="$personnel->pluck('full_name', 'id')" />
                <x-field name="approved_by_id" type="select" label="Onaylayan Personel" :options="$personnel->pluck('full_name', 'id')" />
                <x-field name="delivery_method" type="select" label="Gönderim Yöntemi" :options="$deliveryMethods" />
                <x-field name="delivery_proof_type" type="select" label="Gönderim Kanıt Türü" :options="$proofTypes" />
            @endif
            <x-field name="official_correspondence_id" type="select" label="İlişkili Resmî Yazışma" :options="$correspondences->mapWithKeys(fn($c) => [$c->id => $c->tracking_no.' · '.$c->subject])" />
            <div class="col-md-6"><label class="form-label">Evrak Dosyası / Ek</label><input type="file" name="attachment" class="form-control"></div>
            <x-field name="result_note" type="textarea" label="Not / Sonuç" col="col-12" rows="2" />
            <x-field name="is_private" type="checkbox" label="Özel / Gizli evrak" />
        </div>
        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary" type="submit">Evrakı Kaydet</button>
            <a href="{{ route($direction === 'incoming' ? 'yazisma.evrak.gelen' : 'yazisma.evrak.giden') }}" class="btn btn-light">Vazgeç</a>
        </div>
    </form>
</div>
@endsection
