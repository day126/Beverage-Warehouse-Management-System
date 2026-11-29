<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\TransaksiStok;
use App\Models\WarehouseSetting;
use App\Support\CsvSanitizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function exportPdfStok(): StreamedResponse
    {
        $barangs = Barang::orderBy('nama_barang')->get();
        $setting = WarehouseSetting::current();

        $pdf = Pdf::loadView('laporan.pdf-stok', compact('barangs', 'setting'));

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'laporan-stok.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    public function exportPdfTransaksi(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'jenis' => ['nullable', 'in:masuk,keluar'],
        ]);

        $query = TransaksiStok::with(['barang', 'supplier'])
            ->when(! empty($filters['bulan']), fn ($q) => $q->whereMonth('tanggal', $filters['bulan']))
            ->when(! empty($filters['tahun']), fn ($q) => $q->whereYear('tanggal', $filters['tahun']))
            ->when(! empty($filters['jenis']), fn ($q) => $q->where('jenis', $filters['jenis']))
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        $transaksis = $query->get();
        $setting = WarehouseSetting::current();
        $pdf = Pdf::loadView('laporan.pdf-transaksi', compact('transaksis', 'setting', 'filters'));

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            'laporan-transaksi.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    public function stok()
    {
        $barangs = Barang::orderBy('nama_barang')->get();
        $totalBotol = $barangs->sum('stok');
        $totalVolume = $barangs->sum('volume_ml');
        $totalNilai = $barangs->sum(fn (Barang $barang) => $barang->stok * $barang->hpp);

        return view('laporan.stok', compact('barangs', 'totalBotol', 'totalVolume', 'totalNilai'));
    }

    public function transaksi(Request $request)
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'jenis' => ['nullable', 'in:masuk,keluar'],
        ]);
        $bulan = $filters['bulan'] ?? date('m');
        $tahun = $filters['tahun'] ?? date('Y');

        /*
        |--------------------------------------------------------------------------
        | Ambil transaksi berdasarkan bulan yang dipilih
        |--------------------------------------------------------------------------
        */

        $query = TransaksiStok::with(['barang', 'supplier'])
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun);

        if (! empty($filters['jenis'])) {
            $query->where('jenis', $filters['jenis']);
        }

        $transaksis = $query
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(100)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | Ringkasan
        |--------------------------------------------------------------------------
        */

        $totalTransaksi = $transaksis->count();

        $totalMasuk = $transaksis
            ->where('jenis', 'masuk')
            ->sum('jumlah');

        $totalKeluar = $transaksis
            ->where('jenis', 'keluar')
            ->sum('jumlah');

        /*
        |--------------------------------------------------------------------------
        | Barang paling banyak masuk
        |--------------------------------------------------------------------------
        */

        $barangPalingBanyakMasuk = $transaksis
            ->where('jenis', 'masuk')
            ->groupBy('barang_id')
            ->map(function ($items) {
                $first = $items->first();

                return [
                    'nama' => $first->barang->nama_barang ?? '-',
                    'jumlah' => $items->sum('jumlah'),
                    'satuan' => $first->barang->satuan ?? '-',
                ];
            })
            ->sortByDesc('jumlah')
            ->first();

        /*
        |--------------------------------------------------------------------------
        | Barang paling banyak keluar
        |--------------------------------------------------------------------------
        */

        $barangPalingBanyakKeluar = $transaksis
            ->where('jenis', 'keluar')
            ->groupBy('barang_id')
            ->map(function ($items) {
                $first = $items->first();

                return [
                    'nama' => $first->barang->nama_barang ?? '-',
                    'jumlah' => $items->sum('jumlah'),
                    'satuan' => $first->barang->satuan ?? '-',
                ];
            })
            ->sortByDesc('jumlah')
            ->first();

        /*
        |--------------------------------------------------------------------------
        | Paling sering mengambil barang
        |--------------------------------------------------------------------------
        |
        | Saat ini nama "Diambil Oleh" tersimpan di kolom keterangan.
        |
        */

        $pengambil = $transaksis
            ->where('jenis', 'keluar')
            ->map(function ($transaksi) {

                $keterangan = $transaksi->keterangan ?? '';

                if (preg_match(
                    '/Diambil Oleh:\s*([^|]+)/i',
                    $keterangan,
                    $match
                )) {
                    return trim($match[1]);
                }

                return null;
            })
            ->filter()
            ->countBy();

        $palingSeringMengambil = $pengambil
            ->sortDesc()
            ->keys()
            ->first();

        $jumlahPengambilan = $palingSeringMengambil
            ? $pengambil[$palingSeringMengambil]
            : 0;

        /*
        |--------------------------------------------------------------------------
        | Barang tidak bergerak bulan ini
        |--------------------------------------------------------------------------
        */

        $barangBergerakIds = $transaksis
            ->pluck('barang_id')
            ->unique();

        $barangTidakBergerak = Barang::where('stok', '>', 0)
            ->whereNotIn('id', $barangBergerakIds)
            ->orderBy('nama_barang')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Tahun transaksi
        |--------------------------------------------------------------------------
        */

        $yearExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y', tanggal)"
            : 'YEAR(tanggal)';
        $tahunTransaksi = TransaksiStok::selectRaw("{$yearExpression} as tahun")
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->toArray();

        $tahunSekarang = date('Y');

        if (! in_array($tahunSekarang, $tahunTransaksi)) {
            array_unshift($tahunTransaksi, $tahunSekarang);
        }

        return view('laporan.transaksi', compact(
            'transaksis',
            'totalTransaksi',
            'totalMasuk',
            'totalKeluar',
            'tahunTransaksi',
            'bulan',
            'tahun',
            'barangPalingBanyakMasuk',
            'barangPalingBanyakKeluar',
            'palingSeringMengambil',
            'jumlahPengambilan',
            'barangTidakBergerak'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | CSV Bulan Ini
    |--------------------------------------------------------------------------
    */

    public function exportCsvBulan(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);
        $bulan = $filters['bulan'] ?? date('m');
        $tahun = $filters['tahun'] ?? date('Y');

        $query = TransaksiStok::with(['barang', 'supplier'])
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->orderBy('tanggal');

        $namaBulan = date('F', mktime(0, 0, 0, $bulan, 1));

        $filename = 'laporan-transaksi-'.
            strtolower($namaBulan).
            '-'.
            $tahun.
            '.csv';

        return response()->streamDownload(function () use ($query) {

            $handle = fopen('php://output', 'w');

            fputcsv($handle, CsvSanitizer::sanitizeRow([
                'Tanggal',
                'Tipe',
                'Kode',
                'Nama Barang',
                'Jumlah',
                'Satuan',
                'Harga/Nilai',
                'Dari / Divisi',
                'Supplier / Diambil Oleh',
                'Catatan',
            ]));

            $query->chunk(500, function ($transaksis) use ($handle) {
                foreach ($transaksis as $transaksi) {

                    $keterangan = $transaksi->keterangan ?? '';

                    $supplier = '';
                    $diambilOleh = '';

                    if (preg_match(
                        '/Supplier:\s*([^|]+)/i',
                        $keterangan,
                        $match
                    )) {
                        $supplier = trim($match[1]);
                    }

                    if (preg_match(
                        '/Diambil Oleh:\s*([^|]+)/i',
                        $keterangan,
                        $match
                    )) {
                        $diambilOleh = trim($match[1]);
                    }

                    $dariDivisi = '';

                    if (preg_match(
                        '/Divisi:\s*([^|]+)/i',
                        $keterangan,
                        $match
                    )) {
                        $dariDivisi = trim($match[1]);
                    }

                    fputcsv($handle, CsvSanitizer::sanitizeRow([
                        $transaksi->tanggal,
                        ucfirst($transaksi->jenis),
                        $transaksi->barang->kode_barang ?? '-',
                        $transaksi->barang->nama_barang ?? '-',
                        $transaksi->jumlah,
                        $transaksi->barang->satuan ?? '-',
                        '-',
                        $dariDivisi,
                        $supplier ?: $diambilOleh,
                        $keterangan,
                    ]));
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CSV Semua Riwayat
    |--------------------------------------------------------------------------
    */

    public function exportCsvSemua(): StreamedResponse
    {
        $query = TransaksiStok::with(['barang', 'supplier'])
            ->orderBy('tanggal');

        return response()->streamDownload(function () use ($query) {

            $handle = fopen('php://output', 'w');

            fputcsv($handle, CsvSanitizer::sanitizeRow([
                'Tanggal',
                'Tipe',
                'Kode',
                'Nama Barang',
                'Jumlah',
                'Satuan',
                'Harga/Nilai',
                'Dari / Divisi',
                'Supplier / Diambil Oleh',
                'Catatan',
            ]));

            $query->chunk(500, function ($transaksis) use ($handle) {
                foreach ($transaksis as $transaksi) {

                    $keterangan = $transaksi->keterangan ?? '';

                    $supplier = '';
                    $diambilOleh = '';
                    $divisi = '';

                    if (preg_match(
                        '/Supplier:\s*([^|]+)/i',
                        $keterangan,
                        $match
                    )) {
                        $supplier = trim($match[1]);
                    }

                    if (preg_match(
                        '/Diambil Oleh:\s*([^|]+)/i',
                        $keterangan,
                        $match
                    )) {
                        $diambilOleh = trim($match[1]);
                    }

                    if (preg_match(
                        '/Divisi:\s*([^|]+)/i',
                        $keterangan,
                        $match
                    )) {
                        $divisi = trim($match[1]);
                    }

                    fputcsv($handle, CsvSanitizer::sanitizeRow([
                        $transaksi->tanggal,
                        ucfirst($transaksi->jenis),
                        $transaksi->barang->kode_barang ?? '-',
                        $transaksi->barang->nama_barang ?? '-',
                        $transaksi->jumlah,
                        $transaksi->barang->satuan ?? '-',
                        '-',
                        $divisi,
                        $supplier ?: $diambilOleh,
                        $keterangan,
                    ]));
                }
            });

            fclose($handle);
        }, 'semua-riwayat-transaksi.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
