<?php

namespace App\Console\Commands;

use App\Services\AttendanceReminderService;
use Illuminate\Console\Command;

class SendCheckoutRemindersCommand extends Command
{
    /**
     * Nama perintah artisan.
     *
     * @var string
     */
    protected $signature = 'attendance:checkout-reminders';

    /**
     * Deskripsi perintah.
     *
     * @var string
     */
    protected $description = 'Kirim pengingat absen pulang 30 menit sebelum dan saat jam kerja berakhir (WhatsApp + Android)';

    public function handle(AttendanceReminderService $reminders): int
    {
        $result = $reminders->sendDueReminders();

        $this->info(sprintf(
            'Pengingat absen pulang diproses: %d pengingat 30 menit, %d pengingat waktunya pulang.',
            $result[AttendanceReminderService::STAGE_WARNING],
            $result[AttendanceReminderService::STAGE_DUE]
        ));

        return self::SUCCESS;
    }
}
