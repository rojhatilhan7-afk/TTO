@extends('layouts.app')
@section('title', 'Toplu Davet Gönderim Onayı')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item"><a href="{{ route('yazisma.davet.show', $letter) }}">{{ $letter->title }}</a></li>
    <li class="breadcrumb-item active">Gönderim Onayı</li>
@endsection

@section('content')
<x-page-header title="Toplu Davet Gönderimi — Onay Ekranı" subtitle="Yanlışlıkla toplu gönderimi önlemek için aşağıdaki alıcı listesini kontrol edip onaylayın." />
<div class="card" style="max-width: 820px">
    <div class="card-body">
        <div class="alert alert-warning">
            <strong>{{ $pendingRecipients->count() }} davetli</strong> için kişiye özel davet PDF'i ve güvenli RSVP bağlantısı üretilerek gönderim kuyruğuna alınacaktır.
        </div>
        @if ($pendingRecipients->isNotEmpty())
            <ul class="list-group mb-3">
                @foreach ($pendingRecipients as $r)
                    <li class="list-group-item d-flex justify-content-between">
                        <span><strong>{{ $r->full_name }}</strong> ({{ $r->institution ?: 'Kurum belirtilmemiş' }})</span>
                        <span class="text-muted">{{ $r->email }}</span>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('yazisma.davet.gonder', $letter) }}">
                @csrf
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="confirm_send" id="confirm_send" value="1" required>
                    <label class="form-check-label" for="confirm_send">Alıcı listesini kontrol ettim, toplu davet gönderimini onaylıyorum.</label>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-send"></i>Onayla ve Kuyruğa Al</button>
                    <a href="{{ route('yazisma.davet.show', $letter) }}" class="btn btn-light">Vazgeç</a>
                </div>
            </form>
        @else
            <x-empty icon="bi-check-circle" title="Gönderilecek taslak davetli bulunmuyor" />
            <a href="{{ route('yazisma.davet.show', $letter) }}" class="btn btn-light mt-2">Geri dön</a>
        @endif
    </div>
</div>
@endsection
