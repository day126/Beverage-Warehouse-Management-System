<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_opname_membuat_jurnal_transaksi_stok(): void
    {
        $user = User::factory()->create();
        $barang = Barang::create([
            'kode_barang' => 'GIN-OPN',
            'nama_barang' => 'Opname Gin',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 10,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);

        $response = $this->actingAs($user)->post('/stock-opname', [
            'barang_id' => $barang->id,
            'physical_stock' => 8,
            'reason' => 'Rusak 2 botol',
            'checked_at' => '2026-11-29',
        ]);

        $response->assertRedirect('/stock-opname');
        $response->assertSessionHasNoErrors();

        $this->assertSame(8, $barang->fresh()->stok);
        $this->assertDatabaseHas('transaksi_stoks', [
            'barang_id' => $barang->id,
            'jenis' => 'keluar',
            'jumlah' => 2,
        ]);
    }

    public function test_opname_tanpa_selisih_tidak_membuat_jurnal(): void
    {
        $user = User::factory()->create();
        $barang = Barang::create([
            'kode_barang' => 'GIN-OPN2',
            'nama_barang' => 'Opname Gin 2',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 5,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);

        $response = $this->actingAs($user)->post('/stock-opname', [
            'barang_id' => $barang->id,
            'physical_stock' => 5,
            'reason' => 'Cek rutin',
            'checked_at' => '2026-11-29',
        ]);

        $response->assertRedirect('/stock-opname');
        $response->assertSessionHasNoErrors();

        $this->assertSame(5, $barang->fresh()->stok);
        $this->assertDatabaseMissing('transaksi_stoks', [
            'barang_id' => $barang->id,
        ]);
    }
}
