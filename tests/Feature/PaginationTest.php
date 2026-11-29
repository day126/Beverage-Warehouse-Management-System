<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_barang_index_dipaginasi(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 60; $i++) {
            Barang::create([
                'kode_barang' => "PAG-{$i}",
                'nama_barang' => "Barang {$i}",
                'kategori' => 'Spirits',
                'satuan' => 'Botol',
                'stok' => 0,
                'stok_minimum' => 2,
                'ukuran_ml' => 700,
            ]);
        }

        $response = $this->actingAs($user)->get('/barang');

        $response->assertOk();
        $this->assertCount(50, $response->viewData('barangs'));
    }

    public function test_export_csv_tidak_timeout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/laporan/transaksi/csv-bulan?bulan='.now()->month.'&tahun='.now()->year);

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
