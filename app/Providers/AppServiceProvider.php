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
        Gate::define('manage-users', fn (User $user): bool => $user->isAdmin());

        Gate::define('manage-settings', fn (User $user): bool => $user->hasRole([User::ROLE_ADMIN]));

        Gate::define('delete-master', fn (User $user): bool => $user->hasRole([User::ROLE_ADMIN, User::ROLE_MANAGER]));

        Gate::define('manage-operations', fn (User $user): bool => $user->hasRole([User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_STAFF]));

        Gate::policy(Barang::class, BarangPolicy::class);
        Gate::policy(Supplier::class, SupplierPolicy::class);
        Gate::policy(Recipe::class, RecipePolicy::class);

        View::composer('layouts.sidebar', function ($view): void {
            $view->with('warehouseSettings', WarehouseSetting::current());
        });
    }
}
