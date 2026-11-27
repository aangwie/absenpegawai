<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class SalarySetting extends Model
{
    public const MODE_MONTHLY = 'monthly';

    public const MODE_DAILY = 'daily';

    public const MODE_HOURLY = 'hourly';

    protected $fillable = [
        'user_id',
        'pay_mode',
        'monthly_rate',
        'daily_rate',
        'hourly_rate',
        'overtime_rate',
        'work_hours_per_day',
        'overtime_threshold_hours',
    ];

    protected function casts(): array
    {
        return [
            'monthly_rate' => 'float',
            'daily_rate' => 'float',
            'hourly_rate' => 'float',
            'overtime_rate' => 'float',
            'work_hours_per_day' => 'integer',
            'overtime_threshold_hours' => 'float',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultAttributes(): array
    {
        return [
            'pay_mode' => self::MODE_DAILY,
            'monthly_rate' => 0,
            'daily_rate' => 0,
            'hourly_rate' => 0,
            'overtime_rate' => 0,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ];
    }

    public static function fallback(): self
    {
        return new self(self::defaultAttributes());
    }

    /**
     * @return array<string, string>
     */
    public static function modeOptions(): array
    {
        return [
            self::MODE_MONTHLY => 'Gaji Pokok Bulanan',
            self::MODE_DAILY => 'Gaji Pokok per 8 Jam',
            self::MODE_HOURLY => 'Gaji Pokok per Jam',
        ];
    }

    /**
     * Jumlah hari kerja efektif (Senin–Sabtu, Minggu libur) dalam satu bulan.
     */
    public function workingDaysInMonth(CarbonInterface|string|null $month = null): int
    {
        $month = $month ? Carbon::parse($month) : Carbon::today();
        $cursor = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();
        $days = 0;

        while ($cursor->lessThanOrEqualTo($end)) {
            if (! $cursor->isSunday()) {
                $days++;
            }

            $cursor->addDay();
        }

        return max(1, $days);
    }

    /**
     * Tarif per jam yang dipakai untuk menghitung gaji pokok.
     *
     * - monthly: gaji pokok bulanan dibagi (hari kerja efektif x jam normal)
     * - daily:   gaji pokok per 8 jam dibagi jam kerja normal
     * - hourly:  tarif per jam langsung
     */
    public function effectiveHourlyRate(CarbonInterface|string|null $month = null): float
    {
        $hours = max(1, (int) $this->work_hours_per_day);

        return match ($this->pay_mode) {
            self::MODE_HOURLY => (float) ($this->hourly_rate ?? 0),
            self::MODE_MONTHLY => (float) $this->monthly_rate / ($this->workingDaysInMonth($month) * $hours),
            default => (float) $this->daily_rate / $hours,
        };
    }

    public function normalMinutesCap(): int
    {
        return max(1, (int) $this->work_hours_per_day) * 60;
    }

    public function overtimeThresholdMinutes(): int
    {
        return (int) round(((float) $this->overtime_threshold_hours) * 60);
    }

    /**
     * Gaji pokok untuk sejumlah menit kerja. Jam di atas batas normal tidak
     * dihitung di sini karena dibayar melalui tarif lembur.
     */
    public function basePay(int $workedMinutes, CarbonInterface|string|null $month = null): float
    {
        $normalMinutes = min(max(0, $workedMinutes), $this->normalMinutesCap());

        return round(($normalMinutes / 60) * $this->effectiveHourlyRate($month), 2);
    }

    /**
     * Lembur baru dihitung setelah melewati batas (default 9 jam).
     */
    public function overtimeMinutes(int $workedMinutes): int
    {
        return max(0, $workedMinutes - $this->overtimeThresholdMinutes());
    }

    public function overtimePay(int $overtimeMinutes): float
    {
        return round((max(0, $overtimeMinutes) / 60) * (float) $this->overtime_rate, 2);
    }

    public function hasRate(CarbonInterface|string|null $month = null): bool
    {
        return $this->effectiveHourlyRate($month) > 0;
    }

    /**
     * Nilai gaji pokok sesuai mode yang dipilih (angka utama pada form admin).
     */
    public function baseRateAmount(): float
    {
        return match ($this->pay_mode) {
            self::MODE_MONTHLY => (float) $this->monthly_rate,
            self::MODE_HOURLY => (float) ($this->hourly_rate ?? 0),
            default => (float) $this->daily_rate,
        };
    }

    public function baseRateUnit(): string
    {
        return match ($this->pay_mode) {
            self::MODE_MONTHLY => '/bulan',
            self::MODE_HOURLY => '/jam',
            default => '/8 jam',
        };
    }

    public function baseRateLabel(): string
    {
        return rupiah($this->baseRateAmount()).$this->baseRateUnit();
    }

    public function modeLabel(): string
    {
        return match ($this->pay_mode) {
            self::MODE_MONTHLY => 'Gaji pokok bulanan',
            self::MODE_HOURLY => 'Gaji pokok per jam',
            default => 'Gaji pokok per 8 jam',
        };
    }
}
