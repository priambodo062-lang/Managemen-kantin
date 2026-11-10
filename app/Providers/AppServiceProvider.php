<?php

namespace App\Providers;

use App\Models\RawMaterial;
use Illuminate\Support\Carbon;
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
        app()->setLocale('id');
        Carbon::setLocale('id');

        View::composer('*', function ($view) {
            $view->with('lowStockCount', RawMaterial::active()->where('minimum_stock', '>', 0)
                ->whereColumn('stock', '<=', 'minimum_stock')->count());
        });
    }
}
