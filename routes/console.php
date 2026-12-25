<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat absen pulang (30 menit sebelum & saat jam kerja selesai) dikirim
// lewat WhatsApp dan push Android. Jalankan cron `php artisan schedule:run`
// setiap menit di server agar pengingat tepat waktu.
Schedule::command('attendance:checkout-reminders')
    ->everyMinute()
    ->withoutOverlapping();
