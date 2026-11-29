<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\FcmService;
use Illuminate\Console\Command;

/**
 * Uji pengiriman notifikasi Firebase Cloud Messaging.
 *
 * Contoh: php artisan fcm:test budi@absen.test
 */
class TestFcmCommand extends Command
{
    protected $signature = 'fcm:test {email : Email pegawai penerima} {--title=Uji Notifikasi} {--body=Notifikasi uji dari server absensi.}';

    protected $description = 'Kirim notifikasi uji FCM ke perangkat milik pegawai';

    public function handle(FcmService $fcm): int
    {
        $this->line('Kredensial: '.$fcm->credentialsPath());

        if (! $fcm->isConfigured()) {
            $this->error('FCM belum dikonfigurasi. Letakkan service-account.json pada path di atas.');

            return self::FAILURE;
        }

        $this->info('Project ID: '.$fcm->projectId());

        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error('Pegawai dengan email '.$email.' tidak ditemukan.');

            return self::FAILURE;
        }

        $tokens = $user->deviceTokens()->count();

        if ($tokens === 0) {
            $this->warn('Pegawai belum memiliki token perangkat. Buka aplikasi Android lalu login.');

            return self::FAILURE;
        }

        $sent = $fcm->sendToUser(
            $user,
            (string) $this->option('title'),
            (string) $this->option('body'),
            ['type' => 'test', 'channel' => 'approval_status'],
        );

        $this->info(sprintf('Terkirim ke %d dari %d perangkat.', $sent, $tokens));

        return $sent > 0 ? self::SUCCESS : self::FAILURE;
    }
}
