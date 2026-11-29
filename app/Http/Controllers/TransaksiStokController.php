<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\InventoryIdempotencyKey;
use App\Models\Supplier;
use App\Models\TransaksiStok;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiStokController extends Controller
{
    public function index(): View
    {
        $transaksis = TransaksiStok::with(['barang', 'supplier'])
            ->latest('tanggal')
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('transaksi.index', compact('transaksis'));
    }

    public function createMasuk(Request $request): View
    {
        $barangs = Barang::orderBy('nama_barang')->get();
        $suppliers = Supplier::query()->where('is_active', true)->orderBy('name')->get();
        $submissionToken = $this->issueSubmissionToken($request);

        return view('transaksi.masuk', compact('barangs', 'suppliers', 'submissionToken'));
    }

    public function storeMasuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'submission_token' => ['required', 'uuid'],
            'barang_id' => ['required', 'integer', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'tanggal' => ['required', 'date'],
            'referensi' => ['nullable', 'string', 'max:255'],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')->where('is_active', true)],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);
        $wasProcessed = $this->recordStockTransaction($data, 'masuk', (int) $request->user()->id);

        return redirect('/transaksi/masuk')
            ->with('success', $wasProcessed
                ? 'Barang masuk berhasil dicatat dan stok berhasil ditambahkan.'
                : 'Transaksi ini sudah pernah diproses; stok tidak ditambahkan kembali.');
    }

    public function createKeluar(Request $request): View
    {
        $barangs = Barang::orderBy('nama_barang')->get();
        $submissionToken = $this->issueSubmissionToken($request);

        return view('transaksi.keluar', compact('barangs', 'submissionToken'));
    }

    public function storeKeluar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'submission_token' => ['required', 'uuid'],
            'barang_id' => ['required', 'integer', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'tanggal' => ['required', 'date'],
            'referensi' => ['nullable', 'string', 'max:255'],
            'divisi' => ['nullable', 'string', 'max:255'],
            'diambil_oleh' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);
        $wasProcessed = $this->recordStockTransaction($data, 'keluar', (int) $request->user()->id);

        return redirect('/transaksi/keluar')
            ->with('success', $wasProcessed
                ? 'Barang keluar berhasil dicatat dan stok berhasil dikurangi.'
                : 'Transaksi ini sudah pernah diproses; stok tidak dikurangi kembali.');
    }

    private function issueSubmissionToken(Request $request): string
    {
        return (string) Str::uuid();
    }

    private function recordStockTransaction(array $data, string $type, int $userId): bool
    {
        $requestHash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($data, $type, $userId, $requestHash) {
            try {
                $idempotencyKey = InventoryIdempotencyKey::create([
                    'user_id' => $userId,
                    'key' => $data['submission_token'],
                    'request_hash' => $requestHash,
                ]);
            } catch (QueryException $exception) {
                if (! $this->isUniqueConstraintViolation($exception)) {
                    throw $exception;
                }

                $existing = InventoryIdempotencyKey::query()
                    ->where('user_id', $userId)
                    ->where('key', $data['submission_token'])
                    ->first();

                if ($existing === null) {
                    throw $exception;
                }

                if (! hash_equals($existing->request_hash, $requestHash)) {
                    throw ValidationException::withMessages([
                        'submission_token' => 'Kunci transaksi sudah digunakan untuk data yang berbeda. Muat ulang form.',
                    ]);
                }

                return false;
            }

            $barang = Barang::query()->lockForUpdate()->findOrFail($data['barang_id']);

            if ($type === 'keluar' && $data['jumlah'] > $barang->stok) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok tidak mencukupi untuk transaksi barang keluar.',
                ]);
            }

            if ($type === 'masuk' && $data['jumlah'] > 2147483647 - $barang->stok) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Jumlah barang masuk melebihi kapasitas stok yang dapat disimpan.',
                ]);
            }

            $type === 'masuk'
                ? $barang->increment('stok', $data['jumlah'])
                : $barang->decrement('stok', $data['jumlah']);

            $keteranganParts = [];
            if ($type === 'masuk' && ! empty($data['supplier_id'])) {
                $supplierName = Supplier::query()->whereKey($data['supplier_id'])->value('name');
                $keteranganParts[] = 'Supplier: '.$supplierName;
            }
            if (! empty($data['diambil_oleh'])) {
                $keteranganParts[] = 'Diambil Oleh: '.$data['diambil_oleh'];
            }
            if (! empty($data['divisi'])) {
                $keteranganParts[] = 'Divisi: '.$data['divisi'];
            }
            if (! empty($data['keterangan'])) {
                $keteranganParts[] = $data['keterangan'];
            }

            $transaction = TransaksiStok::create([
                'barang_id' => $barang->id,
                'user_id' => $userId,
                'supplier_id' => $data['supplier_id'] ?? null,
                'jenis' => $type,
                'jumlah' => $data['jumlah'],
                'tanggal' => $data['tanggal'],
                'referensi' => $data['referensi'] ?? null,
                'keterangan' => implode(' | ', $keteranganParts) ?: null,
            ]);

            $idempotencyKey->update(['transaksi_stok_id' => $transaction->id]);

            return true;
        }, attempts: 3);
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        return ($exception->errorInfo[0] ?? null) === '23000'
            || (int) ($exception->errorInfo[1] ?? 0) === 1062;
    }
}
