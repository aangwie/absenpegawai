<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\OvertimeRequest;
use App\Models\SalarySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TableFilterTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function employee(string $name): User
    {
        $employee = User::factory()->create([
            'name' => $name,
            'email' => Str::slug($name).'@absen.test',
            'employee_code' => 'PGW-'.strtoupper(substr(md5($name), 0, 6)),
        ]);
        $employee->salarySetting()->create([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
        ]);

        return $employee;
    }

    private function attendance(User $employee, string $date, string $note): Attendance
    {
        return Attendance::create([
            'user_id' => $employee->id,
            'work_date' => $date,
            'check_in_at' => $date.' 08:00:00',
            'check_out_at' => $date.' 16:00:00',
            'worked_minutes' => 480,
            'note' => $note,
        ]);
    }

    public function test_employee_table_supports_search_and_slice_data(): void
    {
        $admin = $this->admin();
        $this->employee('Budi Santoso');
        $this->employee('Siti Aminah');

        // Nama dan email eksplisit agar pencarian "Budi" tidak ikut
        // mencocokkan data acak Faker.
        User::factory()->count(10)->sequence(fn ($sequence) => [
            'name' => 'Karyawan Tambahan',
            'email' => 'tambahan'.$sequence->index.'@absen.test',
            'employee_code' => 'PGW-T'.$sequence->index,
        ])->create();

        $this->actingAs($admin)
            ->get(route('admin.pegawai.index', ['search' => 'Budi']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah')
            ->assertSee('1 pegawai ditemukan');

        $paginated = $this->actingAs($admin)->get(route('admin.pegawai.index', ['per_page' => 25]));
        $paginated->assertOk();
        $this->assertSame(25, $paginated->viewData('employees')->perPage());
        $this->assertCount(12, $paginated->viewData('employees')->items());

        $invalid = $this->actingAs($admin)->get(route('admin.pegawai.index', ['per_page' => 999]));
        $this->assertSame(10, $invalid->viewData('employees')->perPage());
    }

    public function test_attendance_monitoring_supports_search_and_slice_data(): void
    {
        $admin = $this->admin();
        $budi = $this->employee('Budi Santoso');
        $siti = $this->employee('Siti Aminah');

        $this->attendance($budi, '2026-11-02', 'Shift pagi');
        $this->attendance($siti, '2026-11-02', 'Shift siang');

        $search = $this->actingAs($admin)->get(route('admin.absensi.index', [
            'month' => '2026-11',
            'search' => 'Budi',
        ]));
        $search->assertOk();
        $this->assertSame(1, $search->viewData('attendances')->total());

        $byNote = $this->actingAs($admin)->get(route('admin.absensi.index', [
            'month' => '2026-11',
            'search' => 'Shift siang',
        ]));
        $this->assertSame(1, $byNote->viewData('attendances')->total());

        $perPage = $this->actingAs($admin)->get(route('admin.absensi.index', ['month' => '2026-11', 'per_page' => 50]));
        $this->assertSame(50, $perPage->viewData('attendances')->perPage());
        $this->assertSame(2, $perPage->viewData('attendances')->total());
    }

    public function test_overtime_table_supports_search_and_slice_data(): void
    {
        $admin = $this->admin();
        $budi = $this->employee('Budi Santoso');
        $siti = $this->employee('Siti Aminah');

        OvertimeRequest::create([
            'user_id' => $budi->id,
            'requested_date' => '2026-11-08',
            'reason' => 'Produksi akhir bulan',
            'status' => OvertimeRequest::STATUS_PENDING,
        ]);

        OvertimeRequest::create([
            'user_id' => $siti->id,
            'requested_date' => '2026-11-15',
            'reason' => 'Audit stok gudang',
            'status' => OvertimeRequest::STATUS_PENDING,
        ]);

        $byName = $this->actingAs($admin)->get(route('admin.lembur.index', ['status' => 'all', 'search' => 'Budi']));
        $byName->assertOk();
        $this->assertSame(1, $byName->viewData('requests')->total());

        $byReason = $this->actingAs($admin)->get(route('admin.lembur.index', ['status' => 'all', 'search' => 'Audit']));
        $this->assertSame(1, $byReason->viewData('requests')->total());

        $perPage = $this->actingAs($admin)->get(route('admin.lembur.index', ['status' => 'all', 'per_page' => 50]));
        $this->assertSame(50, $perPage->viewData('requests')->perPage());
        $this->assertSame(2, $perPage->viewData('requests')->total());
    }

    public function test_payroll_table_supports_search_and_slice_data(): void
    {
        $admin = $this->admin();
        $budi = $this->employee('Budi Santoso');
        $this->employee('Siti Aminah');

        $this->attendance($budi, '2026-11-02', 'Shift pagi');

        $search = $this->actingAs($admin)->get(route('admin.payroll.index', ['month' => '2026-11', 'search' => 'Budi']));
        $search->assertOk();
        $this->assertSame(1, $search->viewData('recaps')->total());

        $perPage = $this->actingAs($admin)->get(route('admin.payroll.index', ['month' => '2026-11', 'per_page' => 50]));
        $this->assertSame(50, $perPage->viewData('recaps')->perPage());
        $this->assertSame(2, $perPage->viewData('recaps')->total());
    }

    public function test_employee_history_table_supports_search_and_slice_data(): void
    {
        $employee = $this->employee('Budi Santoso');

        $this->attendance($employee, now()->toDateString(), 'Lembur produksi');
        $this->attendance($employee, now()->copy()->subDay()->toDateString(), 'Rapat pagi');

        $search = $this->actingAs($employee)->get(route('pegawai.absensi', ['search' => 'produksi']));
        $search->assertOk();
        $this->assertSame(1, $search->viewData('attendances')->total());

        $perPage = $this->actingAs($employee)->get(route('pegawai.absensi', ['per_page' => 50]));
        $this->assertSame(50, $perPage->viewData('attendances')->perPage());
        $this->assertSame(2, $perPage->viewData('attendances')->total());
    }
}
