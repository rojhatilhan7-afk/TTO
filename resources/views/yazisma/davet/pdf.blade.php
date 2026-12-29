<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Davet Mektubu</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #09090B; line-height: 1.6; padding: 20px; }
        .top { border-bottom: 2px solid #18181B; padding-bottom: 10px; margin-bottom: 20px; }
        .top h1 { margin: 0; font-size: 16px; }
        .meta { font-size: 10px; color: #71717A; margin-top: 4px; }
        .recipient { margin-bottom: 18px; }
        .body { white-space: pre-wrap; margin-bottom: 24px; }
        .rsvp { background: #F4F4F5; border: 1px solid #E4E4E7; padding: 10px 14px; font-size: 10px; }
        .footer { margin-top: 36px; text-align: right; font-size: 10px; color: #71717A; }
    </style>
</head>
<body>
    <div class="top">
        <h1>Teknoloji Transfer Ofisi — Resmî Davet Mektubu</h1>
        <div class="meta">Etkinlik: {{ $letter->event_name }} @if($letter->event_date)· Tarih: {{ $letter->event_date->format('d.m.Y') }}@endif</div>
    </div>

    <div class="recipient">
        <strong>Sayın {{ $recipient->full_name }},</strong><br>
        @if($recipient->institution)<span>{{ $recipient->institution }}</span><br>@endif
    </div>

    <div class="body">{{ $letter->body }}</div>

    <div class="rsvp">
        <strong>Katılım Bildirimi (RSVP):</strong><br>
        Katılım durumunuzu aşağıdaki güvenli bağlantı üzerinden bildirebilirsiniz:<br>
        {{ $rsvpUrl }}
    </div>

    <div class="footer">Saygılarımızla,<br><strong>Teknoloji Transfer Ofisi</strong></div>
</body>
</html>
