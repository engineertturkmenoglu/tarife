<?php

namespace App\Providers;

use App\Models\Operator;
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
        // Admin kenar menüsü için operatör listesi
        View::composer('admin.layouts.app', function ($view) {
            $view->with('sidebarOperators', Operator::orderBy('name')->get(['id', 'name']));
        });
    }
}
