<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\TransaksiStok;
use App\Models\User;
use App\Support\LaporanBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AlurLengkapTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_sinkron_dengan_barang_masuk_dan_keluar(): void
    {
        $manajer = User::factory()->manajer()->create();
        $headBar = User::factory()->headBar()->create();
        $barang = Barang::create([
            'kode_barang' => 'SYNC-1', 'nama_barang' => 'Sync Gin', 'kategori' => 'Spirits',
            'satuan' => 'Botol', 'stok' => 10, 'stok_minimum' => 2, 'ukuran_ml' => 700,
        ]);

        $this->actingAs($headBar)->post('/transaksi/masuk', [
            'submission_token' => (string) Str::uuid(), 'barang_id' => $barang->id,
            'jumlah' => 5, 'tanggal' => now()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($headBar)->post('/transaksi/keluar', [
            'submission_token' => (string) Str::uuid(), 'barang_id' => $barang->id,
            'jumlah' => 3, 'tanggal' => now()->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(12, $barang->fresh()->stok);

        foreach ([$manajer, $headBar, User::factory()->create()] as $user) {
            $response = $this->actingAs($user)->get('/')->assertOk();
            $this->assertSame(5, (int) $response->viewData('totalBarangMasuk'));
            $this->assertSame(5, (int) $response->viewData('masukBulanIni'));
            $this->assertSame(3, (int) $response->viewData('totalBarangKeluar'));
            $this->assertSame(12, (int) $response->viewData('totalBotol'));
            $hariIni = $response->viewData('grafikHarian')->last();
            $this->assertSame(5, $hariIni['masuk']);
            $this->assertSame(3, $hariIni['keluar']);
            $response->assertSee('Total Barang Masuk')->assertDontSee('number_format');
        }
    }

    public function test_bartender_hanya_fitur_yang_diizinkan(): void
    {
        $bartender = User::factory()->create();

        foreach (['/', '/barang', '/transaksi', '/transaksi/keluar', '/transaksi/masuk'] as $url) {
            $this->actingAs($bartender)->get($url)->assertOk();
        }
        foreach (['/kelola-barang', '/barang/create', '/laporan', '/pengguna'] as $url) {
            $this->actingAs($bartender)->get($url)->assertForbidden();
        }

        $this->actingAs($bartender)->get('/')
            ->assertDontSee('Kelola Barang')
            ->assertSee('Input Barang Masuk')
            ->assertDontSee('Kelola Pengguna')
            ->assertSee('Barang Keluar')
            ->assertSee('Periksa Stock');
    }

    public function test_manajer_semua_halaman_berfungsi(): void
    {
        $manajer = User::factory()->manajer()->create();
        $barang = Barang::create([
            'kode_barang' => 'ALL-1', 'nama_barang' => 'All Gin', 'kategori' => 'Spirits',
            'satuan' => 'Botol', 'stok' => 4, 'stok_minimum' => 2, 'ukuran_ml' => 700,
        ]);
        TransaksiStok::create(['barang_id' => $barang->id, 'user_id' => $manajer->id, 'jenis' => 'masuk', 'jumlah' => 4, 'tanggal' => now()->toDateString()]);

        $urls = ['/', '/barang', '/kelola-barang', '/barang/create', "/barang/{$barang->id}/edit",
            '/transaksi', '/transaksi?jenis=masuk', '/transaksi?jenis=keluar', '/pengguna', '/laporan'];
        foreach (array_keys(LaporanBuilder::TYPES) as $type) {
            $urls[] = "/laporan/{$type}";
            $urls[] = "/laporan/{$type}?export=csv";
            $urls[] = "/laporan/{$type}?export=pdf&start=2026-01-01&end=2026-12-31&kategori=Spirits&limit=20";
        }
        foreach ($urls as $url) {
            $this->actingAs($manajer)->get($url)->assertOk();
        }

        $this->actingAs($manajer)->get('/transaksi/keluar')->assertForbidden();
        $this->actingAs($manajer)->get('/transaksi/masuk')->assertForbidden();
    }

    public function test_manajer_crud_pengguna(): void
    {
        $manajer = User::factory()->manajer()->create();

        $this->actingAs($manajer)->post('/pengguna', [
            'name' => 'Budi', 'email' => 'budi@example.com', 'role' => User::ROLE_BARTENDER,
            'password' => 'Rahasia12345!', 'password_confirmation' => 'Rahasia12345!',
        ])->assertSessionHasNoErrors();

        $budi = User::where('email', 'budi@example.com')->firstOrFail();
        $this->actingAs($manajer)->put("/pengguna/{$budi->id}", [
            'name' => 'Budi S', 'email' => 'budi@example.com', 'role' => User::ROLE_HEAD_BAR,
        ])->assertSessionHasNoErrors();
        $this->assertSame(User::ROLE_HEAD_BAR, $budi->fresh()->role);

        $this->actingAs($manajer)->delete("/pengguna/{$budi->id}")->assertSessionHasNoErrors();
        $this->assertNull(User::find($budi->id));
    }
}
