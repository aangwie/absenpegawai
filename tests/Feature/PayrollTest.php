<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\SalarySetting;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    use RefreshDatabase;

    private function employee(array $setting = []): User
    {
        $employee = User::factory()->create();

        $employee->salarySetting()->create(array_merge([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'daily_rate' => 200000,
            'hourly_rate' => null,
            'overtime_rate' => 30000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ], $setting));

        return $employee;
    }

    private function attendance(User $employee, string $date, int $workedMinutes): Attendance
    {
        $checkIn = Carbon::parse($date.' 08:00:00');
        $checkOut = $checkIn->copy()->addMinutes($workedMinutes);

        return Attendance::create([
            'user_id' => $employee->id,
            'work_date' => $date,
            'check_in_at' => $checkIn,
            'check_out_at' => $checkOut,
            'worked_minutes' => $workedMinutes,
        ]);
    }

    public function test_daily_mode_recap_calculates_base_and_overtime_pay(): void
    {
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02', 480);
        $this->attendance($employee, '2026-11-03', 600);
        $this->attendance($employee, '2026-11-04', 240);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(3, $recap['totals']['days']);
        $this->assertSame(1320, $recap['totals']['worked_minutes']);
        $this->assertSame(1200, $recap['totals']['normal_minutes']);
        $this->assertSame(60, $recap['totals']['overtime_minutes']);
        $this->assertSame(500000.0, $recap['totals']['base_pay']);
        $this->assertSame(30000.0, $recap['totals']['overtime_pay']);
        $this->assertSame(530000.0, $recap['totals']['total_pay']);

        $overtimeDay = $recap['rows'][1];
        $this->assertSame(60, $overtimeDay['overtime_minutes']);
        $this->assertSame(200000.0, $overtimeDay['base_pay']);
        $this->assertSame(230000.0, $overtimeDay['total_pay']);
    }

    public function test_hourly_mode_uses_hourly_rate_for_base_pay(): void
    {
        $employee = $this->employee([
            'pay_mode' => SalarySetting::MODE_HOURLY,
            'daily_rate' => 0,
            'hourly_rate' => 30000,
            'overtime_rate' => 45000,
        ]);

        $this->attendance($employee, '2026-11-02', 480);
        $this->attendance($employee, '2026-11-03', 600);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(480000.0, $recap['totals']['base_pay']);
        $this->assertSame(45000.0, $recap['totals']['overtime_pay']);
        $this->assertSame(525000.0, $recap['totals']['total_pay']);
    }

    public function test_overtime_threshold_is_configurable(): void
    {
        $employee = $this->employee(['overtime_threshold_hours' => 10]);
        $this->attendance($employee, '2026-11-02', 570);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(0, $recap['totals']['overtime_minutes']);
        $this->assertSame(200000.0, $recap['totals']['base_pay']);
        $this->assertSame(200000.0, $recap['totals']['total_pay']);
    }

    public function test_monthly_mode_prorates_base_pay_across_working_days(): void
    {
        $employee = $this->employee([
            'pay_mode' => SalarySetting::MODE_MONTHLY,
            'monthly_rate' => 5200000,
            'daily_rate' => 0,
            'hourly_rate' => 0,
            'overtime_rate' => 35000,
        ]);

        // November 2026 memiliki 25 hari kerja efektif => tarif per jam Rp 26.000.
        $this->attendance($employee, '2026-11-02', 480);
        $this->attendance($employee, '2026-11-03', 480);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(416000.0, $recap['totals']['base_pay']);
        $this->assertSame(0.0, $recap['totals']['overtime_pay']);
        $this->assertSame(416000.0, $recap['totals']['total_pay']);
    }

    public function test_recap_ignores_attendance_without_check_out(): void
    {
        $employee = $this->employee();

        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => '2026-11-02',
            'check_in_at' => Carbon::parse('2026-11-02 08:00:00'),
            'worked_minutes' => 0,
        ]);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(0, $recap['totals']['days']);
        $this->assertSame(0.0, $recap['totals']['total_pay']);
    }

    public function test_recap_only_includes_attendance_from_the_selected_month(): void
    {
        $employee = $this->employee();
        $this->attendance($employee, '2026-10-30', 480);
        $this->attendance($employee, '2026-11-02', 480);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-15'));

        $this->assertSame(1, $recap['totals']['days']);
        $this->assertSame(480, $recap['totals']['worked_minutes']);
    }

    public function test_grand_totals_combine_all_active_employees(): void
    {
        $first = $this->employee();
        $second = $this->employee([
            'pay_mode' => SalarySetting::MODE_HOURLY,
            'daily_rate' => 0,
            'hourly_rate' => 25000,
            'overtime_rate' => 40000,
        ]);
        $inactive = User::factory()->inactive()->create();
        $inactive->salarySetting()->create(['daily_rate' => 100000, 'overtime_rate' => 10000]);

        $this->attendance($first, '2026-11-02', 480);
        $this->attendance($second, '2026-11-02', 480);

        $service = app(PayrollService::class);
        $recaps = $service->recapAll(Carbon::parse('2026-11-01'));
        $totals = $service->grandTotals($recaps);

        $this->assertCount(2, $recaps);
        $this->assertSame(2, $totals['employees']);
        $this->assertSame(2, $totals['days']);
        $this->assertSame(400000.0, $totals['total_pay']);
    }
}
