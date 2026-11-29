<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_form_tampil(): void
    {
        $this->get('/forgot-password')->assertOk();
    }

    public function test_reset_link_dikirim_untuk_email_valid(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/forgot-password', ['email' => $user->email]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_link_gagal_untuk_email_tidak_ada(): void
    {
        $response = $this->post('/forgot-password', ['email' => 'tidakada@example.com']);

        $response->assertSessionHasErrors('email');
    }

    public function test_reset_password_dengan_token_valid(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'newpassword12345',
            'password_confirmation' => 'newpassword12345',
        ]);

        $response->assertRedirect('/login');
        $this->assertTrue(Hash::check('newpassword12345', $user->fresh()->password));
    }

    public function test_reset_password_dengan_token_invalid_gagal(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/reset-password', [
            'token' => 'token-palsu',
            'email' => $user->email,
            'password' => 'newpassword12345',
            'password_confirmation' => 'newpassword12345',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_reset_password_validasi_min_12_karakter(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]);

        $response->assertSessionHasErrors('password');
    }
}
