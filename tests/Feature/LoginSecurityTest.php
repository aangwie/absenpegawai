<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_password_toggle_and_remember_checkbox(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();

        // Tombol mata untuk melihat / menyembunyikan password.
        $response->assertSee('data-password-toggle', false);
        $response->assertSee('data-password-input', false);
        $response->assertSee('data-icon="show"', false);
        $response->assertSee('data-icon="hide"', false);
        $response->assertSee('aria-label="Tampilkan password"', false);

        // Checkbox "Ingat saya" lengkap dengan label dan value.
        $response->assertSee('id="remember"', false);
        $response->assertSee('name="remember"', false);
        $response->assertSee('value="1"', false);
        $response->assertSee('Ingat saya di perangkat ini');

        // Token CSRF tersedia sebagai hidden input dan meta tag.
        $response->assertSee('name="_token"', false);
        $response->assertSee('meta name="csrf-token"', false);
    }

    public function test_remember_me_creates_recaller_cookie_and_persists_token(): void
    {
        $employee = User::factory()->create();
        $recallerName = Auth::guard('web')->getRecallerName();

        $response = $this->post(route('login.store'), [
            'email' => $employee->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('pegawai.dashboard'));
        $this->assertAuthenticatedAs($employee);
        $response->assertCookie($recallerName);
        $this->assertNotNull($employee->fresh()->remember_token);
    }

    public function test_login_without_remember_me_does_not_create_recaller_cookie(): void
    {
        $employee = User::factory()->create();
        $recallerName = Auth::guard('web')->getRecallerName();

        $response = $this->post(route('login.store'), [
            'email' => $employee->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('pegawai.dashboard'));
        $response->assertCookieMissing($recallerName);
    }

    public function test_csrf_token_endpoint_returns_fresh_token(): void
    {
        $response = $this->getJson(route('csrf.token'));

        $response->assertOk();
        $response->assertJsonStructure(['token']);
        $this->assertSame(session()->token(), $response->json('token'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_csrf_mismatch_redirects_back_with_friendly_message(): void
    {
        $request = Request::create(route('login'), 'POST');
        $request->headers->set('referer', route('login'));

        $response = app(ExceptionHandler::class)->render($request, new TokenMismatchException('CSRF token mismatch.'));

        $this->assertTrue($response->isRedirect());
        $this->assertSame(route('login'), $response->headers->get('Location'));
        $this->assertSame(
            'Sesi atau token keamanan Anda telah berakhir (419). Silakan coba lagi.',
            session('error')
        );
    }

    public function test_csrf_mismatch_returns_json_for_ajax_requests(): void
    {
        $request = Request::create(route('login'), 'POST');
        $request->headers->set('Accept', 'application/json');

        $response = app(ExceptionHandler::class)->render($request, new TokenMismatchException('CSRF token mismatch.'));

        $this->assertSame(419, $response->getStatusCode());
        $this->assertSame('csrf_token_mismatch', $response->getData(true)['code'] ?? null);
        $this->assertStringContainsString('Sesi Anda telah berakhir', $response->getData(true)['message'] ?? '');
    }

    public function test_every_authenticated_page_exposes_csrf_token(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->create();

        $adminPages = [
            route('admin.dashboard'),
            route('admin.pegawai.index'),
            route('admin.pegawai.create'),
            route('admin.absensi.index'),
            route('admin.lembur.index'),
            route('admin.gaji.index'),
            route('admin.payroll.index'),
            route('admin.pengaturan.index'),
        ];

        foreach ($adminPages as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('meta name="csrf-token"', false)
                ->assertSee('name="_token"', false);
        }

        foreach ([route('pegawai.dashboard'), route('pegawai.absensi'), route('pegawai.lembur')] as $url) {
            $this->actingAs($employee)
                ->get($url)
                ->assertOk()
                ->assertSee('meta name="csrf-token"', false)
                ->assertSee('name="_token"', false);
        }
    }
}
