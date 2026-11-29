<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    private function createBarang(): Barang
    {
        return Barang::create([
            'kode_barang' => 'GIN-RBAC',
            'nama_barang' => 'RBAC Gin',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => 0,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);
    }

    public function test_admin_bisa_akses_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/pengaturan')->assertOk();
    }

    public function test_manager_bisa_akses_settings(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->get('/pengaturan')->assertOk();
    }

    public function test_staff_bisa_akses_settings(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->get('/pengaturan')->assertOk();
    }

    public function test_admin_dan_manager_bisa_hapus_barang(): void
    {
        foreach ([User::ROLE_ADMIN, User::ROLE_MANAGER] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $barang = $this->createBarang();

            $this->actingAs($user)->delete("/barang/{$barang->id}")->assertRedirect();
            $this->assertDatabaseMissing('barangs', ['id' => $barang->id]);
        }
    }

    public function test_staff_tidak_bisa_hapus_barang(): void
    {
        $staff = User::factory()->create();
        $barang = $this->createBarang();

        $this->actingAs($staff)->delete("/barang/{$barang->id}")->assertForbidden();
        $this->assertDatabaseHas('barangs', ['id' => $barang->id]);
    }

    public function test_staff_tidak_bisa_buka_form_create_barang(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get('/barang/create')
            ->assertForbidden();
    }

    public function test_staff_bisa_transaksi_masuk(): void
    {
        $staff = User::factory()->create();
        $barang = $this->createBarang();

        $this->actingAs($staff)->post('/transaksi/masuk', [
            'submission_token' => (string) Str::uuid(),
            'barang_id' => $barang->id,
            'jumlah' => 3,
            'tanggal' => now()->format('Y-m-d'),
        ])->assertRedirect();
    }

    public function test_staff_tidak_bisa_manage_users(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->post('/pengaturan/pengguna', [
            'name' => 'User Baru',
            'email' => 'user-baru@warehouse.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();
    }

    public function test_manager_tidak_bisa_manage_users(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)->post('/pengaturan/pengguna', [
            'name' => 'User Baru',
            'email' => 'manager-tambah-user@warehouse.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();
    }

    public function test_staff_bisa_akses_halaman_pengaturan_tapi_tidak_kelola_users(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->get('/pengaturan')->assertOk();
        $this->actingAs($staff)->post('/pengaturan/pengguna', [
            'name' => 'User Baru',
            'email' => 'staff-tambah-user@warehouse.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();
    }

    public function test_staff_bisa_update_pengaturan_umum(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->put('/pengaturan', [
            'milliliters_per_point' => 70,
            'default_stock_minimum' => 5,
        ])->assertRedirect();
    }

    public function test_staff_tidak_bisa_hapus_supplier(): void
    {
        $staff = User::factory()->create();
        $supplier = Supplier::create(['name' => 'PT RBAC Test', 'is_active' => true]);

        $this->actingAs($staff)->delete("/suppliers/{$supplier->id}")->assertForbidden();
    }

    public function test_manager_bisa_hapus_supplier(): void
    {
        $manager = User::factory()->manager()->create();
        $supplier = Supplier::create(['name' => 'PT RBAC Test 2', 'is_active' => true]);

        $this->actingAs($manager)->delete("/suppliers/{$supplier->id}")->assertRedirect();
    }
}
