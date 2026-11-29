<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\UpdateLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function configureGithub(): void
    {
        Setting::put('github_repository', 'akun/absenpegawai');
        Setting::put('github_branch', 'main');
        Setting::put('github_token', 'github_pat_abc123', encrypted: true);
    }

    public function test_employee_cannot_access_settings_page(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)->get(route('admin.pengaturan.index'))->assertForbidden();
        $this->actingAs($employee)->put(route('admin.pengaturan.absensi'), [
            'attendance_check_in_start' => '06:00',
            'attendance_check_in_end' => '09:00',
            'attendance_check_out_start' => '16:00',
            'attendance_check_out_end' => '23:59',
        ])->assertForbidden();
        $this->actingAs($employee)->post(route('admin.pengaturan.migrate'))->assertForbidden();
        $this->actingAs($employee)->post(route('admin.pengaturan.cache'))->assertForbidden();
        $this->actingAs($employee)->post(route('admin.pengaturan.symlink'))->assertForbidden();
        $this->actingAs($employee)->get(route('admin.pengaturan.log'))->assertForbidden();
        $this->actingAs($employee)->post(route('admin.pengaturan.log.clear'))->assertForbidden();
    }

    public function test_admin_can_view_settings_page(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.pengaturan.index'))
            ->assertOk()
            ->assertSee('Pengaturan aplikasi')
            ->assertSee('Koneksi GitHub')
            ->assertSee('Jam absensi pegawai')
            ->assertSee('github_pat_')
            ->assertSee('aangwie/absenpegawai')
            ->assertSee('Terminal log update')
            ->assertDontSee('Push perubahan ke GitHub')
            ->assertDontSee('Commit &amp; Push', false)
            ->assertSee('Migrasi database')
            ->assertSee('Clear cache')
            ->assertSee('Symlink storage')
            ->assertSee('Ekstensi fileinfo')
            ->assertSee('Status sistem');
    }

    public function test_admin_can_save_attendance_windows(): void
    {
        $response = $this->actingAs($this->admin())->put(route('admin.pengaturan.absensi'), [
            'attendance_check_in_start' => '06:30',
            'attendance_check_in_end' => '08:30',
            'attendance_check_out_start' => '16:00',
            'attendance_check_out_end' => '22:00',
        ]);

        $response->assertRedirect(route('admin.pengaturan.index'));
        $response->assertSessionHas('success');

        $this->assertSame('06:30', Setting::get('attendance_check_in_start'));
        $this->assertSame('08:30', Setting::get('attendance_check_in_end'));
        $this->assertSame('16:00', Setting::get('attendance_check_out_start'));
        $this->assertSame('22:00', Setting::get('attendance_check_out_end'));
    }

    public function test_attendance_check_in_end_must_be_after_start(): void
    {
        $response = $this->actingAs($this->admin())->put(route('admin.pengaturan.absensi'), [
            'attendance_check_in_start' => '09:00',
            'attendance_check_in_end' => '08:00',
            'attendance_check_out_start' => '16:00',
            'attendance_check_out_end' => '22:00',
        ]);

        $response->assertSessionHasErrors('attendance_check_in_end');
    }

    public function test_admin_can_save_github_settings_with_encrypted_token(): void
    {
        $response = $this->actingAs($this->admin())->put(route('admin.pengaturan.update'), [
            'github_repository' => 'akun/absenpegawai',
            'github_branch' => 'production',
            'github_token' => 'github_pat_rahasia123',
        ]);

        $response->assertRedirect(route('admin.pengaturan.index'));
        $response->assertSessionHas('success');

        $this->assertSame('akun/absenpegawai', Setting::get('github_repository'));
        $this->assertSame('production', Setting::get('github_branch'));
        $this->assertSame('github_pat_rahasia123', Setting::get('github_token'));

        // Nilai token tidak boleh tersimpan sebagai plain text.
        $this->assertDatabaseMissing('settings', ['value' => 'github_pat_rahasia123']);
        $this->assertDatabaseHas('settings', ['key' => 'github_token', 'encrypted' => true]);
    }

    public function test_admin_can_remove_stored_token(): void
    {
        $this->configureGithub();

        $this->actingAs($this->admin())->put(route('admin.pengaturan.update'), [
            'github_repository' => 'akun/absenpegawai',
            'github_branch' => 'main',
            'remove_token' => '1',
        ])->assertSessionHas('success');

        $this->assertNull(Setting::get('github_token'));
        $this->assertDatabaseMissing('settings', ['key' => 'github_token']);
    }

    public function test_invalid_repository_format_is_rejected(): void
    {
        $this->actingAs($this->admin())->put(route('admin.pengaturan.update'), [
            'github_repository' => 'bukan-format-repo',
        ])->assertSessionHasErrors('github_repository');
    }

    public function test_invalid_token_format_is_rejected(): void
    {
        $this->actingAs($this->admin())->put(route('admin.pengaturan.update'), [
            'github_repository' => 'akun/absenpegawai',
            'github_token' => 'token-tanpa-prefix',
        ])->assertSessionHasErrors('github_token');
    }

    public function test_migrate_button_runs_migrate_command(): void
    {
        Artisan::spy();

        $this->actingAs($this->admin())
            ->post(route('admin.pengaturan.migrate'))
            ->assertRedirect()
            ->assertSessionHas('success');

        Artisan::shouldHaveReceived('call')->with('migrate', ['--force' => true])->once();
    }

    public function test_clear_cache_button_runs_optimize_clear(): void
    {
        Artisan::spy();

        $this->actingAs($this->admin())
            ->post(route('admin.pengaturan.cache'))
            ->assertRedirect()
            ->assertSessionHas('success');

        Artisan::shouldHaveReceived('call')->with('optimize:clear', [])->once();
    }

    public function test_symlink_button_runs_storage_link(): void
    {
        Artisan::spy();

        $this->actingAs($this->admin())
            ->post(route('admin.pengaturan.symlink'))
            ->assertRedirect()
            ->assertSessionHas('success');

        Artisan::shouldHaveReceived('call')
            ->withArgs(fn ($command) => $command === 'storage:link')
            ->once();
    }

    public function test_github_connection_test_reports_latest_commit(): void
    {
        $this->configureGithub();

        Http::fake([
            'api.github.com/*' => Http::response([
                'sha' => 'abcdef1234567890',
                'commit' => [
                    'message' => "Perbaikan absensi\n\nDetail commit",
                    'author' => ['name' => 'Developer', 'date' => '2026-11-27T10:00:00Z'],
                ],
                'html_url' => 'https://github.com/akun/absenpegawai/commit/abcdef1',
            ]),
        ]);

        $response = $this->actingAs($this->admin())->post(route('admin.pengaturan.github.test'));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertStringContainsString('abcdef1', (string) session('success'));
        $this->assertSame('abcdef1', Setting::get('github_last_commit'));
    }

    public function test_github_connection_test_requires_token(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.pengaturan.github.test'));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Token GitHub belum diisi', (string) session('error'));
    }

    public function test_github_update_requires_token(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.pengaturan.github.update'));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertStringContainsString('Token GitHub belum diisi', (string) session('error'));
    }

    public function test_github_repository_and_branch_inputs_are_readonly(): void
    {
        $response = $this->actingAs($this->admin())->get(route('admin.pengaturan.index'));

        $response->assertOk();

        $html = $response->getContent();

        // Input repository & branch harus memakai atribut readonly.
        $this->assertMatchesRegularExpression(
            '/<input[^>]*id="github_repository"[^>]*readonly/s',
            $html,
            'Input repository harus readonly.'
        );
        $this->assertMatchesRegularExpression(
            '/<input[^>]*id="github_branch"[^>]*readonly/s',
            $html,
            'Input branch harus readonly.'
        );
    }

    public function test_github_push_route_no_longer_exists(): void
    {
        $this->assertFalse(Route::has('admin.pengaturan.github.push'));
    }

    public function test_admin_can_fetch_update_log_as_json(): void
    {
        $logger = app(UpdateLogger::class);
        $logger->clear();
        $logger->log('Marker log terminal unik 12345', 'success');

        $response = $this->actingAs($this->admin())
            ->getJson(route('admin.pengaturan.log'))
            ->assertOk();

        $this->assertStringContainsString('Marker log terminal unik 12345', (string) $response->json('log'));
        $this->assertNotNull($response->json('updated_at'));
    }

    public function test_admin_can_clear_update_log(): void
    {
        $logger = app(UpdateLogger::class);
        $logger->log('Log lama yang harus hilang');

        $this->actingAs($this->admin())
            ->post(route('admin.pengaturan.log.clear'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $log = $logger->tail(50);

        $this->assertStringNotContainsString('Log lama yang harus hilang', $log);
        $this->assertStringContainsString('Log terminal dibersihkan', $log);
    }

    public function test_github_token_is_not_rendered_on_settings_page(): void
    {
        $this->configureGithub();

        $this->actingAs($this->admin())
            ->get(route('admin.pengaturan.index'))
            ->assertOk()
            ->assertDontSee('github_pat_abc123')
            ->assertSee('Token sudah tersimpan');
    }
}
