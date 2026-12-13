<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGateway(): void
    {
        Http::fake([
            'gateway.billnesia.com/send' => Http::response(['success' => true, 'messageId' => 'MSG-1']),
            'gateway.billnesia.com/status/*' => Http::response(['status' => 'connected', 'phone_number' => '628111111111']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function employee(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
            'phone' => '081234567890',
        ], $attributes));
    }

    public function test_login_page_offers_a_forgot_password_link(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa password')
            ->assertSee(route('password.request'), false);
    }

    public function test_guest_can_open_the_forgot_password_page(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa password')
            ->assertSee('Email atau nomor HP')
            ->assertSee('Kirim Tautan ke WhatsApp');
    }

    public function test_reset_link_is_sent_to_the_employee_whatsapp_number(): void
    {
        $this->fakeGateway();
        $employee = $this->employee();

        $response = $this->post(route('password.email'), ['identifier' => $employee->email]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        Http::assertSent(function (Request $request) use ($employee) {
            return str_ends_with($request->url(), '/send')
                && $request['nomor_penerima'] === '6281234567890'
                && str_contains((string) $request['pesan'], $employee->name)
                && str_contains((string) $request['pesan'], '/reset-password/');
        });

        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_reset_link_is_sent_to_the_admin_recipient_number(): void
    {
        $this->fakeGateway();
        $employee = $this->employee();

        User::factory()->admin()->create([
            'whatsapp_sender' => '081211112222',
            'whatsapp_recipient' => '081233334444',
        ]);

        $response = $this->post(route('password.email'), ['identifier' => $employee->email]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        Http::assertSent(function (Request $request) use ($employee) {
            return str_ends_with($request->url(), '/send')
                && $request['nomor_penerima'] === '6281233334444'
                && str_contains((string) $request['pesan'], $employee->name)
                && str_contains((string) $request['pesan'], '/reset-password/');
        });

        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_admin_recipient_receives_link_even_when_employee_has_no_phone(): void
    {
        $this->fakeGateway();
        $employee = $this->employee(['phone' => null]);

        User::factory()->admin()->create([
            'whatsapp_recipient' => '081233334444',
        ]);

        $this->post(route('password.email'), ['identifier' => $employee->email])
            ->assertRedirect(route('login'));

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/send')
            && $request['nomor_penerima'] === '6281233334444');

        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_admin_can_request_reset_using_registered_email(): void
    {
        $this->fakeGateway();

        $admin = User::factory()->admin()->create([
            'email' => 'admin.reset@absen.test',
            'phone' => '081233334444',
            'whatsapp_recipient' => '081299999999',
        ]);

        $response = $this->post(route('password.email'), ['identifier' => $admin->email]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/send')
            && $request['nomor_penerima'] === '6281233334444'
            && str_contains((string) $request['pesan'], '/reset-password/'));

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $admin->email]);
    }

    public function test_admin_can_request_reset_using_registered_phone_number(): void
    {
        $this->fakeGateway();

        $admin = User::factory()->admin()->create([
            'email' => 'admin.phone@absen.test',
            'phone' => '0812 3333 4444',
        ]);

        // Nomor boleh ditulis dengan format berbeda; sistem menormalkannya.
        $response = $this->post(route('password.email'), ['identifier' => '+62 812-3333-4444']);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/send')
            && $request['nomor_penerima'] === '6281233334444'
            && str_contains((string) $request['pesan'], '/reset-password/'));

        $this->assertDatabaseHas('password_reset_tokens', ['email' => $admin->email]);
    }

    public function test_unknown_phone_number_does_not_trigger_a_whatsapp_message(): void
    {
        $this->fakeGateway();

        $this->post(route('password.email'), ['identifier' => '081200000000'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        Http::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_unknown_email_does_not_trigger_a_whatsapp_message(): void
    {
        $this->fakeGateway();

        $this->post(route('password.email'), ['identifier' => 'tidak-ada@absen.test'])
            ->assertRedirect(route('login'));

        Http::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_employee_without_phone_number_does_not_receive_a_link(): void
    {
        $this->fakeGateway();
        $employee = $this->employee(['phone' => null]);

        $this->post(route('password.email'), ['identifier' => $employee->email])
            ->assertRedirect(route('login'));

        Http::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_inactive_employee_does_not_receive_a_link(): void
    {
        $this->fakeGateway();
        $employee = $this->employee(['is_active' => false]);

        $this->post(route('password.email'), ['identifier' => $employee->email]);

        Http::assertNothingSent();
    }

    public function test_reset_page_rejects_an_invalid_token(): void
    {
        $employee = $this->employee();

        $this->get(route('password.reset', ['token' => 'token-palsu', 'email' => $employee->email]))
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('error');
    }

    public function test_employee_can_set_a_new_password_from_the_whatsapp_link(): void
    {
        $employee = $this->employee();
        $token = Password::broker()->createToken($employee);

        $this->get(route('password.reset', ['token' => $token, 'email' => $employee->email]))
            ->assertOk()
            ->assertSee('Buat password baru')
            ->assertSee($employee->email);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $employee->email,
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        $this->assertTrue(Hash::check('password-baru', $employee->fresh()->password));
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_new_password_must_be_confirmed_and_long_enough(): void
    {
        $employee = $this->employee();
        $token = Password::broker()->createToken($employee);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $employee->email,
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $employee->email,
            'password' => 'password-baru',
            'password_confirmation' => 'beda-lagi',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $employee->fresh()->password));
    }

    public function test_admin_can_send_a_reset_link_from_the_employee_list(): void
    {
        $this->fakeGateway();
        $admin = User::factory()->admin()->create();
        $employee = $this->employee();

        $response = $this->actingAs($admin)->post(route('admin.pegawai.reset-link', $employee));

        $response->assertRedirect(route('admin.pegawai.index'));
        $response->assertSessionHas('success');

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/send')
            && $request['nomor_penerima'] === '6281234567890');
    }

    public function test_admin_cannot_send_a_link_when_the_employee_has_no_phone(): void
    {
        $this->fakeGateway();
        $admin = User::factory()->admin()->create();
        $employee = $this->employee(['phone' => null]);

        $response = $this->actingAs($admin)->post(route('admin.pegawai.reset-link', $employee));

        $response->assertSessionHas('error');
        Http::assertNothingSent();
    }

    public function test_employee_cannot_send_reset_links_to_other_users(): void
    {
        $employee = $this->employee();
        $other = $this->employee();

        $this->actingAs($employee)
            ->post(route('admin.pegawai.reset-link', $other))
            ->assertForbidden();
    }
}
