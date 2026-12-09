<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .muted { color: #666; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; }
        th { background: #eee; text-align: left; }
        .r { text-align: right; }
        .sum td { border: none; padding: 2px 8px 2px 0; }
    </style>
</head>
<body>
    <div style="text-align:center;border-bottom:2px solid #222;padding-bottom:6px;margin-bottom:8px">
        <div style="font-size:12px;font-weight:bold">BEVWMS - BEVERAGE WAREHOUSE</div>
        <div style="font-size:9px;color:#555">Sistem Pergudangan Minuman &mdash; Laporan Resmi</div>
    </div>
    <h1>{{ $report['title'] }}</h1>
    <div class="muted">
        @if($meta['period'])Periode {{ \Carbon\Carbon::parse($filters['start'])->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($filters['end'])->format('d/m/Y') }} | @endif
        Dicetak {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }} ({{ auth()->user()->role_label }})
    </div>

    <table class="sum">
        @foreach($report['summary'] as $label => $value)
            <tr><td>{{ $label }}</td><td><strong>{{ $value }}</strong></td></tr>
        @endforeach
    </table>

    <table>
        <thead>
            <tr>
                @foreach($report['columns'] as $col)
                    <th class="{{ $col['type'] === 'text' ? '' : 'r' }}">{{ $col['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($report['rows'] as $row)
                <tr>
                    @foreach($report['columns'] as $col)
                        <td class="{{ $col['type'] === 'text' ? '' : 'r' }}">{{ \App\Support\LaporanBuilder::format($row[$col['key']] ?? null, $col['type']) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        @if($report['footer'])
            @foreach($report['footer'] as $label => $value)
                <tr>
                    <td colspan="{{ count($report['columns']) - 1 }}" class="r"><strong>{{ $label }}</strong></td>
                    <td class="r"><strong>{{ $value }}</strong></td>
                </tr>
            @endforeach
        @endif
    </table>

    <table style="border:none;margin-top:30px">
        <tr>
            <td style="border:none;width:50%;text-align:center">Dibuat oleh,<br><br><br><br>( {{ auth()->user()->name }} )<br>{{ auth()->user()->role_label }}</td>
            <td style="border:none;width:50%;text-align:center">Mengetahui,<br><br><br><br>( ........................ )<br>Manajer Operasional</td>
        </tr>
    </table>
</body>
</html>
