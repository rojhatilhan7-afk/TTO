@extends('layouts.app')
@section('title', $item->exists ? 'Girişimi Düzenle' : 'Yeni Girişim / Başvuru')
@section('content')
<x-page-header :title="$item->exists ? $item->code.' — Düzenle' : 'Yeni Girişim / Başvuru'" />
<div class="card" style="max-width: 940px">
    <form method="POST" action="{{ $item->exists ? route('girisimcilik.update', $item) : route('girisimcilik.store') }}" class="card-body">
        @csrf @if($item->exists) @method('PUT') @endif
        <div class="row g-3">
            <x-field name="code" label="Girişim Kodu" :value="$item->code" placeholder="Otomatik üretilir" />
            <x-field name="stage" type="select" label="Aşama" :options="$stages" :value="$item->stage" required />
            <x-field name="name" label="Girişim / Proje Adı" :value="$item->name" col="col-12" required />
            <x-field name="founder_name" label="Kurucu / Girişimci Adı" :value="$item->founder_name" required />
            <x-field name="founder_email" type="email" label="E-posta" :value="$item->founder_email" />
            <x-field name="founder_phone" label="Telefon" :value="$item->founder_phone" />
            <x-field name="sector" label="Sektör" :value="$item->sector" />
            <x-field name="organization_id" type="select" label="İlişkili Şirket / Kurum" :options="$organizations->pluck('name', 'id')" :value="$item->organization_id" />
            <x-field name="mentor_personnel_id" type="select" label="Atanan Mentor (Personel)" :options="$personnel->pluck('full_name', 'id')" :value="$item->mentor_personnel_id" />
            <x-field name="training_id" type="select" label="İlişkili Girişimcilik Eğitimi" :options="$trainings->pluck('title', 'id')" :value="$item->training_id" />
            <x-field name="applied_at" type="date" label="Başvuru Tarihi" :value="$item->applied_at?->format('Y-m-d')" />
            <x-field name="evaluation_score" type="number" label="Değerlendirme Puanı (0-100)" :value="$item->evaluation_score" min="0" max="100" />
            <x-field name="investment_status" label="Yatırım / Destek Durumu" :value="$item->investment_status" />
            <x-field name="team_members" type="textarea" label="Ekip Üyeleri" :value="$item->team_members" col="col-12" rows="2" />
            <x-field name="business_idea" type="textarea" label="İş Fikri / İş Planı Özeti" :value="$item->business_idea" col="col-12" rows="3" />
            <x-field name="evaluation_note" type="textarea" label="Değerlendirme Notu" :value="$item->evaluation_note" col="col-12" rows="2" />
        </div>
        <div class="d-flex gap-2 mt-4"><button class="btn btn-primary" type="submit">Kaydet</button><a href="{{ route('girisimcilik.index') }}" class="btn btn-light">Vazgeç</a></div>
    </form>
</div>
@endsection
