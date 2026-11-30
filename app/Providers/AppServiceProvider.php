<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class) && ! class_exists('SimpleSoftwareIO\Facades\QrCode')) {
            class_alias(\SimpleSoftwareIO\QrCode\Facades\QrCode::class, 'SimpleSoftwareIO\Facades\QrCode');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
