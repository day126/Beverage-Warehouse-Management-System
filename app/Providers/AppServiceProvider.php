<?php

namespace App\Providers;

use App\Models\User;
use App\Models\WarehouseSetting;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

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
        Gate::define('manage-users', fn (User $user): bool => $user->email === 'admin@warehouse.com');

        View::composer('layouts.sidebar', function ($view): void {
            $view->with('warehouseSettings', WarehouseSetting::current());
        });
    }
}
