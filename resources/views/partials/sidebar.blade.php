@php
    $menu = config('menu');
    $user = auth()->user();
    $isActive = fn (array $patterns) => request()->routeIs(...$patterns);
@endphp
<aside class="sidebar" id="sidebar">
    <a href="{{ route('dashboard') }}" class="sidebar-brand">
        <span class="brand-mark">TTO</span>
        <span class="brand-text">TTO Management<small>Kurumsal Yönetim</small></span>
    </a>

    <nav class="sidebar-nav" aria-label="Ana menü">
        @foreach ($menu as $section => $items)
            @php
                $visible = collect($items)->filter(fn ($i) => \Illuminate\Support\Facades\Route::has($i['route']) && (! $i['permission'] || $user->can($i['permission'])));
            @endphp
            @if ($visible->isNotEmpty())
                <div class="nav-section">{{ $section }}</div>
                @foreach ($visible as $item)
                    @php
                        $active = $isActive($item['active'] ?? []);
                        $children = collect($item['children'] ?? [])->filter(fn ($c) => \Illuminate\Support\Facades\Route::has($c['route']) && (empty($c['permission']) || $user->can($c['permission'])));
                        $id = 'sub-'.\Illuminate\Support\Str::slug($item['label']);
                    @endphp
                    @if ($children->isNotEmpty())
                        <button type="button" class="nav-link-item {{ $active ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#{{ $id }}" aria-expanded="{{ $active ? 'true' : 'false' }}" data-tip="{{ $item['label'] }}" onclick="if(document.body.classList.contains('sidebar-collapsed')){ location.href='{{ route($item['route']) }}'; }">
                            <i class="bi {{ $item['icon'] }} nav-icon"></i>
                            <span class="nav-label text-truncate">{{ $item['label'] }}</span>
                            <i class="bi bi-chevron-right nav-caret"></i>
                        </button>
                        <div class="collapse nav-sub {{ $active ? 'show' : '' }}" id="{{ $id }}">
                            @foreach ($children as $child)
                                <a href="{{ route($child['route']) }}" class="nav-link-item {{ $isActive($child['active'] ?? []) ? 'active' : '' }}">
                                    <span class="nav-label text-truncate">{{ $child['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <a href="{{ route($item['route']) }}" class="nav-link-item {{ $active ? 'active' : '' }}" data-tip="{{ $item['label'] }}">
                            <i class="bi {{ $item['icon'] }} nav-icon"></i>
                            <span class="nav-label text-truncate">{{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            @endif
        @endforeach
    </nav>

    <div class="sidebar-footer">
        <span class="avatar">{{ $user->initials }}</span>
        <div class="sidebar-user-meta min-w-0 flex-grow-1">
            <div class="fw-semibold text-truncate" style="font-size:.8rem;color:var(--foreground)">{{ $user->name }}</div>
            <div class="text-truncate" style="font-size:.7rem;color:var(--sidebar-muted)">{{ $user->role?->name ?? 'Rol yok' }}</div>
        </div>
    </div>
</aside>
