<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\TransaksiStok;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BarangController extends Controller
{
    /**
     * Periksa Stock: daftar barang beserta sisa stok.
     */
    public function index(Request $request): View
    {
        $query = Barang::query();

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
            $threshold = Barang::CRITICAL_STOCK_THRESHOLD;

            match (strtolower($request->string('status')->toString())) {
                'aman' => $query->whereColumn('stok', '>', 'stok_minimum')->where('stok', '>', $threshold),
                'hampir habis', 'menipis' => $query->whereColumn('stok', '<=', 'stok_minimum')->where('stok', '>', $threshold),
                'butuh-restock' => $query->where(fn ($query) => $query->whereColumn('stok', '<=', 'stok_minimum')->orWhere('stok', '<=', $threshold))->where('stok', '>=', 0),
                'kritis' => $query->where('stok', '<=', $threshold),
                default => null,
            };
        }

        $barangs = $query->latest()->paginate(50)->withQueryString();
        $kategoris = Barang::query()->whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        $jumlahMenipis = Barang::query()
            ->where(fn ($query) => $query->whereColumn('stok', '<=', 'stok_minimum')->orWhere('stok', '<=', Barang::CRITICAL_STOCK_THRESHOLD))
            ->count();

        return view('barang.index', compact('barangs', 'kategoris', 'jumlahMenipis'));
    }

    public function create(): View
    {
        return view('barang.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_barang' => ['nullable', 'string', 'max:255', 'unique:barangs,kode_barang'],
            ...$this->commonRules(),
        ]);

        $automaticCode = empty($data['kode_barang']);
        $data['satuan'] = ($data['satuan'] ?? null) ?: 'Botol';

        do {
            if ($automaticCode) {
                $data['kode_barang'] = $this->generateCode($data['kategori'], $data['nama_barang'], (int) $data['ukuran_ml']);
            }

            try {
                DB::transaction(function () use ($data, $request) {
                    $barang = Barang::create($data);

                    if ($barang->stok > 0) {
                        TransaksiStok::create([
                            'barang_id' => $barang->id,
                            'user_id' => $request->user()->id,
                            'jenis' => 'masuk',
                            'jumlah' => $barang->stok,
                            'tanggal' => now()->toDateString(),
                            'referensi' => 'STOK-AWAL',
                            'keterangan' => 'Barang baru ditambahkan (stok awal)',
                        ]);
                    }
                });
                break;
            } catch (UniqueConstraintViolationException $exception) {
                if (! $automaticCode || ! Barang::withTrashed()->where('kode_barang', $data['kode_barang'])->exists()) {
                    throw $exception;
                }
            }
        } while (true);

        return redirect()->route('kelola-barang.index')->with('success', 'Minuman berhasil ditambahkan dan tercatat di riwayat transaksi.');
    }

    public function edit(Barang $barang): View
    {
        return view('barang.edit', compact('barang'));
    }

    public function update(Request $request, Barang $barang): RedirectResponse
    {
        $data = $request->validate([
            'kode_barang' => ['required', 'string', 'max:255', Rule::unique('barangs', 'kode_barang')->ignore($barang->id)],
            ...$this->commonRules(),
        ]);

        $data['satuan'] = ($data['satuan'] ?? null) ?: 'Botol';
        unset($data['stok']);

        $barang->update($data);

        return redirect()->route('kelola-barang.index')->with('success', 'Data minuman berhasil diperbarui.');
    }

    /**
     * Kelola Barang: daftar master barang beserta aksi tambah, ubah, hapus.
     */
    public function manage(Request $request): View
    {
        $query = Barang::query();

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();

            $query->where(function ($query) use ($search) {
                $query->where('kode_barang', 'like', "%{$search}%")
                    ->orWhere('nama_barang', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        $barangs = $query->orderBy('nama_barang')->paginate(25)->withQueryString();

        return view('barang.kelola', compact('barangs'));
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        Gate::authorize('delete', $barang);

        $deleted = DB::transaction(function () use ($barang) {
            $locked = Barang::query()->lockForUpdate()->findOrFail($barang->id);

            if ($locked->stok > 0) {
                return false;
            }

            $locked->delete();

            return true;
        });

        if (! $deleted) {
            return redirect()->route('kelola-barang.index')
                ->with('error', 'Minuman tidak dapat dihapus karena stok masih tersedia. Keluarkan seluruh stok terlebih dahulu.');
        }

        return redirect()->route('kelola-barang.index')->with('success', 'Minuman berhasil dihapus. Riwayat transaksinya tetap disimpan.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function commonRules(): array
    {
        return [
            'nama_barang' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:255'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'stok' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
            'ukuran_ml' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    private function generateCode(string $category, string $name, int $sizeMl): string
    {
        $prefix = Str::upper(substr(Str::slug($category, ''), 0, 3))
            .'-'.Str::upper(substr(Str::slug($name, ''), 0, 3))
            .'-'.$sizeMl.'ML-';

        $usedCodes = Barang::withTrashed()
            ->where('kode_barang', 'like', $prefix.'%')
            ->pluck('kode_barang')
            ->mapWithKeys(fn (string $code): array => [strtoupper($code) => true])
            ->all();

        for ($first = 0; $first < 26; $first++) {
            for ($second = 0; $second < 26; $second++) {
                $code = $prefix.chr(65 + $first).chr(65 + $second);

                if (! isset($usedCodes[$code])) {
                    return $code;
                }
            }
        }

        throw ValidationException::withMessages([
            'kode_barang' => 'Kombinasi SKU otomatis untuk kategori, nama, dan ukuran ini sudah habis. Isi kode SKU secara manual.',
        ]);
    }
}
