<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_report_renders_current_database_inventory(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang();

        $this->actingAs($user)
            ->get('/laporan/stok')
            ->assertOk()
            ->assertSee($barang->nama_barang);
    }

    public function test_transaction_report_aggregates_the_selected_period(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang();
        TransaksiStok::create([
            'barang_id' => $barang->id,
            'jenis' => 'masuk',
            'jumlah' => 4,
            'tanggal' => '2026-11-11',
        ]);
        TransaksiStok::create([
            'barang_id' => $barang->id,
            'jenis' => 'keluar',
            'jumlah' => 1,
            'tanggal' => '2026-11-11',
        ]);

        $this->actingAs($user)
            ->get('/laporan/transaksi?bulan=11&tahun=2026')
            ->assertOk()
            ->assertSee('4 btl')
            ->assertSee('1 btl')
            ->assertSee($barang->nama_barang);
    }

    public function test_report_rejects_an_out_of_range_month(): void
    {
        $this->actingAs(User::factory()->create())
            ->from('/laporan/transaksi')
            ->get('/laporan/transaksi?bulan=13')
            ->assertRedirect('/laporan/transaksi')
            ->assertSessionHasErrors('bulan');
    }

    public function test_pdf_stok_can_be_downloaded(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/laporan/pdf/stok')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_pdf_transaksi_can_be_downloaded(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/laporan/pdf/transaksi?bulan=11&tahun=2026')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    private function createBarang(): Barang
    {
        return Barang::create([
            'kode_barang' => 'GIN-REPORT',
            'nama_barang' => 'Report Gin 700ml',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 3,
            'stok_minimum' => 1,
            'ukuran_ml' => 700,
        ]);
    }
}
