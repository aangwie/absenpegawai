<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AdminManual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_open_documentation_page(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.dokumentasi.index'));

        $response->assertOk();
        $response->assertSee('Dokumentasi menu');
        $response->assertSee('Hanya admin');
        $response->assertSee('Fungsi menu');
        $response->assertSee('Korelasi dengan menu lain');

        // Tab menu di sisi kiri (tersusun ke bawah) memakai data-doc-tab,
        // panel kanan menampilkan menu terpilih lewat data-doc-panel.
        $response->assertSee('data-doc-tab="dashboard"', false);
        $response->assertSee('data-doc-tab="dokumentasi"', false);
        $response->assertSee('data-doc-tab="portal-absensi"', false);
        $response->assertSee('data-doc-panel="dashboard"', false);
        $response->assertSee('Statistik ringkas');

        // Tab aktif ditandai aria-current.
        $response->assertSee('aria-current="page"', false);
    }

    public function test_selected_menu_is_shown_on_the_right_panel(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.dokumentasi.index', ['menu' => 'payroll']));

        $response->assertOk();
        $response->assertSee('data-doc-panel="payroll"', false);
        $response->assertDontSee('data-doc-panel="dashboard"', false);
        $response->assertSee('Rekap Gaji');
        $response->assertSee('Ringkasan bulanan');
        $response->assertSee('Korelasi dengan menu lain');
        $response->assertSee('Pengaturan Gaji');
    }

    public function test_unknown_menu_slug_falls_back_to_the_first_menu(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.dokumentasi.index', ['menu' => 'tidak-ada']));

        $response->assertOk();
        $response->assertSee('data-doc-panel="dashboard"', false);
    }

    public function test_every_documented_menu_can_be_opened(): void
    {
        $admin = $this->admin();

        foreach (AdminManual::all() as $menu) {
            $response = $this->actingAs($admin)->get(route('admin.dokumentasi.index', ['menu' => $menu['slug']]));

            $response->assertOk();
            $response->assertSee('data-doc-panel="'.$menu['slug'].'"', false);
            $response->assertSee($menu['label']);
            $response->assertSee($menu['summary']);
        }
    }

    public function test_employee_cannot_access_documentation_page(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)
            ->get(route('admin.dokumentasi.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.dokumentasi.index'))
            ->assertRedirect(route('login'));
    }
}
