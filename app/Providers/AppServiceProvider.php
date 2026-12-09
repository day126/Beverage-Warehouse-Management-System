<?php

namespace App\Providers;

use App\Models\Barang;
use App\Models\User;
use App\Policies\BarangPolicy;
use App\Support\LaporanBuilder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Manajer Operasional: Kelola Pengguna
        Gate::define('manage-users', fn (User $user): bool => $user->isManajer());

        // Manajer Operasional & Head Bar: Kelola Barang (CRUD data master barang)
        Gate::define('manage-master-data', fn (User $user): bool => $user->hasRole([User::ROLE_MANAJER, User::ROLE_HEAD_BAR]));

        // Bartender & Head Bar: input Barang Keluar
        Gate::define('record-stock-out', fn (User $user): bool => $user->hasRole([User::ROLE_BARTENDER, User::ROLE_HEAD_BAR]));

        // Bartender & Head Bar: input Barang Masuk
        Gate::define('record-stock-in', fn (User $user): bool => $user->hasRole([User::ROLE_BARTENDER, User::ROLE_HEAD_BAR]));
        // Manajer & Head Bar: menu Laporan
        Gate::define('access-laporan', fn (User $user): bool => $user->hasRole([User::ROLE_MANAJER, User::ROLE_HEAD_BAR]));

        // Ekspor PDF/CSV hanya tersedia untuk Manajer Operasional
        Gate::define('export-laporan', fn (User $user): bool => $user->isManajer());

        // Head Bar dan Manajer Operasional dapat melakukan pemeriksaan stok fisik
        Gate::define('update-stok-fisik', fn (User $user): bool => $user->hasRole([User::ROLE_HEAD_BAR, User::ROLE_MANAJER]));

        // Akses per jenis laporan (Head Bar hanya laporan tertentu)
        Gate::define('view-laporan', function (User $user, string $type): bool {
            $roles = LaporanBuilder::TYPES[$type]['roles'] ?? [];

            return $user->hasRole($roles);
        });

        Gate::policy(Barang::class, BarangPolicy::class);
    }
}
