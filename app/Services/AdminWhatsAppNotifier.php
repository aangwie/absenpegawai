<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Notifikasi WhatsApp ke admin ketika pegawai mengajukan lembur atau ijin.
 *
 * Setiap admin memakai **dua nomor** berbeda:
 * - `whatsapp_sender`    → nomor pengirim (akun WhatsApp yang ditautkan ke gateway),
 * - `whatsapp_recipient` → nomor penerima notifikasi.
 *
 * Aman dipanggil kapan pun: bila nomor belum lengkap, nomornya sama, atau
 * gateway gagal dihubungi, pengajuan pegawai tetap tersimpan (hanya dicatat
 * pada log).
 */
class AdminWhatsAppNotifier
{
    public function __construct(private readonly WhatsAppGateway $gateway) {}

    public function overtimeSubmitted(OvertimeRequest $overtimeRequest): void
    {
        $employee = $overtimeRequest->user;

        if ($employee === null) {
            return;
        }

        $message = implode("\n", [
            '*Pengajuan lembur baru*',
            'Pegawai: '.$employee->name.($employee->employee_code ? ' ('.$employee->employee_code.')' : ''),
            'Tanggal: '.tanggal_indonesia($overtimeRequest->requested_date, 'l, j F Y'),
            'Alasan: '.$overtimeRequest->reason,
            '',
            'Setujui atau tolak pada halaman Persetujuan Lembur:',
            route('admin.lembur.index'),
        ]);

        $this->notify($message, 'pengajuan_lembur');
    }

    public function leaveSubmitted(LeaveRequest $leaveRequest): void
    {
        $employee = $leaveRequest->user;

        if ($employee === null) {
            return;
        }

        $message = implode("\n", [
            '*Pengajuan '.$leaveRequest->typeLabel().' baru*',
            'Pegawai: '.$employee->name.($employee->employee_code ? ' ('.$employee->employee_code.')' : ''),
            'Tanggal: '.$leaveRequest->periodLabel().' ('.$leaveRequest->daysCount().' hari)',
            'Keterangan: '.$leaveRequest->reason,
            '',
            'Setujui atau tolak pada halaman Persetujuan Ijin:',
            route('admin.izin.index'),
        ]);

        $this->notify($message, 'pengajuan_ijin');
    }

    /**
     * Kirim ke seluruh admin yang nomor pengirim & penerimanya sudah diatur.
     */
    private function notify(string $message, string $source): void
    {
        try {
            $admins = User::query()
                ->where('role', User::ROLE_ADMIN)
                ->whereNotNull('whatsapp_sender')
                ->whereNotNull('whatsapp_recipient')
                ->get()
                ->filter(fn (User $admin) => $admin->hasWhatsAppNotificationNumbers());

            foreach ($admins as $admin) {
                $result = $this->gateway->send(
                    $admin->whatsappRecipientNumber(),
                    $message,
                    $admin->whatsappSenderNumber(),
                    $source
                );

                if (! $result['success']) {
                    Log::warning('Notifikasi WhatsApp pengajuan gagal dikirim ke admin '.$admin->email.': '.$result['message']);
                }
            }
        } catch (Throwable $error) {
            report($error);
        }
    }
}
