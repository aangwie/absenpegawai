<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceBulkDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function employee(): User
    {
        $employee = User::factory()->create();
        $employee->salarySetting()->create([
            'pay_mode' => 'daily',
            'monthly_rate' => 0,
            'weekly_rate' => 0,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
        ]);

        return $employee;
    }

    private function attendance(User $employee, string $date, ?string $checkInPhoto = null, ?string $checkOutPhoto = null): Attendance
    {
        return Attendance::create([
            'user_id' => $employee->id,
            'work_date' => $date,
            'check_in_at' => $date.' 08:00:00',
            'check_in_photo' => $checkInPhoto,
            'check_out_at' => $date.' 16:00:00',
            'check_out_photo' => $checkOutPhoto,
            'worked_minutes' => 480,
        ]);
    }

    public function test_admin_monitoring_page_has_bulk_selection_controls(): void
    {
        $admin = $this->admin();
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02');

        $this->actingAs($admin)
            ->get(route('admin.absensi.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('data-bulk-table', false)
            ->assertSee('data-bulk-all', false)
            ->assertSee('data-bulk-bar', false)
            ->assertSee('data-bulk-checkbox', false)
            ->assertSee('data-bulk-delete', false)
            ->assertSee('id="bulk-attendance-form"', false)
            ->assertSee(route('admin.absensi.destroy-many'), false)
            ->assertSee('Hapus terpilih');
    }

    public function test_bulk_form_is_not_nested_inside_the_filter_form(): void
    {
        $admin = $this->admin();
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02');

        $html = $this->actingAs($admin)
            ->get(route('admin.absensi.index', ['month' => '2026-11']))
            ->assertOk()
            ->getContent();

        $depth = 0;
        $nested = 0;

        if (preg_match_all('/<(\/?)form\b/', $html, $matches)) {
            foreach ($matches[1] as $closing) {
                if ($closing === '/') {
                    $depth = max(0, $depth - 1);
                } else {
                    $depth++;

                    if ($depth > 1) {
                        $nested++;
                    }
                }
            }
        }

        $this->assertSame(0, $nested, 'Form bulk delete tidak boleh bersarang di dalam form filter.');
        $this->assertSame(0, $depth, 'Semua tag form harus tertutup.');
    }

    public function test_admin_can_bulk_delete_attendances(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        $employee = $this->employee();

        $first = $this->attendance($employee, '2026-11-02', 'attendance/2026/11/masuk1.jpg', 'attendance/2026/11/pulang1.jpg');
        $second = $this->attendance($employee, '2026-11-03', 'attendance/2026/11/masuk2.jpg');
        $kept = $this->attendance($employee, '2026-11-04');

        Storage::disk('public')->put('attendance/2026/11/masuk1.jpg', 'x');
        Storage::disk('public')->put('attendance/2026/11/pulang1.jpg', 'x');
        Storage::disk('public')->put('attendance/2026/11/masuk2.jpg', 'x');

        $response = $this->actingAs($admin)->delete(route('admin.absensi.destroy-many'), [
            'ids' => [$first->id, $second->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('attendances', ['id' => $first->id]);
        $this->assertDatabaseMissing('attendances', ['id' => $second->id]);
        $this->assertDatabaseHas('attendances', ['id' => $kept->id]);

        Storage::disk('public')->assertMissing('attendance/2026/11/masuk1.jpg');
        Storage::disk('public')->assertMissing('attendance/2026/11/pulang1.jpg');
        Storage::disk('public')->assertMissing('attendance/2026/11/masuk2.jpg');
    }

    public function test_bulk_delete_shows_the_deleted_count(): void
    {
        $admin = $this->admin();
        $employee = $this->employee();
        $first = $this->attendance($employee, '2026-11-02');
        $second = $this->attendance($employee, '2026-11-03');

        $this->actingAs($admin)->delete(route('admin.absensi.destroy-many'), [
            'ids' => [$first->id, $second->id],
        ]);

        $this->assertStringContainsString('2 catatan absensi berhasil dihapus', (string) session('success'));
    }

    public function test_bulk_delete_requires_at_least_one_selection(): void
    {
        $admin = $this->admin();
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02');

        $this->actingAs($admin)
            ->delete(route('admin.absensi.destroy-many'), [])
            ->assertSessionHasErrors('ids');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_bulk_delete_rejects_unknown_ids(): void
    {
        $admin = $this->admin();
        $employee = $this->employee();
        $this->attendance($employee, '2026-11-02');

        $this->actingAs($admin)
            ->delete(route('admin.absensi.destroy-many'), ['ids' => [99999]])
            ->assertSessionHasErrors('ids.0');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_employee_cannot_bulk_delete_attendances(): void
    {
        $employee = $this->employee();
        $attendance = $this->attendance($employee, '2026-11-02');

        $this->actingAs($employee)
            ->delete(route('admin.absensi.destroy-many'), ['ids' => [$attendance->id]])
            ->assertForbidden();

        $this->assertDatabaseHas('attendances', ['id' => $attendance->id]);
    }

    public function test_sweetalert2_is_bundled_and_wired_for_bulk_confirmation(): void
    {
        $bulk = file_get_contents(resource_path('js/bulk-delete.js'));

        $this->assertStringContainsString("import Swal from 'sweetalert2'", $bulk);
        $this->assertStringContainsString('Swal.fire', $bulk);

        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);

        $this->assertArrayHasKey('resources/js/app.js', $manifest);
        $this->assertArrayHasKey('css', $manifest['resources/js/app.js'], 'CSS SweetAlert2 harus ikut terbundel.');
    }
}
