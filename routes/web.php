<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\OvertimeRequestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->homeRouteName());
    }

    return redirect()->route('login');
})->name('home');

// Token CSRF segar untuk halaman yang dipulihkan dari bfcache / PWA.
Route::get('/csrf-token', function () {
    return response()
        ->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
})->name('csrf.token');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');

    // Lupa password: tautan pembuatan password baru dikirim ke WhatsApp pengguna.
    Route::get('/lupa-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:pegawai'])
    ->prefix('pegawai')
    ->name('pegawai.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/absensi', [AttendanceController::class, 'index'])->name('absensi');
        Route::post('/absensi/masuk', [AttendanceController::class, 'checkIn'])->name('absensi.masuk');
        Route::post('/absensi/pulang', [AttendanceController::class, 'checkOut'])->name('absensi.pulang');
        Route::get('/lembur', [OvertimeRequestController::class, 'index'])->name('lembur');
        Route::post('/lembur', [OvertimeRequestController::class, 'store'])->name('lembur.store');
        Route::post('/lembur/{overtimeRequest}/selesai', [OvertimeRequestController::class, 'finish'])->name('lembur.selesai');
        Route::post('/lembur/{overtimeRequest}/bukti', [OvertimeRequestController::class, 'storeProgressPhoto'])->name('lembur.bukti');
        Route::delete('/lembur/{overtimeRequest}', [OvertimeRequestController::class, 'destroy'])->name('lembur.destroy');

        Route::get('/izin', [LeaveRequestController::class, 'index'])->name('izin');
        Route::post('/izin', [LeaveRequestController::class, 'store'])->name('izin.store');
        Route::delete('/izin/{leaveRequest}', [LeaveRequestController::class, 'destroy'])->name('izin.destroy');
    });

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('/pegawai', [Admin\EmployeeController::class, 'index'])->name('pegawai.index');
        Route::get('/pegawai/create', [Admin\EmployeeController::class, 'create'])->name('pegawai.create');
        Route::post('/pegawai', [Admin\EmployeeController::class, 'store'])->name('pegawai.store');
        Route::get('/pegawai/{employee}/edit', [Admin\EmployeeController::class, 'edit'])->name('pegawai.edit');
        Route::put('/pegawai/{employee}', [Admin\EmployeeController::class, 'update'])->name('pegawai.update');
        Route::delete('/pegawai/{employee}', [Admin\EmployeeController::class, 'destroy'])->name('pegawai.destroy');
        Route::post('/pegawai/{employee}/reset-link', [Admin\EmployeeController::class, 'sendPasswordResetLink'])->name('pegawai.reset-link');

        Route::get('/gaji', [Admin\SalarySettingController::class, 'index'])->name('gaji.index');
        Route::get('/pegawai/{employee}/gaji', [Admin\SalarySettingController::class, 'edit'])->name('pegawai.gaji.edit');
        Route::put('/pegawai/{employee}/gaji', [Admin\SalarySettingController::class, 'update'])->name('pegawai.gaji.update');

        Route::get('/absensi', [Admin\AttendanceController::class, 'index'])->name('absensi.index');
        Route::delete('/absensi/bulk', [Admin\AttendanceController::class, 'destroyMany'])->name('absensi.destroy-many');
        Route::get('/lembur', [Admin\OvertimeRequestController::class, 'index'])->name('lembur.index');
        Route::post('/lembur/{overtimeRequest}/approve', [Admin\OvertimeRequestController::class, 'approve'])->name('lembur.approve');
        Route::post('/lembur/{overtimeRequest}/reject', [Admin\OvertimeRequestController::class, 'reject'])->name('lembur.reject');
        Route::put('/lembur/{overtimeRequest}', [Admin\OvertimeRequestController::class, 'update'])->name('lembur.update');
        Route::delete('/lembur/{overtimeRequest}', [Admin\OvertimeRequestController::class, 'destroy'])->name('lembur.destroy');

        Route::get('/izin', [Admin\LeaveRequestController::class, 'index'])->name('izin.index');
        Route::post('/izin/{leaveRequest}/approve', [Admin\LeaveRequestController::class, 'approve'])->name('izin.approve');
        Route::post('/izin/{leaveRequest}/reject', [Admin\LeaveRequestController::class, 'reject'])->name('izin.reject');
        Route::delete('/izin/{leaveRequest}', [Admin\LeaveRequestController::class, 'destroy'])->name('izin.destroy');

        Route::get('/rekap-gaji', [Admin\PayrollController::class, 'index'])->name('payroll.index');
        Route::get('/rekap-gaji/export', [Admin\PayrollController::class, 'export'])->name('payroll.export');
        Route::get('/rekap-gaji/export-excel', [Admin\PayrollController::class, 'exportExcel'])->name('payroll.export-excel');
        Route::get('/rekap-gaji/{employee}', [Admin\PayrollController::class, 'show'])->name('payroll.show');

        Route::get('/pengaturan', [Admin\SettingController::class, 'index'])->name('pengaturan.index');
        Route::put('/pengaturan', [Admin\SettingController::class, 'update'])->name('pengaturan.update');
        Route::put('/pengaturan/absensi', [Admin\SettingController::class, 'updateAttendance'])->name('pengaturan.absensi');
        Route::put('/pengaturan/geofence', [Admin\SettingController::class, 'updateGeofence'])->name('pengaturan.geofence');
        Route::post('/pengaturan/github/test', [Admin\SettingController::class, 'testGithub'])->name('pengaturan.github.test');
        Route::post('/pengaturan/github/update', [Admin\SettingController::class, 'updateGithub'])->name('pengaturan.github.update');
        Route::get('/pengaturan/log', [Admin\SettingController::class, 'log'])->name('pengaturan.log');
        Route::post('/pengaturan/log/clear', [Admin\SettingController::class, 'clearLog'])->name('pengaturan.log.clear');
        Route::post('/pengaturan/migrate', [Admin\SettingController::class, 'migrate'])->name('pengaturan.migrate');
        Route::post('/pengaturan/cache', [Admin\SettingController::class, 'clearCache'])->name('pengaturan.cache');
        Route::post('/pengaturan/symlink', [Admin\SettingController::class, 'storageLink'])->name('pengaturan.symlink');

        // Menu WhatsApp: status gateway, QR pairing, dan uji kirim pesan.
        Route::get('/whatsapp', [Admin\WhatsAppController::class, 'index'])->name('whatsapp.index');
        Route::get('/whatsapp/status', [Admin\WhatsAppController::class, 'status'])->name('whatsapp.status');
        Route::get('/whatsapp/qr', [Admin\WhatsAppController::class, 'qr'])->name('whatsapp.qr');
        Route::post('/whatsapp/qr/reset', [Admin\WhatsAppController::class, 'resetQr'])->name('whatsapp.qr.reset');
        Route::post('/whatsapp/test', [Admin\WhatsAppController::class, 'test'])->name('whatsapp.test');
        Route::post('/whatsapp/logs/{log}/resend', [Admin\WhatsAppController::class, 'resend'])->name('whatsapp.logs.resend');
        Route::delete('/whatsapp/logs', [Admin\WhatsAppController::class, 'clearLogs'])->name('whatsapp.logs.clear');
        Route::post('/whatsapp/disconnect', [Admin\WhatsAppController::class, 'disconnect'])->name('whatsapp.disconnect');
        Route::put('/whatsapp', [Admin\WhatsAppController::class, 'update'])->name('whatsapp.update');
        Route::put('/whatsapp/connection', [Admin\WhatsAppController::class, 'updateConnection'])->name('whatsapp.connection');

        // Menu User: ganti username (nama & email login) dan password admin yang sedang aktif.
        Route::get('/user', [Admin\UserController::class, 'edit'])->name('user.index');
        Route::put('/user', [Admin\UserController::class, 'update'])->name('user.update');
        Route::put('/user/password', [Admin\UserController::class, 'updatePassword'])->name('user.password');
        Route::put('/user/whatsapp', [Admin\UserController::class, 'updateWhatsApp'])->name('user.whatsapp');

        // Menu Dokumentasi: manual book tiap menu beserta korelasinya (hanya admin).
        Route::get('/dokumentasi', [Admin\DocumentationController::class, 'index'])->name('dokumentasi.index');

        // Manajemen admin: tambah, ubah, dan hapus akun administrator lain.
        Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/users/create', [Admin\UserController::class, 'create'])->name('users.create');
        Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [Admin\UserController::class, 'editAdmin'])->name('users.edit');
        Route::put('/users/{user}', [Admin\UserController::class, 'updateAdmin'])->name('users.update');
        Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
    });
