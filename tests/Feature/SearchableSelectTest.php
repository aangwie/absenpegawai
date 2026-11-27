<?php

namespace Tests\Feature;

use App\Models\SalarySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchableSelectTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function employee(string $name = 'Budi Santoso'): User
    {
        $employee = User::factory()->create(['name' => $name]);
        $employee->salarySetting()->create([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
        ]);

        return $employee;
    }

    public function test_all_admin_filter_pages_use_searchable_select(): void
    {
        $admin = $this->admin();
        $this->employee();

        $pages = [
            route('admin.pegawai.index'),
            route('admin.gaji.index'),
            route('admin.absensi.index'),
            route('admin.payroll.index'),
        ];

        foreach ($pages as $url) {
            $response = $this->actingAs($admin)->get($url);

            $response->assertOk();
            $response->assertSee('data-searchable-select', false);
            $response->assertSee('data-ss-trigger', false);
            $response->assertSee('data-ss-search', false);
            $response->assertSee('data-ss-input', false);
            $response->assertDontSee('<select', false);
        }
    }

    public function test_searchable_select_renders_options_and_keeps_selected_value(): void
    {
        $admin = $this->admin();
        $this->employee();

        $response = $this->actingAs($admin)->get(route('admin.pegawai.index', [
            'status' => 'inactive',
            'per_page' => 25,
        ]));

        $response->assertOk();
        $response->assertSee('name="status"', false);
        $response->assertSee('value="inactive"', false);
        $response->assertSee('Aktif');
        $response->assertSee('Nonaktif');
        $response->assertSee('25 baris');
        $response->assertSee('Cari jumlah baris');
    }

    public function test_employee_filter_lists_each_employee_as_option(): void
    {
        $admin = $this->admin();
        $employee = $this->employee('Siti Aminah');

        $response = $this->actingAs($admin)->get(route('admin.payroll.index'));

        $response->assertOk();
        $response->assertSee('Siti Aminah');
        $response->assertSee('data-value="'.$employee->id.'"', false);
        $response->assertSee('Cari nama atau kode pegawai');
    }

    public function test_employee_attendance_history_uses_searchable_select_for_slice_data(): void
    {
        $employee = $this->employee();

        $response = $this->actingAs($employee)->get(route('pegawai.absensi'));

        $response->assertOk();
        $response->assertSee('data-searchable-select', false);
        $response->assertSee('Cari jumlah baris');
        $response->assertDontSee('<select', false);
    }

    public function test_salary_mode_filter_uses_searchable_select(): void
    {
        $admin = $this->admin();
        $this->employee();

        $response = $this->actingAs($admin)->get(route('admin.gaji.index'));

        $response->assertOk();
        $response->assertSee('Gaji Pokok Bulanan');
        $response->assertSee('Gaji Pokok per 8 Jam');
        $response->assertSee('Gaji Pokok per Jam');
        $response->assertSee('Cari jenis gaji');
    }
}
