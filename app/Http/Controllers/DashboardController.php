<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\TransaksiStok;
use App\Support\LaporanBuilder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $barangs = Barang::query()->orderBy('nama_barang')->get();
        $totalBarang = $barangs->count();
        $totalBotol = $barangs->sum('stok');
        $totalVolume = $barangs->sum('volume_ml');
        $validStock = $barangs->filter(fn (Barang $barang) => $barang->stok >= 0);
        $stokMenipis = $validStock->filter(fn (Barang $barang) => $barang->status_label !== 'Aman')->count();
        $stokKritis = $validStock->filter(fn (Barang $barang) => $barang->is_critical)->count();
        $stokPerLokasi = $barangs
            ->groupBy(fn (Barang $barang) => $barang->lokasi ?: 'Belum ditentukan')
            ->map(fn ($items, string $lokasi) => ['lokasi' => $lokasi, 'jumlah' => $items->sum('stok')])
            ->sortByDesc('jumlah')
            ->values();
        $barangPerluRestock = $validStock
            ->filter(fn (Barang $barang) => $barang->status_label !== 'Aman')
            ->sortBy('stok')
            ->take(5);
        $totalBarangMasuk = TransaksiStok::where('jenis', 'masuk')->sum('jumlah');
        $masukBulanIni = TransaksiStok::where('jenis', 'masuk')
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->sum('jumlah');
        $totalBarangKeluar = TransaksiStok::keluar()->sum('jumlah');
        $keluarBulanIni = TransaksiStok::keluar()
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->sum('jumlah');
        $hari = collect(range(6, 0))->map(fn (int $i) => now()->subDays($i)->startOfDay());
        $mutasiHarian = TransaksiStok::query()
            ->selectRaw('date(tanggal) as hari, jenis, SUM(jumlah) as total')
            ->whereDate('tanggal', '>=', $hari->first()->toDateString())
            ->groupBy('hari', 'jenis')
            ->get()
            ->groupBy('hari');
        $grafikHarian = $hari->map(fn ($d) => [
            'label' => $d->format('d/m'),
            'masuk' => (int) ($mutasiHarian->get($d->toDateString(), collect())->firstWhere('jenis', 'masuk')->total ?? 0),
            'keluar' => (int) ($mutasiHarian->get($d->toDateString(), collect())->firstWhere('jenis', 'keluar')->total ?? 0),
        ])->values();
        $grafikMax = max(1, $grafikHarian->max(fn ($r) => max($r['masuk'], $r['keluar'])));

        $statusStok = [
            'Aman' => $validStock->count() - $stokMenipis,
            'Menipis' => $stokMenipis - $stokKritis,
            'Kritis' => $stokKritis,
        ];

        $topKeluar = TransaksiStok::query()
            ->selectRaw('barang_id, '.LaporanBuilder::NET_KELUAR_SQL.' as total')
            ->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year)
            ->groupBy('barang_id')
            ->havingRaw(LaporanBuilder::NET_KELUAR_SQL.' > 0')
            ->orderByDesc('total')
            ->with('barang')
            ->take(5)
            ->get();

        $transaksiTerakhir = TransaksiStok::query()
            ->with(['barang', 'user'])
            ->latest('tanggal')
            ->latest('id')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalBarang',
            'totalBotol',
            'totalVolume',
            'stokMenipis',
            'stokKritis',
            'stokPerLokasi',
            'barangPerluRestock',
            'totalBarangKeluar',
            'totalBarangMasuk',
            'masukBulanIni',
            'keluarBulanIni',
            'transaksiTerakhir',
            'grafikHarian',
            'grafikMax',
            'statusStok',
            'topKeluar'
        ));
    }
}
