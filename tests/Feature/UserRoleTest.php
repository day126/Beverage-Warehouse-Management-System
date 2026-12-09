<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_default_role_adalah_bartender(): void
    {
        $this->assertSame(User::ROLE_BARTENDER, User::factory()->create()->role);
    }

    public function test_has_role_dan_is_manajer(): void
    {
        $manajer = User::factory()->manajer()->create();
        $headBar = User::factory()->headBar()->create();

        $this->assertTrue($manajer->hasRole([User::ROLE_MANAJER, User::ROLE_HEAD_BAR]));
        $this->assertTrue($manajer->isManajer());
        $this->assertFalse($headBar->isManajer());
        $this->assertSame('Head Bar', $headBar->role_label);
    }

    public function test_hanya_dua_head_bar_bisa_dibuat_dan_bartender_tidak_dibatasi(): void
    {
        $this->actingAs(User::factory()->manajer()->create());

        foreach (range(1, 2) as $number) {
            $this->post('/pengguna', $this->userData("head{$number}@example.test", User::ROLE_HEAD_BAR))
                ->assertRedirect('/pengguna')->assertSessionHas('success');
        }
        $this->from('/pengguna')->post('/pengguna', $this->userData('head3@example.test', User::ROLE_HEAD_BAR))
            ->assertSessionHasErrors(['role' => 'Jumlah Head Bar maksimal dua akun.']);
        foreach (range(1, 3) as $number) {
            $this->post('/pengguna', $this->userData("bar{$number}@example.test", User::ROLE_BARTENDER))
                ->assertRedirect('/pengguna')->assertSessionHas('success');
        }

        $this->assertSame(2, User::where('role', User::ROLE_HEAD_BAR)->count());
        $this->assertSame(3, User::where('role', User::ROLE_BARTENDER)->count());
        $this->assertDatabaseMissing('users', ['email' => 'head3@example.test']);
    }

    public function test_manajer_baru_tidak_boleh_dibuat_atau_dipromosikan(): void
    {
        $manager = User::factory()->manajer()->create();
        $bartender = User::factory()->create();
        $this->actingAs($manager)->from('/pengguna')
            ->post('/pengguna', $this->userData('manager@example.test', User::ROLE_MANAJER))
            ->assertSessionHasErrors(['role' => 'Akun baru hanya dapat memiliki role Bartender atau Head Bar.']);
        $this->put("/pengguna/{$bartender->id}", [
            'name' => $bartender->name,
            'email' => $bartender->email,
            'role' => User::ROLE_MANAJER,
        ])->assertSessionHasErrors(['role' => 'Akun tidak dapat diubah menjadi Manajer Operasional.']);

        $this->assertDatabaseMissing('users', ['email' => 'manager@example.test']);
        $this->assertSame(User::ROLE_BARTENDER, $bartender->fresh()->role);
    }

    public function test_promosi_head_bar_dibatasi_dan_edit_akun_lama_tetap_bisa(): void
    {
        $manager = User::factory()->manajer()->create();
        $otherManager = User::factory()->manajer()->create();
        $bartender = User::factory()->create();
        $heads = User::factory()->headBar()->count(3)->create();
        $this->actingAs($manager);

        $this->from('/pengguna')->put("/pengguna/{$bartender->id}", [
            'name' => $bartender->name, 'email' => $bartender->email, 'role' => User::ROLE_HEAD_BAR,
        ])->assertSessionHasErrors(['role' => 'Jumlah Head Bar maksimal dua akun.']);
        $this->put("/pengguna/{$heads[0]->id}", [
            'name' => 'Head Diperbarui', 'email' => $heads[0]->email, 'role' => User::ROLE_HEAD_BAR,
        ])->assertSessionHas('success');
        $this->put("/pengguna/{$otherManager->id}", [
            'name' => 'Manajer Diperbarui', 'email' => $otherManager->email, 'role' => User::ROLE_MANAJER,
        ])->assertSessionHas('success');

        $this->assertSame(User::ROLE_BARTENDER, $bartender->fresh()->role);
        $this->assertSame('Head Diperbarui', $heads[0]->fresh()->name);
        $this->assertSame(User::ROLE_MANAJER, $otherManager->fresh()->role);

        $heads[0]->delete();
        $heads[1]->delete();
        $this->put("/pengguna/{$bartender->id}", [
            'name' => $bartender->name, 'email' => $bartender->email, 'role' => User::ROLE_HEAD_BAR,
        ])->assertSessionHas('success');
        $this->assertSame(User::ROLE_HEAD_BAR, $bartender->fresh()->role);
    }

    public function test_form_role_menyediakan_manajer_hanya_untuk_akun_manajer_yang_ada(): void
    {
        $manager = User::factory()->manajer()->create();
        User::factory()->create();
        User::factory()->headBar()->count(2)->create();

        $html = $this->actingAs($manager)->get('/pengguna')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'value="manajer_operasional"'));
        $this->assertMatchesRegularExpression('/value="head_bar"[^>]*disabled/', $html);
    }

    /**
     * @return array<string, string>
     */
    private function userData(string $email, string $role): array
    {
        return [
            'name' => 'Pengguna Baru',
            'email' => $email,
            'role' => $role,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];
    }
}
