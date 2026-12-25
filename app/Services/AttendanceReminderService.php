<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\SalarySetting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pengingat absen pulang untuk pegawai yang sudah absen masuk tetapi belum
 * absen pulang.
 *
 * Dua tahap pengingat (dikirim lewat WhatsApp dan push FCM/Android):
 * 1. `warning` — 30 menit sebelum jam kerja normal selesai (default 7,5 jam
 *    setelah absen masuk).
 * 2. `due` — tepat setelah jam kerja normal selesai (default 8 jam setelah
 *    absen masuk) bila pegawai masih belum absen pulang.
 *
 * Setiap tahap hanya dikirim sekali per absensi dan ditandai pada kolom
 * `checkout_warning_sent_at` / `checkout_due_sent_at`.
 */
class AttendanceReminderService
{
    public const STAGE_WARNING = 'warning';

    public const STAGE_DUE = 'due';

    public function __construct(
        private readonly FcmService $fcm,
        private readonly WhatsAppGateway $whatsapp,
    ) {}

    /**
     * Kirim pengingat yang sudah jatuh tempo untuk absensi hari ini.
     *
     * @return array{warning: int, due: int}
     */
    public function sendDueReminders(?CarbonInterface $now = null): array
    {
        $now = $now ? Carbon::instance($now) : now();

        $attendances = Attendance::query()
            ->whereDate('work_date', $now->toDateString())
            ->whereNotNull('check_in_at')
            ->whereNull('check_out_at')
            ->where(function ($query) {
                $query->whereNull('checkout_warning_sent_at')
                    ->orWhereNull('checkout_due_sent_at');
            })
            ->with(['user.salarySetting'])
            ->get();

        $counts = [
            self::STAGE_WARNING => 0,
            self::STAGE_DUE => 0,
        ];

        foreach ($attendances as $attendance) {
            try {
                $stage = $this->processAttendance($attendance, $now);

                if ($stage !== null) {
                    $counts[$stage]++;
                }
            } catch (Throwable $error) {
                Log::warning('Pengingat absen pulang gagal diproses untuk absensi #'.$attendance->id.': '.$error->getMessage());
                report($error);
            }
        }

        return $counts;
    }

    /**
     * Proses satu absensi dan kembalikan tahap pengingat yang dikirim (bila ada).
     */
    public function processAttendance(Attendance $attendance, ?CarbonInterface $now = null): ?string
    {
        $now = $now ? Carbon::instance($now) : now();

        if ($attendance->check_out_at !== null || $attendance->check_in_at === null) {
            return null;
        }

        $user = $attendance->user;

        if ($user === null) {
            return null;
        }

        $workHours = max(1, (int) ($user->salarySetting?->work_hours_per_day ?? SalarySetting::fallback()->work_hours_per_day));
        $availableAt = $attendance->checkOutAvailableAt($workHours);

        if ($now->greaterThanOrEqualTo($availableAt)) {
            if ($attendance->checkout_due_sent_at !== null) {
                return null;
            }

            $this->notify($attendance, self::STAGE_DUE, $availableAt);

            $attendance->forceFill([
                'checkout_warning_sent_at' => $attendance->checkout_warning_sent_at ?? $now,
                'checkout_due_sent_at' => $now,
            ])->save();

            return self::STAGE_DUE;
        }

        $warningAt = $availableAt->copy()->subMinutes(30);

        if ($attendance->checkout_warning_sent_at === null && $now->greaterThanOrEqualTo($warningAt)) {
            $this->notify($attendance, self::STAGE_WARNING, $availableAt);

            $attendance->forceFill([
                'checkout_warning_sent_at' => $now,
            ])->save();

            return self::STAGE_WARNING;
        }

        return null;
    }

    /**
     * Kirim notifikasi WhatsApp dan push Android (FCM) untuk satu tahap.
     */
    private function notify(Attendance $attendance, string $stage, CarbonInterface $availableAt): void
    {
        $user = $attendance->user;
        $name = trim((string) $user->name) !== '' ? $user->name : 'Pegawai';
        $time = $availableAt->format('H:i');

        if ($stage === self::STAGE_WARNING) {
            $title = '30 menit lagi waktunya absen pulang';
            $body = sprintf(
                'Jam kerja Anda berakhir pukul %s. Bersiaplah untuk absen pulang.',
                $time
            );
            $message = implode("\n", [
                '*Pengingat Absen Pulang*',
                sprintf('Halo %s, 30 menit lagi waktunya absen pulang (pukul %s).', $name, $time),
                'Setelah jam kerja selesai, jangan lupa melakukan absen pulang di aplikasi.',
            ]);
            $source = 'pengingat_pulang_30';
            $fcmStage = '30_minutes';
        } else {
            $title = 'Waktunya absen pulang';
            $body = sprintf(
                'Jam kerja Anda sudah selesai pukul %s dan Anda belum absen pulang. Silakan absen pulang sekarang.',
                $time
            );
            $message = implode("\n", [
                '*Waktunya Absen Pulang*',
                sprintf('Halo %s, jam kerja Anda sudah selesai pukul %s.', $name, $time),
                'Anda belum tercatat absen pulang hari ini. Silakan lakukan absen pulang sekarang di aplikasi.',
            ]);
            $source = 'pengingat_pulang';
            $fcmStage = 'due';
        }

        $this->fcm->sendToUser($user, $title, $body, [
            'type' => 'attendance_reminder',
            'stage' => $fcmStage,
            'attendance_id' => (string) $attendance->id,
            'channel' => 'attendance_reminder',
        ]);

        $phone = trim((string) $user->phone);

        if ($phone === '') {
            Log::warning('Pengingat absen pulang WhatsApp dilewati karena nomor HP kosong: '.$user->email);

            return;
        }

        $result = $this->whatsapp->send($phone, $message, null, $source);

        if (! $result['success']) {
            Log::warning('Pengingat absen pulang WhatsApp gagal dikirim ke '.$user->email.': '.$result['message']);
        }
    }
}
