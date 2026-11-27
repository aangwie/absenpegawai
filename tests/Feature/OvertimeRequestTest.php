<?php

namespace Tests\Feature;

use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OvertimeRequestTest extends TestCase
{
    use RefreshDatabase;

    private function overtimeRequest(User $employee, string $status = OvertimeRequest::STATUS_PENDING): OvertimeRequest
    {
        return OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => '2026-11-29',
            'reason' => 'Menyelesaikan pekerjaan yang tertunda',
            'status' => $status,
        ]);
    }

    public function test_employee_can_request_sunday_overtime(): void
    {
        $employee = User::factory()->create();
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.lembur.store'), [
            'requested_date' => '2026-11-29',
            'reason' => 'Menyelesaikan pekerjaan produksi yang tertunda',
        ]);

        $response->assertRedirect(route('pegawai.lembur'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('overtime_requests', [
            'user_id' => $employee->id,
            'status' => OvertimeRequest::STATUS_PENDING,
        ]);
    }

    public function test_non_sunday_request_is_rejected(): void
    {
        $employee = User::factory()->create();
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.lembur.store'), [
            'requested_date' => '2026-11-28',
            'reason' => 'Menyelesaikan pekerjaan produksi yang tertunda',
        ]);

        $response->assertSessionHasErrors('requested_date');
        $this->assertDatabaseCount('overtime_requests', 0);
    }

    public function test_request_date_cannot_be_in_the_past(): void
    {
        $employee = User::factory()->create();
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.lembur.store'), [
            'requested_date' => '2026-11-15',
            'reason' => 'Menyelesaikan pekerjaan produksi yang tertunda',
        ]);

        $response->assertSessionHasErrors('requested_date');
        $this->assertDatabaseCount('overtime_requests', 0);
    }

    public function test_duplicate_pending_request_is_rejected(): void
    {
        $employee = User::factory()->create();
        $this->overtimeRequest($employee);
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.lembur.store'), [
            'requested_date' => '2026-11-29',
            'reason' => 'Menyelesaikan pekerjaan produksi yang tertunda',
        ]);

        $response->assertSessionHasErrors('requested_date');
        $this->assertDatabaseCount('overtime_requests', 1);
    }

    public function test_rejected_request_can_be_submitted_again(): void
    {
        $employee = User::factory()->create();
        $this->overtimeRequest($employee, OvertimeRequest::STATUS_REJECTED);
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.lembur.store'), [
            'requested_date' => '2026-11-29',
            'reason' => 'Alasan baru setelah ditolak sebelumnya',
        ]);

        $response->assertRedirect(route('pegawai.lembur'));
        $this->assertDatabaseCount('overtime_requests', 1);
        $this->assertDatabaseHas('overtime_requests', [
            'user_id' => $employee->id,
            'status' => OvertimeRequest::STATUS_PENDING,
            'reason' => 'Alasan baru setelah ditolak sebelumnya',
        ]);
    }

    public function test_employee_can_cancel_own_pending_request(): void
    {
        $employee = User::factory()->create();
        $request = $this->overtimeRequest($employee);

        $response = $this->actingAs($employee)->delete(route('pegawai.lembur.destroy', $request));

        $response->assertRedirect(route('pegawai.lembur'));
        $this->assertDatabaseMissing('overtime_requests', ['id' => $request->id]);
    }

    public function test_employee_cannot_cancel_another_employees_request(): void
    {
        $employee = User::factory()->create();
        $other = User::factory()->create();
        $request = $this->overtimeRequest($other);

        $this->actingAs($employee)
            ->delete(route('pegawai.lembur.destroy', $request))
            ->assertForbidden();

        $this->assertDatabaseHas('overtime_requests', ['id' => $request->id]);
    }

    public function test_admin_can_approve_request(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $request = $this->overtimeRequest($employee);

        $response = $this->actingAs($admin)->post(route('admin.lembur.approve', $request), [
            'admin_note' => 'Disetujui, jangan lupa absen.',
        ]);

        $response->assertSessionHas('success');
        $request->refresh();
        $this->assertSame(OvertimeRequest::STATUS_APPROVED, $request->status);
        $this->assertSame($admin->id, $request->reviewed_by);
        $this->assertNotNull($request->reviewed_at);
        $this->assertSame('Disetujui, jangan lupa absen.', $request->admin_note);
    }

    public function test_admin_can_reject_request(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $request = $this->overtimeRequest($employee);

        $response = $this->actingAs($admin)->post(route('admin.lembur.reject', $request), [
            'admin_note' => 'Beban kerja belum perlu lembur.',
        ]);

        $response->assertSessionHas('success');
        $this->assertSame(OvertimeRequest::STATUS_REJECTED, $request->fresh()->status);
    }

    public function test_processed_request_cannot_be_approved_again(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $request = $this->overtimeRequest($employee, OvertimeRequest::STATUS_APPROVED);

        $response = $this->actingAs($admin)->post(route('admin.lembur.approve', $request));

        $response->assertSessionHas('error');
    }
}
