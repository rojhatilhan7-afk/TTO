<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #172033; }
        .header { border-bottom: 2px solid #2563EB; padding-bottom: 8px; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 16px; color: #14243A; }
        .meta { font-size: 9px; color: #64748B; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #E5EAF1; padding: 5px 6px; text-align: left; word-wrap: break-word; }
        th { background: #F5F7FA; color: #14243A; font-weight: bold; font-size: 9px; }
        tr:nth-child(even) td { background: #FAFBFD; }
        .footer { margin-top: 14px; font-size: 8px; color: #64748B; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>TTO Management — {{ $title }}</h1>
        <div class="meta">Oluşturulma: {{ $generatedAt }} · Hazırlayan: {{ $generatedBy }} · Toplam kayıt: {{ count($rows) }}</div>
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($headers as $h)
                    <th>{{ $h }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headers) }}" style="text-align:center;color:#64748B;padding:16px">Kayıt bulunamadı.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Teknoloji Transfer Ofisi Yönetim ve Takip Platformu</div>
</body>
</html>
