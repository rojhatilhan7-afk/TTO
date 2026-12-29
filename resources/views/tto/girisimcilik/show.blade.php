@extends('layouts.app')
@section('title', $item->code.' · '.$item->name)
@section('content')
<x-page-header :title="$item->code.' · '.$item->name" :subtitle="$item->founder_name.' · '.(\App\Models\TtoVenture::stages()[$item->stage] ?? $item->stage)">
    <x-slot:actions>
        @can('girisimcilik.update')<a href="{{ route('girisimcilik.edit', $item) }}" class="btn btn-light"><i class="bi bi-pencil"></i>Düzenle</a>@endcan
        @can('girisimcilik.delete')<x-delete-form :action="route('girisimcilik.destroy', $item)" label="Sil" class="btn btn-outline-danger" message="Girişim silinecek." />@endcan
    </x-slot:actions>
</x-page-header>
<div class="row g-3">
    <div class="col-lg-8 vstack gap-3">
        <div class="card"><div class="card-header">Girişim Künyesi & İlişkiler</div><div class="card-body"><dl class="row meta-list mb-0">
            <dt class="col-sm-4">Kurucu / Ekip</dt><dd class="col-sm-8">{{ $item->founder_name }} @if($item->team_members)<div class="small text-muted">{{ $item->team_members }}</div>@endif</dd>
            <dt class="col-sm-4">İlişkili Eğitim</dt><dd class="col-sm-8">@if($item->training)<a href="{{ route('egitim.show', $item->training) }}">{{ $item->training->title }}</a>@else — @endif</dd>
            <dt class="col-sm-4">İlişkili FSMH Kayıtları</dt><dd class="col-sm-8">@forelse($item->ipRecords as $ip)<a href="{{ route('fsmh.show', $ip) }}" class="me-2">{{ $ip->record_no }}</a>@empty — @endforelse</dd>
            <dt class="col-sm-4">İş Fikri</dt><dd class="col-sm-8">{{ $item->business_idea ?: '—' }}</dd>
        </dl></div></div>

        <div class="card"><div class="card-header">Mentorluk Oturumları ({{ $item->mentorings->count() }})</div>
            <div class="list-group list-group-flush">
                @forelse($item->mentorings as $m)
                    <div class="list-group-item">
                        <div class="fw-medium">{{ $m->session_date->format('d.m.Y') }} · {{ $m->topic }}</div>
                        <small class="text-muted">Mentor: {{ $m->mentor_name }}</small>
                        @if($m->notes)<div class="small mt-1">{{ $m->notes }}</div>@endif
                    </div>
                @empty
                    <div class="card-body"><x-empty icon="bi-chat-dots" title="Mentorluk kaydı yok" /></div>
                @endforelse
            </div>
        </div>

        @include('tto._documents_card', ['documents' => $documents, 'uploadPermission' => 'girisimcilik.belge.upload', 'downloadPermission' => 'girisimcilik.belge.download', 'uploadRoute' => route('girisimcilik.belge.store', $item)])
    </div>
    <div class="col-lg-4">
        @can('girisimcilik.mentorluk.create')
        <div class="card"><div class="card-header">Mentorluk Oturumu Ekle</div>
            <form method="POST" action="{{ route('girisimcilik.mentorluk.store', $item) }}" class="card-body vstack gap-2">
                @csrf
                <input type="text" name="mentor_name" class="form-control" placeholder="Mentor Adı *" required>
                <input type="date" name="session_date" value="{{ now()->format('Y-m-d') }}" class="form-control" required>
                <input type="text" name="topic" class="form-control" placeholder="Oturum Konusu *" required>
                <textarea name="notes" class="form-control" rows="2" placeholder="Notlar"></textarea>
                <button class="btn btn-primary btn-sm" type="submit">Kaydet</button>
            </form>
        </div>
        @endcan
    </div>
</div>
@endsection
