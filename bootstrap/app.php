<?php

use App\Http\Middleware\EnsureAndroidAppVersion;
use App\Http\Middleware\EnsureApiRole;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'api.role' => EnsureApiRole::class,
            'api.version' => EnsureAndroidAppVersion::class,
        ]);

        // Cek versi aplikasi harus berjalan sebelum autentikasi agar aplikasi
        // versi lama selalu mendapat HTTP 426 beserta tautan pembaruan.
        $middleware->prependToPriorityList(
            \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            EnsureAndroidAppVersion::class,
        );

        // Aplikasi produksi berjalan di belakang reverse proxy (nginx/cPanel/
        // Cloudflare). Tanpa ini Laravel membaca skema sebagai http, sehingga
        // URL foto absensi pada API Android menjadi http:// dan diblokir oleh
        // kebijakan HTTPS perangkat. Atur TRUSTED_PROXIES bila ingin dibatasi.
        $proxies = env('TRUSTED_PROXIES', '*');
        $middleware->trustProxies(at: $proxies === '' ? null : $proxies);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Tangani "419 Page Expired" dengan ramah: pengguna dikembalikan ke
        // halaman sebelumnya bersama token baru, bukan halaman error mentah.
        // Laravel mengubah TokenMismatchException menjadi HttpException(419)
        // sebelum render callback dipanggil, sehingga status 419 yang dicek.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi Anda telah berakhir. Muat ulang halaman lalu coba lagi.',
                    'code' => 'csrf_token_mismatch',
                ], 419);
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            $target = $request->headers->get('referer') ?: url()->previous();

            return redirect()
                ->to($target)
                ->withInput($request->except(['_token', 'password', 'password_confirmation']))
                ->with('error', 'Sesi atau token keamanan Anda telah berakhir (419). Silakan coba lagi.');
        });
    })->create();
