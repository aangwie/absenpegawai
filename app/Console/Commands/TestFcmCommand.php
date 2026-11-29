<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\FcmService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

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

        if (! Schema::hasTable('device_tokens')) {
            $this->error('Tabel device_tokens belum ada. Jalankan: php artisan migrate --force');

            return self::FAILURE;
        }

        $email = (string) $this->argument('email');
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error('Pegawai dengan email '.$email.' tidak ditemukan.');

            return self::FAILURE;
        }

        $tokens = $user->deviceTokens()->count();

        if ($tokens === 0) {
            $this->newLine();
            $this->warn('Pegawai belum memiliki token perangkat.');
            $this->newLine();
            $this->line('Token didaftarkan oleh APLIKASI Android, bukan oleh server. Periksa:');
            $this->line('  1. APK di HP sudah versi TERBARU (yang ada notifikasi push)?');
            $this->line('     APK lama tidak mengirim token. Uninstall lalu install APK terbaru.');
            $this->line('  2. Sudah LOGIN ULANG di aplikasi setelah install APK baru?');
            $this->line('  3. Buka aplikasi → tab Profil → "Notifikasi Push":');
            $this->line('     - "Aktif"                → token terkirim, coba perintah ini lagi.');
            $this->line('     - "Gagal terdaftar"      → cek pesan error di bawahnya (jaringan/server).');
            $this->line('     - "Tidak tersedia"       → Google Play Services nonaktif / tanpa internet.');
            $this->line('  4. Pastikan HP punya koneksi internet & Google Play Services aktif.');
            $this->newLine();
            $this->line('Cek perangkat yang sudah terdaftar: php artisan fcm:devices');

            return self::FAILURE;
        }

        $sent = $fcm->sendToUser(
            $user,
            (string) $this->option('title'),
            (string) $this->option('body'),
            ['type' => 'test', 'channel' => 'approval_status'],
        );

        $this->info(sprintf('Terkirim ke %d dari %d perangkat.', $sent, $tokens));

        if ($sent === 0) {
            $this->warn('FCM menolak semua token. Lihat storage/logs/laravel.log untuk detail.');
            $this->line('Token tidak valid akan otomatis dihapus; minta pegawai membuka aplikasi lagi.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
