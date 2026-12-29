<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>{{ $isReturn ? 'Demirbaş İade Tutanağı' : 'Demirbaş Zimmet Teslim Tutanağı' }}</title>
    <style>
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.5;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #1e293b;
            padding-bottom: 10px;
            margin-bottom: 18px;
        }
        .header h1 {
            font-size: 15px;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }
        .header p {
            font-size: 10px;
            margin: 0;
            color: #475569;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            background: #f1f5f9;
            padding: 5px 8px;
            margin: 14px 0 8px 0;
            border-left: 3px solid #2563eb;
        }
        table.info {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.info th, table.info td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }
        table.info th {
            width: 30%;
            background: #f8fafc;
            font-weight: bold;
        }
        .statement {
            margin: 16px 0;
            padding: 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-size: 10.5px;
        }
        table.signatures {
            width: 100%;
            margin-top: 36px;
            border-collapse: collapse;
        }
        table.signatures td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 16px;
        }
        .sig-title {
            font-weight: bold;
            margin-bottom: 6px;
        }
        .sig-line {
            margin-top: 48px;
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-size: 10px;
            color: #475569;
        }
        .footer {
            margin-top: 32px;
            font-size: 9px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Teknoloji Transfer Ofisi</h1>
        <p>{{ $isReturn ? 'DEMİRBAŞ İADE TUTANAĞI' : 'DEMİRBAŞ ZİMMET TESLİM TUTANAĞI' }}</p>
    </div>

    <div class="section-title">Demirbaş Bilgileri</div>
    <table class="info">
        <tr>
            <th>Demirbaş No</th>
            <td>{{ $asset->asset_no }}</td>
        </tr>
        <tr>
            <th>Demirbaş Adı</th>
            <td>{{ $asset->name }}</td>
        </tr>
        <tr>
            <th>Kategori</th>
            <td>{{ $asset->category ?: '—' }}</td>
        </tr>
        <tr>
            <th>Marka / Model</th>
            <td>{{ trim(($asset->brand ?? '').' '.($asset->model ?? '')) ?: '—' }}</td>
        </tr>
        <tr>
            <th>Seri Numarası</th>
            <td>{{ $asset->serial_number ?: '—' }}</td>
        </tr>
        <tr>
            <th>Konum / Birim</th>
            <td>{{ trim(($asset->location ?? '').($asset->unit ? ' / '.$asset->unit : '')) ?: '—' }}</td>
        </tr>
    </table>

    <div class="section-title">Zimmet ve Personel Bilgileri</div>
    <table class="info">
        <tr>
            <th>Personel Adı Soyadı</th>
            <td>{{ $assignment->personnel?->full_name ?? '—' }}</td>
        </tr>
        <tr>
            <th>Departman / Unvan</th>
            <td>{{ trim(($assignment->personnel?->department ?? '').($assignment->personnel?->title ? ' · '.$assignment->personnel->title : '')) ?: '—' }}</td>
        </tr>
        <tr>
            <th>Zimmet Tarihi</th>
            <td>{{ $assignment->assigned_at?->format('d.m.Y H:i') ?? '—' }}</td>
        </tr>
        @if ($assignment->delivery_note)
        <tr>
            <th>Teslim Notu</th>
            <td>{{ $assignment->delivery_note }}</td>
        </tr>
        @endif
        @if ($isReturn)
        <tr>
            <th>İade Tarihi</th>
            <td>{{ $assignment->returned_at?->format('d.m.Y H:i') }}</td>
        </tr>
        <tr>
            <th>İade Kondisyonu</th>
            <td>{{ $assignment->condition_on_return ?: '—' }}</td>
        </tr>
        <tr>
            <th>İade Notu</th>
            <td>{{ $assignment->return_note ?: '—' }}</td>
        </tr>
        @endif
    </table>

    <div class="statement">
        @if ($isReturn)
            Yukarıda bilgileri yer alan demirbaş, belirtilen tarihte ve kondisyonda kurum yetkilisine eksiksiz olarak iade edilmiştir. İşbu tutanak taraflarca okunarak imza altına alınmıştır.
        @else
            Yukarıda bilgileri yer alan demirbaş, eksiksiz ve çalışır durumda ilgili personele zimmetlenmiştir. Personel, demirbaşı özenle kullanacağını, kurum dışına izinsiz çıkarmayacağını ve görevi sona erdiğinde veya talep edildiğinde iade edeceğini kabul eder.
        @endif
    </div>

    <table class="signatures">
        <tr>
            <td>
                <div class="sig-title">{{ $isReturn ? 'İade Eden (Personel)' : 'Teslim Alan (Personel)' }}</div>
                <div>{{ $assignment->personnel?->full_name ?? '—' }}</div>
                <div class="sig-line">İmza / Tarih</div>
            </td>
            <td>
                <div class="sig-title">{{ $isReturn ? 'Teslim Alan (Yetkili)' : 'Teslim Eden (Yetkili)' }}</div>
                <div>{{ $assignment->assignedBy?->name ?? auth()->user()?->name ?? 'TTO Yetkilisi' }}</div>
                <div class="sig-line">İmza / Tarih</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        Oluşturulma Tarihi: {{ now()->format('d.m.Y H:i') }} · TTO Management
    </div>
</body>
</html>
