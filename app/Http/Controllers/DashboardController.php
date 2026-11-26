<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\TransaksiStok;

class DashboardController extends Controller
{
    public function index()
    {
        $barangs = Barang::query()->orderBy('nama_barang')->get();
        $totalBarang = $barangs->count();
        $totalBotol = $barangs->sum('stok');
        $totalVolume = $barangs->sum('volume_ml');
        $totalPoin = $barangs->sum('saldo_poin');
        $totalNilai = $barangs->sum(fn (Barang $barang) => $barang->stok * $barang->hpp);
        $stokMenipis = $barangs->filter(fn (Barang $barang) => $barang->stok <= $barang->stok_minimum)->count();
        $stokKritis = $barangs->filter(fn (Barang $barang) => $barang->status_label === 'Kritis')->count();
        $stokAman = $totalBarang - $stokMenipis;
        $stokPerLokasi = $barangs
            ->groupBy(fn (Barang $barang) => $barang->lokasi ?: 'Belum ditentukan')
            ->map(fn ($items, string $lokasi) => ['lokasi' => $lokasi, 'jumlah' => $items->sum('stok')])
            ->sortByDesc('jumlah')
            ->values();
        $barangPerluRestock = $barangs
            ->filter(fn (Barang $barang) => $barang->stok <= $barang->stok_minimum)
            ->sortBy('stok')
            ->take(5);
        $totalBarangMasuk = TransaksiStok::where('jenis', 'masuk')->sum('jumlah');
        $totalBarangKeluar = TransaksiStok::where('jenis', 'keluar')->sum('jumlah');

        return view('dashboard', compact(
            'barangs',
            'totalBarang',
            'totalBotol',
            'totalVolume',
            'totalPoin',
            'totalNilai',
            'stokMenipis',
            'stokKritis',
            'stokAman',
            'stokPerLokasi',
            'barangPerluRestock',
            'totalBarangMasuk',
            'totalBarangKeluar'
        ));
    }
}
