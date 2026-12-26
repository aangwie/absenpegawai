<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\OvertimeRequest;
use App\Models\SalarySetting;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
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

    private function employeeWithSetting(): User
    {
        $employee = User::factory()->create();

        $employee->salarySetting()->create([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'monthly_rate' => 0,
            'weekly_rate' => 0,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        return $employee;
    }

    /**
     * Foto bukti lembur hasil jepretan kamera.
     */
    private function proofPhoto(): UploadedFile
    {
        return UploadedFile::fake()->image('bukti-lembur.jpg', 400, 400);
    }

    /**
     * Pengajuan lembur yang sudah disetujui beserta absen masuk pada hari itu.
     */
    private function runningOvertime(User $employee, float $hours, string $date = '2026-11-23'): OvertimeRequest
    {
        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => $date,
            'check_in_at' => $date.' 08:00:00',
            'worked_minutes' => 0,
        ]);

        return OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => $date,
            'reason' => 'Menyelesaikan pekerjaan produksi',
            'status' => OvertimeRequest::STATUS_APPROVED,
            'approved_hours' => $hours,
            'reviewed_at' => $date.' 07:00:00',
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

    public function test_employee_can_request_overtime_on_a_weekday(): void
    {
        $employee = User::factory()->create();
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.lembur.store'), [
            'requested_date' => '2026-11-27',
            'reason' => 'Menyelesaikan pekerjaan produksi yang tertunda',
        ]);

        $response->assertRedirect(route('pegawai.lembur'));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('overtime_requests', [
            'user_id' => $employee->id,
            'requested_date' => '2026-11-27 00:00:00',
            'status' => OvertimeRequest::STATUS_PENDING,
        ]);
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
            'approved_hours' => 3,
            'admin_note' => 'Disetujui, jangan lupa absen.',
        ]);

        $response->assertSessionHas('success');
        $request->refresh();
        $this->assertSame(OvertimeRequest::STATUS_APPROVED, $request->status);
        $this->assertSame(3.0, $request->approved_hours);
        $this->assertSame(180, $request->approvedMinutes());
        $this->assertSame($admin->id, $request->reviewed_by);
        $this->assertNotNull($request->reviewed_at);
        $this->assertSame('Disetujui, jangan lupa absen.', $request->admin_note);
    }

    public function test_approval_requires_approved_hours(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $request = $this->overtimeRequest($employee);

        $response = $this->actingAs($admin)->post(route('admin.lembur.approve', $request));

        $response->assertSessionHasErrors('approved_hours');
        $this->assertSame(OvertimeRequest::STATUS_PENDING, $request->fresh()->status);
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

        $response = $this->actingAs($admin)->post(route('admin.lembur.approve', $request), [
            'approved_hours' => 2,
        ]);

        $response->assertSessionHas('error');
    }

    public function test_overtime_session_starts_when_check_out_window_opens_regardless_of_approval_time(): void
    {
        $employee = $this->employeeWithSetting();

        $attendance = Attendance::create([
            'user_id' => $employee->id,
            'work_date' => '2026-11-23',
            'check_in_at' => '2026-11-23 06:00:00',
            'worked_minutes' => 0,
        ]);

        // Pengajuan dibuat pukul 12:00 dan disetujui sebelum jendela pulang
        // terbuka (14:00).
        $request = OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => '2026-11-23',
            'reason' => 'Menyelesaikan pekerjaan produksi',
            'status' => OvertimeRequest::STATUS_APPROVED,
            'approved_hours' => 2,
            'reviewed_at' => '2026-11-23 12:00:00',
        ]);

        $this->assertSame(
            '14:00',
            $request->sessionStartAt($attendance, $employee->salarySetting)->format('H:i')
        );
        $this->assertSame(
            '16:00',
            $request->sessionDeadlineAt($attendance, $employee->salarySetting)->format('H:i')
        );

        // Disetujui setelah jendela terbuka pun awal lembur tetap 14:00.
        $request->update(['reviewed_at' => '2026-11-23 15:30:00']);
        $fresh = $request->fresh();

        $this->assertSame(
            '14:00',
            $fresh->sessionStartAt($attendance, $employee->salarySetting)->format('H:i')
        );
        $this->assertSame(
            '16:00',
            $fresh->sessionDeadlineAt($attendance, $employee->salarySetting)->format('H:i')
        );
    }

    public function test_employee_can_end_overtime_early_and_recap_uses_approved_hours(): void
    {
        Storage::fake('public');

        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 3);

        // Sesi dimulai 16:00 (absen masuk 08:00 + 8 jam kerja) dan disetujui
        // 3 jam sampai 19:00, tetapi pegawai mengakhirinya pukul 17:00.
        $this->travelTo(Carbon::parse('2026-11-23 17:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.lembur.selesai', $request), [
            'photo' => $this->proofPhoto(),
        ]);

        $response->assertRedirect(route('pegawai.lembur'));
        $response->assertSessionHas('success');

        $request->refresh();
        $this->assertNotNull($request->overtime_ended_at);
        $this->assertSame('17:00', $request->overtime_ended_at->format('H:i'));
        $this->assertSame(180, $request->paidOvertimeMinutes());
        $this->assertNotNull($request->overtime_photo);
        Storage::disk('public')->assertExists($request->overtime_photo);

        // Absen pulang setelahnya: rekap tetap memakai 3 jam yang disetujui.
        $attendance = Attendance::firstOrFail();
        $attendance->update([
            'check_out_at' => '2026-11-23 22:00:00',
            'worked_minutes' => 840,
        ]);

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));

        $this->assertSame(180, $recap['totals']['overtime_minutes']);
        $this->assertSame(90000.0, $recap['totals']['overtime_pay']);
    }

    public function test_overtime_stops_automatically_at_the_approved_deadline(): void
    {
        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 2);

        $attendance = Attendance::firstOrFail();
        $attendance->update([
            'check_out_at' => '2026-11-23 23:00:00',
            'worked_minutes' => 900,
        ]);

        // 2 jam dari 16:00 berarti berakhir 18:00 walaupun pegawai pulang 23:00.
        $this->assertSame(120, $request->paidOvertimeMinutes());
        $this->assertSame(
            OvertimeRequest::SESSION_EXPIRED,
            $request->sessionState(null, null, Carbon::parse('2026-11-23 23:00:00'))
        );
    }

    public function test_finishing_after_the_deadline_records_the_deadline_time(): void
    {
        Storage::fake('public');

        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 23:30:00'));

        $this->actingAs($employee)
            ->post(route('pegawai.lembur.selesai', $request), ['photo' => $this->proofPhoto()])
            ->assertSessionHas('success');

        $request->refresh();
        $this->assertSame('21:00', $request->overtime_ended_at->format('H:i'));
        $this->assertSame(300, $request->paidOvertimeMinutes());
    }

    public function test_employee_cannot_end_overtime_before_the_session_starts(): void
    {
        Storage::fake('public');

        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 3);

        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $this->actingAs($employee)
            ->post(route('pegawai.lembur.selesai', $request), ['photo' => $this->proofPhoto()])
            ->assertSessionHas('error');

        $this->assertNull($request->fresh()->overtime_ended_at);
    }

    public function test_employee_cannot_end_another_employees_overtime(): void
    {
        $employee = $this->employeeWithSetting();
        $other = User::factory()->create();
        $request = $this->runningOvertime($other, 3);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));

        $this->actingAs($employee)
            ->post(route('pegawai.lembur.selesai', $request))
            ->assertForbidden();

        $this->assertNull($request->fresh()->overtime_ended_at);
    }

    public function test_overtime_page_shows_countdown_and_finish_button_while_running(): void
    {
        $employee = $this->employeeWithSetting();
        $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertSee('Sisa waktu lembur')
            ->assertSee('03:00:00')
            ->assertSee('Akhiri Lembur')
            ->assertSee('data-overtime-timer', false)
            ->assertSee('data-overtime-finish', false);
    }

    public function test_overtime_page_waits_for_check_in_before_showing_countdown(): void
    {
        $employee = $this->employeeWithSetting();

        OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => '2026-11-23',
            'reason' => 'Menyelesaikan pekerjaan produksi',
            'status' => OvertimeRequest::STATUS_APPROVED,
            'approved_hours' => 3,
            'reviewed_at' => '2026-11-23 07:00:00',
        ]);

        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertSee('Menunggu absen masuk')
            ->assertDontSee('data-overtime-finish', false);
    }

    public function test_overtime_page_waits_until_normal_work_hours_finish(): void
    {
        $employee = $this->employeeWithSetting();
        $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertSee('Lembur dimulai pukul 16:00')
            ->assertSee('Terpakai 0 mnt dari 5 jam')
            ->assertSee('Menunggu dimulai')
            ->assertSee('Tombol aktif otomatis saat waktu lembur dimulai pukul');
    }

    public function test_admin_overtime_page_shows_session_information(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = $this->employeeWithSetting();
        $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 20:00:00'));

        $this->actingAs($admin)
            ->get(route('admin.lembur.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Sesi 16:00')
            ->assertSee('Batas 5 jam');
    }

    public function test_admin_can_edit_a_pending_overtime_request(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $request = $this->overtimeRequest($employee);

        $response = $this->actingAs($admin)->put(route('admin.lembur.update', $request), [
            'requested_date' => '2026-11-30',
            'reason' => 'Alasan lembur yang sudah diperbaiki admin',
            'admin_note' => 'Tanggal digeser satu hari.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $request->refresh();
        $this->assertSame('2026-11-30', $request->requested_date->toDateString());
        $this->assertSame('Alasan lembur yang sudah diperbaiki admin', $request->reason);
        $this->assertSame('Tanggal digeser satu hari.', $request->admin_note);
        $this->assertSame(OvertimeRequest::STATUS_PENDING, $request->status);
        $this->assertNull($request->approved_hours);
    }

    public function test_editing_approved_hours_changes_the_overtime_pay(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        Attendance::firstOrFail()->update([
            'check_out_at' => '2026-11-23 23:00:00',
            'worked_minutes' => 900,
        ]);

        // Sesi 16:00 + 5 jam = 21:00, sehingga dibayar 5 jam.
        $this->assertSame(300, $request->paidOvertimeMinutes());

        $this->actingAs($admin)->put(route('admin.lembur.update', $request), [
            'requested_date' => '2026-11-23',
            'reason' => 'Menyelesaikan pekerjaan produksi',
            'approved_hours' => 2,
        ])->assertSessionHas('success');

        $this->assertSame(2.0, $request->fresh()->approved_hours);
        $this->assertSame(120, $request->fresh()->paidOvertimeMinutes());

        $recap = app(PayrollService::class)->recap($employee, Carbon::parse('2026-11-01'));
        $this->assertSame(120, $recap['totals']['overtime_minutes']);
        $this->assertSame(60000.0, $recap['totals']['overtime_pay']);
    }

    public function test_extending_approved_hours_restarts_an_expired_session(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        // Sesi berakhir otomatis pada batas lama (21:00).
        $this->travelTo(Carbon::parse('2026-11-23 23:30:00'));
        $this->actingAs($employee)->post(route('pegawai.lembur.selesai', $request), [
            'photo' => $this->proofPhoto(),
        ]);
        $this->assertSame('21:00', $request->fresh()->overtime_ended_at->format('H:i'));

        $this->actingAs($admin)->put(route('admin.lembur.update', $request), [
            'requested_date' => '2026-11-23',
            'reason' => 'Menyelesaikan pekerjaan produksi',
            'approved_hours' => 6,
        ])->assertSessionHas('success');

        $fresh = $request->fresh();
        $this->assertNull($fresh->overtime_ended_at);
        $this->assertSame(360, $fresh->paidOvertimeMinutes());
    }

    public function test_admin_cannot_edit_a_request_to_a_duplicate_date(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $request = $this->overtimeRequest($employee);

        OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => '2026-12-01',
            'reason' => 'Pengajuan lembur lain pada tanggal tersebut',
            'status' => OvertimeRequest::STATUS_PENDING,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.lembur.update', $request), [
            'requested_date' => '2026-12-01',
            'reason' => 'Menyelesaikan pekerjaan yang tertunda',
        ]);

        $response->assertSessionHasErrors('requested_date');
        $this->assertSame('2026-11-29', $request->fresh()->requested_date->toDateString());
    }

    public function test_admin_can_delete_an_overtime_request_and_employee_history_is_removed(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = $this->employeeWithSetting();

        OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => '2026-11-23',
            'reason' => 'Menyelesaikan laporan bulanan produksi',
            'status' => OvertimeRequest::STATUS_APPROVED,
            'approved_hours' => 3,
            'reviewed_at' => '2026-11-23 07:00:00',
        ]);

        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertSee('Menyelesaikan laporan bulanan produksi');

        $response = $this->actingAs($admin)
            ->delete(route('admin.lembur.destroy', $employee->overtimeRequests()->firstOrFail()));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseCount('overtime_requests', 0);

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertDontSee('Menyelesaikan laporan bulanan produksi')
            ->assertSee('Belum ada pengajuan lembur');
    }

    public function test_employee_cannot_edit_or_delete_overtime_requests(): void
    {
        $employee = User::factory()->create();
        $request = $this->overtimeRequest($employee);

        $this->actingAs($employee)
            ->put(route('admin.lembur.update', $request), [
                'requested_date' => '2026-11-30',
                'reason' => 'Mencoba mengubah pengajuan sendiri',
            ])
            ->assertForbidden();

        $this->actingAs($employee)
            ->delete(route('admin.lembur.destroy', $request))
            ->assertForbidden();

        $this->assertDatabaseHas('overtime_requests', ['id' => $request->id]);
    }

    public function test_admin_overtime_page_shows_edit_and_delete_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();
        $this->overtimeRequest($employee);

        $request = OvertimeRequest::firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.lembur.index'))
            ->assertOk()
            ->assertSee('Edit')
            ->assertSee('Hapus')
            ->assertSee('Simpan Perubahan')
            ->assertSee(route('admin.lembur.update', $request), false)
            ->assertSee(route('admin.lembur.destroy', $request), false);
    }

    public function test_finishing_overtime_requires_a_camera_photo(): void
    {
        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 20:00:00'));

        $this->actingAs($employee)
            ->post(route('pegawai.lembur.selesai', $request))
            ->assertSessionHasErrors('photo');

        $this->assertNull($request->fresh()->overtime_ended_at);
        $this->assertNull($request->fresh()->overtime_photo);
    }

    public function test_employee_cannot_submit_new_request_while_overtime_is_active(): void
    {
        $employee = $this->employeeWithSetting();
        $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));

        $this->actingAs($employee)
            ->post(route('pegawai.lembur.store'), [
                'requested_date' => '2026-11-25',
                'reason' => 'Menyelesaikan pekerjaan tambahan produksi',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('overtime_requests', [
            'user_id' => $employee->id,
            'requested_date' => '2026-11-25 00:00:00',
        ]);
    }

    public function test_submit_button_is_disabled_while_overtime_is_active(): void
    {
        $employee = $this->employeeWithSetting();
        $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertSee('Masih ada lembur yang belum diselesaikan')
            ->assertSee('Selesaikan Lembur Terlebih Dahulu')
            ->assertSee('data-overtime-request-submit disabled', false);
    }

    public function test_submit_button_is_enabled_after_overtime_is_finished(): void
    {
        Storage::fake('public');

        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 20:00:00'));
        $this->actingAs($employee)->post(route('pegawai.lembur.selesai', $request), [
            'photo' => $this->proofPhoto(),
        ]);

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertSee('Kirim Pengajuan')
            ->assertDontSee('data-overtime-request-submit disabled', false);
    }

    public function test_overtime_page_offers_camera_capture_without_file_upload(): void
    {
        $employee = $this->employeeWithSetting();
        $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertSee('Buka Kamera')
            ->assertSee('Foto bukti lembur wajib diambil')
            ->assertDontSee('Pilih Galeri')
            ->assertSee('capture="user"', false);
    }

    public function test_employee_can_capture_progress_photo_while_overtime_running(): void
    {
        Storage::fake('public');

        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));

        $this->actingAs($employee)
            ->post(route('pegawai.lembur.bukti', $request), [
                'progress_photo' => UploadedFile::fake()->image('proses-1.jpg', 400, 400),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $photo = $request->progressPhotos()->firstOrFail();

        $this->assertSame('18:00', $photo->timeLabel());
        Storage::disk('public')->assertExists($photo->photo);
        $this->assertSame(1, $request->progressPhotos()->count());
    }

    public function test_employee_can_capture_multiple_progress_photos(): void
    {
        Storage::fake('public');

        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));
        $this->actingAs($employee)->post(route('pegawai.lembur.bukti', $request), [
            'progress_photo' => UploadedFile::fake()->image('proses-1.jpg', 400, 400),
        ]);

        $this->travelTo(Carbon::parse('2026-11-23 18:30:00'));
        $this->actingAs($employee)->post(route('pegawai.lembur.bukti', $request), [
            'progress_photo' => UploadedFile::fake()->image('proses-2.jpg', 400, 400),
        ]);

        $photos = $request->progressPhotos()->get();

        $this->assertCount(2, $photos);
        $this->assertSame(['18:00', '18:30'], $photos->map->timeLabel()->all());

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertSee('Bukti proses lembur (2)');
    }

    public function test_progress_photo_requires_a_camera_file(): void
    {
        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));

        $this->actingAs($employee)
            ->post(route('pegawai.lembur.bukti', $request))
            ->assertSessionHasErrors('progress_photo');

        $this->assertSame(0, $request->progressPhotos()->count());
    }

    public function test_progress_photo_cannot_be_captured_before_the_session_starts(): void
    {
        Storage::fake('public');

        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $this->actingAs($employee)
            ->post(route('pegawai.lembur.bukti', $request), [
                'progress_photo' => UploadedFile::fake()->image('proses.jpg', 400, 400),
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, $request->progressPhotos()->count());
    }

    public function test_progress_photo_cannot_be_captured_by_another_employee(): void
    {
        Storage::fake('public');

        $employee = $this->employeeWithSetting();
        $other = User::factory()->create();
        $request = $this->runningOvertime($other, 5);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));

        $this->actingAs($employee)
            ->post(route('pegawai.lembur.bukti', $request), [
                'progress_photo' => UploadedFile::fake()->image('proses.jpg', 400, 400),
            ])
            ->assertForbidden();

        $this->assertSame(0, $request->progressPhotos()->count());
    }

    public function test_overtime_page_shows_progress_photo_form_while_running(): void
    {
        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertSee('Ambil Bukti Proses Lembur')
            ->assertSee('Simpan Foto Proses')
            ->assertSee('data-overtime-progress-panel', false)
            ->assertSee(route('pegawai.lembur.bukti', $request), false);
    }

    public function test_progress_photo_form_is_hidden_before_session_starts(): void
    {
        $employee = $this->employeeWithSetting();
        $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertDontSee('data-overtime-progress-panel', false);
    }

    public function test_admin_sees_progress_photos_of_an_overtime_request(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));
        $this->actingAs($employee)->post(route('pegawai.lembur.bukti', $request), [
            'progress_photo' => UploadedFile::fake()->image('proses.jpg', 400, 400),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.lembur.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('Bukti proses (1)');
    }

    public function test_deleting_overtime_request_removes_progress_photo_files(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));
        $this->actingAs($employee)->post(route('pegawai.lembur.bukti', $request), [
            'progress_photo' => UploadedFile::fake()->image('proses.jpg', 400, 400),
        ]);

        $path = $request->progressPhotos()->firstOrFail()->photo;
        Storage::disk('public')->assertExists($path);

        $this->actingAs($admin)->delete(route('admin.lembur.destroy', $request));

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseCount('overtime_progress_photos', 0);
    }

    public function test_overtime_page_hides_finish_button_after_session_ended(): void
    {
        Storage::fake('public');

        $employee = $this->employeeWithSetting();
        $request = $this->runningOvertime($employee, 5);

        $this->travelTo(Carbon::parse('2026-11-23 20:00:00'));
        $this->actingAs($employee)->post(route('pegawai.lembur.selesai', $request), [
            'photo' => $this->proofPhoto(),
        ]);

        $this->actingAs($employee)
            ->get(route('pegawai.lembur'))
            ->assertOk()
            ->assertSee('Lembur diakhiri pukul 20:00')
            ->assertDontSee('data-overtime-finish', false)
            ->assertDontSee('data-overtime-timer', false);
    }
}
