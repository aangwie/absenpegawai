<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LeaveRequestTest extends TestCase
{
    use RefreshDatabase;

    private function employee(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    private function leaveRequest(User $employee, array $attributes = []): LeaveRequest
    {
        return LeaveRequest::create(array_merge([
            'user_id' => $employee->id,
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-11-30',
            'end_date' => '2026-11-30',
            'reason' => 'Keperluan keluarga di luar kota',
            'status' => LeaveRequest::STATUS_PENDING,
        ], $attributes));
    }

    public function test_employee_can_submit_leave_request(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 09:00:00'));
        $employee = $this->employee();

        $response = $this->actingAs($employee)->post(route('pegawai.izin.store'), [
            'type' => LeaveRequest::TYPE_SAKIT,
            'start_date' => '2026-11-24',
            'end_date' => '2026-11-25',
            'reason' => 'Demam dan perlu istirahat di rumah',
        ]);

        $response->assertRedirect(route('pegawai.izin'));
        $response->assertSessionHas('success');

        $leave = LeaveRequest::firstOrFail();
        $this->assertSame($employee->id, $leave->user_id);
        $this->assertSame(LeaveRequest::TYPE_SAKIT, $leave->type);
        $this->assertSame(LeaveRequest::STATUS_PENDING, $leave->status);
        $this->assertSame(2, $leave->daysCount());
    }

    public function test_leave_end_date_cannot_be_before_start_date(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 09:00:00'));
        $employee = $this->employee();

        $response = $this->actingAs($employee)->post(route('pegawai.izin.store'), [
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-11-25',
            'end_date' => '2026-11-24',
            'reason' => 'Keperluan keluarga di luar kota',
        ]);

        $response->assertSessionHasErrors('end_date');
        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_leave_start_date_cannot_be_in_the_past(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 09:00:00'));
        $employee = $this->employee();

        $response = $this->actingAs($employee)->post(route('pegawai.izin.store'), [
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-21',
            'reason' => 'Keperluan keluarga di luar kota',
        ]);

        $response->assertSessionHasErrors('start_date');
        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_leave_reason_must_be_at_least_ten_characters(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 09:00:00'));
        $employee = $this->employee();

        $response = $this->actingAs($employee)->post(route('pegawai.izin.store'), [
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-11-24',
            'end_date' => '2026-11-24',
            'reason' => 'sakit',
        ]);

        $response->assertSessionHasErrors('reason');
        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_overlapping_leave_request_is_rejected(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 09:00:00'));
        $employee = $this->employee();
        $this->leaveRequest($employee, [
            'start_date' => '2026-11-24',
            'end_date' => '2026-11-26',
        ]);

        $response = $this->actingAs($employee)->post(route('pegawai.izin.store'), [
            'type' => LeaveRequest::TYPE_CUTI,
            'start_date' => '2026-11-26',
            'end_date' => '2026-11-27',
            'reason' => 'Cuti tahunan bersama keluarga',
        ]);

        $response->assertSessionHasErrors('start_date');
        $this->assertDatabaseCount('leave_requests', 1);
    }

    public function test_rejected_leave_does_not_block_a_new_request(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 09:00:00'));
        $employee = $this->employee();
        $this->leaveRequest($employee, [
            'start_date' => '2026-11-24',
            'end_date' => '2026-11-24',
            'status' => LeaveRequest::STATUS_REJECTED,
        ]);

        $this->actingAs($employee)->post(route('pegawai.izin.store'), [
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-11-24',
            'end_date' => '2026-11-24',
            'reason' => 'Keperluan keluarga di luar kota',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('leave_requests', 2);
    }

    public function test_employee_can_cancel_own_pending_request(): void
    {
        $employee = $this->employee();
        $leave = $this->leaveRequest($employee);

        $this->actingAs($employee)
            ->delete(route('pegawai.izin.destroy', $leave))
            ->assertRedirect(route('pegawai.izin'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_employee_cannot_cancel_another_employees_request(): void
    {
        $owner = $this->employee();
        $other = $this->employee();
        $leave = $this->leaveRequest($owner);

        $this->actingAs($other)
            ->delete(route('pegawai.izin.destroy', $leave))
            ->assertForbidden();

        $this->assertDatabaseCount('leave_requests', 1);
    }

    public function test_processed_request_cannot_be_cancelled(): void
    {
        $employee = $this->employee();
        $leave = $this->leaveRequest($employee, ['status' => LeaveRequest::STATUS_APPROVED]);

        $this->actingAs($employee)
            ->delete(route('pegawai.izin.destroy', $leave))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('leave_requests', 1);
    }

    public function test_admin_can_approve_leave_request(): void
    {
        $employee = $this->employee();
        $admin = $this->admin();
        $leave = $this->leaveRequest($employee);

        $this->actingAs($admin)
            ->post(route('admin.izin.approve', $leave), ['admin_note' => 'Disetujui'])
            ->assertSessionHas('success');

        $leave->refresh();
        $this->assertSame(LeaveRequest::STATUS_APPROVED, $leave->status);
        $this->assertSame($admin->id, $leave->reviewed_by);
        $this->assertNotNull($leave->reviewed_at);
    }

    public function test_admin_can_reject_leave_request(): void
    {
        $employee = $this->employee();
        $admin = $this->admin();
        $leave = $this->leaveRequest($employee);

        $this->actingAs($admin)
            ->post(route('admin.izin.reject', $leave), ['admin_note' => 'Beban kerja tinggi'])
            ->assertSessionHas('success');

        $leave->refresh();
        $this->assertSame(LeaveRequest::STATUS_REJECTED, $leave->status);
        $this->assertSame('Beban kerja tinggi', $leave->admin_note);
    }

    public function test_processed_request_cannot_be_approved_again(): void
    {
        $employee = $this->employee();
        $admin = $this->admin();
        $leave = $this->leaveRequest($employee, ['status' => LeaveRequest::STATUS_REJECTED]);

        $this->actingAs($admin)
            ->post(route('admin.izin.approve', $leave))
            ->assertSessionHas('error');

        $this->assertSame(LeaveRequest::STATUS_REJECTED, $leave->refresh()->status);
    }

    public function test_employee_cannot_open_admin_leave_page(): void
    {
        $this->actingAs($this->employee())
            ->get(route('admin.izin.index'))
            ->assertForbidden();
    }

    public function test_approved_leave_is_shown_on_employee_dashboard(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 09:00:00'));
        $employee = $this->employee();
        $this->leaveRequest($employee, [
            'start_date' => '2026-11-22',
            'end_date' => '2026-11-22',
            'type' => LeaveRequest::TYPE_IZIN,
            'status' => LeaveRequest::STATUS_APPROVED,
        ]);

        $this->actingAs($employee)
            ->get(route('pegawai.dashboard'))
            ->assertOk()
            ->assertSee('Ijin');
    }
}
