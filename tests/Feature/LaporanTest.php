<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\TransaksiStok;
use App\Models\User;
use App\Support\LaporanBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_bartender_tidak_bisa_mengakses_laporan(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/laporan')->assertForbidden();
        $this->actingAs($user)->get('/laporan/stok-akhir')->assertForbidden();
    }

    public function test_head_bar_hanya_bisa_laporan_tertentu(): void
    {
        $user = User::factory()->headBar()->create();

        $this->actingAs($user)->get('/laporan')->assertOk();
        foreach (['stok-akhir', 'barang-masuk', 'barang-keluar', 'penggunaan', 'top-barang', 'selisih-stok'] as $type) {
            $this->actingAs($user)->get("/laporan/{$type}")->assertOk();
        }
    }

    public function test_manajer_bisa_semua_laporan_dan_export(): void
    {
        $user = User::factory()->manajer()->create();
        $this->createBarang();

        foreach (array_keys(LaporanBuilder::TYPES) as $type) {
            $this->actingAs($user)->get("/laporan/{$type}")->assertOk();
            $this->actingAs($user)->get("/laporan/{$type}?export=csv")
                ->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8');
            $this->actingAs($user)->get("/laporan/{$type}?export=pdf")
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_head_bar_tidak_bisa_mengunduh_atau_melihat_tombol_export(): void
    {
        $user = User::factory()->headBar()->create();

        $this->actingAs($user)->get('/laporan/stok-akhir')
            ->assertOk()
            ->assertDontSee('export=pdf')
            ->assertDontSee('export=csv')
            ->assertDontSee('Excel (CSV)');

        $this->get('/laporan/stok-akhir?export=csv')->assertForbidden();
        $this->get('/laporan/stok-akhir?export=pdf')->assertForbidden();
    }

    public function test_jenis_laporan_tidak_dikenal_404(): void
    {
        $this->actingAs(User::factory()->manajer()->create())->get('/laporan/foo')->assertNotFound();
    }

    public function test_stok_awal_dan_akhir_dihitung_dari_periode(): void
    {
        $barang = $this->createBarang(); // stok sekarang 10
        $this->mutasi($barang, 'masuk', 5, '2026-02-05');
        $this->mutasi($barang, 'keluar', 2, '2026-02-10');
        $this->mutasi($barang, 'keluar', 3, '2026-03-05');

        $response = $this->actingAs(User::factory()->manajer()->create())
            ->get('/laporan/stok-akhir?start=2026-02-01&end=2026-02-28')
            ->assertOk();

        $row = $response->viewData('report')['rows']->first();
        // Net sejak 2026-02-01 = +5 -2 -3 = 0 => stok awal 10
        $this->assertSame(10, $row['stok_awal']);
        $this->assertSame(5, $row['masuk']);
        $this->assertSame(2, $row['keluar']);
        $this->assertSame(13, $row['stok_akhir']);
    }

    public function test_laporan_bulanan_menghitung_stok_historis_dan_barang_arsip(): void
    {
        $barang = $this->createBarang('MONTHLY');
        $barang->update(['stok' => 8]);
        $this->mutasi($barang, 'masuk', 5, '2026-11-30');
        $this->mutasi($barang, 'masuk', 10, '2026-12-01');
        $this->mutasi($barang, 'keluar', 4, '2026-12-31');
        $this->mutasi($barang, 'keluar', 3, '2027-01-01');
        $archived = $this->createBarang('MONTHLY-ARCHIVE');
        $archived->update(['stok' => 0]);
        $this->mutasi($archived, 'masuk', 2, '2026-12-31');
        $this->mutasi($archived, 'keluar', 2, '2027-01-01');
        $archived->delete();

        $response = $this->actingAs(User::factory()->manajer()->create())
            ->get('/laporan/bulanan?bulan=2026-12')->assertOk()
            ->assertSee('Bulan dan Tahun')
            ->assertSee('value="2026-12"', false);
        $rows = $response->viewData('report')['rows']->keyBy('kode_barang');
        $this->assertSame([5, 10, 4, 11], array_values(array_intersect_key($rows['MONTHLY'], array_flip(['stok_awal', 'masuk', 'keluar', 'stok_akhir']))));
        $this->assertSame([0, 2, 0, 2], array_values(array_intersect_key($rows['MONTHLY-ARCHIVE'], array_flip(['stok_awal', 'masuk', 'keluar', 'stok_akhir']))));
        $this->assertSame('2026-12-01', $response->viewData('filters')['start']);
        $this->assertSame('2026-12-31', $response->viewData('filters')['end']);

        $csv = $this->get('/laporan/bulanan?bulan=2026-12&export=csv')->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('content-disposition', 'attachment; filename=bulanan-2026-12-'.now()->format('Ymd-His').'.csv')
            ->streamedContent();
        $this->assertStringContainsString('MONTHLY', $csv);
        $this->assertStringContainsString('MONTHLY-ARCHIVE', $csv);
        $this->assertStringContainsString(',5,10,4,11', $csv);
        $this->get('/laporan/bulanan?bulan=2026-12&export=pdf')
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_laporan_bulanan_default_validasi_dan_hak_akses(): void
    {
        $this->travelTo(now()->setDate(2026, 2, 10));
        $this->actingAs(User::factory()->headBar()->create());
        $response = $this->get('/laporan/bulanan')->assertOk();
        $this->assertSame('2026-02-01', $response->viewData('filters')['start']);
        $this->assertSame('2026-02-28', $response->viewData('filters')['end']);
        $this->from('/laporan/bulanan')->get('/laporan/bulanan?bulan=2026-13')->assertSessionHasErrors('bulan');
        $leapYear = $this->get('/laporan/bulanan?bulan=2024-02')->assertOk();
        $this->assertSame('2024-02-29', $leapYear->viewData('filters')['end']);
        $this->get('/laporan/bulanan?bulan=2026-02&export=csv')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/laporan/bulanan?bulan=2026-02')->assertForbidden();
    }

    public function test_laporan_bulanan_tidak_melakukan_query_per_barang(): void
    {
        $this->actingAs(User::factory()->manajer()->create());
        $this->createBarang('QUERY-1');
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get('/laporan/bulanan?bulan=2026-12')->assertOk();
        $firstCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        foreach (range(2, 6) as $number) {
            $this->createBarang("QUERY-{$number}");
        }
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->get('/laporan/bulanan?bulan=2026-12')->assertOk();
        $secondCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($firstCount, $secondCount);
    }

    public function test_laporan_nilai_persediaan_tidak_lagi_tersedia(): void
    {
        $this->actingAs(User::factory()->manajer()->create())
            ->get('/laporan')->assertOk()->assertDontSee('Nilai Persediaan');
        $this->get('/laporan/nilai-persediaan')->assertNotFound();
    }

    public function test_top_barang_urut_terbanyak_dan_dibatasi(): void
    {
        $a = $this->createBarang(kode: 'A');
        $b = $this->createBarang(kode: 'B');
        $this->mutasi($a, 'keluar', 1, '2026-02-10');
        $this->mutasi($b, 'keluar', 4, '2026-02-10');

        $rows = $this->actingAs(User::factory()->headBar()->create())
            ->get('/laporan/top-barang?start=2026-02-01&end=2026-02-28')
            ->viewData('report')['rows'];

        $this->assertSame(['B', 'A'], $rows->pluck('kode_barang')->all());
    }

    public function test_barang_arsip_tetap_muncul_di_laporan_historis_dan_kartu_stok(): void
    {
        $barang = $this->createBarang('ARCHIVE');
        $barang->update(['stok' => 0, 'kategori' => 'Kategori Arsip']);
        $this->mutasi($barang, 'masuk', 10, '2026-02-05');
        $this->mutasi($barang, 'keluar', 4, '2026-02-10');
        $this->mutasi($barang, 'keluar', 6, '2026-03-05');
        $barang->delete();
        $this->actingAs(User::factory()->manajer()->create());

        $response = $this->get('/laporan/stok-akhir?start=2026-02-01&end=2026-02-28&kategori=Kategori%20Arsip')->assertOk();
        $row = $response->viewData('report')['rows']->first();
        $this->assertSame(0, $row['stok_awal']);
        $this->assertSame(10, $row['masuk']);
        $this->assertSame(4, $row['keluar']);
        $this->assertSame(6, $row['stok_akhir']);
        $this->assertContains('Kategori Arsip', $response->viewData('kategoris')->all());
        foreach (['penggunaan', 'top-barang', 'barang-masuk', 'barang-keluar'] as $type) {
            $this->get("/laporan/{$type}?start=2026-02-01&end=2026-02-28")->assertSee('ARCHIVE');
        }
        $card = $this->get("/laporan/kartu-stok?barang_id={$barang->id}&start=2026-02-01&end=2026-02-28")->assertOk()
            ->viewData('report');
        $this->assertSame([10, 6], $card['rows']->pluck('saldo')->all());
        $this->assertSame('6', $card['summary']['Saldo Akhir']);
        $this->get('/laporan/selisih-stok')->assertDontSee('ARCHIVE');
    }

    public function test_pembatalan_tercatat_di_periode_pembatalan_bukan_menghapus_riwayat(): void
    {
        $this->travelTo(now()->setDate(2026, 2, 10));
        $barang = $this->createBarang('VOID-REPORT');
        $head = User::factory()->headBar()->create();
        $this->actingAs($head)->post('/transaksi/keluar', [
            'submission_token' => (string) Str::uuid(),
            'barang_id' => $barang->id,
            'jumlah' => 4,
            'tanggal' => '2026-02-10',
        ])->assertRedirect();
        $transaction = TransaksiStok::firstOrFail();
        $this->travelTo(now()->setDate(2026, 3, 5));
        $this->post("/transaksi/{$transaction->id}/batal")->assertSessionHas('success');

        $before = $this->get('/laporan/stok-akhir?start=2026-02-01&end=2026-02-28')->viewData('report')['rows']->first();
        $this->assertSame(10, $before['stok_awal']);
        $this->assertSame(6, $before['stok_akhir']);
        $monthlyBefore = $this->get('/laporan/bulanan?bulan=2026-02')->viewData('report')['rows']->first();
        $monthlyAfter = $this->get('/laporan/bulanan?bulan=2026-03')->viewData('report')['rows']->first();
        $this->assertSame(4, $monthlyBefore['keluar']);
        $this->assertSame(6, $monthlyBefore['stok_akhir']);
        $this->assertSame(4, $monthlyAfter['masuk']);
        $this->assertSame(10, $monthlyAfter['stok_akhir']);
        $top = $this->get('/laporan/top-barang?start=2026-02-01&end=2026-02-28')->viewData('report')['rows']->first();
        $this->assertSame(4, $top['keluar']);
        $card = $this->get("/laporan/kartu-stok?barang_id={$barang->id}&start=2026-03-01&end=2026-03-31")->viewData('report');
        $this->assertSame(10, $card['rows']->first()['saldo']);
        $this->assertSame('6', $card['summary']['Saldo Awal']);
        $this->get('/laporan/barang-keluar?start=2026-02-01&end=2026-02-28')->assertSee('REQ-20260210-01');
        $march = $this->get('/laporan/penggunaan?start=2026-03-01&end=2026-03-31')->viewData('report')['rows']->first();
        $this->assertSame(-4, $march['keluar']);
        $this->assertCount(0, $this->get('/laporan/top-barang?start=2026-03-01&end=2026-03-31')->viewData('report')['rows']);
        $this->assertCount(0, $this->get('/')->viewData('topKeluar'));
        $this->get('/laporan/kartu-stok?barang_id=tidak-valid')->assertSessionHasErrors('barang_id');
    }

    public function test_pembatalan_transaksi_bertanggal_mendatang_tidak_mendahului_mutasi_asal_di_laporan(): void
    {
        $this->travelTo(now()->setDate(2026, 2, 10));
        $barang = $this->createBarang('FUTURE');
        $user = User::factory()->headBar()->create();
        $transaction = TransaksiStok::create([
            'user_id' => $user->id,
            'jenis' => 'keluar',
            'barang_id' => $barang->id,
            'jumlah' => 4,
            'tanggal' => '2026-03-10',
        ]);
        $barang->decrement('stok', 4);
        $this->actingAs($user)->post("/transaksi/{$transaction->id}/batal")->assertSessionHas('success');

        $reversal = TransaksiStok::where('voids_transaksi_id', $transaction->id)->firstOrFail();
        $this->assertSame('2026-03-10', $reversal->tanggal->toDateString());
        $row = $this->get('/laporan/stok-akhir?start=2026-02-01&end=2026-02-28')->viewData('report')['rows']->first();
        $this->assertSame(10, $row['stok_akhir']);
        $card = $this->get("/laporan/kartu-stok?barang_id={$barang->id}&start=2026-03-01&end=2026-03-31")->viewData('report');
        $this->assertSame([6, 10], $card['rows']->pluck('saldo')->all());
    }

    public function test_head_bar_dan_manajer_dapat_update_stok_fisik(): void
    {
        $headBarBarang = $this->createBarang('HEAD-BAR');

        $this->actingAs(User::factory()->headBar()->create())
            ->post('/laporan-selisih-stok/stok-fisik', ['stok_fisik' => [$headBarBarang->id => 8]])
            ->assertRedirect();

        $this->assertSame(8, $headBarBarang->fresh()->stok_fisik);

        $managerBarang = $this->createBarang('MANAJER');

        $this->actingAs(User::factory()->manajer()->create())
            ->post('/laporan-selisih-stok/stok-fisik', ['stok_fisik' => [$managerBarang->id => 7]])
            ->assertRedirect();

        $managerBarang->refresh();
        $this->assertSame(7, $managerBarang->stok_fisik);
        $this->assertSame(10, $managerBarang->stok);

        $row = $this->actingAs(User::factory()->manajer()->create())
            ->get('/laporan/selisih-stok')
            ->viewData('report')['rows']->firstWhere('id', $managerBarang->id);
        $this->assertSame(-3, $row['selisih']);
    }

    public function test_barang_masuk_bartender_dan_head_bar_menambah_stok(): void
    {
        $barang = $this->createBarang();
        $payload = [
            'submission_token' => (string) Str::uuid(),
            'barang_id' => $barang->id,
            'jumlah' => 5,
            'tanggal' => '2026-02-10',
        ];

        $this->actingAs(User::factory()->create())->get('/transaksi/masuk')->assertOk();

        $manajer = User::factory()->headBar()->create();
        $this->actingAs($manajer)->get('/transaksi/masuk')->assertOk();
        $this->actingAs($manajer)->post('/transaksi/masuk', $payload)->assertRedirect();
        $this->actingAs($manajer)->post('/transaksi/masuk', $payload)->assertRedirect();

        $this->assertSame(15, $barang->fresh()->stok);
        $this->assertSame(1, TransaksiStok::where('jenis', 'masuk')->count());
    }

    private function mutasi(Barang $barang, string $jenis, int $jumlah, string $tanggal): void
    {
        TransaksiStok::create([
            'barang_id' => $barang->id,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'tanggal' => $tanggal,
        ]);
    }

    private function createBarang(string $kode = 'GIN-REPORT'): Barang
    {
        return Barang::create([
            'kode_barang' => $kode,
            'nama_barang' => 'Report Gin '.$kode,
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 10,
            'stok_minimum' => 1,
            'ukuran_ml' => 700,
        ]);
    }
}
