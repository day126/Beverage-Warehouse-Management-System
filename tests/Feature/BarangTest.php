<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BarangTest extends TestCase
{
    use RefreshDatabase;

    public function test_barang_create_persists_metadata(): void
    {
        $this->actingAs(User::factory()->manajer()->create())->post('/barang', [
            'nama_barang' => 'House Gin 700ml',
            'kode_barang' => 'GIN-HOUSE-01',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 6,
            'stok_minimum' => 3,
            'lokasi' => 'Gudang Utama',
            'ukuran_ml' => 700,
        ])->assertRedirect('/kelola-barang')->assertSessionHas('success');

        $barang = Barang::where('kode_barang', 'GIN-HOUSE-01')->firstOrFail();
        $this->assertSame(6, $barang->stok);
        $this->assertSame(700, $barang->ukuran_ml);
    }

    public function test_barang_create_rejects_missing_required_data(): void
    {
        $this->actingAs(User::factory()->manajer()->create())
            ->from('/barang/create')
            ->post('/barang', [])
            ->assertRedirect('/barang/create')
            ->assertSessionHasErrors(['nama_barang', 'kategori', 'stok_minimum', 'ukuran_ml']);

        $this->assertDatabaseCount('barangs', 0);
    }

    public function test_sku_otomatis_memuat_kategori_nama_dan_ukuran_serta_berbeda_untuk_barang_serupa(): void
    {
        $this->actingAs(User::factory()->manajer()->create());
        $data = [
            'nama_barang' => 'House Gin',
            'kategori' => 'Spirits',
            'stok' => 0,
            'stok_minimum' => 3,
            'ukuran_ml' => 700,
        ];

        $this->post('/barang', $data)->assertRedirect('/kelola-barang')->assertSessionHas('success');
        $this->post('/barang', $data)->assertRedirect('/kelola-barang')->assertSessionHas('success');
        $this->post('/barang', [...$data, 'kategori' => 'Wine', 'ukuran_ml' => 750])
            ->assertRedirect('/kelola-barang')->assertSessionHas('success');

        $codes = Barang::orderBy('id')->pluck('kode_barang');
        $this->assertMatchesRegularExpression('/^SPI-HOU-700ML-[A-Z]{2}$/', $codes[0]);
        $this->assertMatchesRegularExpression('/^SPI-HOU-700ML-[A-Z]{2}$/', $codes[1]);
        $this->assertNotSame($codes[0], $codes[1]);
        $this->assertMatchesRegularExpression('/^WIN-HOU-750ML-[A-Z]{2}$/', $codes[2]);
    }

    public function test_sku_otomatis_mencoba_lagi_jika_sudah_terpakai(): void
    {
        $this->createBarang('SPI-HOU-700ML-AA', 'Barang Lama', 'Spirits');
        $this->actingAs(User::factory()->manajer()->create());

        $this->post('/barang', [
            'nama_barang' => 'House Gin',
            'kategori' => 'Spirits',
            'stok' => 0,
            'stok_minimum' => 3,
            'ukuran_ml' => 700,
        ])->assertRedirect('/kelola-barang')->assertSessionHas('success');

        $this->assertDatabaseHas('barangs', [
            'nama_barang' => 'House Gin',
            'kode_barang' => 'SPI-HOU-700ML-AB',
        ]);
    }

    public function test_sku_otomatis_tidak_menggunakan_kode_barang_arsip(): void
    {
        $this->createBarang('SPI-HOU-700ML-AA', 'Barang Lama', 'Spirits')->delete();

        $this->actingAs(User::factory()->manajer()->create())->post('/barang', [
            'nama_barang' => 'House Gin',
            'kategori' => 'Spirits',
            'stok' => 0,
            'stok_minimum' => 3,
            'ukuran_ml' => 700,
        ])->assertRedirect('/kelola-barang')->assertSessionHas('success');

        $this->assertDatabaseHas('barangs', ['nama_barang' => 'House Gin', 'kode_barang' => 'SPI-HOU-700ML-AB']);
    }

    public function test_sku_otomatis_yang_habis_meminta_kode_manual(): void
    {
        $rows = [];
        foreach (range('A', 'Z') as $first) {
            foreach (range('A', 'Z') as $second) {
                $rows[] = [
                    'kode_barang' => "SPI-HOU-700ML-{$first}{$second}",
                    'nama_barang' => 'Barang Lama',
                    'kategori' => 'Spirits',
                    'satuan' => 'Botol',
                    'stok' => 0,
                    'stok_minimum' => 3,
                ];
            }
        }
        array_pop($rows);
        foreach (array_chunk($rows, 100) as $chunk) {
            Barang::query()->insert($chunk);
        }

        $this->actingAs(User::factory()->manajer()->create());
        $data = [
            'nama_barang' => 'House Gin',
            'kategori' => 'Spirits',
            'stok' => 0,
            'stok_minimum' => 3,
            'ukuran_ml' => 700,
        ];

        $this->post('/barang', $data)->assertRedirect('/kelola-barang')->assertSessionHas('success');
        $this->assertDatabaseHas('barangs', ['kode_barang' => 'SPI-HOU-700ML-ZZ', 'nama_barang' => 'House Gin']);
        $this->from('/barang/create')->post('/barang', $data)
            ->assertRedirect('/barang/create')
            ->assertSessionHasErrors(['kode_barang' => 'Kombinasi SKU otomatis untuk kategori, nama, dan ukuran ini sudah habis. Isi kode SKU secara manual.']);

        $this->assertDatabaseCount('barangs', 676);
        $this->post('/barang', [...$data, 'kode_barang' => 'CUSTOM-01'])
            ->assertRedirect('/kelola-barang')->assertSessionHas('success');
        $this->assertDatabaseHas('barangs', ['kode_barang' => 'CUSTOM-01']);
    }

    public function test_halaman_barang_tidak_menampilkan_hpp(): void
    {
        $barang = $this->createBarang('GIN-PRICE', 'Gin', 'Spirits');
        $this->actingAs(User::factory()->manajer()->create());

        foreach (['/barang/create', "/barang/{$barang->id}/edit", '/kelola-barang'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('HPP');
        }
    }

    public function test_barang_search_and_category_filter_use_database_records(): void
    {
        $gin = $this->createBarang('GIN-01', 'House Gin', 'Spirits', 5);
        $this->createBarang('WINE-01', 'House Wine', 'Wine', 5);

        $this->actingAs(User::factory()->create())
            ->get('/barang?search=GIN&kategori=Spirits')
            ->assertOk()
            ->assertSee($gin->nama_barang)
            ->assertDontSee('House Wine');
    }

    public function test_barang_search_finds_and_displays_the_saved_brand(): void
    {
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

        $this->actingAs(User::factory()->create())
            ->get('/barang?search=Independent')
            ->assertOk()
            ->assertSee($barang->nama_barang)
            ->assertSee('Independent Producer');
    }

    public function test_kelola_barang_hanya_untuk_manajer_dan_head_bar(): void
    {
        $this->createBarang('GIN-BTN', 'Tombol Gin', 'Spirits', 1);

        $this->actingAs(User::factory()->create())->get('/kelola-barang')->assertForbidden();
        $this->actingAs(User::factory()->headBar()->create())->get('/kelola-barang')->assertOk();

        $this->actingAs(User::factory()->manajer()->create())->get('/kelola-barang')
            ->assertOk()
            ->assertSee('Tambah Barang Baru')
            ->assertSee('Hapus');

        $this->actingAs(User::factory()->create())->get('/barang')
            ->assertOk()
            ->assertDontSee('Kelola Barang')
            ->assertDontSee('Tambah Barang Baru');
    }

    public function test_stok_menipis_ditandai_merah_di_periksa_stock(): void
    {
        $this->createBarang('GIN-LOW', 'Gin Menipis', 'Spirits', 3);
        $this->createBarang('GIN-OK', 'Gin Aman', 'Spirits', 10);

        $this->actingAs(User::factory()->create())->get('/barang')
            ->assertOk()
            ->assertSee('bg-status-danger-bg/40', false)
            ->assertSee('1 minuman stoknya menipis');
    }

    public function test_barang_update_changes_metadata_but_not_stock(): void
    {
        $barang = $this->createBarang('GIN-EDIT', 'Old Name', 'Spirits', 8);
        DB::table('barangs')->where('id', $barang->id)->update(['hpp' => 1000]);

        $this->actingAs(User::factory()->manajer()->create())->put("/barang/{$barang->id}", [
            'kode_barang' => $barang->kode_barang,
            'nama_barang' => 'Updated Gin',
            'kategori' => 'Spirits',
            'stok' => 12,
            'stok_minimum' => 4,
            'lokasi' => 'Bar Speed Rail',
            'ukuran_ml' => 750,
            'hpp' => 5000,
        ])->assertRedirect('/kelola-barang')->assertSessionHas('success');

        $barang->refresh();
        $this->assertSame('Updated Gin', $barang->nama_barang);
        $this->assertSame('GIN-EDIT', $barang->kode_barang);
        $this->assertSame(8, $barang->stok);
        $this->assertSame(750, $barang->ukuran_ml);
        $this->assertDatabaseHas('barangs', ['id' => $barang->id, 'hpp' => 1000]);
    }

    public function test_barang_without_history_can_be_deleted(): void
    {
        $barang = $this->createBarang('GIN-DELETE', 'Temporary Gin', 'Spirits');

        $this->actingAs(User::factory()->manajer()->create())
            ->delete("/barang/{$barang->id}")
            ->assertRedirect('/kelola-barang')
            ->assertSessionHas('success');

        $this->assertSoftDeleted($barang);
        $this->assertDatabaseHas('barangs', ['id' => $barang->id]);
    }

    #[TestWith([User::ROLE_MANAJER])]
    #[TestWith([User::ROLE_HEAD_BAR])]
    public function test_barang_with_stock_cannot_be_deleted(string $role): void
    {
        $barang = $this->createBarang('GIN-STOCK', 'Stocked Gin', 'Spirits', 4);

        $this->actingAs(User::factory()->create(['role' => $role]))
            ->delete("/barang/{$barang->id}")
            ->assertRedirect('/kelola-barang')
            ->assertSessionHas('error', 'Minuman tidak dapat dihapus karena stok masih tersedia. Keluarkan seluruh stok terlebih dahulu.');

        $this->assertDatabaseHas('barangs', ['id' => $barang->id, 'stok' => 4, 'deleted_at' => null]);
        $this->get('/kelola-barang')
            ->assertOk()
            ->assertSee('Minuman tidak dapat dihapus karena stok masih tersedia. Keluarkan seluruh stok terlebih dahulu.');
    }

    public function test_barang_can_be_deleted_after_all_stock_is_recorded_as_outgoing(): void
    {
        $barang = $this->createBarang('GIN-OUT', 'Gin Keluar', 'Spirits', 4);
        $this->actingAs(User::factory()->headBar()->create());

        $this->post('/transaksi/keluar', [
            'submission_token' => (string) Str::uuid(),
            'barang_id' => $barang->id,
            'jumlah' => 4,
            'tanggal' => '2026-12-04',
        ])->assertRedirect('/transaksi/keluar')->assertSessionHas('success');

        $this->delete("/barang/{$barang->id}")
            ->assertRedirect('/kelola-barang')
            ->assertSessionHas('success');

        $this->assertSoftDeleted($barang);
        $this->assertDatabaseHas('barangs', ['id' => $barang->id, 'stok' => 0]);
        $this->assertDatabaseHas('transaksi_stoks', ['barang_id' => $barang->id, 'jenis' => 'keluar', 'jumlah' => 4]);
        $this->get('/transaksi')->assertOk()->assertSee('Gin Keluar');
    }

    public function test_barang_with_transaction_history_can_be_deleted_and_remains_visible_in_history(): void
    {
        $barang = $this->createBarang('GIN-HISTORY', 'Tracked Gin', 'Spirits');
        $transaksi = TransaksiStok::create([
            'barang_id' => $barang->id,
            'jenis' => 'keluar',
            'jumlah' => 2,
            'tanggal' => '2026-11-11',
        ]);

        $this->actingAs(User::factory()->manajer()->create())
            ->get('/kelola-barang')
            ->assertOk()
            ->assertSee('Hapus barang (riwayat tetap disimpan)')
            ->assertSee($barang->nama_barang);

        $this->delete("/barang/{$barang->id}")
            ->assertRedirect('/kelola-barang')
            ->assertSessionHas('success');

        $this->assertSoftDeleted($barang);
        $this->assertDatabaseHas('transaksi_stoks', ['id' => $transaksi->id, 'barang_id' => $barang->id]);

        $this->get('/kelola-barang')->assertOk()->assertDontSee($barang->nama_barang);
        $this->get('/transaksi')
            ->assertOk()
            ->assertSee($barang->nama_barang)
            ->assertSee($barang->kode_barang);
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
        ]);
    }

    public function test_head_bar_barang_baru_tercatat_di_riwayat_dan_stok_tidak_bisa_diubah_langsung(): void
    {
        $headBar = User::factory()->headBar()->create();

        $this->actingAs($headBar)->post('/barang', [
            'nama_barang' => 'Vodka Baru',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 8,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ])->assertRedirect('/kelola-barang');

        $barang = Barang::where('nama_barang', 'Vodka Baru')->firstOrFail();
        $this->assertDatabaseHas('transaksi_stoks', [
            'barang_id' => $barang->id,
            'jenis' => 'masuk',
            'jumlah' => 8,
            'user_id' => $headBar->id,
            'referensi' => 'STOK-AWAL',
        ]);

        $this->actingAs($headBar)->get('/transaksi')->assertOk()->assertSee('Barang Baru')->assertSee('Vodka Baru');

        $this->actingAs($headBar)->put("/barang/{$barang->id}", [
            'kode_barang' => $barang->kode_barang,
            'nama_barang' => 'Vodka Baru',
            'kategori' => 'Spirits',
            'stok' => 99,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ])->assertRedirect('/kelola-barang');
        $this->assertSame(8, $barang->fresh()->stok);
    }

    public function test_dashboard_menampilkan_grafik(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertSee('Grafik Barang Masuk vs Keluar')->assertSee('Kondisi Stok');
    }
}
