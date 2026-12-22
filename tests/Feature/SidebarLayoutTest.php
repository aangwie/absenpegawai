<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_layout_has_minimize_and_mobile_hamburger_controls(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();

        // Sidebar shell + tombol minimize/maximize (ikon saja, tanpa label teks).
        $response->assertSee('id="app-sidebar"', false);
        $response->assertSee('data-sidebar-shell', false);
        $response->assertSee('data-sidebar-collapse', false);
        $response->assertSee('data-icon="collapse"', false);
        $response->assertSee('data-icon="expand"', false);
        $response->assertSee('aria-label="Sembunyikan menu"', false);
        $response->assertDontSee('data-label="collapse"', false);
        $response->assertDontSee('>Sembunyikan menu<', false);

        // Hamburger + overlay untuk mobile.
        $response->assertSee('data-sidebar-open', false);
        $response->assertSee('data-sidebar-overlay', false);
        $response->assertSee('data-sidebar-close', false);
        $response->assertSee('aria-label="Buka menu"', false);

        // Status collapse disimpan di localStorage sebelum render.
        $response->assertSee("localStorage.getItem('absen.sidebar')", false);
    }

    public function test_sidebar_lists_every_admin_menu(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        foreach ([
            'Dashboard',
            'Data Pegawai',
            'Monitoring Absensi',
            'Persetujuan Lembur',
            'Pengaturan Gaji',
            'Rekap Gaji',
            'Pengaturan',
            'WhatsApp',
            'Manajemen User',
            'User',
            'Dokumentasi',
        ] as $label) {
            $response->assertSee($label);
        }

        $response->assertSee('Panel Administrator');
        $response->assertSee('data-sidebar-link', false);
    }

    public function test_employee_layout_has_sidebar_and_bottom_navigation(): void
    {
        $employee = User::factory()->create();

        $response = $this->actingAs($employee)->get(route('pegawai.dashboard'));

        $response->assertOk();
        $response->assertSee('data-sidebar-shell', false);
        $response->assertSee('data-sidebar-collapse', false);
        $response->assertSee('data-sidebar-open', false);
        $response->assertSee('Portal Pegawai');
        $response->assertSee('Beranda');
        $response->assertSee('Absensi');
        $response->assertSee('Lembur');

        // Bottom navigation khusus pegawai tetap tersedia di mobile.
        $response->assertSee('pb-safe', false);
    }

    public function test_sidebar_links_mark_the_active_menu(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.gaji.index'));

        $response->assertOk();
        $response->assertSee('nav-link-active', false);
    }

    public function test_sidebar_partial_is_used_on_every_admin_page(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([
            route('admin.dashboard'),
            route('admin.pegawai.index'),
            route('admin.absensi.index'),
            route('admin.lembur.index'),
            route('admin.gaji.index'),
            route('admin.payroll.index'),
            route('admin.pengaturan.index'),
            route('admin.whatsapp.index'),
            route('admin.users.index'),
            route('admin.user.index'),
            route('admin.dokumentasi.index'),
        ] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('id="app-sidebar"', false)
                ->assertSee('data-sidebar-collapse', false)
                ->assertSee('data-sidebar-open', false);
        }
    }
}
