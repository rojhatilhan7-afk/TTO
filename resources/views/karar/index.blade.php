@extends('layouts.app')
@section('title', 'Yönetici Karar Merkezi')
@section('breadcrumb')
    <li class="breadcrumb-item">Genel</li>
    <li class="breadcrumb-item active">Yönetici Karar Merkezi</li>
@endsection

@section('content')
<x-page-header title="Yönetici Karar Merkezi" subtitle="Gecikmeler, bütçe aşımı riskleri, garanti/FSMH son tarihleri ve erken uyarılar tek merkezde." />

<div class="row g-2 mb-4">
    <div class="col-6 col-md-3"><x-stat-card icon="bi-kanban" label="Aktif Projeler" :value="$metrics['active_projects']" :href="route('proje.index')" /></div>
    <div class="col-6 col-md-3"><x-stat-card icon="bi-mortarboard" label="Aktif Eğitimler" :value="$metrics['active_trainings']" :href="route('egitim.index')" /></div>
    <div class="col-6 col-md-3"><x-stat-card icon="bi-file-earmark-check" label="Bekleyen Onay" :value="$metrics['pending_approvals']" :tone="$metrics['pending_approvals']>0?'warning':'success'" :href="route('dosya.onay.index')" /></div>
    <div class="col-6 col-md-3"><x-stat-card icon="bi-exclamation-triangle" label="Açık Risk Uyarısı" :value="$metrics['open_alerts']" :tone="$metrics['open_alerts']>0?'danger':'success'" /></div>
    <div class="col-6 col-md-3"><x-stat-card icon="bi-list-task" label="Geciken Görevler" :value="$metrics['overdue_tasks']" :tone="$metrics['overdue_tasks']>0?'danger':'secondary'" /></div>
    <div class="col-6 col-md-3"><x-stat-card icon="bi-cash-stack" label="Bütçe Gerçekleşme" :value="'%'.$metrics['budget_ratio']" :tone="$metrics['budget_ratio']>=85?'danger':'primary'" :href="route('finans.index')" /></div>
    <div class="col-6 col-md-3"><x-stat-card icon="bi-shield-exclamation" label="Garanti (30g)" :value="$metrics['expiring_warranties']" :href="route('demirbas.index', ['warranty_expiring'=>1])" /></div>
    <div class="col-6 col-md-3"><x-stat-card icon="bi-lightbulb" label="Yaklaşan FSMH" :value="$metrics['upcoming_fsmh']" :href="route('fsmh.index')" /></div>
</div>

<div class="card">
    <div class="card-header fw-semibold">Erken Uyarı ve Karar Önerileri</div>
    <div class="table-responsive">
        <table class="table table-modern table-hover">
            <thead><tr><th>Öncelik / Kategori</th><th>Uyarı ve Önerilen Aksiyon</th><th>Durum</th><th class="text-end">İşlem</th></tr></thead>
            <tbody>
            @forelse($alerts as $a)
                <tr>
                    <td>
                        @php($pt = match($a->priority){'kritik'=>'danger','yuksek'=>'warning','orta'=>'info',default=>'secondary'})
                        <x-badge :tone="$pt">{{ strtoupper($a->priority) }}</x-badge>
                        <x-badge tone="secondary">{{ $a->category }}</x-badge>
                    </td>
                    <td class="small">
                        <div class="fw-semibold">@if($a->url)<a href="{{ $a->url }}">{{ $a->title }}</a>@else {{ $a->title }} @endif</div>
                        <div class="text-muted">{{ $a->description }}</div>
                        @if($a->recommended_action)<div class="text-primary mt-1"><i class="bi bi-lightbulb me-1"></i>Öneri: {{ $a->recommended_action }}</div>@endif
                    </td>
                    <td><x-badge :tone="$a->status==='cozuldu'?'success':'warning'">{{ $a->status }}</x-badge></td>
                    <td class="text-end">
                        @can('karar.manage')
                        @if(in_array($a->status, ['acik', 'inceleniyor'], true))
                            <form method="POST" action="{{ route('karar.close', $a) }}" class="d-flex gap-1 justify-content-end">
                                @csrf
                                <input type="hidden" name="status" value="cozuldu">
                                <input type="text" name="closed_reason" class="form-control form-control-sm" style="max-width:160px" placeholder="Çözüm notu…" required>
                                <button class="btn btn-sm btn-outline-success" type="submit">Çözüldü</button>
                            </form>
                        @endif
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="4"><x-empty icon="bi-shield-check" title="Açık erken uyarı bulunmuyor" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($alerts->hasPages())<div class="card-footer">{{ $alerts->links() }}</div>@endif
</div>
@endsection
