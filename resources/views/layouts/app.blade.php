<!DOCTYPE html>
@php
    $user = auth()->user();
    $theme = $user?->theme ?? 'light';
    $collapsed = (bool) ($user?->sidebar_collapsed);
@endphp
<html lang="tr" data-theme="{{ $theme }}" data-bs-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') · {{ config('app.name') }}</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%232563EB'/%3E%3Ctext x='16' y='22' font-size='16' font-weight='800' text-anchor='middle' fill='white' font-family='Arial'%3ET%3C/text%3E%3C/svg%3E">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="{{ $collapsed ? 'sidebar-collapsed' : '' }}" data-pref-url="{{ route('tercih.guncelle') }}" data-heartbeat-url="{{ \Illuminate\Support\Facades\Route::has('denetim.heartbeat') ? route('denetim.heartbeat') : '' }}">
    @include('partials.sidebar')
    <div class="sidebar-backdrop"></div>

    <div class="app-main">
        @include('partials.header')

        <main class="page-content">
            @yield('content')
        </main>

        <footer class="page-footer d-flex justify-content-between flex-wrap gap-2">
            <span>© {{ date('Y') }} Teknoloji Transfer Ofisi · TTO Management</span>
            <span>v1.0</span>
        </footer>
    </div>

    {{-- Bildirim toastları --}}
    <div class="toast-stack">
        @foreach (['success' => 'bi-check-circle-fill text-success', 'error' => 'bi-x-circle-fill text-danger', 'warning' => 'bi-exclamation-triangle-fill text-warning', 'info' => 'bi-info-circle-fill text-primary'] as $type => $icon)
            @if (session($type))
                <div class="toast-tto {{ $type }}"><i class="bi {{ $icon }}"></i><div>{{ session($type) }}</div></div>
            @endif
        @endforeach
        @if ($errors->any() && ! session('error'))
            <div class="toast-tto error"><i class="bi bi-x-circle-fill text-danger"></i><div>Formda düzeltilmesi gereken alanlar var.</div></div>
        @endif
    </div>

    {{-- Onay modali --}}
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <div class="stat-icon tone-danger mx-auto mb-3"><i class="bi bi-exclamation-triangle"></i></div>
                    <h6 class="mb-1">Emin misiniz?</h6>
                    <p class="text-muted small mb-3" data-confirm-text></p>
                    <div class="d-flex gap-2 justify-content-center">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Vazgeç</button>
                        <button type="button" class="btn btn-danger btn-sm" data-confirm-ok>Evet, devam et</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Global arama --}}
    <div class="modal fade search-modal" id="searchModal" tabindex="-1" aria-hidden="true" data-url="{{ route('arama') }}">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="search-input-wrap">
                    <i class="bi bi-search text-muted"></i>
                    <input type="text" placeholder="Ara… (stok, demirbaş, personel, stajyer, dosya)" autocomplete="off">
                    <span class="kbd">ESC</span>
                </div>
                <div class="search-results"></div>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
