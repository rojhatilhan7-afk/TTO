@extends('layouts.app')
@section('title', 'Staj Takvimi')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('stajyer.index') }}">Stajyer Takibi</a></li>
    <li class="breadcrumb-item active">Staj Takvimi</li>
@endsection

@section('content')
<x-page-header title="Staj Takvimi" subtitle="Aylık staj başlangıç, bitiş ve aktif stajyer yoğunluğu.">
    <x-slot:actions>
        <a href="{{ route('stajyer.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Stajyerler</a>
        <a href="{{ route('stajyer.devam') }}" class="btn btn-outline-secondary"><i class="bi bi-calendar2-check me-1"></i>Devam Çizelgesi</a>
    </x-slot:actions>
</x-page-header>

<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('stajyer.takvim', ['ay' => $prevMonth]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-left"></i></a>
            <h6 class="mb-0 px-2">{{ $monthStart->translatedFormat('F Y') }}</h6>
            <a href="{{ route('stajyer.takvim', ['ay' => $nextMonth]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-right"></i></a>
        </div>
        <form method="GET" action="{{ route('stajyer.takvim') }}" class="d-flex align-items-center gap-2">
            <input type="month" name="ay" value="{{ $monthStart->format('Y-m') }}" class="form-control form-control-sm" onchange="this.form.submit()">
            <a href="{{ route('stajyer.takvim') }}" class="btn btn-sm btn-light">Bugün</a>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered mb-0" style="table-layout: fixed;">
            <thead>
                <tr class="text-center small text-muted">
                    <th>Pzt</th>
                    <th>Sal</th>
                    <th>Çar</th>
                    <th>Per</th>
                    <th>Cum</th>
                    <th>Cmt</th>
                    <th>Paz</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($weeks as $week)
                <tr>
                    @foreach ($week as $cell)
                        <td class="align-top p-2" style="height: 115px; {{ ! $cell['in_month'] ? 'opacity: .45;' : '' }} {{ $cell['is_today'] ? 'background: var(--tto-surface-2);' : '' }}">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small {{ $cell['is_today'] ? 'fw-bold text-primary' : 'text-muted' }}">{{ $cell['date']->day }}</span>
                                @if ($cell['active_count'] > 0)
                                    <span class="badge-soft tone-primary" style="font-size:.7rem;">{{ $cell['active_count'] }} aktif</span>
                                @endif
                            </div>

                            <div class="d-flex flex-column gap-1">
                                @foreach ($cell['starting']->take(2) as $in)
                                    <a href="{{ route('stajyer.show', $in) }}" class="badge-soft tone-success text-decoration-none text-truncate d-block" style="font-size:.72rem;" title="Başlangıç: {{ $in->full_name }}">
                                        ▶ {{ $in->full_name }}
                                    </a>
                                @endforeach
                                @foreach ($cell['ending']->take(2) as $in)
                                    <a href="{{ route('stajyer.show', $in) }}" class="badge-soft tone-warning text-decoration-none text-truncate d-block" style="font-size:.72rem;" title="Bitiş: {{ $in->full_name }}">
                                        ■ {{ $in->full_name }}
                                    </a>
                                @endforeach
                            </div>
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><h6 class="mb-0">Bu Ayda Aktif / Planlı Stajyerler ({{ $interns->count() }})</h6></div>
    <div class="table-responsive">
        <table class="table table-modern table-hover mb-0">
            <thead>
                <tr>
                    <th>Stajyer</th>
                    <th>Üniversite / Bölüm</th>
                    <th>Tarih Aralığı</th>
                    <th>Sorumlu</th>
                    <th>Durum</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($interns as $intern)
                <tr>
                    <td><a href="{{ route('stajyer.show', $intern) }}" class="fw-semibold text-decoration-none">{{ $intern->full_name }}</a></td>
                    <td>{{ $intern->university }} · <small class="text-muted">{{ $intern->department }}</small></td>
                    <td class="text-nowrap">{{ $intern->start_date?->format('d.m.Y') }} – {{ $intern->end_date?->format('d.m.Y') }}</td>
                    <td>{{ $intern->supervisor?->full_name ?? '—' }}</td>
                    <td><x-badge :tone="$intern->status_tone">{{ $intern->status_label }}</x-badge></td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty icon="bi-calendar3" title="Bu ay için planlı stajyer bulunmuyor" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
