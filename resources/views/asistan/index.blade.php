@extends('layouts.app')
@section('title', 'Akıllı Yönetici Asistanı ve Kurumsal Hafıza')
@section('breadcrumb')
    <li class="breadcrumb-item">Genel</li>
    <li class="breadcrumb-item active">Akıllı Asistan & Kurumsal Hafıza</li>
@endsection

@section('content')
<x-page-header title="Akıllı Yönetici Asistanı & Kurumsal Hafıza" subtitle="Yetkili olduğunuz gerçek kurumsal veriler üzerinden doğal dilde soru sorun, kaynaklı yanıt alın ve kurumsal hafızada arayın.">
    <x-slot:actions>
        <x-badge :tone="$aiConfigured ? 'success' : 'secondary'">
            {{ $aiConfigured ? 'Harici AI Sağlayıcı Aktif' : 'Deterministik DB Motoru (Fallback)' }}
        </x-badge>
    </x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header fw-semibold"><i class="bi bi-stars me-1 text-primary"></i>Yönetici Asistanı (Yetki Kontrollü)</div>
            <div class="card-body">
                <form method="POST" action="{{ route('asistan.ask') }}" class="d-flex gap-2 mb-3">
                    @csrf
                    @if($activeConv)<input type="hidden" name="conversation_id" value="{{ $activeConv->id }}">@endif
                    <input type="text" name="question" class="form-control" placeholder="Örn: Bu ay kaç eğitim düzenlendi? Hangi demirbaşların garantisi bitmek üzere?" required>
                    <button class="btn btn-primary text-nowrap" type="submit"><i class="bi bi-send"></i>Sor</button>
                </form>

                <div class="vstack gap-2" style="max-height: 420px; overflow-y: auto;">
                    @forelse($activeConv?->messages_json ?? [] as $m)
                        <div class="p-3 rounded-2 {{ $m['role'] === 'user' ? 'bg-light text-dark ms-4' : 'border' }}" style="border-color: var(--border) !important;">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <strong>{{ $m['role'] === 'user' ? 'Siz' : 'TTO Asistan' }}</strong>
                                <span>{{ $m['at'] ?? '' }}</span>
                            </div>
                            <div class="small">{!! nl2br(e($m['text'] ?? '')) !!}</div>
                            @if(!empty($m['citations']))
                                <div class="mt-2 pt-2 border-top small" style="border-color: var(--border) !important;">
                                    <div class="text-muted mb-1"><strong>Kaynak Kayıtlar:</strong></div>
                                    @foreach($m['citations'] as $c)
                                        <div><x-badge tone="secondary">{{ $c['module'] }}</x-badge> <a href="{{ $c['url'] }}">{{ $c['title'] }}</a> <span class="text-muted">({{ $c['date'] }} · {{ $c['meta'] }})</span></div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @empty
                        <x-empty icon="bi-chat-dots" title="Soru sormaya başlayın" text="Yanıtlar yalnızca erişim yetkiniz olan gerçek veritabanı kayıtlarından üretilir." />
                    @endforelse
                </div>

                @if($activeConv && $activeConv->action_status === 'onay_bekliyor' && !empty($activeConv->pending_action_json))
                    @can('asistan.execute')
                    <div class="alert alert-warning mt-3 mb-0 d-flex justify-content-between align-items-center gap-2">
                        <div class="small"><strong>Kontrollü İşlem Önerisi:</strong> {{ $activeConv->pending_action_json['label'] ?? '' }} (Onayınız olmadan işlem yürütülmez.)</div>
                        <form method="POST" action="{{ route('asistan.confirm', $activeConv) }}">@csrf
                            <button class="btn btn-sm btn-primary" type="submit">Onayla ve Oluştur</button>
                        </form>
                    </div>
                    @endcan
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-journal-bookmark me-1"></i>Kurumsal Hafıza Arama</div>
            <div class="card-body">
                <form method="GET" class="d-flex gap-2 mb-3">
                    <input type="search" name="hafiza" value="{{ $memoryQuery }}" class="form-control form-control-sm" placeholder="Geçmiş eğitim, proje, patent, belge ara…">
                    <button class="btn btn-sm btn-primary" type="submit">Ara</button>
                </form>
                @if($memoryQuery !== '')
                    @forelse($memoryResults as $r)
                        <div class="border-bottom py-2 small" style="border-color: var(--border) !important;">
                            <x-badge tone="secondary">{{ $r['module'] }}</x-badge>
                            <a href="{{ $r['url'] }}" class="fw-medium">{{ $r['title'] }}</a>
                            <div class="text-muted">{{ $r['date'] }} · {{ $r['meta'] }}</div>
                        </div>
                    @empty
                        <div class="small text-muted">Yetkili erişim kapsamınızda eşleşen kurumsal hafıza kaydı bulunamadı.</div>
                    @endforelse
                @else
                    <div class="small text-muted">Eğitim, proje, FSMH, yazışma ve onaylı belgelerde kaynak gösterimli arama yapın.</div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-link-45deg me-1"></i>Akıllı Veri İlişkilendirme ({{ $links->count() }})</div>
            <div class="card-body small">
                @forelse($links->take(6) as $l)
                    <div class="d-flex justify-content-between border-bottom py-1" style="border-color: var(--border) !important;">
                        <span><strong>{{ $l->source_type }}#{{ $l->source_id }}</strong> → <strong>{{ $l->target_type }}#{{ $l->target_id }}</strong></span>
                        <x-badge tone="info">{{ $l->relation_type }}</x-badge>
                    </div>
                @empty
                    <div class="text-muted">Henüz manuel/otomatik çapraz ilişki kaydı yok.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
