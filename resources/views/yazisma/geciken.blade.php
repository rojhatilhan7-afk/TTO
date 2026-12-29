@extends('layouts.app')
@section('title', 'Geciken Yazışmalar')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('yazisma.dashboard') }}">Yazışma Merkezi</a></li>
    <li class="breadcrumb-item active">Geciken Yazışmalar</li>
@endsection

@section('content')
<x-page-header title="Geciken Yazışmalar" subtitle="Son cevap tarihi geçmiş ancak henüz sonuçlandırılmamış resmî yazılar." />

<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Takip no, kurum veya konu ara…">
        <select name="priority" class="form-select" onchange="this.form.submit()">
            <option value="">Tüm öncelikler</option>
            @foreach (\App\Models\OfficialCorrespondence::priorities() as $k => $v)
                <option value="{{ $k }}" @selected(request('priority') === $k)>{{ $v }}</option>
            @endforeach
        </select>
        <button class="btn btn-light"><i class="bi bi-search"></i></button>
    </form>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Takip No</th><th>Tür</th><th>Kurum</th><th>Konu</th><th>Sorumlu</th><th>Son Tarih</th><th>Gecikme</th><th>Son İşlem</th></tr></thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td><a href="{{ route($item->direction === 'expected' ? 'yazisma.beklenen.show' : 'yazisma.gonderilen.show', $item) }}" class="fw-semibold">{{ $item->tracking_no }}</a></td>
                    <td><x-badge tone="secondary">{{ $item->direction === 'expected' ? 'Beklenen' : 'Gönderilen' }}</x-badge></td>
                    <td>{{ $item->institution }}</td>
                    <td>{{ $item->subject }}</td>
                    <td>{{ $item->responsible?->full_name ?? '—' }}</td>
                    <td class="text-nowrap">{{ $item->due_date->format('d.m.Y') }}</td>
                    <td><x-badge tone="danger">{{ $item->overdue_days }} gün</x-badge></td>
                    <td class="text-muted text-nowrap">{{ $item->updated_at->format('d.m.Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty icon="bi-check-circle" title="Gecikmiş yazışma bulunmuyor" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif
</div>
@endsection
