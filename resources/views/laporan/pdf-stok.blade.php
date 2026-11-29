<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        .header { border-bottom: 2px solid #163b32; margin-bottom: 16px; padding-bottom: 10px; }
        h1 { margin: 0; font-size: 20px; color: #163b32; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        th { background: #ecfdf5; color: #163b32; }
        .right { text-align: right; }
        .footer { margin-top: 24px; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $setting->warehouse_name ?: 'Gudang F&B' }}</h1>
        <div>Laporan Posisi Stok Minuman</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th class="right">Stok</th>
                <th class="right">Volume (ml)</th>
                <th class="right">Poin</th>
            </tr>
        </thead>
        <tbody>
            @foreach($barangs as $barang)
                <tr>
                    <td>{{ $barang->kode_barang }}</td>
                    <td>{{ $barang->nama_barang }}</td>
                    <td class="right">{{ $barang->stok }}</td>
                    <td class="right">{{ number_format($barang->volume_ml, 0, ',', '.') }}</td>
                    <td class="right">{{ number_format($barang->saldo_poin, 1, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dicetak otomatis oleh Sistem Manajemen Persediaan {{ $setting->warehouse_name ?: 'Gudang F&B' }}
    </div>
</body>
</html>
