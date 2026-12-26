<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Geotag;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\SalarySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function employee(array $setting = []): User
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);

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

    private function tokenFor(User $user, string $device = 'phpunit'): string
    {
        return $user->createToken($device)->plainTextToken;
    }

    /**
     * Pengajuan lembur disetujui + absen masuk, sehingga sesi lembur berjalan.
     */
    private function runningOvertime(
        User $employee,
        float $hours,
        string $date = '2026-11-23',
    ): OvertimeRequest {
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

    public function test_employee_can_login_and_receive_token(): void
    {
        $employee = $this->employee();

        $response = $this->postJson('/api/login', [
            'email' => $employee->email,
            'password' => 'password',
            'device_name' => 'phpunit',
        ]);

        $response->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $employee->id)
            ->assertJsonPath('user.role', User::ROLE_EMPLOYEE);

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_admin_cannot_login_through_android_api(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertStatus(422)->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_inactive_employee_cannot_login(): void
    {
        $employee = $this->employee();
        $employee->forceFill(['is_active' => false])->save();

        $this->postJson('/api/login', [
            'email' => $employee->email,
            'password' => 'password',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_dashboard_requires_a_valid_token(): void
    {
        $this->getJson('/api/dashboard')->assertUnauthorized();

        $this->getJson('/api/dashboard', [
            'Authorization' => 'Bearer token-palsu',
        ])->assertUnauthorized();
    }

    public function test_authenticated_employee_can_read_dashboard(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));
        $employee = $this->employee();

        $this->getJson('/api/dashboard', [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
        ])->assertOk()
            ->assertJsonPath('today', '2026-11-23')
            ->assertJsonStructure([
                'today',
                'today_label',
                'schedule' => ['check_in_window', 'check_out_window'],
                'month_recap' => ['days', 'worked_label', 'overtime_label', 'leave_days', 'leave_pending'],
                'last_six_days',
            ]);
    }

    /**
     * Kartu "Ijin" pada beranda Android memakai hitungan hari ijin disetujui
     * pada bulan berjalan (dipotong pada batas bulan) + jumlah pengajuan yang
     * masih menunggu persetujuan.
     */
    public function test_dashboard_reports_leave_days_for_the_current_month(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));
        $employee = $this->employee();

        LeaveRequest::create([
            'user_id' => $employee->id,
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-21',
            'reason' => 'Keperluan keluarga di luar kota',
            'status' => LeaveRequest::STATUS_APPROVED,
        ]);

        // Ijin lintas bulan: hanya 1 & 2 November yang dihitung.
        LeaveRequest::create([
            'user_id' => $employee->id,
            'type' => LeaveRequest::TYPE_CUTI,
            'start_date' => '2026-10-30',
            'end_date' => '2026-11-02',
            'reason' => 'Cuti tahunan bersama keluarga',
            'status' => LeaveRequest::STATUS_APPROVED,
        ]);

        // Pengajuan yang belum disetujui tidak menambah hari ijin.
        LeaveRequest::create([
            'user_id' => $employee->id,
            'type' => LeaveRequest::TYPE_SAKIT,
            'start_date' => '2026-11-26',
            'end_date' => '2026-11-27',
            'reason' => 'Demam dan harus istirahat di rumah',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        $this->getJson('/api/dashboard', [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
        ])->assertOk()
            ->assertJsonPath('month_recap.leave_days', 4)
            ->assertJsonPath('month_recap.leave_pending', 1)
            ->assertJsonPath('pending_leaves', 1);
    }

    public function test_employee_can_check_in_from_android(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 08:05:00'));
        $employee = $this->employee();

        $this->post('/api/attendance/check-in', [
            'photo' => UploadedFile::fake()->image('masuk.jpg', 300, 300),
            'latitude' => -6.2000000,
            'longitude' => 106.8166667,
            'accuracy' => 12.5,
            'address' => 'Jl. Medan Merdeka Barat, Jakarta Pusat',
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ])->assertCreated()
            ->assertJsonPath('attendance.check_in_time', '08:05')
            ->assertJsonPath('attendance.check_in_location.latitude', -6.2)
            ->assertJsonPath('attendance.check_in_location.address', 'Jl. Medan Merdeka Barat, Jakarta Pusat');

        $attendance = Attendance::firstOrFail();
        $this->assertSame('2026-11-23', $attendance->work_date->toDateString());
        Storage::disk('public')->assertExists($attendance->check_in_photo);

        $this->assertDatabaseHas('geotags', [
            'geotaggable_type' => Attendance::class,
            'geotaggable_id' => $attendance->id,
            'kind' => Geotag::KIND_CHECK_IN,
            'address' => 'Jl. Medan Merdeka Barat, Jakarta Pusat',
        ]);
    }

    public function test_check_in_requires_location_coordinates(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 08:05:00'));
        $employee = $this->employee();

        $this->post('/api/attendance/check-in', [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->assertDatabaseCount('attendances', 0);
        $this->assertDatabaseCount('geotags', 0);
    }

    public function test_check_in_rejects_out_of_range_coordinates(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 08:05:00'));
        $employee = $this->employee();

        $this->post('/api/attendance/check-in', [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
            'latitude' => 200,
            'longitude' => 500,
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_check_in_requires_photo(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 08:05:00'));
        $employee = $this->employee();

        $this->postJson('/api/attendance/check-in', [
            'latitude' => -6.2,
            'longitude' => 106.8,
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
        ])->assertStatus(422)->assertJsonValidationErrors('photo');
    }

    public function test_check_in_outside_window_is_rejected(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 12:00:00'));
        $employee = $this->employee();

        $this->post('/api/attendance/check-in', [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
            'latitude' => -6.2,
            'longitude' => 106.8,
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ])->assertStatus(422)->assertJsonValidationErrors('photo');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_employee_can_check_out_after_work_hours(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));
        $employee = $this->employee();
        $headers = [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ];

        $this->post('/api/attendance/check-in', [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
            'latitude' => -6.2000000,
            'longitude' => 106.8166667,
        ], $headers)->assertCreated();

        $this->travelTo(Carbon::parse('2026-11-23 16:30:00'));

        $this->post('/api/attendance/check-out', [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
            'note' => 'Selesai tepat waktu',
            'latitude' => -6.2100000,
            'longitude' => 106.8200000,
            'accuracy' => 8,
        ], $headers)->assertOk()
            ->assertJsonPath('attendance.check_out_time', '16:30')
            ->assertJsonPath('attendance.worked_minutes', 510)
            ->assertJsonPath('attendance.check_out_location.latitude', -6.21);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $employee->id,
            'worked_minutes' => 510,
            'note' => 'Selesai tepat waktu',
        ]);

        // Dua geotag: absen masuk & absen pulang.
        $this->assertDatabaseCount('geotags', 2);
        $this->assertDatabaseHas('geotags', [
            'kind' => Geotag::KIND_CHECK_OUT,
            'latitude' => -6.2100000,
        ]);
    }

    public function test_employee_can_submit_and_cancel_overtime_request(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));
        $employee = $this->employee();
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($employee)];

        $id = $this->postJson('/api/overtime', [
            'requested_date' => '2026-11-25',
            'reason' => 'Menyelesaikan laporan bulanan',
        ], $headers)->assertCreated()
            ->assertJsonPath('data.status', OvertimeRequest::STATUS_PENDING)
            ->json('data.id');

        $this->deleteJson("/api/overtime/{$id}", [], $headers)->assertOk();

        $this->assertDatabaseCount('overtime_requests', 0);
    }

    public function test_overtime_reason_must_be_at_least_ten_characters(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));
        $employee = $this->employee();

        $this->postJson('/api/overtime', [
            'requested_date' => '2026-11-25',
            'reason' => 'pendek',
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
        ])->assertStatus(422)->assertJsonValidationErrors('reason');
    }

    public function test_recap_endpoint_returns_monthly_totals(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));
        $employee = $this->employee();

        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => '2026-11-20',
            'check_in_at' => Carbon::parse('2026-11-20 08:00:00'),
            'check_out_at' => Carbon::parse('2026-11-20 17:00:00'),
            'worked_minutes' => 540,
        ]);

        $this->getJson('/api/recap?month=2026-11', [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
        ])->assertOk()
            ->assertJsonPath('month', '2026-11')
            ->assertJsonPath('totals.days', 1)
            ->assertJsonPath('totals.worked_minutes', 540)
            ->assertJsonCount(1, 'rows');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $employee = $this->employee();
        $token = $this->tokenFor($employee);

        $this->postJson('/api/logout', [], [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Guard cache harus dibersihkan agar permintaan berikutnya benar-benar
        // memakai token baru (bukan hasil autentikasi yang di-cache).
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/me', [
            'Authorization' => 'Bearer '.$token,
        ])->assertUnauthorized();
    }

    public function test_admin_token_cannot_access_employee_endpoints(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $this->getJson('/api/dashboard', [
            'Authorization' => 'Bearer '.$this->tokenFor($admin),
        ])->assertForbidden();
    }

    public function test_finishing_overtime_stores_location_geotag(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 20:00:00'));
        $employee = $this->employee();
        $overtime = $this->runningOvertime($employee, 3);
        $headers = [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ];

        $this->post("/api/overtime/{$overtime->id}/finish", [
            'photo' => UploadedFile::fake()->image('bukti.jpg'),
            'latitude' => -6.1753924,
            'longitude' => 106.8271528,
            'accuracy' => 6.5,
            'address' => 'Gambir, Jakarta Pusat',
        ], $headers)->assertOk()
            ->assertJsonPath('data.overtime_location.address', 'Gambir, Jakarta Pusat');

        $this->assertDatabaseHas('geotags', [
            'geotaggable_type' => OvertimeRequest::class,
            'geotaggable_id' => $overtime->id,
            'kind' => Geotag::KIND_OVERTIME_FINISH,
            'address' => 'Gambir, Jakarta Pusat',
        ]);
    }

    public function test_finishing_overtime_early_keeps_approved_hours_in_recap(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 17:00:00'));
        $employee = $this->employee();
        $overtime = $this->runningOvertime($employee, 3);
        $headers = [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ];

        $this->post("/api/overtime/{$overtime->id}/finish", [
            'photo' => UploadedFile::fake()->image('bukti.jpg'),
            'latitude' => -6.1753924,
            'longitude' => 106.8271528,
            'accuracy' => 6.5,
        ], $headers)->assertOk()
            ->assertJsonPath('data.session_state', OvertimeRequest::SESSION_ENDED)
            ->assertJsonPath('data.overtime_ended_time', '17:00')
            ->assertJsonPath('data.paid_minutes', 180)
            ->assertJsonPath('data.paid_label', '3 jam');
    }

    public function test_finishing_overtime_requires_location(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 20:00:00'));
        $employee = $this->employee();
        $overtime = $this->runningOvertime($employee, 3);

        $this->post("/api/overtime/{$overtime->id}/finish", [
            'photo' => UploadedFile::fake()->image('bukti.jpg'),
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->assertDatabaseCount('geotags', 0);
    }

    public function test_progress_photo_stores_location_geotag(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));
        $employee = $this->employee();
        $overtime = $this->runningOvertime($employee, 3);

        $this->post("/api/overtime/{$overtime->id}/progress-photo", [
            'progress_photo' => UploadedFile::fake()->image('proses.jpg'),
            'latitude' => -6.2,
            'longitude' => 106.8,
            'accuracy' => 10,
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ])->assertCreated();

        $this->assertDatabaseHas('geotags', [
            'kind' => Geotag::KIND_OVERTIME_PROGRESS,
            'latitude' => -6.2,
        ]);
    }

    public function test_progress_photo_requires_location(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));
        $employee = $this->employee();
        $overtime = $this->runningOvertime($employee, 3);

        $this->post("/api/overtime/{$overtime->id}/progress-photo", [
            'progress_photo' => UploadedFile::fake()->image('proses.jpg'),
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->assertDatabaseCount('geotags', 0);
    }

    public function test_employee_can_submit_leave_request_from_android(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 09:00:00'));
        $employee = $this->employee();

        $this->postJson('/api/leaves', [
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-11-24',
            'end_date' => '2026-11-25',
            'reason' => 'Keperluan keluarga di luar kota',
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
        ])->assertCreated()
            ->assertJsonPath('data.type', LeaveRequest::TYPE_IZIN)
            ->assertJsonPath('data.status', LeaveRequest::STATUS_PENDING)
            ->assertJsonPath('data.days', 2);

        $this->assertDatabaseHas('leave_requests', [
            'user_id' => $employee->id,
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-11-24 00:00:00',
            'end_date' => '2026-11-25 00:00:00',
        ]);
    }

    public function test_leave_request_requires_valid_dates_and_reason(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 09:00:00'));
        $employee = $this->employee();

        $this->postJson('/api/leaves', [
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-11-25',
            'end_date' => '2026-11-24',
            'reason' => 'sakit',
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['end_date', 'reason']);

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_leave_list_and_cancel_from_android(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 09:00:00'));
        $employee = $this->employee();
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($employee)];

        $id = $this->postJson('/api/leaves', [
            'type' => LeaveRequest::TYPE_CUTI,
            'start_date' => '2026-11-26',
            'end_date' => '2026-11-27',
            'reason' => 'Cuti tahunan bersama keluarga',
        ], $headers)->assertCreated()->json('data.id');

        $this->getJson('/api/leaves', $headers)
            ->assertOk()
            ->assertJsonPath('pending_count', 1)
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/leaves/{$id}", [], $headers)->assertOk();

        $this->assertDatabaseCount('leave_requests', 0);
    }

    public function test_employee_cannot_cancel_approved_leave_from_android(): void
    {
        $employee = $this->employee();
        $leave = LeaveRequest::create([
            'user_id' => $employee->id,
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-01',
            'reason' => 'Keperluan keluarga di luar kota',
            'status' => LeaveRequest::STATUS_APPROVED,
        ]);

        $this->deleteJson("/api/leaves/{$leave->id}", [], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
        ])->assertStatus(422);

        $this->assertDatabaseCount('leave_requests', 1);
    }

    public function test_leave_endpoints_require_authentication(): void
    {
        $this->getJson('/api/leaves')->assertUnauthorized();
        $this->postJson('/api/leaves', [])->assertUnauthorized();
    }

    /**
     * Aplikasi Android tidak boleh menampilkan gaji/upah, sehingga API juga
     * tidak boleh mengirimkan nominal apa pun.
     */
    public function test_api_does_not_expose_salary_or_pay_data(): void
    {
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));
        $employee = $this->employee();
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($employee)];

        $this->getJson('/api/me', $headers)
            ->assertOk()
            ->assertJsonMissingPath('user.salary_setting');

        $this->getJson('/api/dashboard', $headers)
            ->assertOk()
            ->assertJsonMissingPath('month_recap.total_pay')
            ->assertJsonMissingPath('month_recap.total_pay_label')
            ->assertJsonMissingPath('month_recap.base_pay')
            ->assertJsonMissingPath('month_recap.overtime_pay');

        $this->getJson('/api/recap?month=2026-11', $headers)
            ->assertOk()
            ->assertJsonMissingPath('setting')
            ->assertJsonMissingPath('totals.base_pay')
            ->assertJsonMissingPath('totals.overtime_pay')
            ->assertJsonMissingPath('totals.total_pay')
            ->assertJsonMissingPath('totals.total_pay_label');
    }
}
