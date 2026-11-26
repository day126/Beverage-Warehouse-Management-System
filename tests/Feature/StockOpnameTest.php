<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameTest extends TestCase
{
    use RefreshDatabase;

    public function test_opname_adjusts_stock_and_records_audit_details(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang(10);

        $this->actingAs($user)
            ->post('/stock-opname', [
                'barang_id' => $barang->id,
                'physical_stock' => 7,
                'reason' => 'Pecah saat pemeriksaan',
                'checked_at' => '2026-11-11',
            ])
            ->assertRedirect('/stock-opname')
            ->assertSessionHas('success');

        $this->assertSame(7, $barang->fresh()->stok);
        $this->assertDatabaseHas('stock_opnames', [
            'barang_id' => $barang->id,
            'user_id' => $user->id,
            'system_stock' => 10,
            'physical_stock' => 7,
            'difference' => -3,
            'reason' => 'Pecah saat pemeriksaan',
            'checked_at' => '2026-11-11 00:00:00',
        ]);
    }

    public function test_opname_records_zero_difference_without_changing_stock(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang(5);

        $this->actingAs($user)->post('/stock-opname', [
            'barang_id' => $barang->id,
            'physical_stock' => 5,
            'reason' => 'Pemeriksaan rutin',
            'checked_at' => '2026-11-11',
        ])->assertRedirect('/stock-opname');

        $this->assertSame(5, $barang->fresh()->stok);
        $this->assertSame(0, StockOpname::firstOrFail()->difference);
    }

    public function test_opname_requires_non_negative_physical_stock_and_reason(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang(3);

        $this->actingAs($user)
            ->from('/stock-opname/create')
            ->post('/stock-opname', [
                'barang_id' => $barang->id,
                'physical_stock' => -1,
                'reason' => '',
                'checked_at' => '2026-11-11',
            ])
            ->assertRedirect('/stock-opname/create')
            ->assertSessionHasErrors(['physical_stock', 'reason']);

        $this->assertSame(3, $barang->fresh()->stok);
        $this->assertDatabaseCount('stock_opnames', 0);
    }

    public function test_opname_rejects_physical_stock_above_inventory_column_capacity(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang(3);

        $this->actingAs($user)
            ->from('/stock-opname/create')
            ->post('/stock-opname', [
                'barang_id' => $barang->id,
                'physical_stock' => 2147483648,
                'reason' => 'Pemeriksaan rutin',
                'checked_at' => '2026-11-11',
            ])
            ->assertRedirect('/stock-opname/create')
            ->assertSessionHasErrors('physical_stock');

        $this->assertSame(3, $barang->fresh()->stok);
        $this->assertDatabaseCount('stock_opnames', 0);
    }

    private function createBarang(int $stock): Barang
    {
        return Barang::create([
            'kode_barang' => 'OPNAME-'.$stock,
            'nama_barang' => 'Opname Item 700ml '.$stock,
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => $stock,
            'stok_minimum' => 3,
            'ukuran_ml' => 700,
        ]);
    }
}
