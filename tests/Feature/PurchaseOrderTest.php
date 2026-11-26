<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitoring_uses_database_records_and_has_no_sample_purchase_order(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/monitoring-stok')
            ->assertOk()
            ->assertSee('Belum ada purchase order.')
            ->assertDontSee('Cointreau Triple Sec 700ml');
    }

    public function test_restocks_can_create_a_purchase_order_in_the_database(): void
    {
        $user = User::factory()->create();
        $barang = Barang::create([
            'kode_barang' => 'GIN-PO',
            'nama_barang' => 'Gin Purchase Order 700ml',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 1,
            'stok_minimum' => 4,
            'ukuran_ml' => 700,
        ]);
        $supplier = Supplier::create(['name' => 'Supplier A', 'is_active' => true]);

        $this->actingAs($user)
            ->post('/purchase-orders', [
                'barang_id' => $barang->id,
                'jumlah_pesan' => 3,
                'tanggal_pesan' => '2026-11-11',
                'supplier_id' => $supplier->id,
                'catatan' => 'Restock',
            ])
            ->assertRedirect('/monitoring-stok')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('purchase_orders', [
            'barang_id' => $barang->id,
            'supplier_id' => $supplier->id,
            'jumlah_pesan' => 3,
            'satuan' => 'Botol',
            'supplier' => 'Supplier A',
            'status' => 'rencana',
        ]);
    }
}
