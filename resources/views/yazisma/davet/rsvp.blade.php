<!DOCTYPE html>
<html lang="tr" data-theme="light" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Davet Katılım Bildirimi · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">
<div class="card" style="max-width: 520px; width: 100%;">
    <div class="card-body p-4">
        <div class="d-flex align-items-center gap-2 mb-3">
            <span class="brand-mark">TTO</span>
            <div><div class="fw-semibold">Teknoloji Transfer Ofisi</div><small class="text-muted">Davet Katılım Bildirimi (RSVP)</small></div>
        </div>

        @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

        <h5 class="fw-bold mb-1">{{ $recipient->letter?->event_name }}</h5>
        @if ($recipient->letter?->event_date)<p class="text-muted small mb-3">Tarih: {{ $recipient->letter->event_date->format('d.m.Y') }}</p>@endif

        <p class="mb-3">Sayın <strong>{{ $recipient->full_name }}</strong>, katılım durumunuzu aşağıdan bildirebilirsiniz.</p>

        <div class="mb-3 small">Mevcut durum: <x-badge tone="secondary">{{ $recipient->status_label }}</x-badge></div>

        <form method="POST" action="{{ route('davet.rsvp.respond', $recipient->rsvp_token) }}" class="vstack gap-3">
            @csrf
            <div class="d-flex gap-2">
                <button type="submit" name="response" value="katilim_onaylandi" class="btn btn-primary flex-grow-1"><i class="bi bi-check-lg"></i>Katılacağım</button>
                <button type="submit" name="response" value="katilim_reddedildi" class="btn btn-light flex-grow-1"><i class="bi bi-x-lg"></i>Katılamayacağım</button>
            </div>
            <div>
                <label class="form-label">Notunuz (isteğe bağlı)</label>
                <textarea name="rsvp_note" class="form-control" rows="2" placeholder="Varsa ek notunuzu yazabilirsiniz…">{{ old('rsvp_note', $recipient->rsvp_note) }}</textarea>
            </div>
        </form>
    </div>
</div>
</body>
</html>
