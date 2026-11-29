<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_can_be_created_updated_and_deleted(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post('/suppliers', [
                'name' => 'Supplier One',
                'contact_name' => 'Contact Person',
                'phone' => '08123456789',
                'email' => 'supplier@example.test',
                'address' => 'Warehouse district',
                'is_active' => '1',
            ])
            ->assertRedirect('/suppliers')
            ->assertSessionHas('success');

        $supplier = Supplier::where('name', 'Supplier One')->firstOrFail();
        $this->assertSame('supplier@example.test', $supplier->email);
        $this->assertTrue($supplier->is_active);

        $this->actingAs($user)
            ->put("/suppliers/{$supplier->id}", [
                'name' => 'Supplier Updated',
                'contact_name' => 'Updated Contact',
                'phone' => '',
                'email' => '',
                'address' => '',
                'notes' => '',
                'is_active' => '1',
            ])
            ->assertRedirect('/suppliers')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'Supplier Updated',
            'phone' => null,
        ]);

        $this->actingAs($user)
            ->delete("/suppliers/{$supplier->id}")
            ->assertRedirect('/suppliers')
            ->assertSessionHas('success');

        $this->assertModelMissing($supplier);
    }

    public function test_supplier_in_use_cannot_be_deleted(): void
    {
        $user = User::factory()->manager()->create();
        $supplier = Supplier::create(['name' => 'Referenced Supplier', 'is_active' => true]);
        $barang = Barang::create([
            'kode_barang' => 'SUP-REF',
            'nama_barang' => 'Supplier Referenced Item 700ml',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 0,
            'stok_minimum' => 1,
            'ukuran_ml' => 700,
            'supplier_id' => $supplier->id,
        ]);

        $this->actingAs($user)
            ->delete("/suppliers/{$supplier->id}")
            ->assertRedirect('/suppliers')
            ->assertSessionHas('error');

        $this->assertModelExists($supplier);
        $this->assertModelExists($barang);
    }

    public function test_supplier_name_is_required_and_unique(): void
    {
        $user = User::factory()->admin()->create();
        Supplier::create(['name' => 'Existing Supplier', 'is_active' => true]);

        $this->actingAs($user)
            ->from('/suppliers/create')
            ->post('/suppliers', ['name' => 'Existing Supplier'])
            ->assertRedirect('/suppliers/create')
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('suppliers', 1);
    }
}
