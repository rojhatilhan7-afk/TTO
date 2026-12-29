<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Demirbaş Etiketi · {{ $asset->asset_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            margin: 0;
            padding: 24px;
            background: #f1f5f9;
            color: #0f172a;
        }
        .toolbar {
            max-width: 420px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            gap: 8px;
        }
        .btn {
            padding: 8px 14px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
            text-decoration: none;
            font-size: 13px;
            cursor: pointer;
        }
        .btn-primary { background: #2563eb; border-color: #2563eb; color: #fff; }
        .label-card {
            width: 420px;
            margin: 0 auto;
            background: #ffffff;
            border: 2px solid #0f172a;
            border-radius: 8px;
            padding: 16px;
            display: flex;
            gap: 16px;
            align-items: center;
        }
        .qr-box { flex-shrink: 0; width: 140px; height: 140px; }
        .qr-box svg { width: 100%; height: 100%; display: block; }
        .info { min-width: 0; flex: 1; }
        .org { font-size: 10px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #475569; margin-bottom: 4px; }
        .code { font-size: 18px; font-weight: 800; font-family: monospace; margin-bottom: 4px; }
        .name { font-size: 14px; font-weight: 600; margin-bottom: 6px; }
        .meta { font-size: 11px; color: #334155; line-height: 1.45; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .label-card { margin: 0; border-width: 1px; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('demirbas.show', $asset) }}" class="btn">← Demirbaşa Dön</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Yazdır</button>
    </div>

    <div class="label-card">
        <div class="qr-box">{!! $qrSvg !!}</div>
        <div class="info">
            <div class="org">Teknoloji Transfer Ofisi · Demirbaş</div>
            <div class="code">{{ $asset->asset_no }}</div>
            <div class="name">{{ $asset->name }}</div>
            <div class="meta">
                @if ($asset->brand || $asset->model)
                    <div>Marka/Model: {{ trim(($asset->brand ?? '').' '.($asset->model ?? '')) }}</div>
                @endif
                @if ($asset->serial_number)
                    <div>Seri No: {{ $asset->serial_number }}</div>
                @endif
                @if ($asset->location)
                    <div>Konum: {{ $asset->location }}</div>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
