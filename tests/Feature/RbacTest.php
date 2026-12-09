<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function allRoles(): array
    {
        return [
            'bartender' => [User::ROLE_BARTENDER],
            'head bar' => [User::ROLE_HEAD_BAR],
            'manajer' => [User::ROLE_MANAJER],
        ];
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function createBarang(int $stok = 10): Barang
    {
        return Barang::create([
            'kode_barang' => 'GIN-RBAC-'.Str::random(4),
            'nama_barang' => 'RBAC Gin',
            'kategori' => 'Spirits',
            'satuan' => 'Botol',
            'stok' => $stok,
            'stok_minimum' => 2,
            'ukuran_ml' => 700,
        ]);
    }

    #[DataProvider('allRoles')]
    public function test_semua_role_bisa_melihat_dashboard_stok_dan_riwayat(string $role): void
    {
        $user = $this->userWithRole($role);

        foreach (['/', '/barang', '/transaksi'] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_manajer_melihat_menu_riwayat_transaksi(): void
    {
        $manajer = $this->userWithRole(User::ROLE_MANAJER);

        $this->actingAs($manajer)
            ->get('/')
            ->assertOk()
            ->assertSee('Riwayat Transaksi')
            ->assertSee('/transaksi', false);
    }

    #[DataProvider('allRoles')]
    public function test_menu_fitur_yang_dihapus_tidak_ada(string $role): void
    {
        $user = $this->userWithRole($role);

        foreach (['/pengaturan', '/resep', '/suppliers', '/stock-opname', '/purchase-orders'] as $url) {
            $this->actingAs($user)->get($url)->assertNotFound();
        }
    }

    public function test_bartender_dan_head_bar_bisa_barang_keluar(): void
    {
        foreach ([User::ROLE_BARTENDER, User::ROLE_HEAD_BAR] as $role) {
            $user = $this->userWithRole($role);
            $barang = $this->createBarang();

            $this->actingAs($user)->get('/transaksi/keluar')->assertOk();
            $this->actingAs($user)->post('/transaksi/keluar', [
                'submission_token' => (string) Str::uuid(),
                'barang_id' => $barang->id,
                'jumlah' => 3,
                'tanggal' => now()->format('Y-m-d'),
            ])->assertRedirect();

            $this->assertSame(7, $barang->fresh()->stok);
            $this->assertDatabaseHas('transaksi_stoks', [
                'barang_id' => $barang->id,
                'jenis' => 'keluar',
                'user_id' => $user->id,
            ]);
        }
    }

    public function test_manajer_tidak_bisa_barang_keluar(): void
    {
        $manajer = $this->userWithRole(User::ROLE_MANAJER);
        $barang = $this->createBarang();

        $this->actingAs($manajer)->get('/transaksi/keluar')->assertForbidden();
        $this->actingAs($manajer)->post('/transaksi/keluar', [
            'submission_token' => (string) Str::uuid(),
            'barang_id' => $barang->id,
            'jumlah' => 1,
            'tanggal' => now()->format('Y-m-d'),
        ])->assertForbidden();

        $this->assertSame(10, $barang->fresh()->stok);
    }

    public function test_bartender_tidak_bisa_kelola_barang_tapi_manajer_dan_head_bar_bisa(): void
    {
        foreach ([User::ROLE_BARTENDER] as $role) {
            $user = $this->userWithRole($role);
            $barang = $this->createBarang();

            $this->actingAs($user)->get('/barang/create')->assertForbidden();
            $this->actingAs($user)->delete("/barang/{$barang->id}")->assertForbidden();
            $this->assertDatabaseHas('barangs', ['id' => $barang->id]);
        }

        foreach ([User::ROLE_MANAJER, User::ROLE_HEAD_BAR] as $role) {
            $user = $this->userWithRole($role);
            $barang = $this->createBarang(0);

            $this->actingAs($user)->get('/barang/create')->assertOk();
            $this->actingAs($user)->delete("/barang/{$barang->id}")->assertRedirect();
            $this->assertSoftDeleted($barang);
        }
    }

    public function test_hanya_manajer_bisa_kelola_pengguna(): void
    {
        foreach ([User::ROLE_BARTENDER, User::ROLE_HEAD_BAR] as $role) {
            $this->actingAs($this->userWithRole($role))->get('/pengguna')->assertForbidden();
        }

        $manajer = $this->userWithRole(User::ROLE_MANAJER);

        $this->actingAs($manajer)->get('/pengguna')->assertOk();
        $this->actingAs($manajer)->post('/pengguna', [
            'name' => 'Bartender Baru',
            'email' => 'bartender-baru@warehouse.test',
            'role' => User::ROLE_BARTENDER,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'bartender-baru@warehouse.test',
            'role' => User::ROLE_BARTENDER,
        ]);
    }

    public function test_manajer_tidak_bisa_menghapus_atau_mengubah_role_diri_sendiri(): void
    {
        $manajer = $this->userWithRole(User::ROLE_MANAJER);

        $this->actingAs($manajer)->delete("/pengguna/{$manajer->id}")->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $manajer->id]);

        $this->actingAs($manajer)->put("/pengguna/{$manajer->id}", [
            'name' => $manajer->name,
            'email' => $manajer->email,
            'role' => User::ROLE_BARTENDER,
        ]);
        $this->assertSame(User::ROLE_MANAJER, $manajer->fresh()->role);
    }

    public function test_role_tidak_valid_ditolak(): void
    {
        $manajer = $this->userWithRole(User::ROLE_MANAJER);

        $this->actingAs($manajer)->post('/pengguna', [
            'name' => 'Admin Lama',
            'email' => 'admin-lama@warehouse.test',
            'role' => 'admin',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('role');
    }
}
