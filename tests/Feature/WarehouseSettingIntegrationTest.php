<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use App\Models\WarehouseSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseSettingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_poin_mengikuti_setting_milliliters_per_point(): void
    {
        WarehouseSetting::create([
            'scope' => 'warehouse',
            'milliliters_per_point' => 100,
            'default_stock_minimum' => 5,
            'critical_stock_threshold' => 3,
            'locations' => ['Gudang A', 'Bar B', 'VIP C'],
        ]);
        WarehouseSetting::clearCache();

        $barang = Barang::create([
            'kode_barang' => 'SET-1',
            'nama_barang' => 'Setting Test',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 0,
            'stok_minimum' => 2,
            'ukuran_ml' => 1000,
        ]);

        $this->assertSame(10.0, $barang->poin);
    }

    public function test_is_critical_mengikuti_threshold(): void
    {
        WarehouseSetting::create([
            'scope' => 'warehouse',
            'milliliters_per_point' => 70,
            'default_stock_minimum' => 5,
            'critical_stock_threshold' => 3,
            'locations' => ['Gudang A', 'Bar B', 'VIP C'],
        ]);
        WarehouseSetting::clearCache();

        $barang = Barang::create([
            'kode_barang' => 'SET-2',
            'nama_barang' => 'Critical Test',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 3,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);

        $this->assertTrue($barang->is_critical);
    }

    public function test_form_create_barang_menampilkan_lokasi_dari_setting(): void
    {
        WarehouseSetting::create([
            'scope' => 'warehouse',
            'milliliters_per_point' => 70,
            'default_stock_minimum' => 5,
            'critical_stock_threshold' => 3,
            'locations' => ['Gudang A', 'Bar B', 'VIP C'],
        ]);
        WarehouseSetting::clearCache();

        $user = User::factory()->admin()->create();
        $response = $this->actingAs($user)->get('/barang/create');

        $response->assertOk();
        $response->assertSee('Gudang A');
        $response->assertSee('Bar B');
        $response->assertSee('value="5"', false);
    }
}
