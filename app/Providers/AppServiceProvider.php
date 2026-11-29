<?php

namespace App\Providers;

use App\Models\Barang;
use App\Models\Recipe;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WarehouseSetting;
use App\Policies\BarangPolicy;
use App\Policies\RecipePolicy;
use App\Policies\SupplierPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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
        // Admin: akses penuh ke manajemen user
        Gate::define('manage-users', fn (User $user): bool => $user->isAdmin());

        // Semua role: ubah pengaturan umum gudang
        Gate::define('manage-settings', fn (User $user): bool => $user->hasRole([User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_STAFF]));

        // Admin & Manager: hapus master data
        Gate::define('delete-master', fn (User $user): bool => $user->hasRole([User::ROLE_ADMIN, User::ROLE_MANAGER]));

        // Admin & Manager: kelola data master
        Gate::define('manage-master-data', fn (User $user): bool => $user->hasRole([User::ROLE_ADMIN, User::ROLE_MANAGER]));

        // Admin & Manager: approve atau terima purchase order
        Gate::define('approve-po', fn (User $user): bool => $user->hasRole([User::ROLE_ADMIN, User::ROLE_MANAGER]));

        // Admin & Manager: kelola aturan konversi poin
        Gate::define('manage-point-rules', fn (User $user): bool => $user->hasRole([User::ROLE_ADMIN, User::ROLE_MANAGER]));

        // Semua role: operasi transaksi
        Gate::define('manage-operations', fn (User $user): bool => $user->hasRole([User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_STAFF]));

        Gate::policy(Barang::class, BarangPolicy::class);
        Gate::policy(Supplier::class, SupplierPolicy::class);
        Gate::policy(Recipe::class, RecipePolicy::class);

        View::composer('layouts.sidebar', function ($view): void {
            $view->with('warehouseSettings', WarehouseSetting::current());
        });
    }
}
