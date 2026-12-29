@extends('layouts.app')
@section('title', 'Mentorluk Kayıtları')
@section('content')
<x-page-header title="Mentorluk Oturumları" subtitle="Tüm girişimlere verilen mentorluk görüşmeleri." />
<div class="card"><div class="table-responsive"><table class="table table-modern">
    <thead><tr><th>Tarih</th><th>Girişim</th><th>Mentor</th><th>Konu</th></tr></thead>
    <tbody>
    @forelse($mentorings as $m)
        <tr><td>{{ $m->session_date->format('d.m.Y') }}</td><td><a href="{{ route('girisimcilik.show', $m->venture_id) }}">{{ $m->venture?->name }}</a></td><td>{{ $m->mentor_name }}</td><td>{{ $m->topic }}</td></tr>
    @empty
        <tr><td colspan="4"><x-empty icon="bi-chat-dots" title="Mentorluk kaydı yok" /></td></tr>
    @endforelse
    </tbody>
</table></div></div>
@endsection
