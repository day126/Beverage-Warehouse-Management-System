<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_visiting_the_dashboard_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_admin_username_logs_in_with_the_configured_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Admin WMS',
            'email' => 'admin@warehouse.com',
            'password' => '1234',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin',
            'password' => '1234',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('1234', $user->fresh()->password));
    }

    public function test_login_uses_local_tailwind_assets_instead_of_the_cdn(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('cdn.tailwindcss.com')
            ->assertSee('/build/assets/app-')
            ->assertSee('.css');
    }

    public function test_invalid_credentials_do_not_authenticate_the_user(): void
    {
        User::factory()->create([
            'email' => 'admin@warehouse.com',
            'password' => 'different-password',
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'admin',
            'password' => '1234',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_invalidates_the_authenticated_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
