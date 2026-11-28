<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CardColorVariantsTest extends TestCase
{
    use RefreshDatabase;

    private const VARIANTS = [
        'card-violet',
        'card-indigo',
        'card-sky',
        'card-emerald',
        'card-amber',
        'card-rose',
        'card-soft-violet',
        'card-soft-indigo',
        'card-soft-sky',
        'card-soft-emerald',
        'card-soft-amber',
        'card-soft-rose',
    ];

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @return array<int, string>
     */
    private function usedVariants(string $html): array
    {
        $found = [];

        foreach (self::VARIANTS as $variant) {
            if (str_contains($html, $variant)) {
                $found[] = $variant;
            }
        }

        return $found;
    }

    public function test_css_defines_every_card_color_variant_for_both_modes(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        foreach (self::VARIANTS as $variant) {
            $this->assertStringContainsString('.'.$variant.' {', $css, "Varian .{$variant} belum didefinisikan.");
        }

        // Setiap varian harus punya latar redup untuk mode gelap.
        $this->assertSame(
            count(self::VARIANTS),
            preg_match_all('/^\s*\.card-(soft-)?(violet|indigo|sky|emerald|amber|rose) \{\n\s*@apply [^;]*dark:bg-/m', $css),
            'Setiap varian kartu harus menyertakan kelas dark:bg-.'
        );
    }

    public function test_admin_dashboard_stat_cards_use_different_colors(): void
    {
        $html = $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->getContent();

        $used = $this->usedVariants($html);

        $this->assertContains('card-violet', $used);
        $this->assertContains('card-emerald', $used);
        $this->assertContains('card-amber', $used);
        $this->assertContains('card-sky', $used);

        $this->assertGreaterThanOrEqual(4, count($used), 'Dashboard admin harus memakai minimal 4 warna kartu berbeda.');
    }

    public function test_employee_dashboard_stat_cards_use_different_colors(): void
    {
        $employee = User::factory()->create();

        $html = $this->actingAs($employee)
            ->get(route('pegawai.dashboard'))
            ->assertOk()
            ->getContent();

        $used = $this->usedVariants($html);

        $this->assertContains('card-violet', $used);
        $this->assertContains('card-amber', $used);
        $this->assertContains('card-emerald', $used);
        $this->assertGreaterThanOrEqual(3, count($used));
    }

    public function test_attendance_monitoring_summary_cards_use_distinct_colors(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create();
        $employee->salarySetting()->create([
            'pay_mode' => 'daily',
            'monthly_rate' => 0,
            'weekly_rate' => 0,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
        ]);

        Attendance::create([
            'user_id' => $employee->id,
            'work_date' => '2026-11-02',
            'check_in_at' => '2026-11-02 08:00:00',
            'check_out_at' => '2026-11-02 16:00:00',
            'worked_minutes' => 480,
        ]);

        $html = $this->actingAs($admin)
            ->get(route('admin.absensi.index', ['month' => '2026-11']))
            ->assertOk()
            ->getContent();

        $used = $this->usedVariants($html);

        $this->assertContains('card-violet', $used);
        $this->assertContains('card-emerald', $used);
        $this->assertContains('card-amber', $used);
    }

    public function test_payroll_pages_use_colored_cards(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create();

        $indexHtml = $this->actingAs($admin)
            ->get(route('admin.payroll.index', ['month' => '2026-11']))
            ->assertOk()
            ->getContent();

        $this->assertGreaterThanOrEqual(4, count($this->usedVariants($indexHtml)));

        $showHtml = $this->actingAs($admin)
            ->get(route('admin.payroll.show', ['employee' => $employee, 'month' => '2026-11']))
            ->assertOk()
            ->getContent();

        $this->assertGreaterThanOrEqual(4, count($this->usedVariants($showHtml)));
    }

    public function test_data_tables_accept_a_card_color_class(): void
    {
        $admin = $this->admin();

        $expectations = [
            'admin.pegawai.index' => 'card-soft-violet',
            'admin.gaji.index' => 'card-soft-indigo',
            'admin.lembur.index' => 'card-soft-amber',
            'admin.absensi.index' => 'card-soft-sky',
            'admin.payroll.index' => 'card-soft-emerald',
        ];

        foreach ($expectations as $route => $variant) {
            $this->actingAs($admin)
                ->get(route($route))
                ->assertOk()
                ->assertSee($variant, false);
        }
    }

    public function test_no_card_is_left_without_a_color_variant(): void
    {
        $views = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'))
        );

        $plain = [];

        foreach ($views as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $content = file_get_contents($file->getPathname());

            if (preg_match_all('/class="card( card-body)?"/', $content, $matches)) {
                foreach ($matches[0] as $match) {
                    $plain[] = $file->getFilename().' → '.$match;
                }
            }
        }

        $this->assertSame([], $plain, 'Semua kartu harus memakai varian warna: '.implode(', ', $plain));
    }
}
