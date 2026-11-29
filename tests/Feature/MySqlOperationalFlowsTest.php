<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MySqlOperationalFlowsTest extends TestCase
{
    private ?Connection $mysqlConnection = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (getenv('RUN_MYSQL_INTEGRATION_TESTS') !== '1') {
            $this->markTestSkipped('Set RUN_MYSQL_INTEGRATION_TESTS=1 to run against the local MySQL database.');
        }

        config([
            'database.default' => 'mysql',
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);
        DB::purge('mysql');
        $this->mysqlConnection = DB::connection('mysql');

        foreach (['suppliers', 'stock_opnames', 'inventory_idempotency_keys', 'recipes', 'recipe_ingredients'] as $table) {
            $this->assertTrue(
                $this->mysqlConnection->getSchemaBuilder()->hasTable($table),
                "The MySQL table {$table} is missing; apply the reviewed migrations first."
            );
        }

        $this->mysqlConnection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->mysqlConnection?->transactionLevel() > 0) {
            $this->mysqlConnection->rollBack();
        }

        DB::purge('mysql');
        parent::tearDown();
    }

    public function test_mysql_inventory_and_operational_flows_use_the_live_schema(): void
    {
        $suffix = Str::upper(Str::random(8));
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post('/suppliers', [
                'name' => 'MySQL Supplier '.$suffix,
                'contact_name' => 'Integration Contact',
                'phone' => '0800000000',
                'is_active' => '1',
            ])
            ->assertRedirect('/suppliers');

        $supplier = Supplier::where('name', 'MySQL Supplier '.$suffix)->firstOrFail();

        $this->post('/barang', [
            'kode_barang' => 'MYSQL-'.$suffix,
            'nama_barang' => 'MySQL Test Item 700ml '.$suffix,
            'kategori' => 'Integration',
            'satuan' => 'Botol',
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
            'hpp' => '700000.00',
            'supplier' => $supplier->name,
        ])->assertRedirect('/barang');

        $barang = Barang::where('kode_barang', 'MYSQL-'.$suffix)->firstOrFail();
        $this->assertSame(0, $barang->stok);

        $this->put("/barang/{$barang->id}", [
            'kode_barang' => $barang->kode_barang,
            'nama_barang' => 'MySQL Test Item Updated 700ml '.$suffix,
            'kategori' => 'Integration',
            'satuan' => 'Botol',
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
            'hpp' => '710000.00',
            'supplier' => $supplier->name,
        ])->assertRedirect('/barang');

        $barang->refresh();
        $this->assertSame('MySQL Test Item Updated 700ml '.$suffix, $barang->nama_barang);
        $this->assertSame('710000.00', $barang->hpp);

        $receiptToken = (string) Str::uuid();
        $receiptPayload = [
            'submission_token' => $receiptToken,
            'barang_id' => $barang->id,
            'jumlah' => 10,
            'tanggal' => now()->toDateString(),
            'supplier_id' => $supplier->id,
            'referensi' => 'MYSQL-RECEIPT-'.$suffix,
        ];
        $this->post('/transaksi/masuk', $receiptPayload)
            ->assertRedirect('/transaksi/masuk');

        $this->post('/transaksi/masuk', $receiptPayload)
            ->assertRedirect('/transaksi/masuk')
            ->assertSessionHas('success', 'Transaksi ini sudah pernah diproses; stok tidak ditambahkan kembali.');
        $this->assertSame(10, $barang->fresh()->stok);
        $this->assertDatabaseCount('transaksi_stoks', 1, 'mysql');
        $this->assertDatabaseHas('transaksi_stoks', [
            'barang_id' => $barang->id,
            'supplier_id' => $supplier->id,
            'jenis' => 'masuk',
            'jumlah' => 10,
        ], 'mysql');

        $this->post('/purchase-orders', [
            'barang_id' => $barang->id,
            'supplier_id' => $supplier->id,
            'jumlah_pesan' => 4,
            'tanggal_pesan' => now()->toDateString(),
            'catatan' => 'MySQL integration check',
        ])->assertRedirect('/monitoring-stok');
        $this->assertDatabaseHas('purchase_orders', [
            'barang_id' => $barang->id,
            'supplier_id' => $supplier->id,
            'supplier' => $supplier->name,
        ], 'mysql');

        $this->post('/resep-cocktail', [
            'code' => 'MYSQL-RECIPE-'.$suffix,
            'name' => 'MySQL Test Recipe '.$suffix,
            'sale_price' => 150000,
            'is_active' => '1',
            'ingredients' => [
                ['barang_id' => $barang->id, 'quantity' => 45, 'unit' => 'ml'],
            ],
        ])->assertRedirect();
        $recipeId = DB::connection('mysql')->table('recipes')
            ->where('code', 'MYSQL-RECIPE-'.$suffix)
            ->value('id');
        $this->assertNotNull($recipeId);
        $this->get('/resep-cocktail?recipe='.$recipeId)
            ->assertOk()
            ->assertSee('Rp 45.643');

        $this->get('/laporan/stok')->assertOk()->assertSee($barang->nama_barang);
        $this->get('/laporan/transaksi')->assertOk()->assertSee($barang->nama_barang);

        $issueToken = (string) Str::uuid();
        $this->post('/transaksi/keluar', [
            'submission_token' => $issueToken,
            'barang_id' => $barang->id,
            'jumlah' => 3,
            'tanggal' => now()->toDateString(),
        ])->assertRedirect('/transaksi/keluar');
        $this->assertSame(7, $barang->fresh()->stok);

        $this->from('/transaksi/keluar')
            ->post('/transaksi/keluar', [
                'submission_token' => (string) Str::uuid(),
                'barang_id' => $barang->id,
                'jumlah' => 8,
                'tanggal' => now()->toDateString(),
            ])
            ->assertRedirect('/transaksi/keluar')
            ->assertSessionHasErrors('jumlah');
        $this->assertSame(7, $barang->fresh()->stok);

        $this->post('/stock-opname', [
            'barang_id' => $barang->id,
            'physical_stock' => 6,
            'reason' => 'MySQL integration check',
            'checked_at' => now()->toDateString(),
        ])->assertRedirect('/stock-opname');
        $this->assertSame(6, $barang->fresh()->stok);
        $this->assertDatabaseHas('stock_opnames', [
            'barang_id' => $barang->id,
            'user_id' => $user->id,
            'system_stock' => 7,
            'physical_stock' => 6,
            'difference' => -1,
        ], 'mysql');

        $this->delete("/barang/{$barang->id}")
            ->assertRedirect('/barang')
            ->assertSessionHas('error');
        $this->assertModelExists($barang);

        $emptyBarang = Barang::create([
            'kode_barang' => 'MYSQL-DEL-'.$suffix,
            'nama_barang' => 'MySQL Deletable Item '.$suffix,
            'kategori' => 'Integration',
            'satuan' => 'Botol',
            'stok' => 0,
            'stok_minimum' => 0,
            'ukuran_ml' => 700,
        ]);
        $this->delete("/barang/{$emptyBarang->id}")
            ->assertRedirect('/barang')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('barangs', ['id' => $emptyBarang->id], 'mysql');

        $fullBarang = Barang::create([
            'kode_barang' => 'MYSQL-FULL-'.$suffix,
            'nama_barang' => 'MySQL Full Item '.$suffix,
            'kategori' => 'Integration',
            'satuan' => 'Botol',
            'stok' => 2147483647,
            'stok_minimum' => 0,
            'ukuran_ml' => 700,
        ]);
        $this->from('/transaksi/masuk')
            ->post('/transaksi/masuk', [
                'submission_token' => (string) Str::uuid(),
                'barang_id' => $fullBarang->id,
                'jumlah' => 1,
                'tanggal' => now()->toDateString(),
            ])
            ->assertRedirect('/transaksi/masuk')
            ->assertSessionHasErrors('jumlah');
        $this->assertSame(2147483647, $fullBarang->fresh()->stok);
        $this->assertDatabaseMissing('transaksi_stoks', [
            'barang_id' => $fullBarang->id,
        ], 'mysql');
    }
}
