<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Geotag;
use App\Models\LeaveRequest;
use App\Models\OvertimeProgressPhoto;
use App\Models\OvertimeRequest;
use App\Models\SalarySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeePurgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_employee_removes_all_history_and_photos(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $employee->salarySetting()->create(SalarySetting::defaultAttributes());

        $attendance = Attendance::create([
            'user_id' => $employee->id,
            'work_date' => '2026-11-02',
            'check_in_at' => '2026-11-02 08:00:00',
            'check_in_photo' => 'attendance/2026/11/masuk.jpg',
            'check_out_at' => '2026-11-02 17:00:00',
            'check_out_photo' => 'attendance/2026/11/pulang.jpg',
            'worked_minutes' => 540,
        ]);

        $attendance->geotags()->create([
            'kind' => Geotag::KIND_CHECK_IN,
            'latitude' => -6.2,
            'longitude' => 106.8,
            'captured_at' => '2026-11-02 08:00:00',
        ]);

        $overtime = OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => '2026-11-03',
            'reason' => 'Menyelesaikan pekerjaan produksi',
            'status' => OvertimeRequest::STATUS_APPROVED,
            'approved_hours' => 2,
            'reviewed_at' => '2026-11-03 09:00:00',
            'overtime_photo' => 'overtime/2026/11/bukti.jpg',
        ]);

        $overtime->geotags()->create([
            'kind' => Geotag::KIND_OVERTIME_FINISH,
            'latitude' => -6.2,
            'longitude' => 106.8,
            'captured_at' => '2026-11-03 19:00:00',
        ]);

        $progress = OvertimeProgressPhoto::create([
            'overtime_request_id' => $overtime->id,
            'photo' => 'overtime/progress/2026/11/proses.jpg',
            'taken_at' => '2026-11-03 18:00:00',
        ]);

        $progress->geotags()->create([
            'kind' => Geotag::KIND_OVERTIME_PROGRESS,
            'latitude' => -6.2,
            'longitude' => 106.8,
            'captured_at' => '2026-11-03 18:00:00',
        ]);

        LeaveRequest::create([
            'user_id' => $employee->id,
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-11-04',
            'end_date' => '2026-11-04',
            'reason' => 'Keperluan keluarga di luar kota',
            'status' => LeaveRequest::STATUS_APPROVED,
        ]);

        $employee->createToken('android');

        $photos = [
            'attendance/2026/11/masuk.jpg',
            'attendance/2026/11/pulang.jpg',
            'overtime/2026/11/bukti.jpg',
            'overtime/progress/2026/11/proses.jpg',
        ];

        foreach ($photos as $path) {
            Storage::disk('public')->put($path, 'dummy');
        }

        $this->actingAs($admin)
            ->delete(route('admin.pegawai.destroy', $employee))
            ->assertRedirect(route('admin.pegawai.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $employee->id]);
        $this->assertDatabaseCount('attendances', 0);
        $this->assertDatabaseCount('overtime_requests', 0);
        $this->assertDatabaseCount('overtime_progress_photos', 0);
        $this->assertDatabaseCount('leave_requests', 0);
        $this->assertDatabaseCount('salary_settings', 0);
        $this->assertDatabaseCount('geotags', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        foreach ($photos as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_other_employees_history_is_not_affected(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $removed = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $kept = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        Attendance::create([
            'user_id' => $kept->id,
            'work_date' => '2026-11-02',
            'check_in_at' => '2026-11-02 08:00:00',
            'worked_minutes' => 0,
        ]);

        $this->actingAs($admin)->delete(route('admin.pegawai.destroy', $removed));

        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('users', ['id' => $kept->id]);
    }

    public function test_admin_cannot_be_deleted_through_employee_route(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.pegawai.destroy', $other))
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $other->id]);
    }

    public function test_employee_cannot_delete_employees(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);
        $target = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($employee)
            ->delete(route('admin.pegawai.destroy', $target))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }

    public function test_employee_list_shows_delete_button(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($admin)
            ->get(route('admin.pegawai.index'))
            ->assertOk()
            ->assertSee(route('admin.pegawai.destroy', $employee), false)
            ->assertSee('SELURUH riwayatnya');
    }

    public function test_employee_form_has_password_view_toggle(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $response = $this->actingAs($admin)->get(route('admin.pegawai.edit', $employee));

        $response->assertOk();

        $html = $response->getContent();

        // Dua input password + tombol mata untuk masing-masing.
        $this->assertSame(2, substr_count($html, 'data-password-input'));
        $this->assertSame(2, substr_count($html, 'data-password-toggle'));
        $this->assertStringContainsString('data-target="password"', $html);
        $this->assertStringContainsString('data-target="password_confirmation"', $html);
    }
}
