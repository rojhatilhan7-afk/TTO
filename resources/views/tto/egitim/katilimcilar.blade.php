@extends('layouts.app')
@section('title', 'Katılımcılar ve Sertifikalar')
@section('content')
<x-page-header title="Eğitim Katılımcıları ve Sertifikalar" subtitle="Tüm eğitim programlarındaki katılımcı ve sertifika kayıtları." />
<div class="card">
    <form method="GET" class="filter-bar">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control search-input" placeholder="Ad soyad veya kurum ara…">
        <a href="{{ route('egitim.katilimcilar', ['sertifika' => request('sertifika') ? null : 1]) }}" class="btn btn-light">{{ request('sertifika') ? 'Tümünü Göster' : 'Sadece Sertifikalılar' }}</a>
        <button class="btn btn-primary">Ara</button>
    </form>
    <div class="table-responsive"><table class="table table-modern">
        <thead><tr><th>Ad Soyad</th><th>Eğitim</th><th>Kurum</th><th>Devam</th><th>Sertifika No</th></tr></thead>
        <tbody>
        @forelse($participants as $p)
            <tr>
                <td>{{ $p->full_name }}</td>
                <td><a href="{{ route('egitim.show', $p->training_id) }}">{{ $p->training?->title }}</a></td>
                <td>{{ $p->institution ?: '—' }}</td>
                <td><x-badge tone="secondary">{{ $p->attendance_status }}</x-badge></td>
                <td>{{ $p->certificate_no ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="5"><x-empty icon="bi-award" title="Katılımcı kaydı yok" /></td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($participants->hasPages())<div class="card-footer">{{ $participants->links() }}</div>@endif
</div>
@endsection
