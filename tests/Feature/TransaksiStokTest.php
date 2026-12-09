<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransaksiStokTest extends TestCase
{
    use RefreshDatabase;

    public function test_barang_keluar_reduces_stock_and_records_a_transaction(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang(4);
        $token = 'c5b7595d-8844-42ed-8156-c8501c90a163';
        $payload = $this->validTransaction($barang, $token, 2) + [
            'divisi' => 'Bar A',
            'diambil_oleh' => 'Staff A',
        ];

        $this->actingAs($user)
            ->withSession(['inventory_transaction_tokens' => [$token => true]])
            ->post('/transaksi/keluar', $payload)
            ->assertRedirect('/transaksi/keluar')
            ->assertSessionHas('success');

        $this->assertSame(2, $barang->fresh()->stok);
        $this->assertDatabaseHas('transaksi_stoks', [
            'barang_id' => $barang->id,
            'jenis' => 'keluar',
            'jumlah' => 2,
            'user_id' => $user->id,
            'keterangan' => 'Diambil Oleh: Staff A | Divisi: Bar A | inspected',
        ]);
    }

    public function test_replaying_a_processed_token_does_not_reduce_stock_twice(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang(8);
        $payload = $this->validTransaction($barang, 'd78a1cf7-c3f6-483b-9866-e7e6a99b6f56', 3);

        $this->actingAs($user)->post('/transaksi/keluar', $payload)->assertRedirect('/transaksi/keluar');
        $this->post('/transaksi/keluar', $payload)->assertRedirect();

        $this->assertSame(5, $barang->fresh()->stok);
        $this->assertDatabaseCount('transaksi_stoks', 1);
    }

    public function test_reusing_an_idempotency_key_for_different_data_is_rejected(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang(8);
        $payload = $this->validTransaction($barang, 'd78a1cf7-c3f6-483b-9866-e7e6a99b6f56', 3);

        $this->actingAs($user)->post('/transaksi/keluar', $payload)->assertRedirect('/transaksi/keluar');

        $this->from('/transaksi/keluar')
            ->post('/transaksi/keluar', array_merge($payload, ['jumlah' => 4]))
            ->assertRedirect('/transaksi/keluar')
            ->assertSessionHasErrors('submission_token');

        $this->assertSame(5, $barang->fresh()->stok);
        $this->assertDatabaseCount('transaksi_stoks', 1);
    }

    public function test_barang_keluar_rejects_quantities_above_available_stock(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang(2);
        $token = 'b657611f-1714-4df4-a0af-568de4a257a4';

        $this->actingAs($user)
            ->withSession(['inventory_transaction_tokens' => [$token => true]])
            ->from('/transaksi/keluar')
            ->post('/transaksi/keluar', $this->validTransaction($barang, $token, 3))
            ->assertRedirect('/transaksi/keluar')
            ->assertSessionHasErrors([
                'jumlah' => 'Stok tidak mencukupi untuk transaksi barang keluar.',
            ]);

        $this->assertSame(2, $barang->fresh()->stok);
        $this->assertDatabaseCount('transaksi_stoks', 0);
    }

    public function test_empty_transaction_request_reports_validation_errors_without_writes(): void
    {
        $this->actingAs(User::factory()->create())
            ->from('/transaksi/keluar')
            ->post('/transaksi/keluar', [])
            ->assertRedirect('/transaksi/keluar')
            ->assertSessionHasErrors(['submission_token', 'barang_id', 'jumlah', 'tanggal']);

        $this->assertDatabaseCount('transaksi_stoks', 0);
    }

    public function test_nomor_requisition_otomatis_berurutan_per_tanggal_dan_idempotent(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 11));
        $barang = $this->createBarang(10);
        $this->actingAs(User::factory()->headBar()->create());
        $first = $this->validTransaction($barang, (string) Str::uuid(), 1);
        $second = $this->validTransaction($barang, (string) Str::uuid(), 1);

        $this->post('/transaksi/keluar', $first)->assertRedirect();
        $this->post('/transaksi/keluar', $first)->assertRedirect();
        $this->post('/transaksi/keluar', $second)->assertRedirect();
        $this->travelTo(now()->setDate(2027, 11, 11));
        $this->post('/transaksi/keluar', [...$second, 'submission_token' => (string) Str::uuid(), 'tanggal' => '2027-11-11'])->assertRedirect();

        $this->assertSame(['REQ-20261111-01', 'REQ-20261111-02', 'REQ-20271111-01'], TransaksiStok::orderBy('id')->pluck('nomor_requisition')->all());
        $this->assertSame(7, $barang->fresh()->stok);
    }

    public function test_nomor_requisition_menghindari_referensi_lama(): void
    {
        $barang = $this->createBarang(5);
        TransaksiStok::create([
            'barang_id' => $barang->id,
            'jenis' => 'keluar',
            'jumlah' => 1,
            'tanggal' => '2026-11-11',
            'referensi' => 'REQ-20261111-01',
        ]);
        $this->actingAs(User::factory()->headBar()->create())
            ->post('/transaksi/keluar', $this->validTransaction($barang, (string) Str::uuid(), 1))
            ->assertRedirect();
        $this->assertDatabaseHas('transaksi_stoks', ['nomor_requisition' => 'REQ-20261111-02']);
    }

    public function test_pembatalan_masuk_dan_keluar_mengembalikan_stok_dan_mencatat_audit(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 12));
        $barang = $this->createBarang(5);
        $head = User::factory()->headBar()->create();
        $this->actingAs($head)->post('/transaksi/masuk', $this->validTransaction($barang, (string) Str::uuid(), 4))->assertRedirect();
        $incoming = TransaksiStok::firstOrFail();
        $this->assertSame(9, $barang->fresh()->stok);
        $this->post('/transaksi/keluar', $this->validTransaction($barang, (string) Str::uuid(), 2))->assertRedirect();
        $outgoing = TransaksiStok::where('jenis', 'keluar')->firstOrFail();

        $this->post("/transaksi/{$incoming->id}/batal")->assertRedirect('/transaksi')->assertSessionHas('success');
        $this->assertSame(3, $barang->fresh()->stok);
        $this->post("/transaksi/{$outgoing->id}/batal")->assertRedirect('/transaksi')->assertSessionHas('success');
        $this->assertSame(5, $barang->fresh()->stok);
        $this->assertNotNull($incoming->fresh()->cancelled_at);
        $this->assertSame($head->id, $incoming->fresh()->cancelled_by);
        $this->assertDatabaseHas('transaksi_stoks', ['voids_transaksi_id' => $incoming->id, 'jenis' => 'keluar', 'jumlah' => 4, 'user_id' => $head->id]);
        $this->assertDatabaseHas('transaksi_stoks', ['voids_transaksi_id' => $outgoing->id, 'jenis' => 'masuk', 'jumlah' => 2, 'user_id' => $head->id]);
        $this->from('/transaksi')->post("/transaksi/{$incoming->id}/batal")->assertSessionHasErrors('transaksi');
        $this->assertSame(5, $barang->fresh()->stok);
    }

    public function test_pembatalan_masuk_ditolak_bila_stok_kurang_dan_bartender_ditolak(): void
    {
        $barang = $this->createBarang(0);
        $head = User::factory()->headBar()->create();
        $this->actingAs($head)->post('/transaksi/masuk', $this->validTransaction($barang, (string) Str::uuid(), 10))->assertRedirect();
        $incoming = TransaksiStok::firstOrFail();
        $this->post('/transaksi/keluar', $this->validTransaction($barang, (string) Str::uuid(), 8))->assertRedirect();
        $this->actingAs(User::factory()->create())->post("/transaksi/{$incoming->id}/batal")->assertForbidden();
        $this->actingAs($head)->from('/transaksi')->post("/transaksi/{$incoming->id}/batal")
            ->assertSessionHasErrors(['transaksi' => 'Pembatalan ditolak karena stok saat ini tidak mencukupi.']);
        $this->assertSame(2, $barang->fresh()->stok);
        $this->assertNull($incoming->fresh()->cancelled_at);
        $this->assertDatabaseCount('transaksi_stoks', 2);
    }

    public function test_pembatalan_keluar_memulihkan_barang_arsip(): void
    {
        $barang = $this->createBarang(2);
        $this->actingAs(User::factory()->headBar()->create());
        $this->post('/transaksi/keluar', $this->validTransaction($barang, (string) Str::uuid(), 2))->assertRedirect();
        $outgoing = TransaksiStok::firstOrFail();
        $barang->fresh()->delete();
        $this->post("/transaksi/{$outgoing->id}/batal")->assertSessionHas('success');
        $this->assertSame(2, $barang->fresh()->stok);
        $this->assertNull($barang->fresh()->deleted_at);
    }

    public function test_jumlah_transaksi_harus_angka_positif(): void
    {
        $barang = $this->createBarang(5);
        $this->actingAs(User::factory()->headBar()->create());
        foreach (['-1', 'abc'] as $quantity) {
            foreach (['masuk', 'keluar'] as $jenis) {
                $this->from("/transaksi/{$jenis}")->post("/transaksi/{$jenis}", [
                    ...$this->validTransaction($barang, (string) Str::uuid(), 1),
                    'jumlah' => $quantity,
                ])->assertSessionHasErrors('jumlah');
            }
        }
        $this->assertSame(5, $barang->fresh()->stok);
        $this->assertDatabaseCount('transaksi_stoks', 0);
    }

    public function test_transaksi_bertanggal_mendatang_ditolak(): void
    {
        $barang = $this->createBarang(5);
        $this->actingAs(User::factory()->headBar()->create());
        foreach (['masuk', 'keluar'] as $jenis) {
            $this->from("/transaksi/{$jenis}")->post("/transaksi/{$jenis}", [
                ...$this->validTransaction($barang, (string) Str::uuid(), 1),
                'tanggal' => now()->addDay()->toDateString(),
            ])->assertSessionHasErrors('tanggal');
        }
        $this->assertSame(5, $barang->fresh()->stok);
        $this->assertDatabaseCount('transaksi_stoks', 0);
    }

    private function createBarang(int $stock): Barang
    {
        return Barang::create([
            'kode_barang' => 'GIN-'.$stock,
            'nama_barang' => 'House Gin 700ml',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => $stock,
            'stok_minimum' => 3,
            'ukuran_ml' => 700,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validTransaction(Barang $barang, string $token, int $quantity): array
    {
        return [
            'submission_token' => $token,
            'barang_id' => $barang->id,
            'jumlah' => $quantity,
            'tanggal' => '2026-11-11',
            'referensi' => 'REQ-001',
            'keterangan' => 'inspected',
        ];
    }
}
