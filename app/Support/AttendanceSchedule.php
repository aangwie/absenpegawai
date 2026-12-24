<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class AttendanceSchedule
{
    public const KEY_CHECK_IN_START = 'attendance_check_in_start';

    public const KEY_CHECK_IN_END = 'attendance_check_in_end';

    public const KEY_CHECK_OUT_END = 'attendance_check_out_end';

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            self::KEY_CHECK_IN_START => '06:00',
            self::KEY_CHECK_IN_END => '09:00',
            self::KEY_CHECK_OUT_END => '23:59',
        ];
    }

    public static function get(string $key): string
    {
        $defaults = self::defaults();
        $value = Setting::get($key);

        return self::isValidTime($value) ? (string) $value : ($defaults[$key] ?? '00:00');
    }

    public static function checkInStart(): string
    {
        return self::get(self::KEY_CHECK_IN_START);
    }

    public static function checkInEnd(): string
    {
        return self::get(self::KEY_CHECK_IN_END);
    }

    public static function checkOutEnd(): string
    {
        return self::get(self::KEY_CHECK_OUT_END);
    }

    public static function checkInLabel(): string
    {
        return self::checkInStart().' – '.self::checkInEnd();
    }

    /**
     * Label jendela pulang. Awal jendela bersifat dinamis mengikuti absen
     * masuk + jam kerja normal pegawai, sedangkan batas akhirnya mengikuti
     * pengaturan jam absen pulang sampai.
     */
    public static function checkOutLabel(int $workHours = 8): string
    {
        return 'setelah '.max(1, $workHours).' jam kerja – '.self::checkOutEnd();
    }

    public static function isValidTime(mixed $value): bool
    {
        return is_string($value) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) === 1;
    }

    public static function isWithinCheckIn(CarbonInterface $at): bool
    {
        return self::withinWindow($at, self::checkInStart(), self::checkInEnd());
    }

    /**
     * Pemeriksaan batas akhir absen pulang. Syarat jam kerja terpenuhi
     * diperiksa terpisah melalui Attendance::checkOutAvailableAt().
     */
    public static function isWithinCheckOut(CarbonInterface $at): bool
    {
        return self::withinWindow($at, '00:00', self::checkOutEnd());
    }

    /**
     * Cek apakah waktu berada di dalam rentang jam. Rentang yang melewati
     * tengah malam (mis. 22:00 – 01:00) tetap didukung.
     */
    public static function withinWindow(CarbonInterface $at, string $start, string $end): bool
    {
        $time = $at->format('H:i');

        if ($start <= $end) {
            return $time >= $start && $time <= $end;
        }

        return $time >= $start || $time <= $end;
    }

    /**
     * Waktu mulai jendela absensi pada tanggal tertentu.
     */
    public static function startOfWindow(CarbonInterface $date, string $time): Carbon
    {
        return Carbon::parse($date->format('Y-m-d').' '.$time);
    }
}
