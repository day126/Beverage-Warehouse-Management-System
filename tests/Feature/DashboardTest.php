<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_database_metrics_without_sample_inventory_fallbacks(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('0 SKU terdaftar')
            ->assertDontSee('Cointreau Triple Sec');
    }

    public function test_authenticated_layout_loads_the_local_tailwind_build(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertDontSee('cdn.tailwindcss.com')
            ->assertSee('/build/assets/app-')
            ->assertSee('.css');
    }

    public function test_dashboard_totals_reflect_inventory_and_minimum_stock(): void
    {
        $user = User::factory()->create();
        Barang::create([
            'kode_barang' => 'GIN-DASH',
            'nama_barang' => 'Dashboard Gin 700ml',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 5,
            'stok_minimum' => 3,
            'ukuran_ml' => 700,
            'hpp' => '100000.00',
        ]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('1 SKU terdaftar')
            ->assertSee('5 btl')
            ->assertSee('3.500 ml')
            ->assertSee('50 pts');
    }
}
