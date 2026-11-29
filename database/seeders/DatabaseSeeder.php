<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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

        $initialPassword = env('ADMIN_INITIAL_PASSWORD');

        if (empty($initialPassword) || strlen($initialPassword) < 12) {
            throw new \RuntimeException(
                'ADMIN_INITIAL_PASSWORD wajib di-set (min 12 karakter) sebelum seeding. '.
                'Jangan gunakan password default. Set di .env: ADMIN_INITIAL_PASSWORD=...'
            );
        }

        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@warehouse.com')],
            [
                'name' => 'Admin WMS',
                'password' => Hash::make($initialPassword),
                'role' => User::ROLE_ADMIN,
            ]
        );
    }
}
