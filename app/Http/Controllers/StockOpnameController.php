<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockOpname;
use App\Models\TransaksiStok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockOpnameController extends Controller
{
    public function index(): View
    {
        $opnames = StockOpname::query()
            ->with(['barang', 'user'])
            ->latest('checked_at')
            ->latest()
            ->paginate(25);

        return view('stock-opname.index', compact('opnames'));
    }

    public function create(): View
    {
        $barangs = Barang::query()->orderBy('nama_barang')->get();

        return view('stock-opname.create', compact('barangs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'barang_id' => ['required', 'integer', 'exists:barangs,id'],
            'physical_stock' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'reason' => ['required', 'string', 'max:5000'],
            'checked_at' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($data['barang_id']);
            $systemStock = $barang->stok;
            $difference = $data['physical_stock'] - $systemStock;

            $barang->update(['stok' => $data['physical_stock']]);

            $opname = StockOpname::create([
                'barang_id' => $barang->id,
                'user_id' => $request->user()->id,
                'system_stock' => $systemStock,
                'physical_stock' => $data['physical_stock'],
                'difference' => $difference,
                'reason' => $data['reason'],
                'checked_at' => $data['checked_at'],
            ]);

            if ($difference !== 0) {
                TransaksiStok::create([
                    'barang_id' => $barang->id,
                    'user_id' => $request->user()->id,
                    'jenis' => $difference > 0 ? 'masuk' : 'keluar',
                    'jumlah' => abs($difference),
                    'tanggal' => $data['checked_at'],
                    'referensi' => 'OPNAME-'.$opname->id,
                    'keterangan' => 'Stock opname: sistem '.$systemStock.' -> fisik '.$data['physical_stock'].'. Alasan: '.$data['reason'],
                    'supplier_id' => null,
                ]);
            }
        });

        return redirect()->route('stock-opname.index')
            ->with('success', 'Stock opname tersimpan dan stok sistem telah disesuaikan.');
    }
}
