<?php

namespace App\Providers;

use App\Filesystem\FilesystemManager;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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

        // Bila APP_URL memakai https, paksa seluruh URL yang dihasilkan
        // (termasuk foto absensi pada API) memakai skema https. Ini membuat
        // aplikasi Android tetap bisa memuat foto meski proxy hosting tidak
        // mengirim header X-Forwarded-Proto.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Jumlah pengajuan menunggu untuk balon notifikasi pada menu admin.
        View::composer('layouts.partials.sidebar', function ($view) {
            $user = auth()->user();

            if (! $user || ! $user->isAdmin()) {
                $view->with([
                    'sidebarPendingOvertime' => 0,
                    'sidebarPendingLeave' => 0,
                ]);

                return;
            }

            $view->with([
                'sidebarPendingOvertime' => OvertimeRequest::pending()->count(),
                'sidebarPendingLeave' => LeaveRequest::pending()->count(),
            ]);
        });
    }
}
