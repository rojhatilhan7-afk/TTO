@extends('layouts.app')
@section('title', 'Yetkilendirme Paneli')
@section('breadcrumb')
    <li class="breadcrumb-item">Sistem</li>
    <li class="breadcrumb-item active">Yetkilendirme Paneli</li>
@endsection

@section('content')
<x-page-header title="Kullanıcı ve Sekme Bazlı Yetkilendirme" subtitle="Her kullanıcı için modül, alt sekme ve işlem bazında (Salt Görüntüleme dahil) yetkileri yönetin." />

<div class="row g-3">
    {{-- Sol: Kullanıcı Seçimi --}}
    <div class="col-lg-3">
        <div class="card">
            <div class="card-header">Kullanıcılar</div>
            <div class="list-group list-group-flush">
                @foreach ($users as $u)
                    <a href="{{ route('yetki.index', ['user_id' => $u->id]) }}"
                       class="list-group-item list-group-item-action d-flex align-items-center gap-2 {{ $selectedUser?->id === $u->id ? 'active' : '' }}"
                       style="{{ $selectedUser?->id === $u->id ? 'background:var(--accent);color:var(--foreground);border-color:var(--border);font-weight:600' : '' }}">
                        <span class="avatar">{{ $u->initials }}</span>
                        <div class="min-w-0">
                            <div class="text-truncate small">{{ $u->name }}</div>
                            <small class="text-muted d-block text-truncate">{{ $u->role?->name ?? 'Rol yok' }}</small>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Sağ: Dinamik Yetki Matrisi --}}
    <div class="col-lg-9">
        @if ($selectedUser)
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="fw-semibold">{{ $selectedUser->name }}</span>
                    <small class="text-muted ms-2">{{ $selectedUser->email }} · {{ $selectedUser->role?->name }}</small>
                </div>
                @if ($canManageTarget)
                <div class="d-flex flex-wrap gap-1">
                    <button type="button" class="btn btn-sm btn-light" onclick="setPermMode('viewOnly')"><i class="bi bi-eye"></i>Yalnızca Görüntüleme</button>
                    <button type="button" class="btn btn-sm btn-light" onclick="setPermMode('all')"><i class="bi bi-check-all"></i>Tümünü Seç</button>
                    <button type="button" class="btn btn-sm btn-light" onclick="setPermMode('none')"><i class="bi bi-x-lg"></i>Tümünü Kaldır</button>
                </div>
                @endif
            </div>

            @if (! $canManageTarget)
                <div class="card-body">
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-shield-exclamation me-1"></i>
                        Bu kullanıcının yetkilerini değiştirme yetkiniz yok (Yöneticiler kendi yetkilerini, Admin veya diğer Yöneticileri değiştiremez).
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('yetki.update', $selectedUser) }}" class="card-body" id="permMatrixForm">
                    @csrf @method('PUT')
                    <div class="row g-3 mb-4">
                        <div class="col-md-5">
                            <label class="form-label">Temel Rol</label>
                            <select name="role_id" class="form-select">
                                @foreach ($assignableRoles as $r)
                                    <option value="{{ $r->id }}" @selected($selectedUser->role_id == $r->id)>{{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Değişiklik Gerekçesi (Audit Log)</label>
                            <input type="text" name="reason" class="form-control" placeholder="Örn: Eğitim modülü salt okunur yetki verildi">
                        </div>
                    </div>

                    <div class="accordion" id="permAccordion">
                        @foreach ($modules as $modKey => $mod)
                            <div class="accordion-item mb-2 border rounded-2" style="background:var(--card);border-color:var(--border) !important">
                                <h2 class="accordion-header">
                                    <button class="accordion-button {{ $loop->first ? '' : 'collapsed' }} py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#mod_{{ $modKey }}" style="background:transparent;color:var(--foreground);box-shadow:none;font-size:.86rem;font-weight:600">
                                        {{ $mod['label'] }}
                                    </button>
                                </h2>
                                <div id="mod_{{ $modKey }}" class="accordion-collapse collapse {{ $loop->first ? 'show' : '' }}">
                                    <div class="accordion-body pt-1 pb-3">
                                        <div class="row g-2">
                                            @foreach ($mod['permissions'] as $actKey => $actLabel)
                                                @php
                                                    $fullKey = "{$modKey}.{$actKey}";
                                                    $canGrant = auth()->user()->isSuperAdmin() || in_array($fullKey, $actorPermKeys, true);
                                                    $isChecked = in_array($fullKey, $effectiveKeys, true);
                                                    $isView = str_ends_with($fullKey, '.view');
                                                @endphp
                                                <div class="col-md-6">
                                                    <label class="d-flex align-items-center gap-2 p-2 rounded-2 border small" style="border-color:var(--border) !important;cursor:{{ $canGrant ? 'pointer' : 'not-allowed' }};opacity:{{ $canGrant ? '1' : '.5' }}">
                                                        <input type="checkbox" class="form-check-input m-0 perm-cb" data-view="{{ $isView ? '1' : '0' }}"
                                                               name="permissions[]" value="{{ $fullKey }}"
                                                               @checked($isChecked) @disabled(! $canGrant)>
                                                        <span class="flex-grow-1">{{ $actLabel }} <code class="text-muted ms-1" style="font-size:.7rem">{{ $fullKey }}</code></span>
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i>Yetkileri Kaydet</button>
                    </div>
                </form>
            @endif
        </div>
        @endif

        <div class="card">
            <div class="card-header">Yetki Değişiklik Geçmişi (Audit Log)</div>
            <div class="table-responsive">
                <table class="table table-modern table-hover">
                    <thead><tr><th>Tarih</th><th>İşlemi Yapan</th><th>Açıklama</th><th>IP</th></tr></thead>
                    <tbody>
                    @forelse ($history as $h)
                        <tr>
                            <td class="text-nowrap text-muted">{{ $h->created_at->format('d.m.Y H:i') }}</td>
                            <td>{{ $h->user_name }}</td>
                            <td>{{ $h->description }}</td>
                            <td class="text-muted">{{ $h->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-empty icon="bi-clock-history" title="Henüz yetki değişikliği kaydı yok" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function setPermMode(mode) {
    document.querySelectorAll('#permMatrixForm .perm-cb:not(:disabled)').forEach((cb) => {
        if (mode === 'all') cb.checked = true;
        else if (mode === 'none') cb.checked = false;
        else if (mode === 'viewOnly') cb.checked = cb.dataset.view === '1';
    });
}
</script>
@endpush
@endsection
