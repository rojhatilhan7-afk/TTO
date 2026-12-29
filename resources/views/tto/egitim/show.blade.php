@extends('layouts.app')
@section('title', $item->code.' · '.$item->title)
@section('content')
<x-page-header :title="$item->code.' · '.$item->title" :subtitle="(\App\Models\TtoTraining::types()[$item->type] ?? $item->type).' · '.$item->start_date->format('d.m.Y')">
    <x-slot:actions>
        @can('egitim.update')<a href="{{ route('egitim.edit', $item) }}" class="btn btn-light"><i class="bi bi-pencil"></i>Düzenle</a>@endcan
        @can('egitim.delete')<x-delete-form :action="route('egitim.destroy', $item)" label="Sil" class="btn btn-outline-danger" message="Eğitim silinecek." />@endcan
    </x-slot:actions>
</x-page-header>
<div class="row g-3">
    <div class="col-lg-8 vstack gap-3">
        <div class="card"><div class="card-header">Eğitim Bilgileri</div><div class="card-body">
            <dl class="row meta-list mb-0">
                <dt class="col-sm-4">Eğitmen</dt><dd class="col-sm-8">{{ $item->trainer_name ?: '—' }} {{ $item->trainer_institution ? '('.$item->trainer_institution.')' : '' }}</dd>
                <dt class="col-sm-4">Yer / Süre</dt><dd class="col-sm-8">{{ $item->location ?: '—' }} · {{ $item->duration_hours ? $item->duration_hours.' saat' : '—' }}</dd>
                <dt class="col-sm-4">Sorumlu</dt><dd class="col-sm-8">{{ $item->responsible?->full_name ?? '—' }}</dd>
                @if($item->description)<dt class="col-sm-4">Açıklama</dt><dd class="col-sm-8">{{ $item->description }}</dd>@endif
            </dl>
        </div></div>

        <div class="card">
            <div class="card-header">Katılımcılar ve Sertifikalar ({{ $item->participants->count() }})</div>
            <div class="table-responsive">
                <table class="table table-modern">
                    <thead><tr><th>Ad Soyad</th><th>Kurum</th><th>Katılım</th><th>Sertifika</th></tr></thead>
                    <tbody>
                    @forelse($item->participants as $p)
                        <tr>
                            <td><div class="fw-medium">{{ $p->full_name }}</div><small class="text-muted">{{ $p->email }}</small></td>
                            <td class="small">{{ $p->institution ?: '—' }}</td>
                            <td><x-badge :tone="$p->attendance_status === 'katildi' ? 'success' : 'secondary'">{{ $attendanceStatuses[$p->attendance_status] ?? $p->attendance_status }}</x-badge></td>
                            <td class="small">{{ $p->certificate_no ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty icon="bi-people" title="Katılımcı yok" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('tto._documents_card', ['documents' => $documents, 'uploadPermission' => 'egitim.belge.upload', 'downloadPermission' => 'egitim.belge.download', 'uploadRoute' => route('egitim.belge.store', $item)])
    </div>
    <div class="col-lg-4">
        @can('egitim.katilimci.create')
        <div class="card">
            <div class="card-header">Katılımcı Ekle</div>
            <form method="POST" action="{{ route('egitim.katilimci.store', $item) }}" class="card-body vstack gap-2">
                @csrf
                <input type="text" name="full_name" class="form-control" placeholder="Ad Soyad *" required>
                <input type="email" name="email" class="form-control" placeholder="E-posta">
                <input type="text" name="institution" class="form-control" placeholder="Kurum / Bölüm">
                <select name="role_type" class="form-select"><option value="akademisyen">Akademisyen</option><option value="ogrenci">Öğrenci</option><option value="firma">Firma</option><option value="personel">Personel</option></select>
                <select name="attendance_status" class="form-select">@foreach($attendanceStatuses as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="issue_certificate" value="1" id="cert"><label class="form-check-label small" for="cert">Katıldıysa sertifika numarası üret</label></div>
                <button class="btn btn-primary btn-sm" type="submit">Ekle</button>
            </form>
        </div>
        @endcan
    </div>
</div>
@endsection
