@extends('layouts.app')
@section('title', 'Personel İzin ve Görevlendirmeler')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('personel.index') }}">Personel</a></li>
    <li class="breadcrumb-item active">İzin ve Görevlendirme</li>
@endsection

@section('content')
<x-page-header title="İzin ve Görevlendirme Yönetimi" subtitle="Yıllık izin, mazeret, hastalık izni ve resmî görevlendirme onay süreçleri." />

@can('ik.create')
<div class="card mb-4">
    <div class="card-header fw-semibold">Yeni İzin / Görevlendirme Talebi</div>
    <form method="POST" action="{{ route('ik.izinler.store') }}" class="card-body row g-2">
        @csrf
        <div class="col-md-3">
            <select name="personnel_id" class="form-select form-select-sm" required>
                <option value="">Personel seçiniz *</option>
                @foreach($personnel as $p)<option value="{{ $p->id }}">{{ $p->first_name }} {{ $p->last_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="leave_type" class="form-select form-select-sm">
                <option value="yillik">Yıllık İzin</option><option value="mazeret">Mazeret İzni</option>
                <option value="hastalik">Hastalık İzni</option><option value="gorevlendirme">Görevlendirme</option>
            </select>
        </div>
        <div class="col-md-2"><input type="date" name="start_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
        <div class="col-md-2"><input type="date" name="end_date" value="{{ now()->addDays(2)->toDateString() }}" class="form-control form-control-sm" required></div>
        <div class="col-md-2"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Açıklama"></div>
        <div class="col-md-1"><button class="btn btn-primary btn-sm w-100" type="submit">Ekle</button></div>
    </form>
</div>
@endcan

<div class="card">
    <div class="card-header fw-semibold">İzin ve Görevlendirme Kayıtları</div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Personel</th><th>Tür</th><th>Tarih Aralığı</th><th>Gün</th><th>Durum</th><th class="text-end">Onay</th></tr></thead>
            <tbody>
            @forelse($leaves as $lv)
                <tr>
                    <td class="small fw-semibold">{{ $lv->personnel?->full_name ?? '—' }}</td>
                    <td><x-badge tone="secondary">{{ $lv->leave_type }}</x-badge></td>
                    <td class="small text-nowrap">{{ $lv->start_date->format('d.m.Y') }} → {{ $lv->end_date->format('d.m.Y') }}</td>
                    <td class="small">{{ $lv->days }} gün</td>
                    <td><x-badge :tone="$lv->status==='onaylandi'?'success':($lv->status==='reddedildi'?'danger':'warning')">{{ $lv->status }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        @if($lv->status === 'onay_bekliyor')
                            @can('ik.approve')
                                <form method="POST" action="{{ route('ik.izinler.decide', $lv) }}" class="d-inline">@csrf<input type="hidden" name="decision" value="onaylandi"><button class="btn btn-sm btn-success" type="submit">Onayla</button></form>
                                <form method="POST" action="{{ route('ik.izinler.decide', $lv) }}" class="d-inline">@csrf<input type="hidden" name="decision" value="reddedildi"><button class="btn btn-sm btn-outline-danger" type="submit">Reddet</button></form>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-calendar2-week" title="İzin veya görevlendirme kaydı yok" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
