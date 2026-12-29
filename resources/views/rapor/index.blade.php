@extends('layouts.app')
@section('title', 'Raporlar')

@section('content')
<x-page-header title="Raporlar" subtitle="Tüm modüllerden gerçek verilerle PDF, Excel ve CSV çıktıları oluşturun.">
    @if ($dataset)
        <x-slot:actions>
            <button type="button" class="btn btn-light" onclick="window.print()"><i class="bi bi-printer me-1"></i>Yazdır</button>
            @can('rapor.export')
                <a href="{{ route('rapor.export', array_merge(['tur' => $activeType, 'format' => 'csv'], request()->only('from', 'to', 'category_id'))) }}" class="btn btn-light"><i class="bi bi-filetype-csv me-1"></i>CSV</a>
                <a href="{{ route('rapor.export', array_merge(['tur' => $activeType, 'format' => 'xlsx'], request()->only('from', 'to', 'category_id'))) }}" class="btn btn-light"><i class="bi bi-file-earmark-excel me-1"></i>Excel</a>
                <a href="{{ route('rapor.export', array_merge(['tur' => $activeType, 'format' => 'pdf'], request()->only('from', 'to', 'category_id'))) }}" class="btn btn-primary"><i class="bi bi-filetype-pdf me-1"></i>PDF</a>
            @endcan
        </x-slot:actions>
    @endif
</x-page-header>

{{-- Rapor Türleri --}}
<div class="row g-3 mb-4 no-print">
    @foreach ($definitions as $key => $def)
        <div class="col-sm-6 col-lg-4 col-xl-3">
            <a href="{{ route('rapor.index', ['tur' => $key]) }}"
               class="card h-100 text-decoration-none {{ $activeType === $key ? 'border-primary' : '' }}"
               style="{{ $activeType === $key ? 'box-shadow: 0 0 0 2px var(--tto-primary-soft)' : '' }}">
                <div class="card-body d-flex gap-3 align-items-start">
                    <span class="stat-icon {{ $activeType === $key ? 'tone-primary' : 'tone-secondary' }}"><i class="bi {{ $def['icon'] }}"></i></span>
                    <div class="min-w-0">
                        <div class="fw-semibold" style="color: var(--tto-text)">{{ $def['title'] }}</div>
                        <small class="text-muted">{{ $def['description'] }}</small>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>

@if ($dataset)
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span>{{ $dataset['title'] }}</span>
                <x-badge tone="primary" class="ms-2">{{ count($dataset['rows']) }} kayıt</x-badge>
            </div>
            @if (in_array($activeType, ['zimmet', 'stajyer', 'devam', 'dosya', 'veri'], true))
                <form method="GET" class="d-flex flex-wrap gap-2 align-items-center no-print">
                    <input type="hidden" name="tur" value="{{ $activeType }}">
                    @if ($activeType === 'veri')
                        <select name="category_id" class="form-select form-select-sm" style="width:200px">
                            <option value="">Tüm kategoriler</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm" style="width:150px">
                        <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm" style="width:150px">
                    @endif
                    <button class="btn btn-sm btn-primary" type="submit">Uygula</button>
                </form>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-modern table-hover">
                <thead>
                    <tr>
                        @foreach ($dataset['headers'] as $h)
                            <th>{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dataset['rows'] as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($dataset['headers']) }}"><x-empty icon="bi-file-earmark-text" title="Bu raporda gösterilecek kayıt yok" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    <div class="card">
        <div class="card-body">
            <x-empty icon="bi-bar-chart-line" title="Bir rapor seçin" text="Yukarıdaki modül kartlarından birini seçerek raporu önizleyebilir, yazdırabilir veya PDF/Excel/CSV olarak indirebilirsiniz." />
        </div>
    </div>
@endif
@endsection
