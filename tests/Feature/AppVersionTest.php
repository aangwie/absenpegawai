<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AndroidRelease;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_version_endpoint_returns_latest_release_and_two_arm_apks(): void
    {
        $response = $this->getJson('/api/app-version');

        $response->assertOk()
            ->assertJsonPath('minimum_version_code', AndroidRelease::MIN_VERSION_CODE)
            ->assertJsonPath('latest_version_code', AndroidRelease::LATEST_VERSION_CODE)
            ->assertJsonPath('latest_version_name', 'V26.12.5')
            ->assertJsonCount(2, 'apks')
            ->assertJsonPath('apks.0.abi', 'arm64-v8a')
            ->assertJsonPath('apks.1.abi', 'armeabi-v7a')
            ->assertJsonPath(
                'apks.0.url',
                'https://github.com/aangwie/absenpegawai/releases/download/android-latest/absen-pegawai-arm64-v8a.apk'
            )
            ->assertJsonPath(
                'apks.1.url',
                'https://github.com/aangwie/absenpegawai/releases/download/android-latest/absen-pegawai-armeabi-v7a.apk'
            )
            ->assertJsonMissingPath('apks.2');

        $this->assertStringNotContainsString('x86_64', $response->getContent());
    }

    public function test_old_app_version_is_rejected_on_login_with_426(): void
    {
        $employee = User::factory()->create();

        $this->withHeader(AndroidRelease::HEADER, (string) (AndroidRelease::MIN_VERSION_CODE - 1))
            ->postJson('/api/login', [
                'email' => $employee->email,
                'password' => 'password',
            ])
            ->assertStatus(426)
            ->assertJsonPath('update_required', true)
            ->assertJsonPath('minimum_version_code', AndroidRelease::MIN_VERSION_CODE)
            ->assertJsonPath('latest_version_code', AndroidRelease::LATEST_VERSION_CODE)
            ->assertJsonPath('latest_version_name', 'V26.12.5')
            ->assertJsonPath('apks.0.abi', 'arm64-v8a')
            ->assertJsonPath('apks.1.abi', 'armeabi-v7a');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_missing_app_version_header_is_rejected_with_426(): void
    {
        $this->flushHeaders();

        $this->getJson('/api/dashboard')
            ->assertStatus(426)
            ->assertJsonPath('code', 'app_version_unsupported')
            ->assertJsonPath('minimum_version_code', AndroidRelease::MIN_VERSION_CODE);
    }

    public function test_old_app_version_is_rejected_on_authenticated_endpoints(): void
    {
        $employee = User::factory()->create();
        $token = $employee->createToken('phpunit')->plainTextToken;

        $this->withHeader(AndroidRelease::HEADER, (string) (AndroidRelease::MIN_VERSION_CODE - 1))
            ->getJson('/api/dashboard', [
                'Authorization' => 'Bearer '.$token,
            ])
            ->assertStatus(426)
            ->assertJsonPath('update_required', true);
    }

    public function test_current_app_version_can_access_api(): void
    {
        $this->withHeader(AndroidRelease::HEADER, (string) AndroidRelease::LATEST_VERSION_CODE);

        $this->getJson('/api/app-version')->assertOk();
    }

    public function test_admin_dashboard_shows_only_two_arm_apk_downloads(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Unduh aplikasi Android')
            ->assertSee('V26.12.5')
            ->assertSee('absen-pegawai-arm64-v8a.apk')
            ->assertSee('absen-pegawai-armeabi-v7a.apk')
            ->assertSee('arm64-v8a')
            ->assertSee('armeabi-v7a')
            ->assertDontSee('x86_64');
    }

    public function test_employee_dashboard_shows_only_two_arm_apk_downloads(): void
    {
        $employee = User::factory()->create();

        $response = $this->actingAs($employee)->get(route('pegawai.dashboard'));

        $response->assertOk()
            ->assertSee('Unduh aplikasi Android')
            ->assertSee('V26.12.5')
            ->assertSee('absen-pegawai-arm64-v8a.apk')
            ->assertSee('absen-pegawai-armeabi-v7a.apk')
            ->assertSee('arm64-v8a')
            ->assertSee('armeabi-v7a')
            ->assertDontSee('x86_64');
    }
}
