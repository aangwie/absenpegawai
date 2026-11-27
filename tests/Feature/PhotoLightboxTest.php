<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PhotoLightboxTest extends TestCase
{
    use RefreshDatabase;

    private function attendanceFor(User $user): Attendance
    {
        return Attendance::create([
            'user_id' => $user->id,
            'work_date' => Carbon::today()->toDateString(),
            'check_in_at' => Carbon::today()->setTime(8, 0),
            'check_in_photo' => 'attendance/2026/11/masuk.jpg',
            'check_out_at' => Carbon::today()->setTime(16, 30),
            'check_out_photo' => 'attendance/2026/11/pulang.jpg',
            'worked_minutes' => 510,
        ]);
    }

    public function test_employee_home_page_opens_photos_in_lightbox(): void
    {
        $employee = User::factory()->create();
        $this->attendanceFor($employee);

        $this->actingAs($employee)
            ->get(route('pegawai.dashboard'))
            ->assertOk()
            // Overlay lightbox tersedia dari layout.
            ->assertSee('data-photo-lightbox', false)
            ->assertSee('data-lightbox-image', false)
            // Foto hari ini menjadi pemicu lightbox, bukan tab baru.
            ->assertSee('data-lightbox="', false)
            ->assertSee('data-lightbox-group="beranda-hari-ini"', false)
            ->assertSee('data-lightbox-caption="Foto absen masuk', false)
            ->assertSee('data-lightbox-caption="Foto absen pulang', false)
            ->assertDontSee('target="_blank"', false);
    }

    public function test_admin_home_page_shows_attendance_photos_with_lightbox(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create(['name' => 'Pegawai Lightbox']);
        $this->attendanceFor($employee);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-photo-lightbox', false)
            ->assertSee('data-lightbox-group="admin-absensi-terbaru"', false)
            ->assertSee('Perbesar foto absen masuk Pegawai Lightbox')
            ->assertDontSee('target="_blank"', false);
    }

    public function test_attendance_pages_use_lightbox_instead_of_new_tab(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create(['name' => 'Pegawai Lightbox']);
        $this->attendanceFor($employee);

        $this->actingAs($employee)
            ->get(route('pegawai.absensi'))
            ->assertOk()
            ->assertSee('data-lightbox-group="absensi-hari-ini"', false)
            ->assertSee('data-lightbox-group="riwayat-absensi"', false)
            ->assertDontSee('target="_blank"', false);

        $this->actingAs($admin)
            ->get(route('admin.absensi.index'))
            ->assertOk()
            ->assertSee('data-lightbox-group="monitoring-absensi"', false)
            ->assertDontSee('target="_blank"', false);
    }

    public function test_lightbox_component_is_loaded_for_every_role_layout(): void
    {
        $employee = User::factory()->create();
        $admin = User::factory()->admin()->create();

        foreach ([$employee, $admin] as $user) {
            $this->actingAs($user)
                ->get(route($user->homeRouteName()))
                ->assertOk()
                ->assertSee('data-lightbox-close', false)
                ->assertSee('data-lightbox-prev', false)
                ->assertSee('data-lightbox-next', false);
        }
    }
}
