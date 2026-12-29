@extends('layouts.app')
@section('title', 'Eğitim Takvimi')
@section('content')
<x-page-header title="Eğitim Takvimi" subtitle="Planlanan ve gerçekleştirilen eğitim faaliyetlerinin kronolojik takvimi." />
<div class="card"><div class="list-group list-group-flush">
    @forelse($items as $t)
        <a href="{{ route('egitim.show', $t) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
            <div><div class="fw-semibold">{{ $t->start_date->format('d.m.Y') }} · {{ $t->title }}</div><small class="text-muted">{{ \App\Models\TtoTraining::types()[$t->type] ?? $t->type }} · {{ $t->location ?: '—' }}</small></div>
            <x-badge tone="secondary">{{ \App\Models\TtoTraining::statuses()[$t->status] ?? $t->status }}</x-badge>
        </a>
    @empty
        <div class="card-body"><x-empty icon="bi-calendar" title="Takvimde eğitim yok" /></div>
    @endforelse
</div></div>
@endsection
