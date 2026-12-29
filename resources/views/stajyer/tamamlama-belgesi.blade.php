<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Staj Tamamlama Belgesi - {{ $stajyer->full_name }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #1f2937;
            line-height: 1.6;
            margin: 36px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 16px;
            margin-bottom: 28px;
        }
        .org {
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.5px;
            color: #1e3a8a;
        }
        .title {
            font-size: 20px;
            font-weight: bold;
            margin-top: 8px;
            color: #111827;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0 26px 0;
        }
        .meta-table th, .meta-table td {
            border: 1px solid #d1d5db;
            padding: 8px 12px;
            text-align: left;
        }
        .meta-table th {
            width: 34%;
            background: #f3f4f6;
            font-weight: bold;
        }
        .statement {
            margin: 20px 0 36px 0;
            text-align: justify;
            font-size: 13px;
        }
        .signatures {
            width: 100%;
            margin-top: 48px;
        }
        .signatures td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding-top: 24px;
        }
        .sig-line {
            border-top: 1px solid #4b5563;
            width: 70%;
            margin: 40px auto 6px auto;
        }
        .footer {
            position: fixed;
            bottom: 16px;
            left: 36px;
            right: 36px;
            font-size: 10px;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="org">TEKNOLOJİ TRANSFER OFİSİ</div>
        <div class="title">STAJ TAMAMLAMA BELGESİ</div>
        <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">Belge No: TTO-STJ-{{ str_pad((string) $stajyer->id, 5, '0', STR_PAD_LEFT) }} · Düzenleme Tarihi: {{ $issuedAt->format('d.m.Y') }}</div>
    </div>

    <div class="statement">
        <strong>{{ $stajyer->university }}</strong>
        @if ($stajyer->faculty) {{ $stajyer->faculty }}, @endif
        <strong>{{ $stajyer->department }}</strong> bölümü öğrencisi <strong>{{ $stajyer->full_name }}</strong>,
        <strong>{{ $stajyer->start_date?->format('d.m.Y') }}</strong> – <strong>{{ $stajyer->end_date?->format('d.m.Y') }}</strong>
        tarihleri arasında Teknoloji Transfer Ofisi bünyesinde
        <strong>{{ mb_strtolower($stajyer->type_label) }}</strong> programını başarıyla tamamlamıştır.
    </div>

    <table class="meta-table">
        <tr>
            <th>Stajyer Adı Soyadı</th>
            <td>{{ $stajyer->full_name }}</td>
        </tr>
        <tr>
            <th>Üniversite / Fakülte</th>
            <td>{{ $stajyer->university }}@if($stajyer->faculty) / {{ $stajyer->faculty }}@endif</td>
        </tr>
        <tr>
            <th>Bölüm / Sınıf</th>
            <td>{{ $stajyer->department }}@if($stajyer->grade) · {{ $stajyer->grade }}@endif</td>
        </tr>
        <tr>
            <th>Staj Türü</th>
            <td>{{ $stajyer->type_label }}</td>
        </tr>
        <tr>
            <th>Staj Tarih Aralığı</th>
            <td>{{ $stajyer->start_date?->format('d.m.Y') }} – {{ $stajyer->end_date?->format('d.m.Y') }}</td>
        </tr>
        <tr>
            <th>Görev / Birim Alanı</th>
            <td>{{ $stajyer->duty_area ?: 'Teknoloji Transfer Ofisi' }}</td>
        </tr>
        <tr>
            <th>Sorumlu Personel</th>
            <td>{{ $stajyer->supervisor?->full_name ?? '—' }}</td>
        </tr>
        <tr>
            <th>Katılım / Faaliyet Özeti</th>
            <td>{{ $attendedDays }} gün devam kaydı · {{ $stajyer->activities->count() }} faaliyet ({{ number_format($totalHours, 1, ',', '.') }} saat)</td>
        </tr>
    </table>

    <table class="signatures">
        <tr>
            <td>
                <strong>Sorumlu Personel</strong>
                <div class="sig-line"></div>
                <div>{{ $stajyer->supervisor?->full_name ?? 'Yetkili İmza' }}</div>
            </td>
            <td>
                <strong>TTO Yönetimi</strong>
                <div class="sig-line"></div>
                <div>Onay / Kaşe</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Bu belge TTO Management sistemi üzerinden {{ $issuedAt->format('d.m.Y H:i') }} tarihinde oluşturulmuştur.
    </div>
</body>
</html>
