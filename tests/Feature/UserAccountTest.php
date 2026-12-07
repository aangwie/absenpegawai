<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserAccountTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_view_user_menu_page(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.user.index'));

        $response->assertOk();
        $response->assertSee('Akun user');
        $response->assertSee('Username');
        $response->assertSee('Email (username login)');
        $response->assertSee('Password saat ini');
        $response->assertSee('Password baru');
        $response->assertSee('Konfirmasi password baru');
        $response->assertSee($admin->email);
        $response->assertSee('Simpan Username');
        $response->assertSee('Ganti Password');
    }

    public function test_employee_cannot_access_user_menu(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)->get(route('admin.user.index'))->assertForbidden();
        $this->actingAs($employee)->put(route('admin.user.update'), [
            'name' => 'Pegawai Nakal',
            'email' => 'nakal@absen.test',
        ])->assertForbidden();
        $this->actingAs($employee)->put(route('admin.user.password'), [
            'current_password' => 'password',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertForbidden();
    }

    public function test_admin_can_change_username(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->put(route('admin.user.update'), [
            'name' => 'Admin Baru',
            'email' => 'admin-baru@absen.test',
        ]);

        $response->assertRedirect(route('admin.user.index'));
        $response->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('Admin Baru', $admin->name);
        $this->assertSame('admin-baru@absen.test', $admin->email);
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
    }

    public function test_username_email_must_be_unique(): void
    {
        $admin = $this->admin();
        $other = User::factory()->create(['email' => 'dipakai@absen.test']);

        $response = $this->actingAs($admin)->put(route('admin.user.update'), [
            'name' => $admin->name,
            'email' => $other->email,
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertSame($admin->email, $admin->fresh()->email);
    }

    public function test_admin_can_keep_their_own_email_when_saving_username(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->put(route('admin.user.update'), [
            'name' => 'Nama Tetap',
            'email' => $admin->email,
        ]);

        $response->assertRedirect(route('admin.user.index'));
        $response->assertSessionHasNoErrors();
        $this->assertSame('Nama Tetap', $admin->fresh()->name);
    }

    public function test_admin_can_change_password_with_correct_current_password(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->put(route('admin.user.password'), [
            'current_password' => 'password',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ]);

        $response->assertRedirect(route('admin.user.index'));
        $response->assertSessionHas('success');

        $this->assertTrue(Hash::check('password-baru', $admin->fresh()->password));
    }

    public function test_password_change_requires_the_correct_current_password(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->put(route('admin.user.password'), [
            'current_password' => 'password-salah',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_new_password_must_be_confirmed_and_at_least_eight_characters(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.user.password'), [
            'current_password' => 'password',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        $this->actingAs($admin)->put(route('admin.user.password'), [
            'current_password' => 'password',
            'password' => 'password-baru',
            'password_confirmation' => 'beda-lagi',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }
}
