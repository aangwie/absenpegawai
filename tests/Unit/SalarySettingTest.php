<?php

namespace Tests\Unit;

use App\Models\SalarySetting;
use Tests\TestCase;

class SalarySettingTest extends TestCase
{
    public function test_daily_mode_multiplies_daily_rate_by_paid_days(): void
    {
        $setting = new SalarySetting([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'daily_rate' => 200000,
            'weekly_rate' => 0,
            'monthly_rate' => 0,
            'overtime_rate' => 30000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        $this->assertSame(1000000.0, $setting->basePayForDays(5));
        $this->assertSame(200000.0, $setting->basePayForDays(1));
        $this->assertSame(200000.0, $setting->basePayPerAttendanceDay());
        $this->assertTrue($setting->hasRate());
        $this->assertSame('Rp 200.000/hari', $setting->baseRateLabel());
        $this->assertSame('Gaji pokok harian', $setting->modeLabel());
    }

    public function test_weekly_mode_divides_paid_days_by_four_times_weekly_rate(): void
    {
        $setting = new SalarySetting([
            'pay_mode' => SalarySetting::MODE_WEEKLY,
            'weekly_rate' => 1000000,
            'daily_rate' => 0,
            'monthly_rate' => 0,
            'overtime_rate' => 45000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        $this->assertSame(1000000.0, $setting->basePayForDays(4));
        $this->assertSame(3000000.0, $setting->basePayForDays(12));
        $this->assertSame(500000.0, $setting->basePayForDays(2));
        $this->assertSame(250000.0, $setting->basePayPerAttendanceDay());
        $this->assertSame('Rp 1.000.000/minggu', $setting->baseRateLabel());
        $this->assertSame('Gaji pokok mingguan', $setting->modeLabel());
    }

    public function test_overtime_only_counts_minutes_after_the_normal_working_hours(): void
    {
        $setting = new SalarySetting([
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
            'overtime_rate' => 30000,
        ]);

        $this->assertSame(0, $setting->overtimeMinutes(480));
        $this->assertSame(1, $setting->overtimeMinutes(481));
        $this->assertSame(120, $setting->overtimeMinutes(600));
        $this->assertSame(15000.0, $setting->overtimePay(30));
        $this->assertSame(0.0, $setting->overtimePay(0));
    }

    public function test_fallback_setting_has_no_rate(): void
    {
        $setting = SalarySetting::fallback();

        $this->assertSame(8, $setting->work_hours_per_day);
        $this->assertSame(480, $setting->normalMinutesCap());
        $this->assertSame(0.0, $setting->basePayForDays(10));
        $this->assertFalse($setting->hasRate());
    }

    public function test_monthly_mode_ignores_paid_days(): void
    {
        $setting = new SalarySetting([
            'pay_mode' => SalarySetting::MODE_MONTHLY,
            'monthly_rate' => 5200000,
            'weekly_rate' => 0,
            'daily_rate' => 0,
            'overtime_rate' => 35000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        $this->assertSame(5200000.0, $setting->basePayForDays(0));
        $this->assertSame(5200000.0, $setting->basePayForDays(25));
        $this->assertSame(0.0, $setting->basePayPerAttendanceDay());
        $this->assertSame('Rp 5.200.000/bulan', $setting->baseRateLabel());
        $this->assertSame('Gaji pokok bulanan', $setting->modeLabel());
    }

    public function test_base_rate_label_follows_selected_mode(): void
    {
        $daily = new SalarySetting([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'daily_rate' => 200000,
        ]);

        $weekly = new SalarySetting([
            'pay_mode' => SalarySetting::MODE_WEEKLY,
            'weekly_rate' => 1000000,
        ]);

        $this->assertSame('Rp 200.000/hari', $daily->baseRateLabel());
        $this->assertSame('Gaji pokok harian', $daily->modeLabel());
        $this->assertSame('Rp 1.000.000/minggu', $weekly->baseRateLabel());
        $this->assertSame('Gaji pokok mingguan', $weekly->modeLabel());
    }

    public function test_mode_options_only_contain_monthly_weekly_and_daily(): void
    {
        $this->assertSame([
            'monthly' => 'Gaji Pokok Bulanan',
            'weekly' => 'Gaji Pokok Mingguan',
            'daily' => 'Gaji Pokok Harian',
        ], SalarySetting::modeOptions());
    }
}
