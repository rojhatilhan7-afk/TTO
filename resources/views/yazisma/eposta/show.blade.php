@extends('layouts.app')
@section('title', $email->subject)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item"><a href="{{ route($email->direction === 'incoming' ? 'yazisma.eposta.gelen' : 'yazisma.eposta.giden') }}">{{ $email->direction === 'incoming' ? 'Gelen E-Postalar' : 'Gönderilen E-Postalar' }}</a></li>
    <li class="breadcrumb-item active">Detay</li>
@endsection

@section('content')
<x-page-header :title="$email->subject" :subtitle="($email->direction === 'incoming' ? 'Gelen E-Posta' : 'Gönderilen E-Posta').($email->is_private ? ' · Özel/Gizli' : '')">
    <x-slot:actions>
        @if ($email->direction === 'outgoing' && in_array($email->status, ['taslak', 'basarisiz'], true))
            @can('correspondence.send')
                <form method="POST" action="{{ route('yazisma.eposta.gonder', $email) }}">@csrf<button class="btn btn-primary"><i class="bi bi-send"></i>{{ $email->status === 'basarisiz' ? 'Yeniden Gönder' : 'Gönder' }}</button></form>
            @endcan
        @endif
        @can('correspondence.delete')<x-delete-form :action="route('yazisma.eposta.destroy', $email)" label="Sil" class="btn btn-outline-danger" message="E-posta kaydı silinecek." />@endcan
    </x-slot:actions>
</x-page-header>

@if ($email->last_error)
    <div class="alert alert-danger d-flex align-items-center gap-2"><i class="bi bi-exclamation-octagon"></i><div><strong>Son Gönderim Hatası:</strong> {{ $email->last_error }} (Deneme: {{ $email->send_attempts }})</div></div>
@endif

<div class="row g-3">
    <div class="col-lg-8 vstack gap-3">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Mesaj İçeriği</span>
                <x-badge :tone="$email->status === 'basarisiz' ? 'danger' : 'secondary'">{{ $statuses[$email->status] ?? $email->status }}</x-badge>
            </div>
            <div class="card-body">
                <dl class="row meta-list mb-3">
                    <dt class="col-sm-3">Gönderen</dt><dd class="col-sm-9">{{ $email->from_name ? "{$email->from_name} <{$email->from_address}>" : $email->from_address }}</dd>
                    <dt class="col-sm-3">Alıcılar (To)</dt><dd class="col-sm-9">{{ implode(', ', $email->to_addresses ?? []) }}</dd>
                    @if (! empty($email->cc_addresses))<dt class="col-sm-3">CC</dt><dd class="col-sm-9">{{ implode(', ', $email->cc_addresses) }}</dd>@endif
                    <dt class="col-sm-3">Teslim Durumu</dt><dd class="col-sm-9"><x-badge tone="info">{{ \App\Models\Email::deliveryStatuses()[$email->delivery_status] ?? $email->delivery_status }}</x-badge> <small class="text-muted ms-1">(E-posta gönderimi hukuki tebligat yerine geçmez)</small></dd>
                    <dt class="col-sm-3">Message-ID</dt><dd class="col-sm-9 small text-muted">{{ $email->message_id ?? '—' }}</dd>
                </dl>
                <hr>
                <div style="white-space: pre-wrap; font-size: .9rem; line-height: 1.65;">{{ $email->body_text ?: '(İçerik boş)' }}</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Ekler ({{ $email->attachments->count() }})</div>
            <div class="list-group list-group-flush">
                @forelse ($email->attachments as $doc)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div><i class="bi bi-paperclip me-2"></i><a href="{{ route('dosya.show', $doc) }}" class="fw-medium">{{ $doc->original_name }}</a> <small class="text-muted">({{ number_format($doc->size / 1024, 1) }} KB)</small></div>
                        @can('dosya.download')<a href="{{ route('dosya.indir', $doc) }}" class="btn btn-sm btn-light"><i class="bi bi-download"></i>İndir</a>@endcan
                    </div>
                @empty
                    <div class="card-body"><x-empty icon="bi-paperclip" title="Ek dosya yok" /></div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header">İşlem ve Durum Geçmişi</div>
            <div class="card-body">
                @if ($email->statusHistories->isNotEmpty())
                    <ul class="timeline">
                        @foreach ($email->statusHistories as $h)
                            <li>
                                <div class="fw-medium small">{{ $h->from_status ? "{$h->from_status} → " : '' }}{{ $h->to_status }}</div>
                                @if ($h->note)<div class="small text-muted">{{ $h->note }}</div>@endif
                                <small class="text-muted">{{ $h->created_at->format('d.m.Y H:i') }} · {{ $h->user?->name ?? 'Sistem' }}</small>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-empty icon="bi-clock-history" title="Geçmiş kaydı yok" />
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4 vstack gap-3">
        <div class="card">
            <div class="card-header">İlişkili Kayıtlar</div>
            <div class="card-body">
                <dl class="meta-list mb-0">
                    <dt>Posta Hesabı</dt><dd>{{ $email->account?->name ?? '—' }}</dd>
                    <dt>Atanan Personel</dt><dd>{{ $email->assignedPersonnel?->full_name ?? 'Atanmamış' }}</dd>
                    <dt>İlişkili Resmî Yazı</dt>
                    <dd>
                        @if ($email->officialCorrespondence)
                            <a href="{{ route($email->officialCorrespondence->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $email->officialCorrespondence) }}">{{ $email->officialCorrespondence->tracking_no }} · {{ $email->officialCorrespondence->subject }}</a>
                        @else — @endif
                    </dd>
                    <dt>Proje / Etkinlik</dt><dd>{{ $email->project_ref ?: '—' }} / {{ $email->event_ref ?: '—' }}</dd>
                </dl>
            </div>
        </div>

        @can('correspondence.assign')
        <div class="card">
            <div class="card-header">Personele Ata</div>
            <form method="POST" action="{{ route('yazisma.eposta.ata', $email) }}" class="card-body vstack gap-2">
                @csrf
                <select name="assigned_personnel_id" class="form-select" required>
                    <option value="">Personel seçin…</option>
                    @foreach ($personnel as $p)<option value="{{ $p->id }}" @selected($email->assigned_personnel_id == $p->id)>{{ $p->full_name }}</option>@endforeach
                </select>
                <input type="text" name="note" class="form-control" placeholder="Atama notu (isteğe bağlı)">
                <button class="btn btn-primary btn-sm" type="submit">Ata ve Bildir</button>
            </form>
        </div>
        @endcan

        @can('correspondence.update')
        <div class="card">
            <div class="card-header">Durum / İlişki Güncelle</div>
            <form method="POST" action="{{ route('yazisma.eposta.durum', $email) }}" class="card-body vstack gap-2">
                @csrf
                <select name="status" class="form-select">@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected($email->status === $k)>{{ $v }}</option>@endforeach</select>
                <select name="official_correspondence_id" class="form-select">
                    <option value="">Resmî yazı bağla (isteğe bağlı)</option>
                    @foreach($correspondences as $c)<option value="{{ $c->id }}" @selected($email->official_correspondence_id == $c->id)>{{ $c->tracking_no }} · {{ $c->subject }}</option>@endforeach
                </select>
                <input type="text" name="note" class="form-control" placeholder="Açıklama">
                <button class="btn btn-light btn-sm" type="submit">Güncelle</button>
            </form>
        </div>
        @endcan
    </div>
</div>
@endsection
