<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\InteractsWithTables;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsAppMessageLog;
use App\Services\WhatsAppGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu WhatsApp: status koneksi gateway, QR pairing, uji kirim pesan,
 * pengaturan base URL / device ID gateway, serta log pesan keluar.
 */
class WhatsAppController extends Controller
{
    use InteractsWithTables;

    public function index(Request $request, WhatsAppGateway $gateway): View
    {
        $status = $gateway->status();
        $health = $gateway->health();

        $search = $this->resolveSearch($request);
        $perPage = $this->resolvePerPage($request);
        $requestedStatus = (string) $request->query('status', 'all');
        $logStatus = in_array($requestedStatus, ['all', ...WhatsAppMessageLog::STATUSES], true)
            ? $requestedStatus
            : 'all';

        $logs = WhatsAppMessageLog::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('phone', 'like', "%{$search}%")
                        ->orWhere('sender', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%")
                        ->orWhere('source', 'like', "%{$search}%")
                        ->orWhere('error', 'like', "%{$search}%");
                });
            })
            ->when($logStatus !== 'all', fn ($query) => $query->where('status', $logStatus))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $logCounts = [
            'all' => WhatsAppMessageLog::query()->count(),
            WhatsAppMessageLog::STATUS_PENDING => WhatsAppMessageLog::query()->where('status', WhatsAppMessageLog::STATUS_PENDING)->count(),
            WhatsAppMessageLog::STATUS_SENT => WhatsAppMessageLog::query()->where('status', WhatsAppMessageLog::STATUS_SENT)->count(),
            WhatsAppMessageLog::STATUS_FAILED => WhatsAppMessageLog::query()->where('status', WhatsAppMessageLog::STATUS_FAILED)->count(),
        ];

        // QR hanya diminta saat sesi memang menunggu pindai; bila sudah
        // terhubung gateway tidak lagi menyimpan QR.
        $qr = in_array($status['status'], [
            WhatsAppGateway::STATUS_PENDING,
            WhatsAppGateway::STATUS_CONNECTING,
            WhatsAppGateway::STATUS_INITIALIZING,
        ], true)
            ? $gateway->qr()
            : null;

        $admin = $request->user();

        return view('admin.whatsapp.index', [
            'status' => $status,
            'stateLabel' => $gateway->statusLabel($status['status']),
            'health' => $health,
            'qr' => $qr,
            'baseUrl' => $gateway->baseUrl(),
            'deviceId' => $gateway->deviceId(),
            'defaultBaseUrl' => WhatsAppGateway::DEFAULT_BASE_URL,
            'defaultDeviceId' => WhatsAppGateway::DEFAULT_DEVICE_ID,
            'employeesWithoutPhone' => $this->employeesWithoutPhone(),
            'adminSender' => $admin?->whatsappSenderNumber(),
            'adminRecipient' => $admin?->whatsappRecipientNumber(),
            'notificationsReady' => (bool) $admin?->hasWhatsAppNotificationNumbers(),
            // Nomor pengirim sebaiknya sama dengan nomor yang tertaut pada QR.
            'senderMismatch' => $this->senderMismatch($gateway, $status, $admin),
            // Form status koneksi yang diisi manual oleh admin.
            'serverName' => (string) Setting::get(WhatsAppGateway::KEY_SERVER_NAME, ''),
            'manualStatus' => (string) Setting::get(WhatsAppGateway::KEY_MANUAL_STATUS, WhatsAppGateway::STATUS_DISCONNECTED),
            'manualNote' => (string) Setting::get(WhatsAppGateway::KEY_MANUAL_NOTE, ''),
            'statusCheckedAt' => Setting::get(WhatsAppGateway::KEY_STATUS_CHECKED_AT),
            // Log pesan keluar beserta status & aksi kirim ulang.
            'logs' => $logs,
            'logCounts' => $logCounts,
            'logStatus' => $logStatus,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    /**
     * Endpoint JSON untuk polling status + QR pada halaman WhatsApp.
     */
    public function qr(WhatsAppGateway $gateway): JsonResponse
    {
        return $this->json($gateway->qr());
    }

    public function status(WhatsAppGateway $gateway): JsonResponse
    {
        return $this->json($gateway->status());
    }

    /**
     * Paksa sesi baru agar QR dapat dipindai ulang.
     */
    public function resetQr(WhatsAppGateway $gateway): RedirectResponse
    {
        $result = $gateway->qr(force: true);

        return redirect()
            ->route('admin.whatsapp.index')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function test(Request $request, WhatsAppGateway $gateway): RedirectResponse
    {
        $data = $request->validate([
            'whatsapp_number' => ['required', 'string', 'max:25', 'regex:/^[0-9+()\-\s]+$/'],
            'whatsapp_message' => ['required', 'string', 'max:1000'],
        ], [
            'whatsapp_number.required' => 'Nomor tujuan wajib diisi.',
            'whatsapp_number.regex' => 'Nomor tujuan hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
            'whatsapp_message.required' => 'Isi pesan wajib diisi.',
            'whatsapp_message.max' => 'Isi pesan maksimal 1000 karakter.',
        ]);

        $result = $gateway->send($data['whatsapp_number'], $data['whatsapp_message'], null, 'uji_kirim');

        return back()
            ->with($result['success'] ? 'success' : 'error', $result['message'])
            ->withInput($request->only('whatsapp_number', 'whatsapp_message'));
    }

    /**
     * Kirim ulang pesan dari log yang sudah tercatat.
     */
    public function resend(WhatsAppMessageLog $log, WhatsAppGateway $gateway): RedirectResponse
    {
        if (! $log->canBeResent()) {
            return back()->with('error', 'Log ini tidak memiliki nomor tujuan atau isi pesan untuk dikirim ulang.');
        }

        $result = $gateway->send($log->phone, $log->message, $log->sender, 'kirim_ulang');

        return back()->with(
            $result['success'] ? 'success' : 'error',
            $result['success']
                ? 'Pesan berhasil dikirim ulang ke '.($result['phone_number'] ?: $log->phone).'.'
                : 'Gagal mengirim ulang pesan: '.$result['message']
        );
    }

    /**
     * Hapus seluruh log pesan WhatsApp.
     */
    public function clearLogs(): RedirectResponse
    {
        $deleted = WhatsAppMessageLog::query()->delete();

        return redirect()
            ->route('admin.whatsapp.index')
            ->with('success', $deleted > 0
                ? $deleted.' log pesan WhatsApp berhasil dihapus.'
                : 'Belum ada log pesan WhatsApp untuk dihapus.');
    }

    public function disconnect(WhatsAppGateway $gateway): RedirectResponse
    {
        $result = $gateway->disconnect();

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Simpan base URL & device ID gateway.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'whatsapp_base_url' => [
                'nullable', 'string', 'max:190',
                'regex:#^(https?://)?[A-Za-z0-9.\-]+(:\d+)?(/[A-Za-z0-9._\-/]*)?$#',
            ],
            'whatsapp_device_id' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9_-]+$/'],
        ], [
            'whatsapp_base_url.regex' => 'Format base URL tidak valid, contoh: http://127.0.0.1:3000',
            'whatsapp_device_id.required' => 'Device ID wajib diisi.',
            'whatsapp_device_id.regex' => 'Device ID hanya boleh berisi huruf, angka, garis bawah, atau tanda hubung.',
        ]);

        $baseUrl = WhatsAppGateway::normalizeBaseUrl($data['whatsapp_base_url'] ?? '');

        Setting::put(WhatsAppGateway::KEY_BASE_URL, $baseUrl);
        Setting::put(WhatsAppGateway::KEY_DEVICE_ID, (string) $data['whatsapp_device_id']);

        return redirect()
            ->route('admin.whatsapp.index')
            ->with('success', 'Pengaturan gateway WhatsApp disimpan ('.$baseUrl.', device: '.$data['whatsapp_device_id'].').');
    }

    /**
     * Simpan form status koneksi yang diisi manual oleh admin.
     */
    public function updateConnection(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'whatsapp_server_name' => ['nullable', 'string', 'max:100'],
            'whatsapp_connection_status' => [
                'required',
                'in:'.WhatsAppGateway::STATUS_CONNECTED.','.WhatsAppGateway::STATUS_DISCONNECTED,
            ],
            'whatsapp_connection_note' => ['nullable', 'string', 'max:255'],
        ], [
            'whatsapp_server_name.max' => 'Nama server maksimal 100 karakter.',
            'whatsapp_connection_status.required' => 'Status koneksi wajib dipilih.',
            'whatsapp_connection_status.in' => 'Status koneksi tidak valid.',
            'whatsapp_connection_note.max' => 'Catatan maksimal 255 karakter.',
        ]);

        Setting::put(WhatsAppGateway::KEY_SERVER_NAME, trim((string) ($data['whatsapp_server_name'] ?? '')));
        Setting::put(WhatsAppGateway::KEY_MANUAL_STATUS, (string) $data['whatsapp_connection_status']);
        Setting::put(WhatsAppGateway::KEY_MANUAL_NOTE, trim((string) ($data['whatsapp_connection_note'] ?? '')));
        Setting::put(WhatsAppGateway::KEY_STATUS_CHECKED_AT, now()->toDateTimeString());

        return redirect()
            ->route('admin.whatsapp.index')
            ->with('success', 'Form status koneksi WhatsApp disimpan.');
    }

    /**
     * @param  array{success: bool, status: string, phone_number: ?string, qr: ?string, message: string}  $result
     */
    private function json(array $result): JsonResponse
    {
        return response()
            ->json($result)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Apakah nomor pengirim admin berbeda dengan nomor yang tertaut pada QR.
     * Bila berbeda, notifikasi tetap terkirim tetapi dari nomor yang tertaut.
     *
     * @param  array{success: bool, status: string, phone_number: ?string, qr: ?string, message: string}  $status
     */
    private function senderMismatch(WhatsAppGateway $gateway, array $status, ?User $admin): bool
    {
        $paired = $status['phone_number'];
        $sender = $admin?->whatsappSenderNumber();

        if ($paired === null || $sender === null) {
            return false;
        }

        return $gateway->normalizePhone($paired) !== $gateway->normalizePhone($sender);
    }

    /**
     * Pegawai aktif yang belum punya nomor WhatsApp, sehingga tidak dapat
     * menerima tautan reset password.
     */
    private function employeesWithoutPhone(): int
    {
        return User::query()
            ->employees()
            ->active()
            ->where(function ($query) {
                $query->whereNull('phone')->orWhere('phone', '');
            })
            ->count();
    }
}
