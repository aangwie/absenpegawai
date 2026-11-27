<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\SalarySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_open_dashboard_attendance_and_overtime_pages(): void
    {
        $employee = User::factory()->create();
        $employee->salarySetting()->create([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
        ]);

        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => now()->toDateString(),
            'check_in_at' => now()->copy()->setTime(8, 0),
            'worked_minutes' => 0,
        ]);

        $this->actingAs($employee)->get(route('pegawai.dashboard'))->assertOk()->assertSee('6 hari terakhir');
        $this->actingAs($employee)->get(route('pegawai.absensi'))->assertOk()->assertSee('Riwayat bulan ini');
        $this->actingAs($employee)->get(route('pegawai.lembur'))->assertOk()->assertSee('Ajukan masuk hari Minggu');
    }

    public function test_employee_only_sees_their_own_attendance_history(): void
    {
        $employee = User::factory()->create();
        $other = User::factory()->create(['name' => 'Pegawai Lain']);

        Attendance::create([
            'user_id' => $other->id,
            'work_date' => now()->toDateString(),
            'check_in_at' => now()->copy()->setTime(8, 0),
            'worked_minutes' => 0,
        ]);

        $this->actingAs($employee)
            ->get(route('pegawai.absensi'))
            ->assertOk()
            ->assertDontSee('Pegawai Lain');
    }

    public function test_employee_dashboard_and_attendance_page_hide_salary_information(): void
    {
        $employee = User::factory()->create();
        $employee->salarySetting()->create([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
        ]);

        $this->actingAs($employee)
            ->get(route('pegawai.dashboard'))
            ->assertOk()
            ->assertDontSee('Estimasi gaji')
            ->assertDontSee('Gaji Anda')
            ->assertDontSee('Gaji pokok')
            ->assertDontSee('Upah lembur')
            ->assertDontSee('Setara');

        $this->actingAs($employee)
            ->get(route('pegawai.absensi'))
            ->assertOk()
            ->assertDontSee('Ringkasan bulan ini')
            ->assertDontSee('Gaji pokok')
            ->assertDontSee('Setara per jam');

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertDontSee('Gaji pokok')
            ->assertDontSee('Upah lembur')
            ->assertDontSee('Setara');
    }
}
