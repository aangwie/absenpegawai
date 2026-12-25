<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\DeviceToken;
use App\Models\SalarySetting;
use App\Models\User;
use App\Models\WhatsAppMessageLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AttendanceCheckoutReminderTest extends TestCase
{
    use RefreshDatabase;

    private function employee(array $setting = [], ?string $phone = '081234567890'): User
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
            'phone' => $phone,
        ]);

        $employee->salarySetting()->create(array_merge(
            SalarySetting::defaultAttributes(),
            ['work_hours_per_day' => 8],
            $setting
        ));

        DeviceToken::create([
            'user_id' => $employee->id,
            'token' => 'device-token-reminder',
        ]);

        return $employee;
    }

    private function attendance(User $employee, string $checkedInAt = '2026-12-25 08:00:00'): Attendance
    {
        $at = Carbon::parse($checkedInAt);

        return Attendance::create([
            'user_id' => $employee->id,
            'work_date' => $at->toDateString(),
            'check_in_at' => $at,
            'check_in_photo' => 'attendance/2026/12/masuk.jpg',
        ]);
    }

    /**
     * Siapkan kredensial FCM palsu dan respons HTTP gateway WhatsApp + FCM.
     */
    private function fakeServices(bool $whatsappSuccess = true): void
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
        Cache::flush();

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response([
                'access_token' => 'ya29.fake',
                'expires_in' => 3600,
            ]),
            'fcm.googleapis.com/*' => Http::response([
                'name' => 'projects/absen-test/messages/reminder-1',
            ]),
            '127.0.0.1:3000/send' => $whatsappSuccess
                ? Http::response(['success' => true, 'messageId' => 'WA-REMINDER-1'])
                : Http::response(['error' => 'Device absenpegawai not connected.'], 400),
        ]);
    }

    public function test_sends_warning_at_7_5_hours_and_due_reminder_at_8_hours(): void
    {
        $this->fakeServices();

        $this->travelTo(Carbon::parse('2026-12-25 08:00:00'));
        $employee = $this->employee();
        $attendance = $this->attendance($employee);

        // 7 jam 29 menit: belum ada pengingat.
        $this->travelTo(Carbon::parse('2026-12-25 15:29:00'));
        $this->artisan('attendance:checkout-reminders')
            ->expectsOutputToContain('0 pengingat 30 menit, 0 pengingat waktunya pulang.')
            ->assertSuccessful();
        $this->assertDatabaseCount('whatsapp_message_logs', 0);

        // 7 jam 30 menit: pengingat 30 menit sebelum absen pulang.
        $this->travelTo(Carbon::parse('2026-12-25 15:30:00'));
        $this->artisan('attendance:checkout-reminders')
            ->expectsOutputToContain('1 pengingat 30 menit, 0 pengingat waktunya pulang.')
            ->assertSuccessful();

        $attendance->refresh();
        $this->assertNotNull($attendance->checkout_warning_sent_at);
        $this->assertSame('15:30', $attendance->checkout_warning_sent_at->format('H:i'));
        $this->assertNull($attendance->checkout_due_sent_at);

        $this->assertDatabaseHas('whatsapp_message_logs', [
            'phone' => '6281234567890',
            'sender' => null,
            'source' => 'pengingat_pulang_30',
            'status' => 'sent',
            'gateway_message_id' => 'WA-REMINDER-1',
        ]);
        $warningLog = WhatsAppMessageLog::firstOrFail();
        $this->assertStringContainsString('30 menit lagi waktunya absen pulang', $warningLog->message);
        $this->assertStringContainsString('16:00', $warningLog->message);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'fcm.googleapis.com')
            && data_get($request->data(), 'message.token') === 'device-token-reminder'
            && data_get($request->data(), 'message.notification.title') === '30 menit lagi waktunya absen pulang'
            && data_get($request->data(), 'message.data.type') === 'attendance_reminder'
            && data_get($request->data(), 'message.data.stage') === '30_minutes'
            && data_get($request->data(), 'message.data.channel') === 'attendance_reminder'
            && data_get($request->data(), 'message.android.notification.channel_id') === 'attendance_reminder');

        Http::assertSent(fn ($request) => str_contains($request->url(), '127.0.0.1:3000/send')
            && data_get($request->data(), 'nomor_penerima') === '6281234567890'
            && str_contains((string) data_get($request->data(), 'pesan'), 'Pengingat Absen Pulang'));

        // 8 jam: pengingat waktunya absen pulang (karena belum absen pulang).
        $this->travelTo(Carbon::parse('2026-12-25 16:00:00'));
        $this->artisan('attendance:checkout-reminders')
            ->expectsOutputToContain('0 pengingat 30 menit, 1 pengingat waktunya pulang.')
            ->assertSuccessful();

        $attendance->refresh();
        $this->assertNotNull($attendance->checkout_due_sent_at);
        $this->assertSame('16:00', $attendance->checkout_due_sent_at->format('H:i'));

        $this->assertDatabaseCount('whatsapp_message_logs', 2);
        $this->assertDatabaseHas('whatsapp_message_logs', [
            'phone' => '6281234567890',
            'source' => 'pengingat_pulang',
            'status' => 'sent',
        ]);
        $dueLog = WhatsAppMessageLog::query()->where('source', 'pengingat_pulang')->firstOrFail();
        $this->assertStringContainsString('Waktunya Absen Pulang', $dueLog->message);
        $this->assertStringContainsString('belum tercatat absen pulang', $dueLog->message);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'fcm.googleapis.com')
            && data_get($request->data(), 'message.notification.title') === 'Waktunya absen pulang'
            && data_get($request->data(), 'message.data.stage') === 'due');

        // Tidak mengirim ulang pada menit berikutnya.
        $this->travelTo(Carbon::parse('2026-12-25 16:01:00'));
        $this->artisan('attendance:checkout-reminders')
            ->expectsOutputToContain('0 pengingat 30 menit, 0 pengingat waktunya pulang.')
            ->assertSuccessful();
        $this->assertDatabaseCount('whatsapp_message_logs', 2);
    }

    public function test_employee_who_already_checked_out_gets_no_reminder(): void
    {
        $this->fakeServices();

        $this->travelTo(Carbon::parse('2026-12-25 08:00:00'));
        $employee = $this->employee();
        $attendance = $this->attendance($employee);

        $this->travelTo(Carbon::parse('2026-12-25 15:20:00'));
        $attendance->forceFill([
            'check_out_at' => now(),
            'worked_minutes' => 440,
        ])->save();

        $this->travelTo(Carbon::parse('2026-12-25 16:30:00'));
        $this->artisan('attendance:checkout-reminders')
            ->expectsOutputToContain('0 pengingat 30 menit, 0 pengingat waktunya pulang.')
            ->assertSuccessful();

        $this->assertDatabaseCount('whatsapp_message_logs', 0);
        $attendance->refresh();
        $this->assertNull($attendance->checkout_warning_sent_at);
        $this->assertNull($attendance->checkout_due_sent_at);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'fcm.googleapis.com')
            || str_contains($request->url(), '127.0.0.1:3000/send'));
    }

    public function test_reminder_timing_follows_employee_work_hours_setting(): void
    {
        $this->fakeServices();

        $this->travelTo(Carbon::parse('2026-12-25 08:00:00'));
        $employee = $this->employee(['work_hours_per_day' => 7]);
        $this->attendance($employee);

        // 6 jam 30 menit (7,5 jam - 30 menit bila jam kerja 8 jam) belum jatuh tempo.
        $this->travelTo(Carbon::parse('2026-12-25 14:29:00'));
        $this->artisan('attendance:checkout-reminders')
            ->expectsOutputToContain('0 pengingat 30 menit, 0 pengingat waktunya pulang.')
            ->assertSuccessful();

        // Jam kerja 7 jam: pengingat 30 menit pukul 14:30, waktunya pulang pukul 15:00.
        $this->travelTo(Carbon::parse('2026-12-25 14:30:00'));
        $this->artisan('attendance:checkout-reminders')
            ->expectsOutputToContain('1 pengingat 30 menit, 0 pengingat waktunya pulang.')
            ->assertSuccessful();

        $this->travelTo(Carbon::parse('2026-12-25 15:00:00'));
        $this->artisan('attendance:checkout-reminders')
            ->expectsOutputToContain('0 pengingat 30 menit, 1 pengingat waktunya pulang.')
            ->assertSuccessful();

        $this->assertDatabaseCount('whatsapp_message_logs', 2);
    }

    public function test_push_is_still_sent_when_employee_has_no_phone_number(): void
    {
        $this->fakeServices();

        $this->travelTo(Carbon::parse('2026-12-25 08:00:00'));
        $employee = $this->employee([], null);
        $this->attendance($employee);

        $this->travelTo(Carbon::parse('2026-12-25 16:00:00'));
        $this->artisan('attendance:checkout-reminders')
            ->expectsOutputToContain('0 pengingat 30 menit, 1 pengingat waktunya pulang.')
            ->assertSuccessful();

        $this->assertDatabaseCount('whatsapp_message_logs', 0);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'fcm.googleapis.com')
            && data_get($request->data(), 'message.token') === 'device-token-reminder'
            && data_get($request->data(), 'message.data.stage') === 'due');
    }

    public function test_failed_whatsapp_reminder_is_logged_and_not_retried(): void
    {
        $this->fakeServices(whatsappSuccess: false);

        $this->travelTo(Carbon::parse('2026-12-25 08:00:00'));
        $employee = $this->employee();
        $attendance = $this->attendance($employee);

        $this->travelTo(Carbon::parse('2026-12-25 16:00:00'));
        $this->artisan('attendance:checkout-reminders')->assertSuccessful();

        $this->assertDatabaseHas('whatsapp_message_logs', [
            'phone' => '6281234567890',
            'source' => 'pengingat_pulang',
            'status' => 'failed',
            'error' => 'Device absenpegawai not connected.',
        ]);
        $this->assertNotNull($attendance->refresh()->checkout_due_sent_at);

        $this->artisan('attendance:checkout-reminders')
            ->expectsOutputToContain('0 pengingat 30 menit, 0 pengingat waktunya pulang.')
            ->assertSuccessful();
        $this->assertDatabaseCount('whatsapp_message_logs', 1);
    }

    public function test_unfinished_attendance_from_previous_day_is_not_reminded(): void
    {
        $this->fakeServices();

        $this->travelTo(Carbon::parse('2026-12-24 08:00:00'));
        $employee = $this->employee();
        $this->attendance($employee, '2026-12-24 08:00:00');

        $this->travelTo(Carbon::parse('2026-12-25 16:00:00'));
        $this->artisan('attendance:checkout-reminders')
            ->expectsOutputToContain('0 pengingat 30 menit, 0 pengingat waktunya pulang.')
            ->assertSuccessful();

        $this->assertDatabaseCount('whatsapp_message_logs', 0);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'fcm.googleapis.com')
            || str_contains($request->url(), '127.0.0.1:3000/send'));
    }
}
