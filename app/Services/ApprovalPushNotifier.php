<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use Throwable;

/**
 * Notifikasi push (FCM) ketika pengajuan pegawai diproses admin.
 *
 * Aman dipanggil kapan pun: bila FCM belum dikonfigurasi atau pengiriman
 * gagal, proses persetujuan tetap berhasil (hanya dicatat pada log).
 */
class ApprovalPushNotifier
{
    public function __construct(private readonly FcmService $fcm) {}

    public function overtimeProcessed(OvertimeRequest $overtimeRequest): void
    {
        $approved = $overtimeRequest->isApproved();
        $employee = $overtimeRequest->user;

        if ($employee === null) {
            return;
        }

        $title = $approved
            ? 'Pengajuan Lembur disetujui'
            : 'Pengajuan Lembur ditolak';

        $body = sprintf(
            'Pengajuan lembur %s telah %s admin.',
            tanggal_indonesia($overtimeRequest->requested_date, 'j F Y'),
            $approved ? 'disetujui' : 'ditolak'
        );

        if ($approved && $overtimeRequest->approved_hours !== null) {
            $body .= ' Batas lembur '.$overtimeRequest->approvedHoursLabel().'.';
        }

        if (filled($overtimeRequest->admin_note)) {
            $body .= ' Catatan: '.$overtimeRequest->admin_note;
        }

        $this->send($employee, $title, $body, [
            'type' => 'overtime',
            'id' => (string) $overtimeRequest->id,
            'status' => $overtimeRequest->status,
            'channel' => 'approval_status',
        ]);
    }

    public function leaveProcessed(LeaveRequest $leaveRequest): void
    {
        $approved = $leaveRequest->isApproved();
        $employee = $leaveRequest->user;

        if ($employee === null) {
            return;
        }

        $title = $approved
            ? 'Pengajuan '.$leaveRequest->typeLabel().' disetujui'
            : 'Pengajuan '.$leaveRequest->typeLabel().' ditolak';

        $body = sprintf(
            'Pengajuan %s %s telah %s admin.',
            mb_strtolower($leaveRequest->typeLabel()),
            $leaveRequest->periodLabel(),
            $approved ? 'disetujui' : 'ditolak'
        );

        if (filled($leaveRequest->admin_note)) {
            $body .= ' Catatan: '.$leaveRequest->admin_note;
        }

        $this->send($employee, $title, $body, [
            'type' => 'leave',
            'id' => (string) $leaveRequest->id,
            'status' => $leaveRequest->status,
            'channel' => 'approval_status',
        ]);
    }

    /**
     * @param  array<string, string>  $data
     */
    private function send(User $employee, string $title, string $body, array $data): void
    {
        try {
            $this->fcm->sendToUser($employee, $title, $body, $data);
        } catch (Throwable $error) {
            report($error);
        }
    }
}
