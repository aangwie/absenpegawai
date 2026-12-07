<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_employee_pages_have_a_theme_toggle(): void
    {
        $employee = User::factory()->create();
        $employee->salarySetting()->create([
            'pay_mode' => 'daily',
            'monthly_rate' => 0,
            'weekly_rate' => 0,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
        ]);

        foreach (['pegawai.dashboard', 'pegawai.absensi', 'pegawai.lembur'] as $route) {
            $this->actingAs($employee)
                ->get(route($route))
                ->assertOk()
                ->assertSee('data-theme-toggle', false)
                ->assertSee('data-theme-icon="sun"', false)
                ->assertSee('data-theme-icon="moon"', false);
        }
    }

    public function test_admin_pages_have_a_theme_toggle(): void
    {
        $admin = $this->admin();

        foreach (['admin.dashboard', 'admin.pegawai.index', 'admin.gaji.index', 'admin.pengaturan.index'] as $route) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk()
                ->assertSee('data-theme-toggle', false);
        }
    }

    public function test_login_page_has_a_theme_toggle(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-theme-toggle', false);
    }

    public function test_theme_is_applied_before_render_to_avoid_flashing(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee("localStorage.getItem('absen.theme')", false)
            ->assertSee("classList.toggle('dark'", false);
    }

    public function test_css_enables_class_based_dark_variant(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('@custom-variant dark (&:where(.dark, .dark *));', $css);
        $this->assertStringContainsString('dark:bg-slate-950', $css);
    }

    public function test_login_page_uses_gradient_in_light_and_dark_mode(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('auth-gradient', false)
            ->assertSee('auth-panel', false)
            ->assertSee('auth-card', false);

        $css = file_get_contents(resource_path('css/app.css'));

        // Gradasi mode terang.
        $this->assertStringContainsString(
            'bg-gradient-to-br from-white via-brand-50 to-brand-200 dark:from-slate-950 dark:via-slate-900 dark:to-brand-950',
            $css
        );

        // Gradasi panel branding + kartu form.
        $this->assertStringContainsString('.auth-panel', $css);
        $this->assertStringContainsString('.auth-card', $css);
    }

    public function test_sidebar_uses_white_to_purple_gradient_in_light_mode(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('sidebar-surface', false);

        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('.sidebar-surface', $css);
        $this->assertStringContainsString(
            'bg-gradient-to-b from-white via-brand-50 to-brand-200 dark:bg-none dark:bg-slate-900',
            $css
        );
    }

    public function test_layouts_mark_dark_mode_surfaces(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('dark:bg-slate-900', false)
            ->assertSee('dark:text-slate-100', false);
    }

    /**
     * Kotak keterangan bergaris putus-putus (tips, catatan, contoh) harus punya
     * latar mode gelap. Tanpa `dark:bg-*`, latar tetap terang sementara teksnya
     * memakai `dark:text-slate-*` sehingga tulisan tidak terbaca.
     */
    public function test_dashed_hint_panels_have_a_dark_mode_background(): void
    {
        $views = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        $missing = [];

        foreach ($views as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $content = file_get_contents($file->getPathname());

            if (! preg_match_all('/class="([^"]*border-dashed[^"]*)"/', $content, $matches)) {
                continue;
            }

            foreach ($matches[1] as $classes) {
                if (! str_contains($classes, 'dark:bg-')) {
                    $missing[] = $file->getFilename().' → '.$classes;
                }
            }
        }

        $this->assertSame([], $missing, 'Kotak bergaris putus-putus harus punya latar mode gelap: '.implode(' | ', $missing));
    }
}
