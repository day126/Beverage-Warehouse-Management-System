<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Supplier;
use App\Models\TransaksiStok;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    /** F-02: edit barang TANPA mengirim 'satuan' tetap berhasil (fallback 'Botol') */
    public function test_edit_barang_tanpa_satuan_tetap_berhasil(): void
    {
        $user = User::factory()->admin()->create();
        $barang = Barang::create([
            'kode_barang' => 'GIN-AUDIT',
            'nama_barang' => 'Audit Gin',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 8,
            'stok_minimum' => 3,
            'ukuran_ml' => 750,
        ]);

        $response = $this->actingAs($user)->put("/barang/{$barang->id}", [
            'kode_barang' => 'GIN-AUDIT',
            'nama_barang' => 'Audit Gin Updated',
            'kategori' => 'Spirits',
            'stok_minimum' => 4,
            'ukuran_ml' => 750,
        ]);

        $response->assertRedirect('/barang');
        $response->assertSessionHasNoErrors();

        $barang->refresh();
        $this->assertSame('Audit Gin Updated', $barang->nama_barang);
        $this->assertSame('Botol', $barang->satuan, 'Fallback satuan harus "Botol"');
        $this->assertSame(8, $barang->stok, 'Stok tidak boleh berubah lewat edit');
    }

    /** F-03: halaman transaksi tidak crash saat ada supplier */
    public function test_index_transaksi_dengan_supplier_tidak_crash(): void
    {
        $user = User::factory()->create();
        $supplier = Supplier::create(['name' => 'PT Audit Supplier', 'is_active' => true]);
        $barang = Barang::create([
            'kode_barang' => 'GIN-SUP',
            'nama_barang' => 'Supplier Gin',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 10,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);

        TransaksiStok::create([
            'barang_id' => $barang->id,
            'supplier_id' => $supplier->id,
            'jenis' => 'masuk',
            'jumlah' => 5,
            'tanggal' => now(),
            'referensi' => 'PO-AUDIT-001',
        ]);

        $this->actingAs($user)->get('/transaksi')
            ->assertOk()
            ->assertSee('PT Audit Supplier');
    }

    /** F-03: laporan transaksi tidak crash saat ada supplier */
    public function test_laporan_transaksi_dengan_supplier_tidak_crash(): void
    {
        $user = User::factory()->create();
        $supplier = Supplier::create(['name' => 'PT Laporan Supplier', 'is_active' => true]);
        $barang = Barang::create([
            'kode_barang' => 'GIN-LAP',
            'nama_barang' => 'Laporan Gin',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 10,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);

        TransaksiStok::create([
            'barang_id' => $barang->id,
            'supplier_id' => $supplier->id,
            'jenis' => 'masuk',
            'jumlah' => 3,
            'tanggal' => now(),
            'referensi' => 'PO-AUDIT-002',
        ]);

        $this->actingAs($user)->get('/laporan/transaksi?bulan='.now()->month)
            ->assertOk()
            ->assertSee('PT Laporan Supplier');
    }

    /** S-01: seeder menolak jalan tanpa ADMIN_INITIAL_PASSWORD */
    public function test_seeder_menolak_tanpa_password_env(): void
    {
        putenv('ADMIN_INITIAL_PASSWORD');
        $_ENV['ADMIN_INITIAL_PASSWORD'] = '';
        $_SERVER['ADMIN_INITIAL_PASSWORD'] = '';

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_INITIAL_PASSWORD');

        $this->seed(DatabaseSeeder::class);
    }

    /** S-01: seeder menolak password < 12 karakter */
    public function test_seeder_menolak_password_pendek(): void
    {
        putenv('ADMIN_INITIAL_PASSWORD=short');
        $_ENV['ADMIN_INITIAL_PASSWORD'] = 'short';

        $this->expectException(\RuntimeException::class);

        $this->seed(DatabaseSeeder::class);
    }
}
