<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\TransaksiStok;
use App\Models\WarehouseSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $inventory = Barang::query();
        $query = clone $inventory;

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();

            $query->where(function ($query) use ($search) {
                $query->where('kode_barang', 'like', "%{$search}%")
                    ->orWhere('nama_barang', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->string('kategori')->toString());
        }

        if ($request->filled('lokasi')) {
            $query->where('lokasi', 'like', '%'.$request->string('lokasi')->toString().'%');
        }

        if ($request->filled('status')) {
            $criticalThreshold = (int) (WarehouseSetting::current()->critical_stock_threshold ?? 2);
            $criticalThreshold = $criticalThreshold >= 0 ? $criticalThreshold : 2;

            match (strtolower($request->string('status')->toString())) {
                'aman' => $query->whereColumn('stok', '>', 'stok_minimum')->where('stok', '>', $criticalThreshold),
                'hampir habis', 'menipis' => $query->whereColumn('stok', '<=', 'stok_minimum')->where('stok', '>', $criticalThreshold),
                'kritis' => $query->where('stok', '<=', $criticalThreshold),
                default => null,
            };
        }

        $barangs = $query->latest()->paginate(50)->withQueryString();
        $allBarangs = $inventory->get();
        $totalBotol = $allBarangs->sum('stok');
        $totalVolume = $allBarangs->sum('volume_ml');
        $totalPoin = $allBarangs->sum('saldo_poin');
        $totalNilai = $allBarangs->sum(fn (Barang $barang) => $barang->stok * $barang->hpp);
        $menjelangParCount = $allBarangs->filter(fn (Barang $barang) => $barang->stok <= $barang->stok_minimum)->count();
        $totalBarang = $allBarangs->count();
        $stokPerLokasi = $allBarangs
            ->groupBy(fn (Barang $barang) => $barang->lokasi ?: 'Belum ditentukan')
            ->map(fn ($items, string $lokasi) => ['lokasi' => $lokasi, 'jumlah' => $items->sum('stok')])
            ->sortByDesc('jumlah')
            ->values();
        $barangPerluRestock = $allBarangs
            ->filter(fn (Barang $barang) => $barang->stok <= $barang->stok_minimum)
            ->sortBy('stok')
            ->take(5);
        $totalBarangMasuk = TransaksiStok::where('jenis', 'masuk')->sum('jumlah');
        $totalBarangKeluar = TransaksiStok::where('jenis', 'keluar')->sum('jumlah');

        return view('barang.index', compact(
            'barangs',
            'totalBarang',
            'totalBotol',
            'totalVolume',
            'totalPoin',
            'totalNilai',
            'menjelangParCount',
            'stokPerLokasi',
            'barangPerluRestock',
            'totalBarangMasuk',
            'totalBarangKeluar'
        ));
    }

    public function create()
    {
        return view('barang.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kode_barang' => ['nullable', 'string', 'max:255', 'unique:barangs,kode_barang'],
            'nama_barang' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:255'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
            'ukuran_ml' => ['required', 'integer', 'min:1', 'max:100000'],
            'hpp' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'supplier' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $this->extendedInventorySchemaReady()) {
            return back()->withInput()->withErrors([
                'database' => 'Skema database belum mendukung ukuran, HPP, dan supplier. Data barang belum disimpan; migrasi inventaris perlu diterapkan oleh administrator.',
            ]);
        }

        $data['kode_barang'] = $data['kode_barang'] ?: $this->generateCode($data['kategori'], $data['nama_barang']);
        $data['satuan'] = ($data['satuan'] ?? null) ?: 'Botol';
        $data['stok'] = 0;

        Barang::create($data);

        return redirect('/barang')->with('success', 'Barang berhasil ditambahkan ke inventaris.');
    }

    public function edit(int $id)
    {
        $barang = Barang::findOrFail($id);

        return view('barang.edit', compact('barang'));
    }

    public function update(Request $request, int $id)
    {
        $barang = Barang::findOrFail($id);

        $data = $request->validate([
            'kode_barang' => ['required', 'string', 'max:255', Rule::unique('barangs', 'kode_barang')->ignore($barang->id)],
            'nama_barang' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:255'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
            'ukuran_ml' => ['required', 'integer', 'min:1', 'max:100000'],
            'hpp' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'supplier' => ['nullable', 'string', 'max:255'],
        ]);

        $data['satuan'] = ($data['satuan'] ?? null) ?: 'Botol';

        if (! $this->extendedInventorySchemaReady()) {
            return back()->withInput()->withErrors([
                'database' => 'Skema database belum mendukung ukuran, HPP, dan supplier. Data barang belum disimpan; migrasi inventaris perlu diterapkan oleh administrator.',
            ]);
        }

        $barang->update($data);

        return redirect('/barang')->with('success', 'Data barang berhasil diperbarui.');
    }

    public function monitoring()
    {
        $barangs = Barang::query()->orderBy('nama_barang')->get();
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();
        $purchaseOrders = PurchaseOrder::with('barang')
            ->latest('tanggal_pesan')
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('barang.monitoring', compact('barangs', 'purchaseOrders', 'suppliers'));
    }

    public function destroy(int $id)
    {
        $barang = Barang::query()->findOrFail($id);
        Gate::authorize('delete', $barang);

        $deleted = DB::transaction(function () use ($id) {
            $barang = Barang::query()->lockForUpdate()->findOrFail($id);

            if ($barang->stok > 0
                || $barang->transaksiStoks()->exists()
                || $barang->purchaseOrders()->exists()
                || $barang->stockOpnames()->exists()
                || $barang->recipeIngredients()->exists()) {
                return false;
            }

            $barang->delete();

            return true;
        });

        if (! $deleted) {
            return redirect('/barang')->with('error', 'Barang tidak dapat dihapus karena stok masih tersedia atau barang masih digunakan pada transaksi, purchase order, stock opname, atau resep.');
        }

        return redirect('/barang')->with('success', 'Barang berhasil dihapus dari inventaris.');
    }

    private function generateCode(string $category, string $name): string
    {
        do {
            $code = Str::upper(substr(Str::slug($category, ''), 0, 3))
                .'-'
                .Str::upper(substr(Str::slug($name, ''), 0, 3))
                .'-'
                .Str::upper(Str::random(6));
        } while (Barang::where('kode_barang', $code)->exists());

        return $code;
    }

    private function extendedInventorySchemaReady(): bool
    {
        return Schema::hasColumn('barangs', 'ukuran_ml')
            && Schema::hasColumn('barangs', 'hpp')
            && Schema::hasColumn('barangs', 'supplier');
    }
}
