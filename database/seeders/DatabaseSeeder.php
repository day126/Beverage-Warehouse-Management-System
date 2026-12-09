<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $defaultPassword = '1234';

        $this->command?->info("Password default akun seed: {$defaultPassword}");

        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@warehouse.com')],
            ['name' => 'Manajer Operasional', 'password' => $defaultPassword, 'role' => User::ROLE_MANAJER]
        );
    }
}
