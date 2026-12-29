@extends('layouts.app')
@section('title', $item->exists ? 'Resmî Yazıyı Düzenle' : ($direction === 'expected' ? 'Yeni Beklenen Resmî Yazı' : 'Yeni Gönderilen Resmî Yazı'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item"><a href="{{ route($direction === 'expected' ? 'yazisma.beklenen.index' : 'yazisma.gonderilen.index') }}">{{ $direction === 'expected' ? 'Beklenen Resmî Yazılar' : 'Gönderilen Resmî Yazılar' }}</a></li>
    <li class="breadcrumb-item active">{{ $item->exists ? 'Düzenle' : 'Yeni' }}</li>
@endsection

@section('content')
<x-page-header :title="$item->exists ? $item->tracking_no.' — Düzenle' : ($direction === 'expected' ? 'Yeni Beklenen Resmî Yazı' : 'Yeni Gönderilen Resmî Yazı')" />
<div class="card" style="max-width: 980px">
    <form method="POST" action="{{ $item->exists ? route('yazisma.resmi.update', $item) : route('yazisma.resmi.store') }}" enctype="multipart/form-data" class="card-body">
        @csrf @if($item->exists) @method('PUT') @endif
        <input type="hidden" name="direction" value="{{ $direction }}">
        <div class="row g-3">
            <x-field name="tracking_no" label="Evrak Takip / Kayıt Numarası" :value="$item->tracking_no" placeholder="Boş bırakılırsa otomatik üretilir" />
            <x-field name="priority" type="select" label="Öncelik" :options="$priorities" :value="$item->priority" required />
            <x-field name="institution" label="Kurum Adı" :value="$item->institution" required />
            <x-field name="institution_unit" label="Kurum İlgili Birimi" :value="$item->institution_unit" />
            <x-field name="contact_person" label="İlgili / Alıcı Kişi" :value="$item->contact_person" />
            @if ($direction === 'expected')
                <x-field name="expected_document_type" label="Beklenen Belge Türü" :value="$item->expected_document_type" />
            @else
                <x-field name="signature_status" type="select" label="İmza Durumu" :options="$signatureStatuses" :value="$item->signature_status" />
            @endif
            <x-field name="subject" label="Konu" :value="$item->subject" col="col-12" required />
            <x-field name="description" type="textarea" label="Açıklama" :value="$item->description" col="col-12" rows="3" />
            <x-field name="letter_date" type="date" :label="$direction === 'expected' ? 'Talep Tarihi' : 'Yazı Tarihi'" :value="$item->letter_date?->format('Y-m-d')" col="col-md-4" />
            <x-field name="due_date" type="date" :label="$direction === 'expected' ? 'Beklenen Cevap Tarihi' : 'Son Cevap Tarihi'" :value="$item->due_date?->format('Y-m-d')" col="col-md-4" />
            <x-field name="responsible_personnel_id" type="select" label="Sorumlu TTO Personeli" :options="$personnel->pluck('full_name', 'id')" :value="$item->responsible_personnel_id" col="col-md-4" />
            @if ($direction === 'outgoing')
                <x-field name="prepared_by_id" type="select" label="Hazırlayan Personel" :options="$personnel->pluck('full_name', 'id')" :value="$item->prepared_by_id" col="col-md-4" />
                <x-field name="approved_by_id" type="select" label="Onaylayan Personel" :options="$personnel->pluck('full_name', 'id')" :value="$item->approved_by_id" col="col-md-4" />
                <x-field name="delivery_method" type="select" label="Gönderim Yöntemi" :options="$deliveryMethods" :value="$item->delivery_method" col="col-md-4" />
                <x-field name="delivery_proof_type" type="select" label="Kanıt Türü" :options="$proofTypes" :value="$item->delivery_proof_type" col="col-md-4" />
                <x-field name="delivery_proof_status" type="select" label="Kanıt Doğrulama Durumu" :options="$proofStatuses" :value="$item->delivery_proof_status" col="col-md-4" />
                <x-field name="expects_reply" type="checkbox" label="Cevap bekleniyor" :value="$item->expects_reply" col="col-md-4" />
            @endif
            <x-field name="project_ref" label="İlgili Proje" :value="$item->project_ref" />
            <x-field name="event_ref" label="İlgili Etkinlik" :value="$item->event_ref" />
            <div class="col-md-6"><label class="form-label">Belge Ekle (PDF/Office/Görsel)</label><input type="file" name="attachment" class="form-control"></div>
            <x-field name="is_private" type="checkbox" label="Özel / Gizli yazışma" :value="$item->is_private" />
        </div>
        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-primary" type="submit">Kaydet</button>
            <a href="{{ route($direction === 'expected' ? 'yazisma.beklenen.index' : 'yazisma.gonderilen.index') }}" class="btn btn-light">Vazgeç</a>
        </div>
    </form>
</div>
@endsection
