<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\PurchaseOrder;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_dapat_menyetujui_purchase_order(): void
    {
        $manager = User::factory()->manager()->create();
        $barang = $this->createBarang();
        $purchaseOrder = $this->createPurchaseOrder($barang);

        $this->actingAs($manager)
            ->post("/purchase-orders/{$purchaseOrder->id}/approve")
            ->assertRedirect('/monitoring-stok');

        $purchaseOrder->refresh();
        $this->assertSame('approved', $purchaseOrder->status);
        $this->assertSame($manager->id, $purchaseOrder->approved_by);
    }

    public function test_staff_tidak_dapat_menyetujui_purchase_order(): void
    {
        $staff = User::factory()->create();
        $barang = $this->createBarang();
        $purchaseOrder = $this->createPurchaseOrder($barang);

        $this->actingAs($staff)
            ->post("/purchase-orders/{$purchaseOrder->id}/approve")
            ->assertForbidden();
    }

    public function test_receive_menambah_stok_dan_mencatat_transaksi(): void
    {
        $manager = User::factory()->manager()->create();
        $barang = $this->createBarang();
        $purchaseOrder = $this->createPurchaseOrder($barang);
        $purchaseOrder->update([
            'status' => 'approved',
            'approved_by' => $manager->id,
        ]);

        $this->actingAs($manager)
            ->post("/purchase-orders/{$purchaseOrder->id}/receive")
            ->assertRedirect('/monitoring-stok');

        $this->assertSame(15, $barang->fresh()->stok);
        $this->assertSame('received', $purchaseOrder->fresh()->status);
        $this->assertDatabaseHas('transaksi_stoks', [
            'barang_id' => $barang->id,
            'jenis' => 'masuk',
            'jumlah' => 10,
            'referensi' => 'PO-'.$purchaseOrder->id,
        ]);
        $this->assertSame(1, TransaksiStok::where('referensi', 'PO-'.$purchaseOrder->id)->count());
    }

    private function createBarang(): Barang
    {
        return Barang::create([
            'kode_barang' => 'PO-LIFE',
            'nama_barang' => 'Purchase Order Lifecycle',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 5,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);
    }

    private function createPurchaseOrder(Barang $barang): PurchaseOrder
    {
        return PurchaseOrder::create([
            'barang_id' => $barang->id,
            'tanggal_pesan' => now()->toDateString(),
            'jumlah_pesan' => 10,
            'satuan' => 'Botol',
            'status' => 'draft',
        ]);
    }
}
