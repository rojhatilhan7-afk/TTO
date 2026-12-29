@extends('layouts.app')
@section('title', 'Yeni E-Posta')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item"><a href="{{ route('yazisma.eposta.giden') }}">Gönderilen E-Postalar</a></li>
    <li class="breadcrumb-item active">Yeni</li>
@endsection

@section('content')
<x-page-header title="Yeni E-Posta Oluştur" subtitle="Taslak kaydedebilir veya kuyruk üzerinden gönderebilirsiniz." />
<div class="card" style="max-width: 920px">
    <form method="POST" action="{{ route('yazisma.eposta.store') }}" enctype="multipart/form-data" class="card-body">
        @csrf
        <div class="row g-3">
            <x-field name="email_account_id" type="select" label="Gönderici E-Posta Hesabı" :options="$accounts->mapWithKeys(fn($a) => [$a->id => $a->name.' ('.$a->email.')'])" help="Gerçek gönderim için aktif ve yapılandırılmış bir hesap gereklidir." />
            <x-field name="official_correspondence_id" type="select" label="İlişkili Resmî Yazı" :options="$correspondences->mapWithKeys(fn($c) => [$c->id => $c->tracking_no.' · '.$c->subject])" :value="$selectedCorrespondenceId" />
            <x-field name="to" label="Alıcı (To)" placeholder="alici@kurum.gov.tr (virgülle ayırabilirsiniz)" col="col-12" required />
            <x-field name="cc" label="CC" placeholder="bilgi@kurum.gov.tr" />
            <x-field name="bcc" label="BCC" />
            <x-field name="subject" label="Konu" col="col-12" required />
            <x-field name="body_text" type="textarea" label="Mesaj" col="col-12" rows="7" required />
            <x-field name="project_ref" label="İlgili Proje" />
            <x-field name="event_ref" label="İlgili Etkinlik" />
            <div class="col-md-6"><label class="form-label">Ek Dosyalar (Güvenli private depoda saklanır)</label><input type="file" name="attachments[]" multiple class="form-control"></div>
            <x-field name="is_private" type="checkbox" label="Özel / Gizli e-posta (yalnızca yetkili kişiler görür)" />
        </div>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <button type="submit" name="submit_action" value="draft" class="btn btn-light"><i class="bi bi-save"></i>Taslak Kaydet</button>
            @can('correspondence.send')<button type="submit" name="submit_action" value="send" class="btn btn-primary"><i class="bi bi-send"></i>Kuyruğa Al ve Gönder</button>@endcan
            <a href="{{ route('yazisma.eposta.giden') }}" class="btn btn-light">Vazgeç</a>
        </div>
    </form>
</div>
@endsection
