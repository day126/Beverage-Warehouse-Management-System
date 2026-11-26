<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransaksiStokTest extends TestCase
{
    use RefreshDatabase;

    public function test_barang_masuk_increments_stock_and_records_a_transaction(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang(4);
        $token = '8d40a84d-9551-4ad0-9412-b4df78fd8f67';

        $this->actingAs($user)
            ->withSession(['inventory_transaction_tokens' => [$token => true]])
            ->post('/transaksi/masuk', $this->validTransaction($barang, $token, 3))
            ->assertRedirect('/transaksi/masuk')
            ->assertSessionHas('success');

        $this->assertSame(7, $barang->fresh()->stok);
        $this->assertDatabaseHas('transaksi_stoks', [
            'barang_id' => $barang->id,
            'supplier_id' => $this->getLastSupplierId(),
            'jenis' => 'masuk',
            'jumlah' => 3,
            'referensi' => 'PO-001',
            'keterangan' => 'Supplier: Supplier A | inspected',
        ]);
    }

    public function test_replaying_a_processed_receipt_token_does_not_add_stock_twice(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang(4);
        $token = 'd78a1cf7-c3f6-483b-9866-e7e6a99b6f56';
        $payload = $this->validTransaction($barang, $token, 3);

        $this->actingAs($user)
            ->withSession(['inventory_transaction_tokens' => [$token => true]])
            ->post('/transaksi/masuk', $payload)
            ->assertRedirect('/transaksi/masuk');

        $this->post('/transaksi/masuk', $payload)
            ->assertRedirect()
            ->assertSessionHas('success', 'Transaksi ini sudah pernah diproses; stok tidak ditambahkan kembali.');

        $this->assertSame(7, $barang->fresh()->stok);
        $this->assertDatabaseCount('transaksi_stoks', 1);
        $this->assertDatabaseCount('inventory_idempotency_keys', 1);
    }

    public function test_reusing_an_idempotency_key_for_different_data_is_rejected(): void
    {
        $user = User::factory()->create();
        $barang = $this->createBarang(8);
        $token = 'd78a1cf7-c3f6-483b-9866-e7e6a99b6f56';
        $payload = $this->validTransaction($barang, $token, 3);

        $this->actingAs($user)
            ->post('/transaksi/masuk', $payload)
            ->assertRedirect('/transaksi/masuk');

        $this->from('/transaksi/masuk')
            ->post('/transaksi/masuk', array_merge($payload, ['jumlah' => 4]))
            ->assertRedirect('/transaksi/masuk')
            ->assertSessionHasErrors('submission_token');

        $this->assertSame(11, $barang->fresh()->stok);
        $this->assertDatabaseCount('transaksi_stoks', 1);
    }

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
            'keterangan' => 'Diambil Oleh: Staff A | Divisi: Bar A | inspected',
        ]);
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
            ->from('/transaksi/masuk')
            ->post('/transaksi/masuk', [])
            ->assertRedirect('/transaksi/masuk')
            ->assertSessionHasErrors(['submission_token', 'barang_id', 'jumlah', 'tanggal']);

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

    private function validTransaction(Barang $barang, string $token, int $quantity): array
    {
        $supplier = Supplier::create(['name' => 'Supplier A', 'is_active' => true]);

        return [
            'submission_token' => $token,
            'barang_id' => $barang->id,
            'jumlah' => $quantity,
            'tanggal' => '2026-11-11',
            'referensi' => 'PO-001',
            'supplier_id' => $supplier->id,
            'keterangan' => 'inspected',
        ];
    }

    private function getLastSupplierId(): int
    {
        return (int) Supplier::query()->value('id');
    }
}
