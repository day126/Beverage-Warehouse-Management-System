<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_default_role_adalah_staff(): void
    {
        $user = User::factory()->create();

        $this->assertSame('staff', $user->role);
    }

    public function test_has_role_menerima_string(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->assertTrue($user->hasRole(User::ROLE_ADMIN));
        $this->assertFalse($user->hasRole(User::ROLE_STAFF));
    }

    public function test_has_role_menerima_array(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_MANAGER]);

        $this->assertTrue($user->hasRole([User::ROLE_MANAGER, User::ROLE_ADMIN]));
        $this->assertFalse($user->hasRole([User::ROLE_STAFF]));
    }

    public function test_is_admin_dan_is_manager(): void
    {
        $admin = User::factory()->admin()->create();
        $manager = User::factory()->manager()->create();
        $staff = User::factory()->create();

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isManager());
        $this->assertTrue($manager->isManager());
        $this->assertFalse($manager->isAdmin());
        $this->assertFalse($staff->isAdmin());
    }
}
