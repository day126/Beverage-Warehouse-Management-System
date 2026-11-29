<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaksi_masuk_mencatat_user_id(): void
    {
        $user = User::factory()->create();
        $barang = Barang::create([
            'kode_barang' => 'GIN-AT',
            'nama_barang' => 'Audit Trail Gin',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 0,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);

        $this->actingAs($user)->post('/transaksi/masuk', [
            'submission_token' => (string) Str::uuid(),
            'barang_id' => $barang->id,
            'jumlah' => 5,
            'tanggal' => now()->format('Y-m-d'),
            'referensi' => 'PO-AT-001',
        ]);

        $this->assertDatabaseHas('transaksi_stoks', [
            'barang_id' => $barang->id,
            'jenis' => 'masuk',
            'user_id' => $user->id,
        ]);
    }

    public function test_transaksi_keluar_mencatat_user_id(): void
    {
        $user = User::factory()->create();
        $barang = Barang::create([
            'kode_barang' => 'GIN-AT2',
            'nama_barang' => 'Audit Trail Gin 2',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 10,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);

        $this->actingAs($user)->post('/transaksi/keluar', [
            'submission_token' => (string) Str::uuid(),
            'barang_id' => $barang->id,
            'jumlah' => 3,
            'tanggal' => now()->format('Y-m-d'),
            'referensi' => 'REQ-AT-001',
        ]);

        $this->assertDatabaseHas('transaksi_stoks', [
            'barang_id' => $barang->id,
            'jenis' => 'keluar',
            'user_id' => $user->id,
        ]);
    }

    public function test_purchase_order_mencatat_user_id(): void
    {
        $user = User::factory()->create();
        $barang = Barang::create([
            'kode_barang' => 'GIN-PO',
            'nama_barang' => 'PO Gin',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 0,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);

        $this->actingAs($user)->post('/purchase-orders', [
            'barang_id' => $barang->id,
            'jumlah_pesan' => 10,
            'tanggal_pesan' => now()->format('Y-m-d'),
        ]);

        $this->assertDatabaseHas('purchase_orders', [
            'barang_id' => $barang->id,
            'user_id' => $user->id,
        ]);
    }
}
