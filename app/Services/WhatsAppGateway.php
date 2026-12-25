<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsAppMessageLog;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Klien gateway WhatsApp (Baileys) mandiri.
 *
 * Gateway dijalankan dari `server.js` di root proyek (lihat `npm run whatsapp`).
 * Endpoint gateway yang dipakai:
 * - GET  /health                 → status server
 * - GET  /status/{deviceId}      → connected | pending | connecting | disconnected
 * - GET  /qr/{deviceId}          → QR berupa data URL (siap untuk atribut src <img>)
 * - POST /send                   → { device_id, nomor_penerima, pesan }
 * - POST /disconnect/{deviceId}  → putuskan sesi perangkat
 *
 * Base URL bawaan adalah gateway lokal (`http://127.0.0.1:3000`). Bila gateway
 * dijalankan di server/hosting lain, ubah lewat menu WhatsApp admin atau `.env`
 * (`WHATSAPP_GATEWAY_URL`). Bila admin mengisi URL skrip (mis.
 * `http://127.0.0.1:3000/server.js`), base URL dinormalisasi menjadi root host
 * agar permintaan tidak berakhir 404.
 *
 * Seluruh metode mengembalikan array hasil (tidak melempar exception) supaya
 * halaman admin tetap dapat menampilkan pesan kesalahan koneksi.
 */
class WhatsAppGateway
{
    public const DEFAULT_BASE_URL = 'http://127.0.0.1:3000';

    public const DEFAULT_DEVICE_ID = 'absenpegawai';

    public const KEY_BASE_URL = 'whatsapp_base_url';

    public const KEY_DEVICE_ID = 'whatsapp_device_id';

    /** Form status koneksi yang diisi manual oleh admin. */
    public const KEY_SERVER_NAME = 'whatsapp_server_name';

    public const KEY_MANUAL_STATUS = 'whatsapp_connection_status';

    public const KEY_MANUAL_NOTE = 'whatsapp_connection_note';

    public const KEY_STATUS_CHECKED_AT = 'whatsapp_status_checked_at';

    public const STATUS_CONNECTED = 'connected';

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONNECTING = 'connecting';

    public const STATUS_INITIALIZING = 'initializing';

    public const STATUS_DISCONNECTED = 'disconnected';

    public const STATUS_ERROR = 'error';

    /**
     * Base URL gateway tanpa nama berkas & tanpa garis miring di akhir.
     */
    public function baseUrl(): string
    {
        return self::normalizeBaseUrl((string) Setting::get(
            self::KEY_BASE_URL,
            config('services.whatsapp.base_url', self::DEFAULT_BASE_URL)
        ));
    }

