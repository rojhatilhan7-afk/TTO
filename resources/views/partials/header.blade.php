@php
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $latest = $user->notifications()->latest()->limit(5)->get();
@endphp
<header class="topbar">
    <button class="icon-btn" type="button" data-sidebar-toggle aria-label="Menüyü aç/kapat" title="Menüyü daralt / genişlet">
        <i class="bi bi-layout-sidebar"></i>
    </button>
    <span class="topbar-sep d-none d-sm-block"></span>

    <nav aria-label="breadcrumb" class="d-none d-sm-block min-w-0">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">TTO</a></li>
            @hasSection('breadcrumb')
                @yield('breadcrumb')
            @else
                <li class="breadcrumb-item active text-truncate">@yield('title', 'Panel')</li>
            @endif
        </ol>
    </nav>

    <div class="ms-auto d-flex align-items-center gap-2">
        <button type="button" class="topbar-search" data-search-open>
            <i class="bi bi-search"></i><span>Ara…</span><kbd class="kbd">⌘K</kbd>
        </button>

        <button type="button" class="icon-btn" data-theme-toggle aria-label="Tema değiştir" title="Açık / Koyu tema">
            <i data-theme-icon class="bi bi-moon-stars"></i>
        </button>

        <div class="dropdown" data-notif-poll-url="{{ route('bildirim.durum') }}">
            <button class="icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Bildirimler" title="Bildirimler">
                <i class="bi bi-bell"></i>
                <span class="icon-dot {{ $unread ? '' : 'd-none' }}" data-notif-badge>{{ $unread > 9 ? '9+' : $unread }}</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end p-0" style="width: 340px;">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom" style="border-color: var(--border) !important;">
                    <strong class="small">Bildirimler</strong>
                    <a href="{{ route('bildirim.index') }}" class="small text-muted">Tümünü gör</a>
                </div>
                @forelse ($latest as $n)
                    <a href="{{ route('bildirim.ac', $n->id) }}" class="dropdown-item d-flex gap-2 align-items-start py-2 {{ $n->read_at ? '' : 'fw-semibold' }}">
                        <span class="stat-icon tone-{{ $n->data['tone'] ?? 'primary' }}" style="width:30px;height:30px;font-size:.88rem;border-radius:6px"><i class="bi {{ $n->data['icon'] ?? 'bi-bell' }}"></i></span>
                        <span class="text-wrap small">{{ $n->data['title'] ?? 'Bildirim' }}<br><small class="text-muted fw-normal">{{ $n->created_at->diffForHumans() }}</small></span>
                    </a>
                @empty
                    <div class="empty-state py-4"><i class="bi bi-bell-slash"></i><p class="small mb-0 mt-2">Bildirim yok</p></div>
                @endforelse
            </div>
        </div>

        <div class="dropdown">
            <button class="d-flex align-items-center gap-2 border-0 bg-transparent p-1 rounded-2" data-bs-toggle="dropdown" style="color: var(--foreground)">
                <span class="avatar">{{ $user->initials }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end" style="min-width: 220px;">
                <li class="px-3 py-2">
                    <div class="fw-semibold small">{{ $user->name }}</div>
                    <small class="text-muted">{{ $user->email }}</small>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('profil.edit') }}"><i class="bi bi-person me-2"></i>Profilim</a></li>
                @can('ayar.view')<li><a class="dropdown-item" href="{{ route('ayar.index') }}"><i class="bi bi-gear me-2"></i>Sistem Ayarları</a></li>@endcan
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Oturumu Kapat</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
