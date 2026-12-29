<!DOCTYPE html>
<html lang="tr" data-theme="light" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Giriş · {{ config('app.name') }}</title>
    <script>
        (function () { var t = localStorage.getItem('tto-theme'); if (t) { document.documentElement.setAttribute('data-theme', t); document.documentElement.setAttribute('data-bs-theme', t); } })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="auth-wrap">
    <section class="auth-hero">
        <div class="d-flex align-items-center gap-2">
            <span class="brand-mark" style="background:#FAFAFA;color:#18181B">TTO</span>
            <div class="fw-semibold">TTO Management</div>
        </div>
        <div>
            <h2 class="mb-4">Teknoloji Transfer Ofisi Yönetim ve Takip Platformu</h2>
            <ul class="list-unstyled">
                <li><i class="bi bi-check2 me-2 text-white"></i>Stok, demirbaş ve zimmet operasyonları</li>
                <li><i class="bi bi-check2 me-2 text-white"></i>Personel ve stajyer takibi</li>
                <li><i class="bi bi-check2 me-2 text-white"></i>Kurumsal yazışma, e-posta ve evrak kayıt merkezi</li>
                <li><i class="bi bi-check2 me-2 text-white"></i>Güvenli belge arşivi, RBAC ve işlem geçmişi</li>
            </ul>
        </div>
        <small style="color:#71717A">© {{ date('Y') }} Teknoloji Transfer Ofisi</small>
    </section>

    <section class="auth-form">
        <div class="auth-card">
            <div class="mb-4">
                <h4 class="fw-bold mb-1" style="letter-spacing:-0.025em">Hesabınıza giriş yapın</h4>
                <p class="text-muted small mb-0">Devam etmek için kurumsal e-posta ve parolanızı girin.</p>
            </div>

            <form method="POST" action="{{ route('login.store') }}" class="vstack gap-3">
                @csrf
                <div>
                    <label class="form-label" for="email">E-posta</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="ad.soyad@tto.local" required autofocus autocomplete="username">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div>
                    <label class="form-label" for="password">Parola</label>
                    <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small" for="remember">Beni hatırla</label>
                </div>
                <button class="btn btn-primary py-2" type="submit">Giriş Yap</button>
            </form>

            <div class="text-center mt-4">
                <button type="button" class="btn btn-sm btn-light" data-theme-toggle><i data-theme-icon class="bi bi-moon-stars"></i> Tema değiştir</button>
            </div>
        </div>
    </section>
</div>
</body>
</html>