    /**
     * Ubah input admin menjadi root URL gateway yang valid.
     *
     * Contoh: `http://127.0.0.1:3000/server.js/` → `http://127.0.0.1:3000`.
     */
    public static function normalizeBaseUrl(?string $url): string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return self::DEFAULT_BASE_URL;
        }

        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.ltrim($url, '/');
        }

        $url = rtrim($url, '/');

        // Buang nama berkas skrip gateway (server.js, index.mjs, dsb.).
        if (preg_match('#^(.*?)/[^/]+\.(js|mjs|cjs)$#i', $url, $matches)) {
            $url = $matches[1];
        }

        return rtrim($url, '/');
    }

    public function deviceId(): string
    {
        $device = trim((string) Setting::get(
            self::KEY_DEVICE_ID,
            config('services.whatsapp.device_id', self::DEFAULT_DEVICE_ID)
        ));

        return $device !== '' ? $device : self::DEFAULT_DEVICE_ID;
    }

    /**
     * Status koneksi perangkat pada gateway.
     *
     * @return array{success: bool, status: string, phone_number: ?string, qr: ?string, message: string}
     */
    public function status(): array
    {
        try {
            $response = $this->client()->get($this->endpoint('/status/'.rawurlencode($this->deviceId())));
        } catch (Throwable $error) {
            return $this->connectionError($error);
        }

        if (! $response->successful()) {
            return $this->result(false, self::STATUS_ERROR, $this->describeFailure($response));
        }

        $status = (string) $response->json('status', self::STATUS_DISCONNECTED);

        return $this->result(
            true,
            $status,
            $this->statusLabel($status),
            $this->stringOrNull($response->json('phone_number'))
        );
    }

    /**
     * Ambil QR pairing (data URL) dari gateway.
     *
     * @return array{success: bool, status: string, phone_number: ?string, qr: ?string, message: string}
     */
    public function qr(bool $force = false): array
    {
        $url = $this->endpoint('/qr/'.rawurlencode($this->deviceId()).($force ? '?force=true' : ''));

        try {
            $response = $this->client()->get($url);
        } catch (Throwable $error) {
            return $this->connectionError($error);
        }

        if (! $response->successful()) {
            return $this->result(false, self::STATUS_ERROR, $this->describeFailure($response));
        }

        $status = (string) $response->json('status', self::STATUS_DISCONNECTED);
        $qr = $this->stringOrNull($response->json('qr'));
        $phoneNumber = $this->stringOrNull($response->json('phone_number'));

        $message = $qr !== null
            ? 'Pindai QR dari WhatsApp di HP: Perangkat tertaut → Tautkan perangkat.'
            : ($this->stringOrNull($response->json('message')) ?? $this->statusLabel($status));

        return $this->result(true, $status, $message, $phoneNumber, $qr);
    }

    /**
     * Kirim pesan teks ke satu nomor WhatsApp.
     *
     * `$sender` adalah nomor pengirim (akun WhatsApp admin yang ditautkan).
     * Gateway memakai `device_id` untuk memilih sesi, dan `nomor_pengirim`
     * untuk mencocokkan nomor pengirim pada sesi tersebut.
     *
     * @return array{success: bool, status: string, phone_number: ?string, qr: ?string, message: string}
     */
    public function send(?string $phone, string $message, ?string $sender = null, ?string $source = null): array
    {
        $number = $this->normalizePhone($phone);
        $senderNumber = $this->normalizePhone($sender);
        $log = $this->startLog(
            $number !== '' ? $number : $this->stringOrNull($phone),
            $message,
            $senderNumber !== '' ? $senderNumber : null,
            $source ?: 'manual'
        );

        if ($number === '') {
            $error = 'Nomor WhatsApp tidak valid atau belum diisi.';
            $this->finishLog($log, false, $error);

            return $this->result(false, self::STATUS_ERROR, $error);
        }

        if (trim($message) === '') {
            $error = 'Isi pesan tidak boleh kosong.';
            $this->finishLog($log, false, $error);

            return $this->result(false, self::STATUS_ERROR, $error, $number);
        }

        $payload = [
            'device_id' => $this->deviceId(),
            'nomor_penerima' => $number,
            'pesan' => $message,
        ];

        if ($senderNumber !== '') {
            $payload['nomor_pengirim'] = $senderNumber;
        }

        try {
            $response = $this->client()->post($this->endpoint('/send'), $payload);
        } catch (Throwable $error) {
            $result = $this->connectionError($error);
            $this->finishLog($log, false, $result['message']);

            return $result;
        }

        $payload = (array) $response->json();

        if ($response->successful() && ($payload['success'] ?? false) === true) {
            $messageId = $this->stringOrNull($payload['messageId'] ?? $payload['message_id'] ?? null);
            $this->finishLog($log, true, null, $messageId);

            return $this->result(true, self::STATUS_CONNECTED, 'Pesan terkirim ke '.$number.'.', $number);
        }

        $error = $this->stringOrNull($payload['error'] ?? null) ?? $this->describeFailure($response);
        $this->finishLog($log, false, $error);

        return $this->result(false, self::STATUS_ERROR, $error, $number);
    }

    /**
     * Putuskan sesi perangkat (perlu pindai QR ulang).
     *
     * @return array{success: bool, status: string, phone_number: ?string, qr: ?string, message: string}
     */
    public function disconnect(): array
    {
        try {
            $response = $this->client()->post($this->endpoint('/disconnect/'.rawurlencode($this->deviceId())));
        } catch (Throwable $error) {
            return $this->connectionError($error);
        }

        if (! $response->successful()) {
            return $this->result(false, self::STATUS_ERROR, $this->describeFailure($response));
        }

        return $this->result(true, self::STATUS_DISCONNECTED, 'Sesi WhatsApp diputus. Pindai QR kembali untuk menautkan perangkat.');
    }

    /**
     * Status server gateway (tanpa memeriksa sesi perangkat).
     *
     * @return array{success: bool, message: string, engine: ?string, dns: ?string, active_sessions: ?int}
     */
    public function health(): array
    {
        try {
            $response = $this->client()->get($this->endpoint('/health'));
        } catch (Throwable $error) {
            Log::warning('Gateway WhatsApp tidak dapat dihubungi: '.$error->getMessage());

            return [
                'success' => false,
                'message' => 'Gateway tidak dapat dihubungi: '.$error->getMessage(),
                'engine' => null,
                'dns' => null,
                'active_sessions' => null,
            ];
        }

        if (! $response->successful()) {
            return [
                'success' => false,
                'message' => $this->describeFailure($response),
                'engine' => null,
                'dns' => null,
                'active_sessions' => null,
            ];
        }

        return [
            'success' => true,
            'message' => 'Gateway aktif.',
            'engine' => $this->stringOrNull($response->json('engine')),
            'dns' => $this->stringOrNull($response->json('dns')),
            'active_sessions' => is_numeric($response->json('activeSessions')) ? (int) $response->json('activeSessions') : null,
        ];
    }

    /**
     * Kirim tautan pembuatan password baru ke WhatsApp pengguna.
     *
     * @return array{success: bool, status: string, phone_number: ?string, qr: ?string, message: string}
     */
    public function sendPasswordReset(User $user, string $url): array
    {
        return $this->send($user->phone, $this->passwordResetMessage($user, $url), null, 'reset_password');
    }

    /**
     * Kirim tautan reset password ke nomor tertentu (default: nomor pengguna).
     *
     * @return array{success: bool, status: string, phone_number: ?string, qr: ?string, message: string}
     */
    public function sendPasswordResetTo(User $user, string $url, ?string $recipient = null): array
    {
        return $this->send($recipient ?: $user->phone, $this->passwordResetMessage($user, $url), null, 'reset_password');
    }

    public function passwordResetMessage(User $user, string $url): string
    {
        $minutes = (int) config('auth.passwords.users.expire', 60);

        return implode("\n", [
            'Halo '.$user->name.',',
            '',
            'Kami menerima permintaan reset password akun *'.config('app.name').'*.',
            'Buka tautan berikut untuk membuat password baru:',
            $url,
            '',
            'Tautan berlaku '.$minutes.' menit dan hanya dapat dipakai satu kali.',
            'Abaikan pesan ini bila Anda tidak merasa meminta reset password.',
        ]);
    }

    /**
     * Nomor Indonesia: `0812...`, `+62 812...`, `812...` → `62812...`.
     */
    public static function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '620')) {
            $digits = '62'.substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    public function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_CONNECTED => 'Terhubung',
            self::STATUS_PENDING => 'Menunggu pindai QR',
            self::STATUS_CONNECTING, self::STATUS_INITIALIZING => 'Menghubungkan…',
            self::STATUS_DISCONNECTED => 'Belum terhubung',
            self::STATUS_ERROR => 'Gagal terhubung',
            default => ucfirst($status),
        };
    }

    private function endpoint(string $path): string
    {
        return $this->baseUrl().$path;
    }

    private function client(): PendingRequest
    {
        $client = Http::acceptJson()->connectTimeout(10)->timeout(20);

        $apiKey = trim((string) config('services.whatsapp.api_key', ''));

        if ($apiKey !== '') {
            $client = $client->withHeaders(['X-API-Key' => $apiKey]);
        }

        return $client;
    }

    /**
     * @return array{success: bool, status: string, phone_number: ?string, qr: ?string, message: string}
     */
    private function result(bool $success, string $status, string $message, ?string $phoneNumber = null, ?string $qr = null): array
    {
        return [
            'success' => $success,
            'status' => $status,
            'phone_number' => $phoneNumber,
            'qr' => $qr,
            'message' => $message,
        ];
    }

    /**
     * @return array{success: bool, status: string, phone_number: ?string, qr: ?string, message: string}
     */
    private function connectionError(Throwable $error): array
    {
        Log::warning('Gateway WhatsApp tidak dapat dihubungi: '.$error->getMessage());

        return $this->result(false, self::STATUS_ERROR, 'Gateway tidak dapat dihubungi: '.$error->getMessage());
    }

    private function describeFailure(Response $response): string
    {
        return $this->stringOrNull($response->json('error'))
            ?? 'Gateway menolak permintaan (HTTP '.$response->status().').';
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' ? $value : null;
    }

    /**
     * Catat percobaan kirim sebagai `pending` sebelum memanggil gateway.
     * Kegagalan pencatatan log tidak boleh menggagalkan pengiriman pesan.
     */
    private function startLog(?string $phone, string $message, ?string $sender, string $source): ?WhatsAppMessageLog
    {
        try {
            return WhatsAppMessageLog::create([
                'phone' => $phone,
                'sender' => $sender,
                'message' => $message,
                'source' => $source,
                'status' => WhatsAppMessageLog::STATUS_PENDING,
            ]);
        } catch (Throwable $error) {
            Log::warning('Gagal mencatat log pesan WhatsApp: '.$error->getMessage());

            return null;
        }
    }

    private function finishLog(?WhatsAppMessageLog $log, bool $success, ?string $error = null, ?string $gatewayMessageId = null): void
    {
        if ($log === null) {
            return;
        }

        try {
            $log->forceFill([
                'status' => $success ? WhatsAppMessageLog::STATUS_SENT : WhatsAppMessageLog::STATUS_FAILED,
                'error' => $success ? null : $error,
                'gateway_message_id' => $gatewayMessageId,
                'sent_at' => $success ? now() : null,
            ])->save();
        } catch (Throwable $exception) {
            Log::warning('Gagal memperbarui log pesan WhatsApp: '.$exception->getMessage());
        }
    }
}
