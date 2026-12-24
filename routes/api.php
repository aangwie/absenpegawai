<?php

use App\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Absen Pegawai (aplikasi Android)
|--------------------------------------------------------------------------
|
| Seluruh endpoint dilindungi token Sanctum (Bearer token). Hanya akun
| dengan peran `pegawai` yang boleh mengakses layanan ini.
|
*/

Route::get('/app-version', Api\AppVersionController::class)
    ->name('api.app-version');

Route::post('/login', [Api\AuthController::class, 'login'])
    ->middleware(['api.version', 'throttle:10,1'])
    ->name('api.login');

Route::middleware(['api.version', 'auth:sanctum', 'api.role:pegawai'])->group(function () {
    Route::get('/me', [Api\AuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [Api\AuthController::class, 'logout'])->name('api.logout');

    Route::get('/dashboard', Api\DashboardController::class)->name('api.dashboard');

    Route::prefix('attendance')->name('api.attendance.')->group(function () {
        Route::get('/', [Api\AttendanceController::class, 'index'])->name('index');
        Route::get('/today', [Api\AttendanceController::class, 'today'])->name('today');
        Route::post('/check-in', [Api\AttendanceController::class, 'checkIn'])->name('check-in');
        Route::post('/check-out', [Api\AttendanceController::class, 'checkOut'])->name('check-out');
    });

    Route::get('/recap', Api\RecapController::class)->name('api.recap');

    Route::prefix('overtime')->name('api.overtime.')->group(function () {
        Route::get('/', [Api\OvertimeRequestController::class, 'index'])->name('index');
        Route::post('/', [Api\OvertimeRequestController::class, 'store'])->name('store');
        Route::delete('/{overtimeRequest}', [Api\OvertimeRequestController::class, 'destroy'])->name('destroy');
        Route::post('/{overtimeRequest}/finish', [Api\OvertimeRequestController::class, 'finish'])->name('finish');
        Route::post('/{overtimeRequest}/progress-photo', [Api\OvertimeRequestController::class, 'storeProgressPhoto'])->name('progress-photo');
    });

    Route::prefix('leaves')->name('api.leaves.')->group(function () {
        Route::get('/', [Api\LeaveRequestController::class, 'index'])->name('index');
        Route::post('/', [Api\LeaveRequestController::class, 'store'])->name('store');
        Route::delete('/{leaveRequest}', [Api\LeaveRequestController::class, 'destroy'])->name('destroy');
    });

    Route::post('/device-token', [Api\DeviceTokenController::class, 'store'])->name('api.device-token.store');
    Route::delete('/device-token', [Api\DeviceTokenController::class, 'destroy'])->name('api.device-token.destroy');
});
