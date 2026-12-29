@extends('layouts.app')
@section('title', 'Firma Kayıtları')
@section('content')
<x-page-header title="Ortak Firma ve Kurum Kayıtları" subtitle="ÜSİ, Girişimcilik, Destek ve FSMH modüllerinde ortak kullanılan firma dizini." />
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <form method="GET" class="filter-bar">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Firma adı veya sektör ara…">
                <button class="btn btn-primary">Ara</button>
            </form>
            <div class="table-responsive"><table class="table table-modern">
                <thead><tr><th>Firma</th><th>Sektör / Şehir</th><th>İletişim</th><th>İlişkili Kayıt</th></tr></thead>
                <tbody>
                @forelse($organizations as $org)
                    <tr>
                        <td class="fw-semibold">{{ $org->name }}</td>
                        <td class="small">{{ $org->sector ?: '—' }} / {{ $org->city ?: '—' }}</td>
                        <td class="small">{{ $org->contact_person ?: '—' }}<div>{{ $org->email }}</div></td>
                        <td class="small"><x-badge tone="secondary">{{ $org->collaborations_count }} ÜSİ</x-badge> <x-badge tone="info">{{ $org->ventures_count }} Girişim</x-badge></td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-empty icon="bi-buildings" title="Firma kaydı yok" /></td></tr>
                @endforelse
                </tbody>
            </table></div>
            @if($organizations->hasPages())<div class="card-footer">{{ $organizations->links() }}</div>@endif
        </div>
    </div>
    <div class="col-lg-4">
        @can('usi.firma.create')
        <div class="card"><div class="card-header">Yeni Firma Ekle</div>
            <form method="POST" action="{{ route('usi.firmalar.store') }}" class="card-body vstack gap-2">
                @csrf
                <input type="text" name="name" class="form-control" placeholder="Firma Adı *" required>
                <input type="text" name="tax_no" class="form-control" placeholder="Vergi No">
                <input type="text" name="sector" class="form-control" placeholder="Sektör">
                <input type="text" name="city" class="form-control" placeholder="Şehir">
                <input type="text" name="contact_person" class="form-control" placeholder="Yetkili Kişi">
                <input type="email" name="email" class="form-control" placeholder="E-posta">
                <input type="text" name="phone" class="form-control" placeholder="Telefon">
                <button class="btn btn-primary btn-sm" type="submit">Kaydet</button>
            </form>
        </div>
        @endcan
    </div>
</div>
@endsection
