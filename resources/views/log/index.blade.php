@extends('layouts.app')
@section('title', 'İşlem Geçmişi')
@section('content')
<x-page-header title="İşlem Geçmişi" subtitle="Sistemdeki tüm önemli işlemler değiştirilemez şekilde kaydedilir." />
<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Açıklama veya kullanıcı ara…">
        <select name="module" class="form-select"><option value="">Tüm modüller</option>@foreach ($modules as $m)<option value="{{ $m }}" @selected(request('module') === $m)>{{ ucfirst($m) }}</option>@endforeach</select>
        <select name="action" class="form-select"><option value="">Tüm işlemler</option>@foreach ($actions as $k => $v)<option value="{{ $k }}" @selected(request('action') === $k)>{{ $v }}</option>@endforeach</select>
        <select name="user_id" class="form-select"><option value="">Tüm kullanıcılar</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ request('from') }}" class="form-control" style="max-width:160px" title="Başlangıç">
        <input type="date" name="to" value="{{ request('to') }}" class="form-control" style="max-width:160px" title="Bitiş">
        <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filtrele</button>
        <a href="{{ route('log.index') }}" class="btn btn-light">Temizle</a>
    </form>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Tarih</th><th>Kullanıcı</th><th>Modül</th><th>İşlem</th><th>Açıklama</th><th>Kayıt</th><th>IP</th><th></th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                @php($tone = match($log->action) { 'delete' => 'danger', 'create', 'stock_in', 'upload' => 'success', 'update', 'adjust', 'transfer' => 'warning', 'login', 'logout' => 'secondary', default => 'primary' })
                <tr>
                    <td class="text-nowrap">{{ $log->created_at->format('d.m.Y H:i:s') }}</td>
                    <td>{{ $log->user_name ?? '—' }}</td>
                    <td><x-badge tone="info">{{ ucfirst($log->module) }}</x-badge></td>
                    <td><x-badge :tone="$tone">{{ $log->action_label }}</x-badge></td>
                    <td>{{ $log->description }}</td>
                    <td class="text-muted text-nowrap">{{ $log->record_type ? $log->record_type.' #'.$log->record_id : '—' }}</td>
                    <td class="text-muted">{{ $log->ip_address }}</td>
                    <td class="text-end">@if($log->old_values || $log->new_values)<button class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#log{{ $log->id }}"><i class="bi bi-chevron-down"></i></button>@endif</td>
                </tr>
                @if ($log->old_values || $log->new_values)
                <tr class="collapse" id="log{{ $log->id }}"><td colspan="8" style="background: var(--tto-surface-2)">
                    <div class="row g-3 small">
                        <div class="col-md-6"><div class="section-title">Önceki değer</div><pre class="mb-0" style="white-space:pre-wrap;color:var(--tto-text)">{{ $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) : '—' }}</pre></div>
                        <div class="col-md-6"><div class="section-title">Yeni değer</div><pre class="mb-0" style="white-space:pre-wrap;color:var(--tto-text)">{{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) : '—' }}</pre></div>
                    </div>
                </td></tr>
                @endif
            @empty
                <tr><td colspan="8"><x-empty icon="bi-clock-history" title="Kayıt bulunamadı" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())<div class="card-footer">{{ $logs->links() }}</div>@endif
</div>
@endsection
