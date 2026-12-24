<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\OvertimeRequest;
use App\Models\SalarySetting;
use App\Models\Setting;
use App\Models\User;
use App\Support\AttendanceSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceTest extends TestCase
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

    public function test_employee_can_check_in_with_photo_on_a_weekday(): void
    {
        Storage::fake('public');
        $employee = $this->employee();
        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk.jpg', 400, 400),
        ]);

        $response->assertRedirect(route('pegawai.absensi'));
        $response->assertSessionHas('success');

        $attendance = Attendance::firstOrFail();
        $this->assertSame($employee->id, $attendance->user_id);
        $this->assertSame('2026-11-23', $attendance->work_date->toDateString());
        $this->assertSame('08:00', $attendance->check_in_at->format('H:i'));
        Storage::disk('public')->assertExists($attendance->check_in_photo);
    }

    public function test_photo_is_required_for_check_in(): void
    {
        $employee = $this->employee();
        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), []);

        $response->assertSessionHasErrors('photo');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_employee_cannot_check_in_twice_on_the_same_day(): void
    {
        Storage::fake('public');
        $employee = $this->employee();
        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));

        $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        $response = $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk-2.jpg'),
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_sunday_check_in_is_allowed_without_overtime_request(): void
    {
        Storage::fake('public');
        $employee = $this->employee();
        $this->travelTo(Carbon::parse('2026-11-22 08:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('minggu.jpg'),
        ]);

        $response->assertRedirect(route('pegawai.absensi'));
        $response->assertSessionHas('success');

        $attendance = Attendance::firstOrFail();
        $this->assertSame('2026-11-22', $attendance->work_date->toDateString());
        $this->assertTrue($attendance->isSunday());
    }

    public function test_sunday_check_in_is_allowed_with_approved_request(): void
    {
        Storage::fake('public');
        $employee = $this->employee();
        $this->travelTo(Carbon::parse('2026-11-22 08:00:00'));

        OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => '2026-11-22',
            'reason' => 'Menyelesaikan pekerjaan mendesak',
            'status' => OvertimeRequest::STATUS_APPROVED,
            'approved_hours' => 8,
            'reviewed_at' => '2026-11-21 10:00:00',
        ]);

        $response = $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('minggu.jpg'),
        ]);

        $response->assertRedirect(route('pegawai.absensi'));
        $response->assertSessionHas('success');
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_check_out_calculates_worked_minutes(): void
    {
        Storage::fake('public');
        $employee = $this->employee();

        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        $this->travelTo(Carbon::parse('2026-11-23 16:30:00'));
        $response = $this->actingAs($employee)->post(route('pegawai.absensi.pulang'), [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
        ]);

        $response->assertRedirect(route('pegawai.absensi'));
        $attendance = Attendance::firstOrFail();
        $this->assertSame(510, $attendance->worked_minutes);
        $this->assertSame(0, $attendance->overtimeMinutes($employee->salarySetting));
        Storage::disk('public')->assertExists($attendance->check_out_photo);
    }

    public function test_overtime_is_counted_after_normal_working_hours_when_approved(): void
    {
        Storage::fake('public');
        $employee = $this->employee();

        OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => '2026-11-23',
            'reason' => 'Menyelesaikan pekerjaan mendesak',
            'status' => OvertimeRequest::STATUS_APPROVED,
            'approved_hours' => 3,
            'reviewed_at' => '2026-11-23 07:00:00',
        ]);

        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        $this->travelTo(Carbon::parse('2026-11-23 19:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.pulang'), [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
        ]);

        $attendance = Attendance::firstOrFail();
        $this->assertSame(660, $attendance->worked_minutes);
        // Masuk 08:00 + 8 jam kerja = jendela pulang/lembur terbuka 16:00.
        // Pulang 19:00 berarti 3 jam lembur (180 menit, sesuai batas approval).
        $this->assertSame(180, $attendance->overtimeMinutes($employee->salarySetting));
    }

    public function test_overtime_is_not_counted_without_admin_approval(): void
    {
        Storage::fake('public');
        $employee = $this->employee();

        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        $this->travelTo(Carbon::parse('2026-11-23 19:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.pulang'), [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
        ]);

        $attendance = Attendance::firstOrFail();
        $this->assertSame(660, $attendance->worked_minutes);
        $this->assertSame(0, $attendance->overtimeMinutes($employee->salarySetting));
    }

    public function test_check_in_is_rejected_outside_configured_window(): void
    {
        Storage::fake('public');
        Setting::put(AttendanceSchedule::KEY_CHECK_IN_START, '07:00');
        Setting::put(AttendanceSchedule::KEY_CHECK_IN_END, '08:00');
        $employee = $this->employee();
        $this->travelTo(Carbon::parse('2026-11-23 09:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('terlambat.jpg'),
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('07:00', (string) session('error'));
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_check_out_is_rejected_after_configured_window(): void
    {
        Storage::fake('public');
        Setting::put(AttendanceSchedule::KEY_CHECK_OUT_END, '17:00');
        $employee = $this->employee();

        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        $this->travelTo(Carbon::parse('2026-11-23 18:00:00'));
        $response = $this->actingAs($employee)->post(route('pegawai.absensi.pulang'), [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('17:00', (string) session('error'));
        $this->assertNull(Attendance::firstOrFail()->check_out_at);
    }

    public function test_employee_cannot_check_out_before_check_in(): void
    {
        Storage::fake('public');
        $employee = $this->employee();
        $this->travelTo(Carbon::parse('2026-11-23 16:00:00'));

        $response = $this->actingAs($employee)->post(route('pegawai.absensi.pulang'), [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_employee_cannot_check_out_twice(): void
    {
        Storage::fake('public');
        $employee = $this->employee();

        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        $this->travelTo(Carbon::parse('2026-11-23 16:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.pulang'), [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
        ]);

        $response = $this->actingAs($employee)->post(route('pegawai.absensi.pulang'), [
            'photo' => UploadedFile::fake()->image('pulang-2.jpg'),
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_check_out_is_blocked_until_normal_working_hours_are_reached(): void
    {
        Storage::fake('public');
        $employee = $this->employee();

        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        $this->travelTo(Carbon::parse('2026-11-23 12:00:00'));
        $response = $this->actingAs($employee)->post(route('pegawai.absensi.pulang'), [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('16:00', (string) session('error'));
        $this->assertNull(Attendance::firstOrFail()->check_out_at);
    }

    public function test_check_out_window_opens_after_work_hours_since_check_in(): void
    {
        Storage::fake('public');
        $employee = $this->employee();

        $this->travelTo(Carbon::parse('2026-11-23 06:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        // Masuk 06:00 + 8 jam kerja => jendela pulang terbuka 14:00 (bukan
        // menunggu jam absen pulang tetap 16:00).
        $this->travelTo(Carbon::parse('2026-11-23 13:59:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.pulang'), [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
        ])->assertSessionHas('error');
        $this->assertStringContainsString('14:00', (string) session('error'));

        $this->travelTo(Carbon::parse('2026-11-23 14:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.pulang'), [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
        ])->assertSessionHas('success');

        $attendance = Attendance::firstOrFail();
        $this->assertSame('14:00', $attendance->check_out_at->format('H:i'));
        $this->assertSame(480, $attendance->worked_minutes);
    }

    public function test_check_out_is_allowed_exactly_after_eight_hours(): void
    {
        Storage::fake('public');
        $employee = $this->employee();

        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));
        $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
        ]);

        $this->travelTo(Carbon::parse('2026-11-23 16:00:00'));
        $response = $this->actingAs($employee)->post(route('pegawai.absensi.pulang'), [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
        ]);

        $response->assertSessionHas('success');
        $this->assertSame(480, Attendance::firstOrFail()->worked_minutes);
    }

    public function test_attendance_page_disables_check_out_button_and_hides_gallery(): void
    {
        $employee = $this->employee();

        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));
        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => '2026-11-23',
            'check_in_at' => '2026-11-23 08:00:00',
            'worked_minutes' => 0,
        ]);

        $response = $this->actingAs($employee)->get(route('pegawai.absensi'));

        $response->assertOk()
            ->assertSee('Kirim Absen Pulang')
            ->assertSee('data-checkout-gate', false)
            ->assertSee('data-checkout-submit disabled', false)
            ->assertSee('Tombol aktif pukul')
            ->assertDontSee('Pilih Galeri')
            ->assertDontSee('Ringkasan bulan ini');

        // Setelah 8 jam, tombol kembali aktif saat halaman dimuat ulang.
        $this->travelTo(Carbon::parse('2026-11-23 16:30:00'));

        $this->actingAs($employee)
            ->get(route('pegawai.absensi'))
            ->assertOk()
            ->assertDontSee('data-checkout-submit disabled', false)
            ->assertSee('Absen pulang sudah bisa dilakukan.');
    }

    public function test_attendance_page_renders_completed_state_without_salary_summary(): void
    {
        $employee = $this->employee();
        $this->travelTo(Carbon::parse('2026-11-23 17:00:00'));

        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => '2026-11-23',
            'check_in_at' => '2026-11-23 08:00:00',
            'check_out_at' => '2026-11-23 16:30:00',
            'worked_minutes' => 510,
        ]);

        $this->actingAs($employee)
            ->get(route('pegawai.absensi'))
            ->assertOk()
            ->assertSee('Absensi hari ini sudah lengkap')
            ->assertDontSee('Ringkasan bulan ini')
            ->assertDontSee('Pilih Galeri')
            ->assertDontSee('Gaji pokok');
    }

    public function test_attendance_page_renders_check_in_form_without_gallery_button(): void
    {
        $employee = $this->employee();
        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));

        $this->actingAs($employee)
            ->get(route('pegawai.absensi'))
            ->assertOk()
            ->assertSee('Kirim Absen Masuk')
            ->assertSee('Buka Kamera')
            ->assertDontSee('Pilih Galeri');
    }
}
