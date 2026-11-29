<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoinCalculationTest extends TestCase
{
    use RefreshDatabase;

    public function test_poin_1000ml_adalah_14_3(): void
    {
        $barang = Barang::create([
            'kode_barang' => 'POIN-1000',
            'nama_barang' => 'Poin 1000ml',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 0,
            'stok_minimum' => 2,
            'ukuran_ml' => 1000,
        ]);

        $this->assertSame(14.3, $barang->poin);
    }

    public function test_poin_750ml_adalah_10_7(): void
    {
        $barang = Barang::create([
            'kode_barang' => 'POIN-750',
            'nama_barang' => 'Poin 750ml',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 0,
            'stok_minimum' => 2,
            'ukuran_ml' => 750,
        ]);

        $this->assertSame(10.7, $barang->poin);
    }

    public function test_poin_700ml_adalah_10_0(): void
    {
        $barang = Barang::create([
            'kode_barang' => 'POIN-700',
            'nama_barang' => 'Poin 700ml',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 0,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);

        $this->assertSame(10.0, $barang->poin);
    }

    public function test_transaksi_kosong_menampilkan_empty_state(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/transaksi');

        $response->assertOk();
        $response->assertSee('Belum ada transaksi tercatat');
    }
}
