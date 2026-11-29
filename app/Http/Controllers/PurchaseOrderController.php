<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\TransaksiStok;
use App\Support\CsvSanitizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PurchaseOrderController extends Controller
{
    /**
     * Menampilkan halaman monitoring stok
     * sekaligus data Purchase Order.
     */
    public function index()
    {
        $barangs = Barang::orderBy('nama_barang')->get();

        $purchaseOrders = PurchaseOrder::with('barang')
            ->latest('tanggal_pesan')
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('barang.monitoring', compact(
            'barangs',
            'purchaseOrders'
        ));
    }

    /**
     * Menyimpan Purchase Order.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'barang_id' => 'required|exists:barangs,id',
            'jumlah_pesan' => 'required|integer|min:1',
            'tanggal_pesan' => 'required|date',
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')->where('is_active', true)],
            'catatan' => 'nullable|string|max:5000',
        ]);

        $barang = Barang::findOrFail($data['barang_id']);
        $supplier = isset($data['supplier_id']) ? Supplier::findOrFail($data['supplier_id']) : null;

        PurchaseOrder::create([
            'barang_id' => $barang->id,
            'user_id' => auth()->id(),
            'tanggal_pesan' => $data['tanggal_pesan'],
            'jumlah_pesan' => $data['jumlah_pesan'],
            'satuan' => $barang->satuan,
            'supplier_id' => $supplier?->id,
            'supplier' => $supplier?->name,
            'catatan' => $data['catatan'] ?? null,
            'status' => 'draft',
        ]);

        return redirect('/monitoring-stok')
            ->with('success', 'Rencana pesanan berhasil disimpan.');
    }

    public function approve(int $id)
    {
        return DB::transaction(function () use ($id) {
            $purchaseOrder = PurchaseOrder::query()->lockForUpdate()->findOrFail($id);

            if ($purchaseOrder->status !== 'draft') {
                return redirect('/monitoring-stok')->with('error', 'Purchase Order sudah diproses.');
            }

            $purchaseOrder->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
            ]);

            return redirect('/monitoring-stok')->with('success', 'Purchase Order berhasil disetujui.');
        });
    }

    public function receive(int $id)
    {
        return DB::transaction(function () use ($id) {
            $purchaseOrder = PurchaseOrder::query()->lockForUpdate()->findOrFail($id);

            if ($purchaseOrder->status !== 'approved') {
                return redirect('/monitoring-stok')->with('error', 'Purchase Order harus disetujui sebelum diterima.');
            }

            $barang = Barang::query()->lockForUpdate()->findOrFail($purchaseOrder->barang_id);
            if ($purchaseOrder->jumlah_pesan > 2147483647 - $barang->stok) {
                throw ValidationException::withMessages([
                    'jumlah_pesan' => 'Penerimaan melebihi kapasitas stok barang.',
                ]);
            }

            $barang->increment('stok', $purchaseOrder->jumlah_pesan);

            TransaksiStok::create([
                'barang_id' => $barang->id,
                'user_id' => auth()->id(),
                'jenis' => 'masuk',
                'jumlah' => $purchaseOrder->jumlah_pesan,
                'tanggal' => now()->toDateString(),
                'referensi' => 'PO-'.$purchaseOrder->id,
                'keterangan' => 'Penerimaan Purchase Order '.$purchaseOrder->id,
                'supplier_id' => $purchaseOrder->supplier_id,
            ]);

            $purchaseOrder->update(['status' => 'received']);

            return redirect('/monitoring-stok')->with('success', 'Purchase Order diterima dan stok barang telah bertambah.');
        });
    }

    /**
     * Export seluruh riwayat Purchase Order ke CSV.
     */
    public function exportCsv()
    {
        $query = PurchaseOrder::with('barang')
            ->latest('tanggal_pesan')
            ->latest();

        $filename = 'riwayat-purchase-order-'.date('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query) {

            $handle = fopen('php://output', 'w');

            // BOM UTF-8 supaya terbaca baik di Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, CsvSanitizer::sanitizeRow([
                'Tanggal Pesan',
                'Kode',
                'Nama Barang',
                'Jumlah',
                'Satuan',
                'Supplier',
                'Catatan',
                'Status',
            ]));

            $query->chunk(500, function ($purchaseOrders) use ($handle) {
                foreach ($purchaseOrders as $order) {

                    fputcsv($handle, CsvSanitizer::sanitizeRow([
                        $order->tanggal_pesan,
                        $order->barang->kode_barang ?? '-',
                        $order->barang->nama_barang ?? '-',
                        $order->jumlah_pesan,
                        $order->satuan,
                        $order->supplier ?? '-',
                        $order->catatan ?? '-',
                        $order->status,
                    ]));
                }
            });

            fclose($handle);

        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Export barang yang stoknya sudah mencapai
     * atau berada di bawah stok minimum.
     */
    public function exportNeedOrderCsv()
    {
        $query = Barang::whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('nama_barang');

        $filename = 'barang-perlu-order-'.date('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query) {

            $handle = fopen('php://output', 'w');

            // BOM UTF-8 supaya karakter terbaca baik di Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, CsvSanitizer::sanitizeRow([
                'Kode',
                'Nama Barang',
                'Satuan',
                'Stok Saat Ini',
                'Stok Minimum',
                'Jumlah Perlu Diorder',
                'Status',
            ]));

            $query->chunk(500, function ($barangs) use ($handle) {
                foreach ($barangs as $barang) {

                    $kebutuhanOrder = max(
                        0,
                        $barang->stok_minimum - $barang->stok
                    );

                    fputcsv($handle, CsvSanitizer::sanitizeRow([
                        $barang->kode_barang,
                        $barang->nama_barang,
                        $barang->satuan,
                        $barang->stok,
                        $barang->stok_minimum,
                        $kebutuhanOrder,
                        'Perlu Order',
                    ]));
                }
            });

            fclose($handle);

        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Download satu Purchase Order dalam bentuk PDF.
     */
    public function exportPdf($id)
    {
        $purchaseOrder = PurchaseOrder::with('barang')
            ->findOrFail($id);

        $pdf = Pdf::loadView(
            'purchase-orders.pdf',
            compact('purchaseOrder')
        );

        // Ukuran kertas A4 portrait
        $pdf->setPaper('a4', 'portrait');

        return $pdf->download(
            'purchase-order-'.
            str_pad($purchaseOrder->id, 5, '0', STR_PAD_LEFT).
            '.pdf'
        );
    }
}
