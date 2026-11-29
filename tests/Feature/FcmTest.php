<?php

namespace Tests\Feature;

use App\Models\DeviceToken;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\SalarySetting;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FcmTest extends TestCase
{
    use RefreshDatabase;

    private function employee(): User
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);

        $employee->salarySetting()->create(SalarySetting::defaultAttributes());

        return $employee;
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('phpunit')->plainTextToken;
    }

    /**
     * Siapkan file service account palsu agar FcmService dianggap terkonfigurasi.
     *
     * Kunci RSA diambil dari fixture agar tidak bergantung konfigurasi openssl
     * pada mesin pengujian.
     */
    private function fakeCredentials(): void
    {
        $privateKey = (string) file_get_contents(base_path('tests/Fixtures/fcm-test-key.pem'));

        $path = storage_path('app/firebase/test-service-account.json');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents($path, json_encode([
            'type' => 'service_account',
            'project_id' => 'absen-test',
            'client_email' => 'fcm@absen-test.iam.gserviceaccount.com',
            'private_key' => $privateKey,
        ]));

        config(['services.fcm.credentials' => $path]);

        // Hindari access token dari cache pengujian sebelumnya.
        Cache::flush();
    }

    public function test_fcm_is_not_configured_without_credentials(): void
    {
        config(['services.fcm.credentials' => storage_path('app/firebase/missing.json')]);

        $fcm = app(FcmService::class);

        $this->assertFalse($fcm->isConfigured());
        $this->assertSame(0, $fcm->sendToTokens(['token-a'], 'Judul', 'Isi'));
    }

    public function test_employee_can_register_device_token(): void
    {
        $employee = $this->employee();

        $this->postJson('/api/device-token', [
            'token' => 'fcm-token-123',
            'device_name' => 'Pixel 7',
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
        ])->assertCreated();

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $employee->id,
            'token' => 'fcm-token-123',
            'platform' => 'android',
        ]);
    }

    public function test_registering_same_token_twice_keeps_single_row(): void
    {
        $employee = $this->employee();
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($employee)];

        $this->postJson('/api/device-token', ['token' => 'same-token'], $headers)->assertCreated();
        $this->postJson('/api/device-token', ['token' => 'same-token'], $headers)->assertCreated();

        $this->assertDatabaseCount('device_tokens', 1);
    }

    public function test_token_is_reassigned_when_another_user_logs_in_on_same_device(): void
    {
        $first = $this->employee();
        $second = $this->employee();

        $this->postJson('/api/device-token', ['token' => 'shared-token'], [
            'Authorization' => 'Bearer '.$this->tokenFor($first),
        ])->assertCreated();

        // Guard cache dibersihkan agar permintaan kedua benar-benar memakai
        // token pengguna berikutnya (bukan hasil autentikasi yang di-cache).
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/device-token', ['token' => 'shared-token'], [
            'Authorization' => 'Bearer '.$this->tokenFor($second),
        ])->assertCreated();

        $this->assertDatabaseCount('device_tokens', 1);
        $this->assertDatabaseHas('device_tokens', [
            'token' => 'shared-token',
            'user_id' => $second->id,
        ]);
    }

    public function test_employee_can_unregister_device_token(): void
    {
        $employee = $this->employee();
        $headers = ['Authorization' => 'Bearer '.$this->tokenFor($employee)];

        DeviceToken::create([
            'user_id' => $employee->id,
            'token' => 'remove-me',
        ]);

        $this->deleteJson('/api/device-token', ['token' => 'remove-me'], $headers)->assertOk();

        $this->assertDatabaseCount('device_tokens', 0);
    }

    public function test_employee_cannot_unregister_another_users_token(): void
    {
        $owner = $this->employee();
        $other = $this->employee();

        DeviceToken::create(['user_id' => $owner->id, 'token' => 'owned-token']);

        $this->deleteJson('/api/device-token', ['token' => 'owned-token'], [
            'Authorization' => 'Bearer '.$this->tokenFor($other),
        ])->assertOk();

        $this->assertDatabaseCount('device_tokens', 1);
    }

    public function test_device_token_requires_authentication(): void
    {
        $this->postJson('/api/device-token', ['token' => 'abc'])->assertUnauthorized();
        $this->deleteJson('/api/device-token', ['token' => 'abc'])->assertUnauthorized();
    }

    public function test_device_token_is_required(): void
    {
        $employee = $this->employee();

        $this->postJson('/api/device-token', [], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
        ])->assertStatus(422)->assertJsonValidationErrors('token');
    }

    public function test_approving_overtime_sends_push_notification(): void
    {
        $this->fakeCredentials();

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.fake', 'expires_in' => 3600]),
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/absen-test/messages/1']),
        ]);

        $employee = $this->employee();
        DeviceToken::create(['user_id' => $employee->id, 'token' => 'device-token-a']);

        $overtime = OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => '2026-11-30',
            'reason' => 'Menyelesaikan pekerjaan produksi',
            'status' => OvertimeRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.lembur.approve', $overtime), ['approved_hours' => 2])
            ->assertSessionHas('success');

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'fcm.googleapis.com')) {
                return false;
            }

            $payload = $request->data();

            return data_get($payload, 'message.token') === 'device-token-a'
                && str_contains((string) data_get($payload, 'message.notification.title'), 'disetujui')
                && data_get($payload, 'message.data.type') === 'overtime';
        });
    }

    public function test_approving_leave_sends_push_notification(): void
    {
        $this->fakeCredentials();

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.fake', 'expires_in' => 3600]),
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/absen-test/messages/2']),
        ]);

        $employee = $this->employee();
        DeviceToken::create(['user_id' => $employee->id, 'token' => 'device-token-b']);

        $leave = LeaveRequest::create([
            'user_id' => $employee->id,
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-01',
            'reason' => 'Keperluan keluarga di luar kota',
            'status' => LeaveRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.izin.approve', $leave), ['admin_note' => 'Disetujui'])
            ->assertSessionHas('success');

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'fcm.googleapis.com')) {
                return false;
            }

            $payload = $request->data();

            return data_get($payload, 'message.token') === 'device-token-b'
                && str_contains((string) data_get($payload, 'message.notification.body'), 'Disetujui')
                && data_get($payload, 'message.data.type') === 'leave';
        });
    }

    public function test_rejected_overtime_also_notifies_the_employee(): void
    {
        $this->fakeCredentials();

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.fake', 'expires_in' => 3600]),
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/absen-test/messages/3']),
        ]);

        $employee = $this->employee();
        DeviceToken::create(['user_id' => $employee->id, 'token' => 'device-token-c']);

        $overtime = OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => '2026-12-02',
            'reason' => 'Menyelesaikan pekerjaan produksi',
            'status' => OvertimeRequest::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.lembur.reject', $overtime), ['admin_note' => 'Beban kerja tinggi'])
            ->assertSessionHas('success');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'fcm.googleapis.com')
            && str_contains((string) data_get($request->data(), 'message.notification.title'), 'ditolak'));
    }

    public function test_invalid_token_is_removed_after_fcm_rejects_it(): void
    {
        $this->fakeCredentials();

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.fake']),
            'fcm.googleapis.com/*' => Http::response([
                'error' => [
                    'status' => 'NOT_FOUND',
                    'details' => [['errorCode' => 'UNREGISTERED']],
                ],
            ], 404),
        ]);

        $employee = $this->employee();
        DeviceToken::create(['user_id' => $employee->id, 'token' => 'stale-token']);

        app(FcmService::class)->sendToUser($employee, 'Judul', 'Isi');

        $this->assertDatabaseCount('device_tokens', 0);
    }
}
