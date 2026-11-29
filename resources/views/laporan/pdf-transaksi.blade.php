<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        .header { border-bottom: 2px solid #163b32; margin-bottom: 16px; padding-bottom: 10px; }
        h1 { margin: 0; font-size: 20px; color: #163b32; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; }
        th { background: #ecfdf5; color: #163b32; }
        .right { text-align: right; }
        .footer { margin-top: 24px; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $setting->warehouse_name ?: 'Gudang F&B' }}</h1>
        <div>Laporan Transaksi / Mutasi Inventaris</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Barang</th>
                <th>Jenis</th>
                <th class="right">Jumlah</th>
                <th>Supplier/Divisi</th>
                <th>Referensi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaksis as $transaksi)
                <tr>
                    <td>{{ $transaksi->tanggal }}</td>
                    <td>{{ $transaksi->barang->nama_barang ?? '-' }}</td>
                    <td>{{ ucfirst($transaksi->jenis) }}</td>
                    <td class="right">{{ $transaksi->jumlah }}</td>
                    <td>{{ $transaksi->supplier?->name ?? '-' }}</td>
                    <td>{{ $transaksi->referensi ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dicetak otomatis oleh Sistem Manajemen Persediaan {{ $setting->warehouse_name ?: 'Gudang F&B' }}
    </div>
</body>
</html>
