<?php

namespace App\Providers;

use App\Filesystem\FilesystemManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Disk lokal memakai detektor MIME tanpa ekstensi fileinfo, sehingga
        // aplikasi tetap berjalan pada hosting tanpa class "finfo".
        $this->app->singleton('filesystem', function ($app) {
            return new FilesystemManager($app);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('id');
    }
}
