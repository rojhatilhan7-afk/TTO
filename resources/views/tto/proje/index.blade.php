@extends('layouts.app')
@section('title', 'Proje Yönetimi')
@section('content')
<x-page-header title="Proje Yönetimi ve Başvurular" subtitle="TÜBİTAK, AB, KOSGEB, Ar-Ge projeleri, iş paketleri ve belge tabanlı proje aktarımı.">
    <x-slot:actions>
        @can('aktarim.upload')<a href="{{ route('aktarim.index', ['modul' => 'proje']) }}" class="btn btn-light"><i class="bi bi-file-earmark-spreadsheet"></i>Excel / Belgeden Aktar</a>@endcan
        @can('proje.create')<a href="{{ route('proje.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Yeni Proje</a>@endcan
    </x-slot:actions>
</x-page-header>
<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Proje no, başlık veya yürütücü ara…">
        <select name="status" class="form-select"><option value="">Tüm durumlar</option>@foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn btn-primary">Filtrele</button>
    </form>
    <div class="table-responsive"><table class="table table-modern table-hover">
        <thead><tr><th>Proje No / Adı</th><th>Program / Tür</th><th>Yürütücü</th><th>Bütçe (TL)</th><th>İş Paketi</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
        <tbody>
        @forelse($items as $p)
            <tr>
                <td><a href="{{ route('proje.show', $p) }}" class="fw-semibold">{{ $p->project_no }} · {{ $p->title }}</a></td>
                <td class="small">{{ $p->program_name ?: ($p->project_type ?: '—') }}</td>
                <td class="small">{{ $p->coordinator_name ?: ($p->coordinator?->full_name ?? '—') }}</td>
                <td class="small text-nowrap">{{ $p->total_budget !== null ? number_format((float) $p->total_budget, 2, ',', '.') : '—' }}</td>
                <td><x-badge tone="secondary">{{ $p->work_packages_count }}</x-badge></td>
                <td><x-badge :tone="in_array($p->status, ['desteklendi','tamamlandi']) ? 'success' : 'secondary'">{{ $statuses[$p->status] ?? $p->status }}</x-badge></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('proje.show', $p) }}" class="btn btn-sm btn-light">Detay</a>
                    @can('proje.update')<a href="{{ route('proje.edit', $p) }}" class="btn btn-sm btn-light btn-icon"><i class="bi bi-pencil"></i></a>@endcan
                    @can('proje.delete')<x-delete-form :action="route('proje.destroy', $p)" message="Proje kaydı silinecek." />@endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-empty icon="bi-kanban" title="Proje kaydı yok" /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif
</div>
@endsection
