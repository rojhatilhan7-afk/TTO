@extends('layouts.app')
@section('title', $item->tracking_no.' · '.$item->subject)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item"><a href="{{ route($item->direction === 'expected' ? 'yazisma.beklenen.index' : 'yazisma.gonderilen.index') }}">{{ $item->direction === 'expected' ? 'Beklenen Resmî Yazılar' : 'Gönderilen Resmî Yazılar' }}</a></li>
    <li class="breadcrumb-item active">{{ $item->tracking_no }}</li>
@endsection

@section('content')
<x-page-header :title="$item->tracking_no.' · '.$item->subject" :subtitle="$item->institution.($item->institution_unit ? ' · '.$item->institution_unit : '')">
    <x-slot:actions>
        @can('correspondence.create')<a href="{{ route('yazisma.eposta.create', ['official_correspondence_id' => $item->id]) }}" class="btn btn-light"><i class="bi bi-envelope"></i>E-Posta Yaz</a>@endcan
        @can('correspondence.update')<a href="{{ route($item->direction === 'expected' ? 'yazisma.beklenen.edit' : 'yazisma.gonderilen.edit', $item) }}" class="btn btn-light"><i class="bi bi-pencil"></i>Düzenle</a>@endcan
        @can('correspondence.delete')<x-delete-form :action="route('yazisma.resmi.destroy', $item)" label="Sil" class="btn btn-outline-danger" message="Resmî yazı kaydı silinecek." />@endcan
    </x-slot:actions>
</x-page-header>

@if ($item->is_overdue)
    <div class="alert alert-danger d-flex align-items-center gap-2"><i class="bi bi-exclamation-octagon"></i><div>Bu yazışmanın son cevap tarihi ({{ $item->due_date->format('d.m.Y') }}) <strong>{{ $item->overdue_days }} gün</strong> geçti.</div></div>
@endif

