<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\OvertimeRequest;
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
            'monthly_rate' => 0,
            'weekly_rate' => 0,
            'daily_rate' => 200000,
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

    private function approveOvertime(User $employee, string $date, float $hours, ?string $reviewedAt = null): OvertimeRequest
    {
        return OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => $date,
            'reason' => 'Menyelesaikan pekerjaan yang tertunda',
            'status' => OvertimeRequest::STATUS_APPROVED,
            'approved_hours' => $hours,
            'reviewed_at' => $reviewedAt ?? Carbon::parse($date.' 07:00:00'),
        ]);
    }

    public function test_daily_mode_multiplies_daily_rate_by_complete_attendance_days(): void
    {
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02', 480);
        $this->attendance($employee, '2026-11-03', 600);
        $this->attendance($employee, '2026-11-04', 240);
        $this->approveOvertime($employee, '2026-11-03', 1);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(3, $recap['totals']['days']);
        $this->assertSame(1320, $recap['totals']['worked_minutes']);
        $this->assertSame(60, $recap['totals']['overtime_minutes']);
        $this->assertSame(600000.0, $recap['totals']['base_pay']);
        $this->assertSame(30000.0, $recap['totals']['overtime_pay']);
        $this->assertSame(630000.0, $recap['totals']['total_pay']);

        $overtimeDay = $recap['rows'][1];
        $this->assertSame(60, $overtimeDay['overtime_minutes']);
        $this->assertSame(200000.0, $overtimeDay['base_pay']);
        $this->assertSame(230000.0, $overtimeDay['total_pay']);
    }

    public function test_weekly_mode_divides_attendance_days_by_four(): void
    {
        $employee = $this->employee([
            'pay_mode' => SalarySetting::MODE_WEEKLY,
            'daily_rate' => 0,
            'weekly_rate' => 1000000,
            'overtime_rate' => 45000,
        ]);

        $dates = ['2026-11-02', '2026-11-03', '2026-11-04', '2026-11-05', '2026-11-06', '2026-11-09'];

        foreach ($dates as $index => $date) {
            $this->attendance($employee, $date, $index === 0 ? 660 : 480);
        }

        $this->approveOvertime($employee, '2026-11-02', 2);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(6, $recap['totals']['days']);
        $this->assertSame(1500000.0, $recap['totals']['base_pay']);
        $this->assertSame(120, $recap['totals']['overtime_minutes']);
        $this->assertSame(90000.0, $recap['totals']['overtime_pay']);
        $this->assertSame(1590000.0, $recap['totals']['total_pay']);
    }

    public function test_monthly_mode_ignores_attendance_days(): void
    {
        $employee = $this->employee([
            'pay_mode' => SalarySetting::MODE_MONTHLY,
            'monthly_rate' => 5200000,
            'daily_rate' => 0,
            'weekly_rate' => 0,
            'overtime_rate' => 35000,
        ]);

        $this->attendance($employee, '2026-11-02', 480);
        $this->attendance($employee, '2026-11-03', 480);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(2, $recap['totals']['days']);
        $this->assertSame(5200000.0, $recap['totals']['base_pay']);
        $this->assertSame(5200000.0, $recap['totals']['total_pay']);

        $withoutAttendance = $this->employee([
            'pay_mode' => SalarySetting::MODE_MONTHLY,
            'monthly_rate' => 5200000,
            'daily_rate' => 0,
            'weekly_rate' => 0,
        ]);

        $emptyRecap = app(PayrollService::class)->recap($withoutAttendance, Carbon::parse('2026-11-01'));

        $this->assertSame(0, $emptyRecap['totals']['days']);
        $this->assertSame(5200000.0, $emptyRecap['totals']['base_pay']);
    }

    public function test_overtime_is_capped_at_the_admin_approved_hours(): void
    {
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02', 720);
        $this->approveOvertime($employee, '2026-11-02', 2);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(120, $recap['totals']['overtime_minutes']);
        $this->assertSame(60000.0, $recap['totals']['overtime_pay']);
        $this->assertSame(200000.0, $recap['totals']['base_pay']);
        $this->assertSame(260000.0, $recap['totals']['total_pay']);
    }

    public function test_overtime_without_approval_is_not_counted(): void
    {
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02', 720);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(0, $recap['totals']['overtime_minutes']);
        $this->assertSame(0.0, $recap['totals']['overtime_pay']);
        $this->assertSame(200000.0, $recap['totals']['total_pay']);
    }

    public function test_approval_time_does_not_shift_overtime_start(): void
    {
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02', 720);
        $this->approveOvertime($employee, '2026-11-02', 3, '2026-11-02 18:00:00');

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        // Absen 08:00–20:00: lembur dimulai saat jendela pulang terbuka
        // (16:00), tidak bergeser mengikuti waktu persetujuan (18:00), tetapi
        // tetap dibatasi 3 jam yang disetujui admin.
        $this->assertSame(180, $recap['totals']['overtime_minutes']);
    }

    public function test_retroactive_approval_after_check_out_counts_full_overtime(): void
    {
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02', 720);
        $this->approveOvertime($employee, '2026-11-02', 3, '2026-11-02 21:00:00');

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        // Persetujuan setelah absen pulang tetap menghitung lembur dari awal
        // jendela pulang (16:00) sampai pulang (20:00) = 4 jam, dibatasi 3 jam.
        $this->assertSame(180, $recap['totals']['overtime_minutes']);
    }

    public function test_sunday_work_is_paid_like_any_other_workday(): void
    {
        $employee = $this->employee();

        // 2026-11-01 adalah hari Minggu: 8 jam kerja (08:00 – 16:00).
        $this->attendance($employee, '2026-11-01', 480);
        $this->approveOvertime($employee, '2026-11-01', 8);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        // Minggu dihitung sebagai hari masuk dan mendapat gaji pokok harian.
        $this->assertSame(1, $recap['totals']['days']);
        $this->assertSame(200000.0, $recap['totals']['base_pay']);
        $this->assertTrue($recap['rows']->first()['is_paid_day']);

        // Lembur dimulai setelah jam kerja normal 8 jam (16:00). Pengajuan
        // disetujui 8 jam, sehingga rekap tetap memakai 8 jam yang disetujui.
        $this->assertSame(480, $recap['totals']['overtime_minutes']);
        $this->assertSame(240000.0, $recap['totals']['overtime_pay']);
        $this->assertSame(440000.0, $recap['totals']['total_pay']);
    }

    public function test_sunday_overtime_starts_after_the_normal_work_hours(): void
    {
        $employee = $this->employee();

        // 10 jam kerja (08:00 – 18:00) pada hari Minggu, lembur disetujui 2 jam.
        $this->attendance($employee, '2026-11-01', 600);
        $this->approveOvertime($employee, '2026-11-01', 2);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(1, $recap['totals']['days']);
        $this->assertSame(200000.0, $recap['totals']['base_pay']);

        // Sesi lembur 16:00 – 18:00 (pulang) = 120 menit.
        $this->assertSame(120, $recap['totals']['overtime_minutes']);
        $this->assertSame(60000.0, $recap['totals']['overtime_pay']);
        $this->assertSame(260000.0, $recap['totals']['total_pay']);
    }

    public function test_overtime_threshold_setting_does_not_delay_overtime_start(): void
    {
        $employee = $this->employee(['overtime_threshold_hours' => 10]);
        $this->attendance($employee, '2026-11-02', 570);
        $this->approveOvertime($employee, '2026-11-02', 3);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        // 08:00–17:30: lembur dimulai 16:00 (8 jam kerja normal). Meskipun
        // sesi hanya berjalan 90 menit sampai pulang, rekap memakai 3 jam
        // yang disetujui admin.
        $this->assertSame(180, $recap['totals']['overtime_minutes']);
        $this->assertSame(90000.0, $recap['totals']['overtime_pay']);
        $this->assertSame(200000.0, $recap['totals']['base_pay']);
        $this->assertSame(290000.0, $recap['totals']['total_pay']);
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
            'pay_mode' => SalarySetting::MODE_WEEKLY,
            'daily_rate' => 0,
            'weekly_rate' => 1000000,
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
        $this->assertSame(450000.0, $totals['total_pay']);
    }
}
