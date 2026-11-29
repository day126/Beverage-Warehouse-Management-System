<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\PointRule;
use App\Models\User;
use App\Models\WarehouseSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PointRuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_membuat_aturan_poin(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/pengaturan/poin', [
                'volume_ml' => 700,
                'points' => 10,
            ])
            ->assertRedirect('/pengaturan');

        $this->assertDatabaseHas('point_rules', [
            'volume_ml' => 700,
            'points' => 10,
        ]);
    }

    public function test_staff_tidak_dapat_mengelola_aturan_poin(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->post('/pengaturan/poin', [
                'volume_ml' => 700,
                'points' => 10,
            ])
            ->assertForbidden();
    }

    public function test_barang_menggunakan_aturan_poin_yang_sesuai_volume(): void
    {
        WarehouseSetting::create([
            'scope' => 'warehouse',
            'milliliters_per_point' => 70,
        ]);
        WarehouseSetting::clearCache();

        PointRule::create([
            'volume_ml' => 700,
            'points' => 10,
        ]);

        $barang = Barang::create([
            'kode_barang' => 'POIN-RULE',
            'nama_barang' => 'Poin Rule 700',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 2,
            'stok_minimum' => 1,
            'ukuran_ml' => 700,
        ]);

        $this->assertSame(10.0, $barang->poin);
        $this->assertSame(20.0, $barang->saldo_poin);
    }

    public function test_barang_tanpa_aturan_menggunakan_rumus_default(): void
    {
        WarehouseSetting::create([
            'scope' => 'warehouse',
            'milliliters_per_point' => 100,
        ]);
        WarehouseSetting::clearCache();

        $barang = Barang::create([
            'kode_barang' => 'POIN-FALLBACK',
            'nama_barang' => 'Poin Rule Fallback',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 1,
            'stok_minimum' => 1,
            'ukuran_ml' => 750,
        ]);

        $this->assertSame(7.5, $barang->poin);
    }
}
