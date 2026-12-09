<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\InventoryIdempotencyKey;
use App\Models\TransaksiStok;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiStokController extends Controller
{
    public function index(Request $request): View
    {
        $transaksis = TransaksiStok::query()
            ->when(in_array($request->query('jenis'), ['masuk', 'keluar'], true), fn ($q) => $q->where('jenis', $request->query('jenis')))
            ->with(['barang', 'user', 'cancelledBy'])
            ->latest('tanggal')
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('transaksi.index', compact('transaksis'));
    }

    public function createMasuk(): View
    {
        $barangs = Barang::orderBy('nama_barang')->get();
        $submissionToken = (string) Str::uuid();

        return view('transaksi.masuk', compact('barangs', 'submissionToken'));
    }

    public function storeMasuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'submission_token' => ['required', 'uuid'],
            'barang_id' => ['required', 'integer', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'referensi' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        $wasProcessed = $this->recordMovement($data, (int) $request->user()->id, 'masuk');

        return redirect()->route('transaksi.masuk.create')
            ->with('success', $wasProcessed
                ? 'Barang masuk berhasil dicatat dan stok berhasil ditambahkan.'
                : 'Transaksi ini sudah pernah diproses; stok tidak ditambahkan kembali.');
    }

    public function createKeluar(): View
    {
        $barangs = Barang::orderBy('nama_barang')->get();
        $submissionToken = (string) Str::uuid();

        return view('transaksi.keluar', compact('barangs', 'submissionToken'));
    }

    public function storeKeluar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'submission_token' => ['required', 'uuid'],
            'barang_id' => ['required', 'integer', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'referensi' => ['nullable', 'string', 'max:255'],
            'divisi' => ['nullable', 'string', 'max:255'],
            'diambil_oleh' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:5000'],
        ]);

        $wasProcessed = $this->recordMovement($data, (int) $request->user()->id, 'keluar');

        return redirect()->route('transaksi.keluar.create')
            ->with('success', $wasProcessed
                ? 'Barang keluar berhasil dicatat dan stok berhasil dikurangi.'
                : 'Transaksi ini sudah pernah diproses; stok tidak dikurangi kembali.');
    }

    public function cancel(Request $request, TransaksiStok $transaksi): RedirectResponse
    {
        DB::transaction(function () use ($request, $transaksi): void {
            $transaction = TransaksiStok::query()->lockForUpdate()->findOrFail($transaksi->id);

            if ($transaction->cancelled_at !== null || $transaction->voids_transaksi_id !== null) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Transaksi sudah dibatalkan atau merupakan mutasi pembatalan.',
                ]);
            }

            $barang = Barang::withTrashed()->lockForUpdate()->findOrFail($transaction->barang_id);
            if ($transaction->jenis === 'masuk' && $barang->stok < $transaction->jumlah) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Pembatalan ditolak karena stok saat ini tidak mencukupi.',
                ]);
            }
            if ($transaction->jenis === 'keluar' && $barang->stok > 2147483647 - $transaction->jumlah) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Pembatalan ditolak karena stok akan melebihi batas maksimum.',
                ]);
            }

            if ($transaction->jenis === 'masuk') {
                $barang->decrement('stok', $transaction->jumlah);
            } else {
                if ($barang->trashed()) {
                    $barang->restore();
                }
                $barang->increment('stok', $transaction->jumlah);
            }

            TransaksiStok::create([
                'barang_id' => $barang->id,
                'user_id' => $request->user()->id,
                'jenis' => $transaction->jenis === 'masuk' ? 'keluar' : 'masuk',
                'jumlah' => $transaction->jumlah,
                // A reversal cannot precede its original movement in the dated ledger.
                'tanggal' => max(now()->toDateString(), $transaction->tanggal->toDateString()),
                'referensi' => $transaction->nomor_requisition ?? $transaction->referensi,
                'keterangan' => 'Pembatalan transaksi #'.$transaction->id,
                'voids_transaksi_id' => $transaction->id,
            ]);
            $transaction->update(['cancelled_at' => now(), 'cancelled_by' => $request->user()->id]);
        }, attempts: 3);

        return redirect()->route('transaksi.index')->with('success', 'Transaksi berhasil dibatalkan dan stok telah disesuaikan.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function recordMovement(array $data, int $userId, string $jenis): bool
    {
        $requestHash = hash('sha256', json_encode([$jenis, $data], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($data, $userId, $requestHash, $jenis) {
            $inserted = DB::table('inventory_idempotency_keys')->insertOrIgnore([
                'user_id' => $userId,
                'key' => $data['submission_token'],
                'request_hash' => $requestHash,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            if (! $inserted) {
                $existing = InventoryIdempotencyKey::query()
                    ->where('user_id', $userId)
                    ->where('key', $data['submission_token'])
                    ->first();

                if ($existing === null) {
                    throw new \RuntimeException('Gagal menyimpan kunci transaksi.');
                }

                if (! hash_equals($existing->request_hash, $requestHash)) {
                    throw ValidationException::withMessages([
                        'submission_token' => 'Kunci transaksi sudah digunakan untuk data yang berbeda. Muat ulang form.',
                    ]);
                }

                return false;
            }
            $idempotencyKey = InventoryIdempotencyKey::query()
                ->where('user_id', $userId)->where('key', $data['submission_token'])->firstOrFail();

            $barang = Barang::query()->lockForUpdate()->findOrFail($data['barang_id']);

            if ($jenis === 'keluar' && $data['jumlah'] > $barang->stok) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok tidak mencukupi untuk transaksi barang keluar.',
                ]);
            }
            if ($jenis === 'masuk' && $data['jumlah'] > 2147483647 - $barang->stok) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok akan melebihi batas maksimum.',
                ]);
            }

            $jenis === 'keluar'
                ? $barang->decrement('stok', $data['jumlah'])
                : $barang->increment('stok', $data['jumlah']);

            $keteranganParts = [];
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
                'jenis' => $jenis,
                'jumlah' => $data['jumlah'],
                'tanggal' => $data['tanggal'],
                'referensi' => $data['referensi'] ?? null,
                'nomor_requisition' => $jenis === 'keluar' ? $this->nextRequisition($data['tanggal']) : null,
                'keterangan' => implode(' | ', $keteranganParts) ?: null,
            ]);

            $idempotencyKey->update(['transaksi_stok_id' => $transaction->id]);

            return true;
        }, attempts: 3);
    }

    private function nextRequisition(string $tanggal): string
    {
        $date = Carbon::parse($tanggal)->toDateString();
        DB::table('requisition_sequences')->insertOrIgnore(['tanggal' => $date, 'sequence' => 0]);
        $sequence = DB::table('requisition_sequences')->where('tanggal', $date)->lockForUpdate()->value('sequence');

        do {
            $sequence++;
            $number = 'REQ-'.str_replace('-', '', $date).'-'.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
        } while (TransaksiStok::where('nomor_requisition', $number)->orWhere('referensi', $number)->exists());

        DB::table('requisition_sequences')->where('tanggal', $date)->update(['sequence' => $sequence]);

        return $number;
    }
}
