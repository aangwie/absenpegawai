<?php

namespace App\Console\Commands;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Tampilkan perangkat (token FCM) yang terdaftar.
 *
 * Contoh: php artisan fcm:devices
 *         php artisan fcm:devices budi@absen.test
 */
class ListFcmDevicesCommand extends Command
{
    protected $signature = 'fcm:devices {email? : Batasi ke satu pegawai}';

    protected $description = 'Daftar token FCM perangkat yang terdaftar pada server';

    public function handle(): int
    {
        if (! Schema::hasTable('device_tokens')) {
            $this->error('Tabel device_tokens belum ada. Jalankan: php artisan migrate --force');

            return self::FAILURE;
        }

        $email = $this->argument('email');

        $query = DeviceToken::query()->with('user')->orderByDesc('last_used_at');

        if (is_string($email) && $email !== '') {
            $user = User::query()->where('email', $email)->first();

            if ($user === null) {
                $this->error('Pegawai dengan email '.$email.' tidak ditemukan.');

                return self::FAILURE;
            }

            $query->where('user_id', $user->id);
        }

        $tokens = $query->get();

        if ($tokens->isEmpty()) {
            $this->warn('Belum ada perangkat terdaftar.');
            $this->line('Penyebab umum:');
            $this->line('  1. APK yang dipasang masih versi lama (belum ada FCM) — install ulang APK terbaru.');
            $this->line('  2. Pegawai belum login ulang setelah install APK baru.');
            $this->line('  3. Google Play Services tidak aktif / tanpa internet di HP.');
            $this->line('  4. Buka aplikasi → tab Profil → bagian "Notifikasi Push", cek statusnya.');

            return self::FAILURE;
        }

        $this->table(
            ['ID', 'Pegawai', 'Email', 'Token (awal)', 'Platform', 'Terakhir dipakai'],
            $tokens->map(fn (DeviceToken $token) => [
                $token->id,
                $token->user?->name ?? '-',
                $token->user?->email ?? '-',
                substr($token->token, 0, 24).'…',
                $token->platform,
                $token->last_used_at?->translatedFormat('d F Y H:i') ?? 'belum pernah',
            ])->all(),
        );

        $this->info(sprintf('%d perangkat terdaftar.', $tokens->count()));

        return self::SUCCESS;
    }
}
