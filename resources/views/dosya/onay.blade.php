@extends('layouts.app')
@section('title', 'Dosya Onay Merkezi')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dosya.index') }}">Dosya Yönetimi</a></li>
    <li class="breadcrumb-item active">Onay Merkezi</li>
@endsection

@section('content')
<x-page-header title="Dosya Onay Merkezi" subtitle="TTO modüllerine yüklenen belgeler yönetici onayı olmadan resmî kullanıma açılmaz. Yükleyen kendi dosyasını onaylayamaz." />

<div class="row g-3 mb-4">
    <div class="col-md-4"><x-stat-card icon="bi-hourglass-split" label="Onay Bekleyenler" :value="$counts['pending']" tone="warning" :href="route('dosya.onay.index', ['durum' => 'onay_bekliyor'])" /></div>
    <div class="col-md-4"><x-stat-card icon="bi-check2-circle" label="Onaylananlar" :value="$counts['approved']" tone="success" :href="route('dosya.onay.index', ['durum' => 'onaylandi'])" /></div>
    <div class="col-md-4"><x-stat-card icon="bi-x-circle" label="Reddedilenler" :value="$counts['rejected']" tone="danger" :href="route('dosya.onay.index', ['durum' => 'reddedildi'])" /></div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="nav nav-pills-shadcn">
            @foreach (['onay_bekliyor' => 'Onay Bekleyenler', 'onaylandi' => 'Onaylananlar', 'reddedildi' => 'Reddedilenler'] as $k => $lbl)
                <a class="nav-link {{ $status === $k ? 'active' : '' }}" href="{{ route('dosya.onay.index', ['durum' => $k]) }}">{{ $lbl }}</a>
            @endforeach
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Belge</th><th>Modül</th><th>Yükleyen</th><th>Sürüm</th><th>Durum</th><th>Onay / Ret Bilgisi</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse ($documents as $doc)
                <tr>
                    <td>
                        <a href="{{ route('dosya.show', $doc) }}" class="fw-semibold">{{ $doc->name }}</a>
                        <div class="small text-muted">{{ $doc->original_name }} · {{ $doc->formatted_size }}</div>
                    </td>
                    <td><x-badge tone="secondary">{{ strtoupper($doc->module_key ?: 'genel') }}</x-badge></td>
                    <td class="small">{{ $doc->uploader?->name ?? '—' }}<div class="text-muted">{{ $doc->created_at->format('d.m.Y H:i') }}</div></td>
                    <td><x-badge tone="info">v{{ $doc->current_version }}</x-badge></td>
                    <td>
                        @php($tone = match($doc->approval_status){ 'onaylandi'=>'success', 'reddedildi'=>'danger', 'onay_bekliyor'=>'warning', default=>'secondary' })
                        <x-badge :tone="$tone">{{ $doc->approval_status_label }}</x-badge>
                    </td>
                    <td class="small text-muted">
                        @if ($doc->approver){{ $doc->approver->name }} ({{ $doc->approved_at?->format('d.m.Y H:i') }})@endif
                        @if ($doc->rejection_reason)<div class="text-danger">{{ $doc->rejection_reason }}</div>@endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('dosya.indir', $doc) }}" class="btn btn-sm btn-light" title="İndir"><i class="bi bi-download"></i></a>
                        @if ($doc->approval_status === 'onay_bekliyor')
                            @if ($doc->canBeApprovedBy(auth()->user()))
                                <form method="POST" action="{{ route('dosya.onay.approve', $doc) }}" class="d-inline">@csrf<button class="btn btn-sm btn-primary"><i class="bi bi-check-lg"></i>Onayla</button></form>
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $doc->id }}"><i class="bi bi-x-lg"></i>Reddet</button>
                                <div class="modal fade text-start" id="rejectModal{{ $doc->id }}" tabindex="-1">
                                    <div class="modal-dialog"><form method="POST" action="{{ route('dosya.onay.reject', $doc) }}" class="modal-content">
                                        @csrf
                                        <div class="modal-header"><h6 class="modal-title">Belgeyi Reddet: {{ $doc->name }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body">
                                            <label class="form-label">Ret Gerekçesi *</label>
                                            <textarea name="rejection_reason" class="form-control" rows="3" required minlength="5" placeholder="Eksik imza, hatalı format vb. gerekçeyi yazın…"></textarea>
                                        </div>
                                        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Vazgeç</button><button type="submit" class="btn btn-danger">Reddet</button></div>
                                    </form></div>
                                </div>
                            @else
                                <x-badge tone="secondary" title="Yükleyen kişi kendi dosyasını onaylayamaz">Kendi yüklemeniz</x-badge>
                            @endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="bi-file-earmark-check" title="Bu durumda belge bulunmuyor" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($documents->hasPages())<div class="card-footer">{{ $documents->links() }}</div>@endif
</div>
@endsection
