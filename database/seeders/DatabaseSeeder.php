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
        if (! $this->app->environment('local')) {
            return;
        }

        User::updateOrCreate(
            ['email' => 'admin@warehouse.com'],
            ['name' => 'Admin WMS', 'password' => '1234']
        );
    }
}
