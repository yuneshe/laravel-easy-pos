<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Assets\Css;
use Filament\Support\Assets\Js;
use App\Models\Order;
use App\Models\Product;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Observers\AuditObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Schema::defaultStringLength(191);

        FilamentAsset::register([
            Css::make('filament-print', asset('css/print.min.css')),
            Js::make('filament-print-js', asset('js/print.min.js'))
        ]);

        config()->set('excel.exports.csv.delimiter', ';');

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register audit observers for tracked models
        Order::observe(AuditObserver::class);
        Product::observe(AuditObserver::class);
        Customer::observe(AuditObserver::class);
        InventoryMovement::observe(AuditObserver::class);
    }
}