<div class="row g-3">
    <div class="col-lg-8 vstack gap-3">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Yazı Bilgileri</span>
                <x-badge :tone="$item->status === 'sonuclandirildi' ? 'success' : ($item->is_overdue ? 'danger' : 'warning')">{{ $item->status_label }}</x-badge>
            </div>
            <div class="card-body">
                <dl class="row meta-list mb-0">
                    <dt class="col-sm-4">Kurum / Birim</dt><dd class="col-sm-8">{{ $item->institution }} {{ $item->institution_unit ? '/ '.$item->institution_unit : '' }}</dd>
                    <dt class="col-sm-4">İlgili Kişi</dt><dd class="col-sm-8">{{ $item->contact_person ?? '—' }}</dd>
                    <dt class="col-sm-4">Sorumlu Personel</dt><dd class="col-sm-8">{{ $item->responsible?->full_name ?? 'Atanmamış' }}</dd>
                    <dt class="col-sm-4">Tarih / Son Cevap Tarihi</dt><dd class="col-sm-8">{{ $item->letter_date?->format('d.m.Y') ?? '—' }} / {{ $item->due_date?->format('d.m.Y') ?? '—' }}</dd>
                    <dt class="col-sm-4">Cevap Tarihi</dt><dd class="col-sm-8">{{ $item->response_date?->format('d.m.Y') ?? '—' }}</dd>
                    <dt class="col-sm-4">İmza / Gönderim Yöntemi</dt><dd class="col-sm-8">{{ \App\Models\OfficialCorrespondence::signatureStatuses()[$item->signature_status] ?? '—' }} · {{ $deliveryMethods[$item->delivery_method] ?? '—' }}</dd>
                    <dt class="col-sm-4">Gönderim / Tebligat Kanıtı</dt>
                    <dd class="col-sm-8">
                        {{ $proofTypes[$item->delivery_proof_type] ?? 'Belirtilmemiş' }}
                        <x-badge tone="secondary" class="ms-1">{{ $proofStatuses[$item->delivery_proof_status] ?? $item->delivery_proof_status }}</x-badge>
                        @if($item->delivery_proof_note)<div class="small text-muted mt-1">{{ $item->delivery_proof_note }}</div>@endif
                    </dd>
                    <dt class="col-sm-4">Proje / Etkinlik</dt><dd class="col-sm-8">{{ $item->project_ref ?: '—' }} / {{ $item->event_ref ?: '—' }}</dd>
                    @if($item->description)<dt class="col-sm-4">Açıklama</dt><dd class="col-sm-8" style="white-space:pre-wrap">{{ $item->description }}</dd>@endif
                    @if($item->result_note)<dt class="col-sm-4">Sonuç</dt><dd class="col-sm-8" style="white-space:pre-wrap">{{ $item->result_note }}</dd>@endif
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header">İlişkili E-Postalar ({{ $item->emails->count() }})</div>
            <div class="list-group list-group-flush">
                @forelse ($item->emails as $e)
                    <a href="{{ route('yazisma.eposta.show', $e) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                        <div><div class="fw-medium">{{ $e->subject }}</div><small class="text-muted">{{ $e->direction === 'incoming' ? 'Gelen' : 'Giden' }} · {{ $e->from_address }}</small></div>
                        <small class="text-muted">{{ $e->created_at->format('d.m.Y') }}</small>
                    </a>
                @empty
                    <div class="card-body"><x-empty icon="bi-envelope" title="İlişkili e-posta yok" /></div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center"><span>İlişkili Belgeler ({{ $item->documents->count() }})</span></div>
            <div class="list-group list-group-flush">
                @forelse ($item->documents as $doc)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div><a href="{{ route('dosya.show', $doc) }}" class="fw-medium">{{ $doc->original_name }}</a> <small class="text-muted">({{ number_format($doc->size / 1024, 1) }} KB)</small></div>
                        @can('dosya.download')<a href="{{ route('dosya.indir', $doc) }}" class="btn btn-sm btn-light"><i class="bi bi-download"></i></a>@endcan
                    </div>
                @empty
                    <div class="card-body"><x-empty icon="bi-folder2" title="Ekli belge yok" /></div>
                @endforelse
            </div>
            @can('correspondence.update')
                <form method="POST" action="{{ route('yazisma.resmi.belge', $item) }}" enctype="multipart/form-data" class="card-footer d-flex gap-2">
                    @csrf
                    <input type="file" name="attachment" class="form-control form-control-sm" required>
                    <button class="btn btn-sm btn-primary text-nowrap" type="submit">Belge Ekle</button>
                </form>
            @endcan
        </div>

        <div class="card">
            <div class="card-header">Durum Geçiş Zaman Çizelgesi</div>
            <div class="card-body">
                <ul class="timeline">
                    @foreach ($item->statusHistories as $h)
                        <li>
                            <div class="fw-medium small">{{ $h->from_status ? "{$h->from_status} → " : '' }}{{ $h->to_status }}</div>
                            @if($h->note)<div class="small text-muted">{{ $h->note }}</div>@endif
                            <small class="text-muted">{{ $h->created_at->format('d.m.Y H:i') }} · {{ $h->user?->name ?? 'Sistem' }}</small>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @can('correspondence.update')
        @if (! empty($allowedNext))
        <div class="card">
            <div class="card-header">Durum Geçişi / Cevap İşle</div>
            <form method="POST" action="{{ route('yazisma.resmi.gecis', $item) }}" class="card-body vstack gap-2">
                @csrf
                <label class="form-label mb-0">Yeni Durum</label>
                <select name="status" class="form-select" required>
                    @foreach ($allowedNext as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
                <label class="form-label mb-0 mt-1">Cevap Tarihi (varsa)</label>
                <input type="date" name="response_date" class="form-control">
                <label class="form-label mb-0 mt-1">İlişkili E-Posta Bağla</label>
                <select name="related_email_id" class="form-select">
                    <option value="">Seçiniz…</option>
                    @foreach ($unlinkedEmails as $ue)<option value="{{ $ue->id }}">{{ $ue->subject }} ({{ $ue->from_address }})</option>@endforeach
                </select>
                <label class="form-label mb-0 mt-1">Kanıt Türü (isteğe bağlı)</label>
                <select name="delivery_proof_type" class="form-select">
                    <option value="">Değiştirme</option>
                    @foreach ($proofTypes as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
                <select name="delivery_proof_status" class="form-select">
                    <option value="">Kanıt durumu</option>
                    @foreach ($proofStatuses as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
                <textarea name="note" class="form-control" rows="2" placeholder="Geçiş açıklaması / notu"></textarea>
                <textarea name="result_note" class="form-control" rows="2" placeholder="Sonuç açıklaması (isteğe bağlı)"></textarea>
                <button class="btn btn-primary mt-1" type="submit">Durumu Güncelle</button>
            </form>
        </div>
        @endif
        @endcan
    </div>
</div>
@endsection
