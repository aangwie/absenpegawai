<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalarySetting extends Model
{
    public const MODE_MONTHLY = 'monthly';

    public const MODE_WEEKLY = 'weekly';

    public const MODE_DAILY = 'daily';

    protected $fillable = [
        'user_id',
        'pay_mode',
        'monthly_rate',
        'weekly_rate',
        'daily_rate',
        'overtime_rate',
        'work_hours_per_day',
        'overtime_threshold_hours',
    ];

    protected function casts(): array
    {
        return [
            'monthly_rate' => 'float',
            'weekly_rate' => 'float',
            'daily_rate' => 'float',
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
            'weekly_rate' => 0,
            'daily_rate' => 0,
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
            self::MODE_WEEKLY => 'Gaji Pokok Mingguan',
            self::MODE_DAILY => 'Gaji Pokok Harian',
        ];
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
     * Lembur mentah berdasarkan durasi kerja. Nilai ini belum memperhitungkan
     * persetujuan admin dan baru dipakai sebagai dasar perhitungan.
     */
    public function overtimeMinutes(int $workedMinutes): int
    {
        return max(0, $workedMinutes - $this->overtimeThresholdMinutes());
    }

    public function overtimePay(int $overtimeMinutes): float
    {
        return round((max(0, $overtimeMinutes) / 60) * (float) $this->overtime_rate, 2);
    }

    public function hasRate(): bool
    {
        return $this->baseRateAmount() > 0;
    }

    /**
     * Nilai gaji pokok sesuai mode yang dipilih (angka utama pada form admin).
     */
    public function baseRateAmount(): float
    {
        return match ($this->pay_mode) {
            self::MODE_MONTHLY => (float) $this->monthly_rate,
            self::MODE_WEEKLY => (float) $this->weekly_rate,
            default => (float) $this->daily_rate,
        };
    }

    public function baseRateUnit(): string
    {
        return match ($this->pay_mode) {
            self::MODE_MONTHLY => '/bulan',
            self::MODE_WEEKLY => '/minggu',
            default => '/hari',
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
            self::MODE_WEEKLY => 'Gaji pokok mingguan',
            default => 'Gaji pokok harian',
        };
    }

    /**
     * Gaji pokok untuk sejumlah hari masuk.
     *
     * - monthly: gaji bulanan tetap, jumlah hari diabaikan
     * - weekly:  (jumlah hari / 4) x gaji mingguan
     * - daily:   jumlah hari x gaji harian
     */
    public function basePayForDays(int $days): float
    {
        $days = max(0, $days);

        return match ($this->pay_mode) {
            self::MODE_MONTHLY => round((float) $this->monthly_rate, 2),
            self::MODE_WEEKLY => round(($days / 4) * (float) $this->weekly_rate, 2),
            default => round($days * (float) $this->daily_rate, 2),
        };
    }

    /**
     * Porsi gaji pokok untuk satu hari masuk (dipakai pada rincian harian).
     * Gaji bulanan tidak dipecah per hari karena jumlah hari diabaikan.
     */
    public function basePayPerAttendanceDay(): float
    {
        return match ($this->pay_mode) {
            self::MODE_MONTHLY => 0.0,
            self::MODE_WEEKLY => round((float) $this->weekly_rate / 4, 2),
            default => (float) $this->daily_rate,
        };
    }

    public function calculationLabel(): string
    {
        return match ($this->pay_mode) {
            self::MODE_MONTHLY => 'Gaji bulanan tetap, jumlah hari diabaikan',
            self::MODE_WEEKLY => '(hari masuk ÷ 4) × gaji mingguan',
            default => 'hari masuk × gaji harian',
        };
    }
}
