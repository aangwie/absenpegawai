<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_view_user_management_page(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Manajemen user')
            ->assertSee($admin->email)
            ->assertSee('Tambah Admin');
    }

    public function test_employee_cannot_access_user_management(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($employee)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($employee)->post(route('admin.users.store'), [])->assertForbidden();
    }

    public function test_admin_can_create_another_admin(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.users.store'), [
            'name' => 'Admin Kedua',
            'email' => 'admin2@absen.test',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $created = User::where('email', 'admin2@absen.test')->firstOrFail();
        $this->assertSame(User::ROLE_ADMIN, $created->role);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('password-baru', $created->password));
    }

    public function test_admin_email_must_be_unique(): void
    {
        $existing = $this->admin();

        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), [
                'name' => 'Duplikat',
                'email' => $existing->email,
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_admin_can_update_another_admin_without_changing_password(): void
    {
        $admin = $this->admin();
        $target = User::factory()->admin()->create(['name' => 'Nama Lama']);

        $response = $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => 'Nama Baru',
            'email' => $target->email,
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $target->refresh();
        $this->assertSame('Nama Baru', $target->name);
        $this->assertTrue(Hash::check('password', $target->password));
    }

    public function test_admin_can_change_another_admin_password(): void
    {
        $admin = $this->admin();
        $target = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'password' => 'password-baru-sekali',
            'password_confirmation' => 'password-baru-sekali',
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertTrue(Hash::check('password-baru-sekali', $target->refresh()->password));
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertSessionHas('error');
        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->delete(route('admin.users.destroy', $admin));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_delete_another_admin(): void
    {
        $admin = $this->admin();
        $target = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->delete(route('admin.users.destroy', $target));

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_user_management_cannot_edit_or_delete_employee_accounts(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.users.edit', $employee))->assertNotFound();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $employee))->assertNotFound();
    }
}
