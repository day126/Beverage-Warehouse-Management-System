<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BarangTest extends TestCase
{
    use RefreshDatabase;

    public function test_barang_create_persists_metadata_with_zero_opening_stock(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->post('/barang', [
            'nama_barang' => 'House Gin 700ml',
            'kode_barang' => 'GIN-HOUSE-01',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok_minimum' => 3,
            'lokasi' => 'Gudang Utama',
            'ukuran_ml' => 700,
            'hpp' => '325000.50',
            'supplier' => 'Supplier House',
        ])->assertRedirect('/barang')->assertSessionHas('success');

        $barang = Barang::where('kode_barang', 'GIN-HOUSE-01')->firstOrFail();
        $this->assertSame(0, $barang->stok);
        $this->assertSame('325000.50', number_format((float) $barang->hpp, 2, '.', ''));
        $this->assertSame(700, $barang->ukuran_ml);
        $this->assertSame('Supplier House', $barang->supplier);
    }

    public function test_barang_create_rejects_missing_required_data(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->from('/barang/create')
            ->post('/barang', [])
            ->assertRedirect('/barang/create')
            ->assertSessionHasErrors(['nama_barang', 'kategori', 'stok_minimum', 'ukuran_ml']);

        $this->assertDatabaseCount('barangs', 0);
    }

    public function test_barang_writes_explain_when_the_pending_inventory_migration_is_missing(): void
    {
        $user = User::factory()->admin()->create();
        $barang = $this->createBarang('GIN-LEGACY', 'Legacy Gin', 'Spirits');

        Schema::table('barangs', function (Blueprint $table) {
            $table->dropColumn(['ukuran_ml', 'hpp', 'supplier']);
        });

        $input = [
            'nama_barang' => 'New Gin',
            'kode_barang' => 'GIN-NEW',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok_minimum' => 3,
            'ukuran_ml' => 700,
            'hpp' => '325000.50',
            'supplier' => 'Supplier House',
        ];

        $this->actingAs($user)
            ->from('/barang/create')
            ->post('/barang', $input)
            ->assertRedirect('/barang/create')
            ->assertSessionHasErrors('database');

        $this->actingAs($user)
            ->from("/barang/{$barang->id}/edit")
            ->put("/barang/{$barang->id}", $input)
            ->assertRedirect("/barang/{$barang->id}/edit")
            ->assertSessionHasErrors('database');

        $this->assertDatabaseCount('barangs', 1);
    }

    public function test_barang_search_and_category_filter_use_database_records(): void
    {
        $user = User::factory()->admin()->create();
        $gin = $this->createBarang('GIN-01', 'House Gin', 'Spirits', 5);
        $this->createBarang('WINE-01', 'House Wine', 'Wine', 5);

        $this->actingAs($user)
            ->get('/barang?search=GIN&kategori=Spirits')
            ->assertOk()
            ->assertSee($gin->nama_barang)
            ->assertDontSee('House Wine');
    }

    public function test_barang_search_finds_and_displays_the_saved_brand(): void
    {
        $user = User::factory()->create();
        $barang = Barang::create([
            'kode_barang' => 'GIN-BRAND',
            'nama_barang' => 'House Gin',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 5,
            'stok_minimum' => 3,
            'ukuran_ml' => 700,
            'keterangan' => 'Independent Producer',
        ]);

        $this->actingAs($user)
            ->get('/barang?search=Independent')
            ->assertOk()
            ->assertSee($barang->nama_barang)
            ->assertSee('Independent Producer');
    }

    public function test_barang_update_changes_metadata_without_bypassing_stock_history(): void
    {
        $user = User::factory()->admin()->create();
        $barang = $this->createBarang('GIN-EDIT', 'Old Name', 'Spirits', 8);

        $this->actingAs($user)->put("/barang/{$barang->id}", [
            'kode_barang' => $barang->kode_barang,
            'nama_barang' => 'Updated Gin',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 999,
            'stok_minimum' => 4,
            'lokasi' => 'Bar Speed Rail',
            'ukuran_ml' => 750,
            'hpp' => '400000.00',
            'supplier' => 'New Supplier',
        ])->assertRedirect('/barang')->assertSessionHas('success');

        $barang->refresh();
        $this->assertSame('Updated Gin', $barang->nama_barang);
        $this->assertSame(8, $barang->stok);
        $this->assertSame(750, $barang->ukuran_ml);
        $this->assertSame('400000.00', number_format((float) $barang->hpp, 2, '.', ''));
        $this->assertSame(85.7, $barang->saldo_poin);
    }

    public function test_barang_without_history_can_be_deleted(): void
    {
        $user = User::factory()->admin()->create();
        $barang = $this->createBarang('GIN-DELETE', 'Temporary Gin', 'Spirits');

        $this->actingAs($user)
            ->delete("/barang/{$barang->id}")
            ->assertRedirect('/barang')
            ->assertSessionHas('success');

        $this->assertModelMissing($barang);
    }

    public function test_barang_with_stock_cannot_be_deleted_without_transaction_history(): void
    {
        $user = User::factory()->manager()->create();
        $barang = $this->createBarang('GIN-STOCK', 'Stocked Gin', 'Spirits', 4);

        $this->actingAs($user)
            ->delete("/barang/{$barang->id}")
            ->assertRedirect('/barang')
            ->assertSessionHas('error');

        $this->assertModelExists($barang);
        $this->assertSame(4, $barang->fresh()->stok);
    }

    public function test_barang_with_transaction_history_cannot_be_deleted(): void
    {
        $user = User::factory()->admin()->create();
        $barang = $this->createBarang('GIN-HISTORY', 'Tracked Gin', 'Spirits', 2);
        TransaksiStok::create([
            'barang_id' => $barang->id,
            'jenis' => 'masuk',
            'jumlah' => 2,
            'tanggal' => '2026-11-11',
        ]);

        $this->actingAs($user)
            ->delete("/barang/{$barang->id}")
            ->assertRedirect('/barang')
            ->assertSessionHas('error');

        $this->assertModelExists($barang);
        $this->assertDatabaseCount('transaksi_stoks', 1);
    }

    private function createBarang(string $code, string $name, string $category, int $stock = 0): Barang
    {
        return Barang::create([
            'kode_barang' => $code,
            'nama_barang' => $name,
            'kategori' => $category,
            'satuan' => 'Botol',
            'stok' => $stock,
            'stok_minimum' => 3,
            'ukuran_ml' => 700,
            'hpp' => '325000.00',
        ]);
    }
}
