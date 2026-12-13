<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use App\Services\WhatsAppGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menu WhatsApp: status koneksi gateway, QR pairing, uji kirim pesan,
 * dan pengaturan base URL / device ID gateway.
 */
class WhatsAppController extends Controller
{
    public function index(Request $request, WhatsAppGateway $gateway): View
    {
        $status = $gateway->status();
        $health = $gateway->health();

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

        $result = $gateway->send($data['whatsapp_number'], $data['whatsapp_message']);

        return back()
            ->with($result['success'] ? 'success' : 'error', $result['message'])
            ->withInput($request->only('whatsapp_number', 'whatsapp_message'));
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
            'whatsapp_base_url.regex' => 'Format base URL tidak valid, contoh: https://gateway.billnesia.com',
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
