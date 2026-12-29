@extends('layouts.app')
@section('title', 'Stajyer Devam Çizelgesi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('stajyer.index') }}">Stajyer Takibi</a></li>
    <li class="breadcrumb-item active">Devam Çizelgesi</li>
@endsection

@section('content')
<x-page-header title="Stajyer Devam Çizelgesi" subtitle="Günlük toplu devam girişi yapın ve aylık devam özetini inceleyin.">
    <x-slot:actions>
        <a href="{{ route('stajyer.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Stajyerler</a>
        <a href="{{ route('stajyer.takvim') }}" class="btn btn-outline-secondary"><i class="bi bi-calendar3 me-1"></i>Staj Takvimi</a>
    </x-slot:actions>
</x-page-header>

{{-- Tarih seçimi ve günlük toplu giriş --}}
<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="mb-0">Günlük Devam Girişi · {{ $selectedDate->format('d.m.Y') }}</h6>
        <form method="GET" action="{{ route('stajyer.devam') }}" class="d-flex align-items-center gap-2">
            <input type="hidden" name="ay" value="{{ $monthStart->format('Y-m') }}">
            <input type="date" name="tarih" value="{{ $selectedDate->toDateString() }}" class="form-control form-control-sm" onchange="this.form.submit()">
            <button type="submit" class="btn btn-sm btn-light">Göster</button>
        </form>
    </div>

    <div class="card-body">
        @if ($activeInterns->isEmpty())
            <x-empty icon="bi-calendar2-check" title="Aktif stajyer bulunmuyor" text="Devam girişi için durumu 'Staj Başladı' veya 'Devam Ediyor' olan stajyerler listelenir." />
        @else
            <form method="POST" action="{{ route('stajyer.devam.store') }}">
                @csrf
                <input type="hidden" name="date" value="{{ $selectedDate->toDateString() }}">
                <div class="table-responsive">
                    <table class="table table-modern align-middle">
                        <thead>
                            <tr>
                                <th>Stajyer</th>
                                <th>Sorumlu</th>
                                <th style="min-width:180px;">Durum</th>
                                <th>Not</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($activeInterns as $intern)
                            @php($existing = $existingByIntern->get($intern->id))
                            <tr>
                                <td>
                                    <a href="{{ route('stajyer.show', $intern) }}" class="fw-semibold text-decoration-none">{{ $intern->full_name }}</a>
                                    <div><small class="text-muted">{{ $intern->university }}</small></div>
                                </td>
                                <td class="text-muted">{{ $intern->supervisor?->full_name ?? '—' }}</td>
                                <td>
                                    <select name="entries[{{ $intern->id }}][status]" class="form-select form-select-sm" @disabled(! auth()->user()->can('stajyer.update'))>
                                        <option value="">Seçilmedi</option>
                                        @foreach ($attendanceStatuses as $key => $label)
                                            <option value="{{ $key }}" @selected(old("entries.{$intern->id}.status", $existing?->status) === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="entries[{{ $intern->id }}][note]" class="form-control form-control-sm" value="{{ old("entries.{$intern->id}.note", $existing?->note) }}" placeholder="Açıklama…" @disabled(! auth()->user()->can('stajyer.update'))>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @can('stajyer.update')
                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Devam Kayıtlarını Kaydet</button>
                    </div>
                @endcan
            </form>
        @endif
    </div>
</div>

{{-- Aylık Özet Tablosu --}}
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="mb-0">Aylık Devam Özeti · {{ $monthStart->translatedFormat('F Y') }}</h6>
        <form method="GET" action="{{ route('stajyer.devam') }}" class="d-flex align-items-center gap-2">
            <input type="hidden" name="tarih" value="{{ $selectedDate->toDateString() }}">
            <input type="month" name="ay" value="{{ $monthStart->format('Y-m') }}" class="form-control form-control-sm" onchange="this.form.submit()">
            <button type="submit" class="btn btn-sm btn-light">Listele</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-modern table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Stajyer</th>
                    <th class="text-center">Geldi</th>
                    <th class="text-center">Geç</th>
                    <th class="text-center">İzinli</th>
                    <th class="text-center">Gelmedi</th>
                    <th class="text-center">Toplam</th>
                    <th class="text-end">Devam Oranı</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($monthlySummary as $row)
                <tr>
                    <td><a href="{{ route('stajyer.show', $row['intern']) }}" class="fw-semibold text-decoration-none">{{ $row['intern']->full_name }}</a></td>
                    <td class="text-center"><x-badge tone="success">{{ $row['geldi'] }}</x-badge></td>
                    <td class="text-center"><x-badge tone="warning">{{ $row['gec'] }}</x-badge></td>
                    <td class="text-center"><x-badge tone="info">{{ $row['izinli'] }}</x-badge></td>
                    <td class="text-center"><x-badge tone="danger">{{ $row['gelmedi'] }}</x-badge></td>
                    <td class="text-center">{{ $row['total'] }}</td>
                    <td class="text-end fw-semibold">{{ $row['rate'] !== null ? '%'.$row['rate'] : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="bi-table" title="Bu ay için devam özeti bulunmuyor" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
