@extends('layouts.app')
@section('title', 'Yedekleme ve Felaket Kurtarma')
@section('breadcrumb')
    <li class="breadcrumb-item">Sistem</li>
    <li class="breadcrumb-item active">Yedekleme</li>
@endsection

@section('content')
<x-page-header title="Yedekleme ve Felaket Kurtarma Merkezi" subtitle="Private storage üzerinde SHA-256 bütünlük doğrulamalı kurumsal yedekleme geçmişi.">
    <x-slot:actions>
        @can('yedekleme.manage')
            <form method="POST" action="{{ route('yedekleme.run') }}" class="d-inline">@csrf
                <input type="hidden" name="type" value="veritabani">
                <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-hdd-stack"></i>Yeni Yedek Al</button>
            </form>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="card">
    <div class="card-header fw-semibold">Yedekleme Geçmişi ve Bütünlük Doğrulaması</div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Yedek Kodu</th><th>Tür</th><th>Boyut</th><th>SHA-256</th><th>Durum</th><th class="text-end">Doğrulama</th></tr></thead>
            <tbody>
            @forelse($backups as $b)
                <tr>
                    <td class="small fw-semibold">{{ $b->backup_code }}<div class="text-muted">{{ $b->created_at->format('d.m.Y H:i') }}</div></td>
                    <td><x-badge tone="secondary">{{ $b->type }}</x-badge></td>
                    <td class="small">{{ number_format($b->file_size / 1024, 1) }} KB</td>
                    <td class="small font-monospace text-muted">{{ $b->sha256_hash ? substr($b->sha256_hash, 0, 16).'…' : '—' }}</td>
                    <td><x-badge :tone="$b->status==='dogrulandi'?'success':($b->status==='basarisiz'?'danger':'info')">{{ $b->status }}</x-badge></td>
                    <td class="text-end">
                        @can('yedekleme.manage')
                            <form method="POST" action="{{ route('yedekleme.verify', $b) }}" class="d-inline">@csrf
                                <button class="btn btn-sm btn-light" type="submit">SHA-256 Doğrula</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty icon="bi-hdd-stack" title="Henüz yedek kaydı yok" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
