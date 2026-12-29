@extends('layouts.app')
@section('title', 'Bakım / Onarım Kayıtları')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('demirbas.index') }}">Demirbaş Yönetimi</a></li>
    <li class="breadcrumb-item active">Bakım / Onarım</li>
@endsection
@section('content')
<x-page-header title="Bakım / Onarım Kayıtları" subtitle="Demirbaşlara ait planlı, devam eden ve tamamlanan bakım/onarım süreçleri.">
    <x-slot:actions>
        <a href="{{ route('demirbas.index') }}" class="btn btn-light"><i class="bi bi-laptop me-1"></i>Demirbaşlara Dön</a>
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Demirbaş, servis veya açıklama ara…">
        <select name="type" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm türler</option>
            @foreach ($types as $k => $v)
                <option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm durumlar</option>
            @foreach ($statuses as $k => $v)
                <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
        @if (request()->hasAny(['q', 'type', 'status']))
            <a href="{{ route('demirbas.bakimlar') }}" class="btn btn-light"><i class="bi bi-x-lg"></i></a>
        @endif
    </form>

    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead>
                <tr>
                    <th>Demirbaş</th>
                    <th>Tür</th>
                    <th>Tarih</th>
                    <th>Açıklama / Servis</th>
                    <th class="text-end">Maliyet</th>
                    <th>Durum</th>
                    <th class="text-end">İşlem</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($maintenances as $m)
                <tr>
                    <td>
                        @if ($m->asset)
                            <a href="{{ route('demirbas.show', $m->asset) }}" class="fw-semibold text-decoration-none">{{ $m->asset->name }}</a>
                            <div class="small text-muted"><code>{{ $m->asset->asset_no }}</code></div>
                        @else
                            —
                        @endif
                    </td>
                    <td><x-badge tone="secondary">{{ $m->type_label }}</x-badge></td>
                    <td class="small text-nowrap">
                        {{ $m->started_at?->format('d.m.Y') }}
                        @if ($m->completed_at)<div class="text-muted">Bitiş: {{ $m->completed_at->format('d.m.Y') }}</div>@endif
                    </td>
                    <td class="small">
                        <div>{{ $m->description }}</div>
                        @if ($m->vendor)<div class="text-muted">{{ $m->vendor }}</div>@endif
                    </td>
                    <td class="text-end text-nowrap small">{{ $m->cost !== null ? number_format((float) $m->cost, 2, ',', '.').' ₺' : '—' }}</td>
                    <td><x-badge :tone="$m->status_tone">{{ $m->status_label }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        @if ($m->status !== 'tamamlandi')
                            @can('demirbas.assign')
                                <form method="POST" action="{{ route('demirbas.bakim.tamamla', $m) }}" class="d-inline" data-confirm="Bu bakım kaydı tamamlandı olarak işaretlenecek.">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Tamamla"><i class="bi bi-check-lg"></i></button>
                                </form>
                            @endcan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty icon="bi-wrench" title="Bakım/onarım kaydı bulunamadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($maintenances->hasPages())
        <div class="card-footer">{{ $maintenances->links() }}</div>
    @endif
</div>
@endsection
