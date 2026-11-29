<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pengirim notifikasi **Firebase Cloud Messaging HTTP v1**.
 *
 * Implementasi langsung memakai `openssl` + `curl` (tanpa paket tambahan)
 * sehingga tetap berjalan pada hosting tanpa ekstensi `sodium`.
 *
 * Kredensial dibaca dari service account Firebase:
 * - `FIREBASE_CREDENTIALS` pada `.env` (path absolut), atau
 * - `storage/app/firebase/service-account.json` (bawaan).
 *
 * Bila kredensial belum tersedia, seluruh metode menjadi **no-op** sehingga
 * aplikasi tetap berjalan normal tanpa notifikasi push.
 */
class FcmService
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /** Cache access token OAuth2 (detik). */
    private const TOKEN_TTL = 3300;

    private ?array $credentials = null;

    private bool $credentialsLoaded = false;

    /**
     * Path file service account yang dipakai.
     *
     * Urutan: `FIREBASE_CREDENTIALS` → `service-account.json` → berkas JSON
     * pertama pada folder firebase (agar berkas hasil unduhan dengan nama
     * asli, mis. `<project>-firebase-adminsdk-xxxx.json`, tetap terpakai).
     */
    public function credentialsPath(): string
    {
        $configured = trim((string) config('services.fcm.credentials', ''));

        // Path eksplisit dari .env selalu menang (termasuk bila berkasnya tidak
        // ada) agar kesalahan konfigurasi tidak tertutup oleh fallback.
        if ($configured !== '') {
            return $configured;
        }

        $default = storage_path('app/firebase/service-account.json');

        if (is_file($default)) {
            return $default;
        }

        $candidates = glob(storage_path('app/firebase/*.json')) ?: [];

        sort($candidates);

        return $candidates[0] ?? $default;
    }

    /**
     * Apakah FCM siap dipakai (kredensial lengkap & terbaca).
     */
    public function isConfigured(): bool
    {
        $credentials = $this->credentials();

        return $credentials !== null
            && filled($credentials['project_id'] ?? null)
            && filled($credentials['client_email'] ?? null)
            && filled($credentials['private_key'] ?? null);
    }

    public function projectId(): ?string
    {
        return $this->credentials()['project_id'] ?? null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function credentials(): ?array
    {
        if ($this->credentialsLoaded) {
            return $this->credentials;
        }

        $this->credentialsLoaded = true;

        $path = $this->credentialsPath();

        if (! is_file($path)) {
            return $this->credentials = null;
        }

        try {
            $decoded = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

            return $this->credentials = is_array($decoded) ? $decoded : null;
        } catch (Throwable $error) {
            Log::warning('Kredensial Firebase tidak dapat dibaca: '.$error->getMessage());

            return $this->credentials = null;
        }
    }

    /**
     * Kirim notifikasi ke seluruh perangkat milik pengguna.
     *
     * @param  array<string, string>  $data  data tambahan (mis. jenis & id pengajuan)
     * @return int jumlah perangkat yang berhasil dikirimi
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): int
    {
        $tokens = $user->deviceTokens()->pluck('token')->all();

        return $this->sendToTokens($tokens, $title, $body, $data);
    }

    /**
     * Kirim notifikasi ke daftar token FCM.
     *
     * @param  list<string>  $tokens
     * @param  array<string, string>  $data
     * @return int jumlah perangkat yang berhasil dikirimi
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): int
    {
        $tokens = array_values(array_unique(array_filter($tokens)));

        if ($tokens === [] || ! $this->isConfigured()) {
            return 0;
        }

        $accessToken = $this->accessToken();

        if ($accessToken === null) {
            return 0;
        }

        $endpoint = sprintf(
            'https://fcm.googleapis.com/v1/projects/%s/messages:send',
            $this->projectId()
        );

        $sent = 0;

        foreach ($tokens as $token) {
            try {
                $response = Http::withToken($accessToken)
                    ->acceptJson()
                    ->timeout(15)
                    ->post($endpoint, $this->payload($token, $title, $body, $data));
            } catch (Throwable $error) {
                Log::warning('Gagal mengirim FCM: '.$error->getMessage());

                continue;
            }

            if ($response->successful()) {
                $sent++;

                DeviceToken::query()
                    ->where('token', $token)
                    ->update(['last_used_at' => now()]);

                continue;
            }

            $this->handleFailure($token, $response->status(), $response->json());
        }

        return $sent;
    }

    /**
     * @param  array<string, string>  $data
     * @return array<string, mixed>
     */
    private function payload(string $token, string $title, string $body, array $data): array
    {
        return [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => array_map('strval', $data),
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'channel_id' => $data['channel'] ?? 'approval_status',
                        'sound' => 'default',
                    ],
                ],
            ],
        ];
    }

    /**
     * Hapus token yang sudah tidak valid (aplikasi dicopot / token kedaluwarsa).
     */
    private function handleFailure(string $token, int $status, mixed $payload): void
    {
        $errorStatus = data_get($payload, 'error.details.0.errorCode')
            ?? data_get($payload, 'error.status');

        if (in_array($errorStatus, ['UNREGISTERED', 'NOT_FOUND', 'INVALID_ARGUMENT'], true)) {
            DeviceToken::query()->where('token', $token)->delete();
        }

        Log::warning('FCM menolak token (HTTP '.$status.'): '.json_encode($payload));
    }

    /**
     * Ambil access token OAuth2 (di-cache ±55 menit).
     */
    private function accessToken(): ?string
    {
        $cacheKey = 'fcm.access_token.'.md5($this->credentialsPath());

        $cached = Cache::get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $assertion = $this->signedAssertion();

        if ($assertion === null) {
            return null;
        }

        try {
            $response = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ]);
        } catch (Throwable $error) {
            Log::warning('Gagal mengambil access token FCM: '.$error->getMessage());

            return null;
        }

        if (! $response->successful()) {
            Log::warning('FCM token endpoint menolak: '.$response->body());

            return null;
        }

        $token = $response->json('access_token');

        if (! is_string($token) || $token === '') {
            return null;
        }

        Cache::put($cacheKey, $token, self::TOKEN_TTL);

        return $token;
    }

    /**
     * Buat JWT yang ditandatangani private key service account (RS256).
     */
    private function signedAssertion(): ?string
    {
        $credentials = $this->credentials();

        if ($credentials === null) {
            return null;
        }

        $now = time();

        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $claims = [
            'iss' => $credentials['client_email'] ?? '',
            'scope' => self::SCOPE,
            'aud' => self::TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ];

        $segments = [
            $this->base64Url(json_encode($header, JSON_THROW_ON_ERROR)),
            $this->base64Url(json_encode($claims, JSON_THROW_ON_ERROR)),
        ];

        $signature = '';

        $signed = openssl_sign(
            implode('.', $segments),
            $signature,
            (string) ($credentials['private_key'] ?? ''),
            OPENSSL_ALGO_SHA256
        );

        if (! $signed) {
            Log::warning('Gagal menandatangani JWT Firebase.');

            return null;
        }

        $segments[] = $this->base64Url($signature);

        return implode('.', $segments);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
