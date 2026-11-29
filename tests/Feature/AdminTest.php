<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Geotag;
use App\Models\SalarySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_create_an_employee_with_default_salary_setting(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.pegawai.store'), [
            'name' => 'Rina Wulandari',
            'email' => 'rina@absen.test',
            'employee_code' => 'PGW-010',
            'phone' => '081200000010',
            'position' => 'Kasir',
            'joined_at' => '2026-01-05',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.pegawai.index'));
        $response->assertSessionHas('success');

        $employee = User::where('email', 'rina@absen.test')->firstOrFail();
        $this->assertSame(User::ROLE_EMPLOYEE, $employee->role);
        $this->assertTrue($employee->is_active);
        $this->assertTrue(Hash::check('password-baru', $employee->password));
        $this->assertDatabaseHas('salary_settings', ['user_id' => $employee->id]);
    }

    public function test_admin_can_update_employee_without_changing_password(): void
    {
        $employee = User::factory()->create();

        $response = $this->actingAs($this->admin())->put(route('admin.pegawai.update', $employee), [
            'name' => 'Nama Baru',
            'email' => $employee->email,
            'employee_code' => 'PGW-099',
            'phone' => '081299999999',
            'position' => 'Supervisor',
            'joined_at' => '2025-06-01',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.pegawai.index'));
        $employee->refresh();
        $this->assertSame('Nama Baru', $employee->name);
        $this->assertSame('PGW-099', $employee->employee_code);
        $this->assertTrue(Hash::check('password', $employee->password));
    }

    public function test_admin_can_set_weekly_salary_and_overtime_rate(): void
    {
        $employee = User::factory()->create();

        $response = $this->actingAs($this->admin())->put(route('admin.pegawai.gaji.update', $employee), [
            'pay_mode' => SalarySetting::MODE_WEEKLY,
            'monthly_rate' => 0,
            'weekly_rate' => 1000000,
            'daily_rate' => 0,
            'overtime_rate' => 45000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        $response->assertRedirect(route('admin.gaji.index'));
        $this->assertDatabaseHas('salary_settings', [
            'user_id' => $employee->id,
            'pay_mode' => SalarySetting::MODE_WEEKLY,
            'weekly_rate' => 1000000,
            'overtime_rate' => 45000,
        ]);
    }

    public function test_admin_can_set_monthly_base_salary_and_overtime_rate(): void
    {
        $employee = User::factory()->create();

        $response = $this->actingAs($this->admin())->put(route('admin.pegawai.gaji.update', $employee), [
            'pay_mode' => SalarySetting::MODE_MONTHLY,
            'monthly_rate' => 5200000,
            'weekly_rate' => 0,
            'daily_rate' => 0,
            'overtime_rate' => 35000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        $response->assertRedirect(route('admin.gaji.index'));
        $this->assertDatabaseHas('salary_settings', [
            'user_id' => $employee->id,
            'pay_mode' => SalarySetting::MODE_MONTHLY,
            'monthly_rate' => 5200000,
            'overtime_rate' => 35000,
        ]);
    }

    public function test_salary_page_lists_gaji_pokok_and_upah_lembur_per_employee(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create(['name' => 'Budi Santoso']);
        $employee->salarySetting()->create([
            'pay_mode' => SalarySetting::MODE_MONTHLY,
            'monthly_rate' => 5200000,
            'overtime_rate' => 35000,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.gaji.index'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Rp 5.200.000/bulan')
            ->assertSee('Rp 35.000')
            ->assertSee('Upah Lembur / Jam');

        $this->actingAs($admin)
            ->get(route('admin.gaji.index', ['search' => 'Budi']))
            ->assertOk()
            ->assertSee('Budi Santoso');

        $this->actingAs($admin)
            ->get(route('admin.gaji.index', ['search' => 'tidak-ada']))
            ->assertOk()
            ->assertSee('0 pegawai terdaftar');

        $this->actingAs($admin)
            ->get(route('admin.gaji.index', ['pay_mode' => SalarySetting::MODE_MONTHLY]))
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_salary_setting_requires_a_matching_rate_for_the_selected_mode(): void
    {
        $employee = User::factory()->create();

        $response = $this->actingAs($this->admin())->put(route('admin.pegawai.gaji.update', $employee), [
            'pay_mode' => SalarySetting::MODE_WEEKLY,
            'monthly_rate' => 0,
            'weekly_rate' => '',
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        $response->assertSessionHasErrors('weekly_rate');
    }

    public function test_admin_can_view_payroll_recap_and_export_csv(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create(['name' => 'Budi Santoso']);
        $employee->salarySetting()->create([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'monthly_rate' => 0,
            'weekly_rate' => 0,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => '2026-11-02',
            'check_in_at' => '2026-11-02 08:00:00',
            'check_out_at' => '2026-11-02 17:30:00',
            'worked_minutes' => 570,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.payroll.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Rp 200.000');

        $this->actingAs($admin)
            ->get(route('admin.payroll.export', ['month' => '2026-11']))
            ->assertOk()
            ->assertDownload('rekap-gaji-2026-11.csv');
    }

    public function test_admin_can_open_attendance_and_overtime_monitoring_pages(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.absensi.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.lembur.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.pegawai.index'))->assertOk();
    }

    /**
     * Lokasi absen (geotag) harus tampil sebagai tautan yang membuka Google Maps.
     */
    public function test_attendance_monitoring_shows_clickable_google_maps_location(): void
    {
        $employee = User::factory()->create();

        $attendance = Attendance::create([
            'user_id' => $employee->id,
            'work_date' => '2026-11-02',
            'check_in_at' => '2026-11-02 08:00:00',
            'worked_minutes' => 0,
        ]);

        $attendance->geotags()->create([
            'kind' => Geotag::KIND_CHECK_IN,
            'latitude' => -6.2154161,
            'longitude' => 111.0927795,
            'accuracy' => 12.5,
            'address' => 'Jl. Uji Lokasi Absen',
            'captured_at' => '2026-11-02 08:00:00',
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.absensi.index', ['month' => '2026-11']));

        $response->assertOk()
            ->assertSee('https://www.google.com/maps?q=-6.2154161,111.0927795', false)
            ->assertSee('Jl. Uji Lokasi Absen')
            ->assertSee('Masuk: Jl. Uji Lokasi Absen')
            ->assertSee('target="_blank"', false)
            ->assertSee('buka di Google Maps');
    }

    /**
     * Ikon harus selalu punya lebar/tinggi eksplisit agar tidak membesar
     * memenuhi halaman ketika kelas CSS belum tersedia.
     */
    public function test_icon_component_always_renders_explicit_size(): void
    {
        $html = Blade::render('<x-icon name="map-pin" class="size-3" />');

        $this->assertStringContainsString('width="12"', $html);
        $this->assertStringContainsString('height="12"', $html);
        $this->assertStringContainsString('viewBox="0 0 24 24"', $html);
    }

    public function test_employee_cannot_update_salary_settings(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)
            ->put(route('admin.pegawai.gaji.update', $employee), [
                'pay_mode' => SalarySetting::MODE_DAILY,
                'daily_rate' => 999999,
                'overtime_rate' => 999999,
                'work_hours_per_day' => 8,
                'overtime_threshold_hours' => 9,
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('salary_settings', 0);
    }

    public function test_employee_list_paginates_and_searches(): void
    {
        $admin = $this->admin();
        User::factory()->count(12)->create(['position' => 'Staff']);

        $this->actingAs($admin)
            ->get(route('admin.pegawai.index'))
            ->assertOk()
            ->assertSee('Menampilkan');

        $this->actingAs($admin)
            ->get(route('admin.pegawai.index', ['search' => 'tidak-ada-pegawai-ini']))
            ->assertOk()
            ->assertSee('0 pegawai ditemukan');
    }

    public function test_admin_can_open_employee_forms_salary_form_and_payroll_detail(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create();
        $employee->salarySetting()->create([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
        ]);

        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => '2026-11-02',
            'check_in_at' => '2026-11-02 08:00:00',
            'check_out_at' => '2026-11-02 17:30:00',
            'worked_minutes' => 570,
        ]);

        $this->actingAs($admin)->get(route('admin.pegawai.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.pegawai.edit', $employee))->assertOk();
        $this->actingAs($admin)->get(route('admin.pegawai.gaji.edit', $employee))->assertOk();
        $this->actingAs($admin)->get(route('admin.gaji.index'))->assertOk();
        $this->actingAs($admin)
            ->get(route('admin.payroll.show', ['employee' => $employee, 'month' => '2026-11']))
            ->assertOk()
            ->assertSee('Rincian harian');
        $this->actingAs($admin)->get(route('admin.lembur.index', ['status' => 'all']))->assertOk();
    }
}
