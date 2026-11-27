<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_accessible_for_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke akun');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('pegawai.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_employee_can_login_and_is_redirected_to_employee_dashboard(): void
    {
        $employee = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $employee->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('pegawai.dashboard'));
        $this->assertAuthenticatedAs($employee);
    }

    public function test_admin_can_login_and_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_inactive_employee_cannot_login(): void
    {
        $employee = User::factory()->inactive()->create();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $employee->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $employee = User::factory()->create();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $employee->email,
            'password' => 'salah-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_employee_cannot_access_admin_pages(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($employee)->get(route('admin.pegawai.index'))->assertForbidden();
        $this->actingAs($employee)->get(route('admin.payroll.index'))->assertForbidden();
    }

    public function test_admin_cannot_access_employee_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('pegawai.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('pegawai.absensi'))->assertForbidden();
    }

    public function test_user_can_logout(): void
    {
        $employee = User::factory()->create();

        $response = $this->actingAs($employee)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
