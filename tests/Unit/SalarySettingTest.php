<?php

namespace Tests\Unit;

use App\Models\SalarySetting;
use Tests\TestCase;

class SalarySettingTest extends TestCase
{
    public function test_daily_mode_converts_daily_rate_to_effective_hourly_rate(): void
    {
        $setting = new SalarySetting([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        $this->assertSame(25000.0, $setting->effectiveHourlyRate());
        $this->assertSame(200000.0, $setting->basePay(480));
        $this->assertSame(100000.0, $setting->basePay(240));
        $this->assertSame(200000.0, $setting->basePay(600));
        $this->assertTrue($setting->hasRate());
    }

    public function test_hourly_mode_uses_hourly_rate_directly(): void
    {
        $setting = new SalarySetting([
            'pay_mode' => SalarySetting::MODE_HOURLY,
            'daily_rate' => 0,
            'hourly_rate' => 30000,
            'overtime_rate' => 45000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        $this->assertSame(30000.0, $setting->effectiveHourlyRate());
        $this->assertSame(240000.0, $setting->basePay(480));
        $this->assertSame(120000.0, $setting->basePay(240));
    }

    public function test_overtime_only_counts_minutes_after_the_threshold(): void
    {
        $setting = new SalarySetting([
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
            'overtime_rate' => 30000,
        ]);

        $this->assertSame(0, $setting->overtimeMinutes(540));
        $this->assertSame(1, $setting->overtimeMinutes(541));
        $this->assertSame(60, $setting->overtimeMinutes(600));
        $this->assertSame(15000.0, $setting->overtimePay(30));
        $this->assertSame(0.0, $setting->overtimePay(0));
    }

    public function test_fallback_setting_has_no_rate(): void
    {
        $setting = SalarySetting::fallback();

        $this->assertSame(8, $setting->work_hours_per_day);
        $this->assertSame(540, $setting->overtimeThresholdMinutes());
        $this->assertSame(0.0, $setting->effectiveHourlyRate());
        $this->assertFalse($setting->hasRate());
    }

    public function test_monthly_mode_is_prorated_over_effective_working_days(): void
    {
        $setting = new SalarySetting([
            'pay_mode' => SalarySetting::MODE_MONTHLY,
            'monthly_rate' => 5200000,
            'daily_rate' => 0,
            'hourly_rate' => 0,
            'overtime_rate' => 35000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        // November 2026: 30 hari, 5 hari Minggu => 25 hari kerja efektif.
        $month = '2026-11-01';

        $this->assertSame(25, $setting->workingDaysInMonth($month));
        $this->assertSame(26000.0, round($setting->effectiveHourlyRate($month), 2));
        $this->assertSame(208000.0, $setting->basePay(480, $month));
        $this->assertSame(104000.0, $setting->basePay(240, $month));
        $this->assertSame(5200000.0, $setting->basePay(480, $month) * $setting->workingDaysInMonth($month));
        $this->assertSame('Rp 5.200.000/bulan', $setting->baseRateLabel());
        $this->assertSame('Gaji pokok bulanan', $setting->modeLabel());
    }

    public function test_base_rate_label_follows_selected_mode(): void
    {
        $daily = new SalarySetting([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'daily_rate' => 200000,
        ]);

        $hourly = new SalarySetting([
            'pay_mode' => SalarySetting::MODE_HOURLY,
            'hourly_rate' => 30000,
        ]);

        $this->assertSame('Rp 200.000/8 jam', $daily->baseRateLabel());
        $this->assertSame('Gaji pokok per 8 jam', $daily->modeLabel());
        $this->assertSame('Rp 30.000/jam', $hourly->baseRateLabel());
        $this->assertSame('Gaji pokok per jam', $hourly->modeLabel());
    }
}
