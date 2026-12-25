<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhatsAppMessageLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppMessageLogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function fakeGateway(): void
    {
        Http::fake([
            '127.0.0.1:3000/health' => Http::response([
                'status' => 'ok',
                'engine' => 'Baileys',
                'activeSessions' => 1,
                'dns' => 'Connected',
            ]),
            '127.0.0.1:3000/status/*' => Http::response([
                'status' => 'connected',
                'phone_number' => '6281234567890',
            ]),
            '127.0.0.1:3000/qr/*' => Http::response([
                'status' => 'pending',
                'qr' => 'data:image/png;base64,AAAA',
            ]),
            '127.0.0.1:3000/send' => Http::response([
                'success' => true,
                'messageId' => 'MSG-1',
            ]),
        ]);
    }

    private function log(array $attributes = []): WhatsAppMessageLog
    {
        return WhatsAppMessageLog::create(array_merge([
            'phone' => '6281234567890',
            'sender' => null,
            'message' => 'Pesan uji log.',
            'source' => 'uji_kirim',
            'status' => WhatsAppMessageLog::STATUS_SENT,
            'sent_at' => now(),
        ], $attributes));
    }

    public function test_successful_send_is_logged_as_sent(): void
    {
        $this->fakeGateway();

        $this->actingAs($this->admin())->post(route('admin.whatsapp.test'), [
            'whatsapp_number' => '0812 3456 7890',
            'whatsapp_message' => 'Halo dari pengujian log.',
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('whatsapp_message_logs', 1);
        $this->assertDatabaseHas('whatsapp_message_logs', [
            'phone' => '6281234567890',
            'sender' => null,
            'message' => 'Halo dari pengujian log.',
            'source' => 'uji_kirim',
            'status' => WhatsAppMessageLog::STATUS_SENT,
            'gateway_message_id' => 'MSG-1',
            'error' => null,
        ]);

        $this->assertNotNull(WhatsAppMessageLog::first()->sent_at);
    }

    public function test_failed_send_is_logged_as_failed_with_the_gateway_error(): void
    {
        Http::fake([
            '127.0.0.1:3000/send' => Http::response(['error' => 'Device absenpegawai not connected.'], 400),
        ]);

        $this->actingAs($this->admin())->post(route('admin.whatsapp.test'), [
            'whatsapp_number' => '081234567890',
            'whatsapp_message' => 'Tes gagal.',
        ])->assertSessionHas('error');

        $log = WhatsAppMessageLog::firstOrFail();

        $this->assertSame(WhatsAppMessageLog::STATUS_FAILED, $log->status);
        $this->assertSame('6281234567890', $log->phone);
        $this->assertSame('Device absenpegawai not connected.', $log->error);
        $this->assertNull($log->sent_at);
    }

    public function test_submission_notifications_are_logged_with_their_source(): void
    {
        Http::fake([
            '127.0.0.1:3000/send' => Http::response(['success' => true, 'messageId' => 'MSG-2']),
        ]);

        User::factory()->admin()->create([
            'whatsapp_sender' => '081211112222',
            'whatsapp_recipient' => '081233334444',
        ]);

        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);

        $this->actingAs($employee)->post(route('pegawai.lembur.store'), [
            'requested_date' => now()->addDay()->toDateString(),
            'reason' => 'Menyelesaikan laporan bulanan gudang.',
        ])->assertRedirect(route('pegawai.lembur'));

        $this->assertDatabaseHas('whatsapp_message_logs', [
            'phone' => '6281233334444',
            'sender' => '6281211112222',
            'source' => 'pengajuan_lembur',
            'status' => WhatsAppMessageLog::STATUS_SENT,
        ]);
    }

    public function test_reset_password_message_is_logged(): void
    {
        Http::fake([
            '127.0.0.1:3000/send' => Http::response(['success' => true, 'messageId' => 'MSG-3']),
        ]);

        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
            'phone' => '081234567890',
        ]);

        $this->post(route('password.email'), ['identifier' => $employee->email])
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('whatsapp_message_logs', [
            'phone' => '6281234567890',
            'source' => 'reset_password',
            'status' => WhatsAppMessageLog::STATUS_SENT,
        ]);
    }

    public function test_whatsapp_page_shows_all_logs_with_statuses_and_actions(): void
    {
        $this->fakeGateway();

        $this->log([
            'phone' => '6281111111111',
            'sender' => '6281211112222',
            'message' => 'Pesan terkirim pertama.',
            'source' => 'pengajuan_lembur',
            'status' => WhatsAppMessageLog::STATUS_SENT,
        ]);
        $this->log([
            'phone' => '6282222222222',
            'message' => 'Pesan masih menunggu.',
            'source' => 'manual',
            'status' => WhatsAppMessageLog::STATUS_PENDING,
            'sent_at' => null,
        ]);
        $this->log([
            'phone' => '6283333333333',
            'message' => 'Pesan gagal terkirim.',
            'source' => 'pengajuan_ijin',
            'status' => WhatsAppMessageLog::STATUS_FAILED,
            'error' => 'Gateway menolak permintaan (HTTP 500).',
            'sent_at' => null,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.whatsapp.index'))
            ->assertOk()
            ->assertSee('Log pesan WhatsApp')
            ->assertSee('Riwayat pengiriman')
            ->assertSee('Pesan terkirim pertama.')
            ->assertSee('Pesan masih menunggu.')
            ->assertSee('Pesan gagal terkirim.')
            ->assertSee('Terkirim')
            ->assertSee('Pending')
            ->assertSee('Gagal')
            ->assertSee('Gateway menolak permintaan (HTTP 500).')
            ->assertSee('Kirim Ulang')
            ->assertSee('Hapus Semua Log')
            ->assertSee('Notifikasi lembur')
            ->assertSee('Notifikasi ijin');
    }

    public function test_logs_can_be_filtered_by_status_and_searched(): void
    {
        $this->fakeGateway();

        $this->log([
            'phone' => '6281111111111',
            'message' => 'Pesan sukses.',
            'status' => WhatsAppMessageLog::STATUS_SENT,
        ]);
        $this->log([
            'phone' => '6289999999999',
            'message' => 'Pesan gagal khusus.',
            'status' => WhatsAppMessageLog::STATUS_FAILED,
            'error' => 'Device not connected.',
            'sent_at' => null,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.whatsapp.index', ['status' => 'failed']))
            ->assertOk()
            ->assertSee('Pesan gagal khusus.')
            ->assertDontSee('Pesan sukses.');

        $this->actingAs($this->admin())
            ->get(route('admin.whatsapp.index', ['search' => '6289999999999']))
            ->assertOk()
            ->assertSee('Pesan gagal khusus.')
            ->assertDontSee('Pesan sukses.');
    }

    public function test_admin_can_resend_a_logged_message(): void
    {
        $this->fakeGateway();

        $log = $this->log([
            'phone' => '6281233334444',
            'sender' => '6281211112222',
            'message' => 'Pesan yang akan dikirim ulang.',
            'status' => WhatsAppMessageLog::STATUS_FAILED,
            'error' => 'Device not connected.',
            'sent_at' => null,
        ]);

        $response = $this->actingAs($this->admin())
            ->post(route('admin.whatsapp.logs.resend', $log));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        Http::assertSent(function (Request $request) {
            return str_ends_with($request->url(), '/send')
                && $request['nomor_penerima'] === '6281233334444'
                && $request['nomor_pengirim'] === '6281211112222'
                && $request['pesan'] === 'Pesan yang akan dikirim ulang.';
        });

        $this->assertDatabaseCount('whatsapp_message_logs', 2);
        $this->assertDatabaseHas('whatsapp_message_logs', [
            'phone' => '6281233334444',
            'sender' => '6281211112222',
            'message' => 'Pesan yang akan dikirim ulang.',
            'source' => 'kirim_ulang',
            'status' => WhatsAppMessageLog::STATUS_SENT,
        ]);
    }

    public function test_failed_resend_creates_a_new_failed_log(): void
    {
        Http::fake([
            '127.0.0.1:3000/send' => Http::response(['error' => 'Device not connected.'], 400),
        ]);

        $log = $this->log([
            'status' => WhatsAppMessageLog::STATUS_FAILED,
            'error' => 'Gagal sebelumnya.',
            'sent_at' => null,
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.whatsapp.logs.resend', $log))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('whatsapp_message_logs', 2);
        $this->assertDatabaseHas('whatsapp_message_logs', [
            'source' => 'kirim_ulang',
            'status' => WhatsAppMessageLog::STATUS_FAILED,
            'error' => 'Device not connected.',
        ]);
    }

    public function test_resend_is_rejected_when_log_has_no_recipient(): void
    {
        Http::fake();

        $log = $this->log([
            'phone' => null,
            'status' => WhatsAppMessageLog::STATUS_FAILED,
            'sent_at' => null,
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.whatsapp.logs.resend', $log))
            ->assertSessionHas('error');

        Http::assertNothingSent();
        $this->assertDatabaseCount('whatsapp_message_logs', 1);
    }

    public function test_admin_can_clear_all_logs(): void
    {
        $this->fakeGateway();

        $this->log();
        $this->log(['status' => WhatsAppMessageLog::STATUS_FAILED, 'sent_at' => null]);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.whatsapp.logs.clear'));

        $response->assertRedirect(route('admin.whatsapp.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseCount('whatsapp_message_logs', 0);
    }

    public function test_employee_cannot_resend_or_clear_logs(): void
    {
        $employee = User::factory()->create();
        $log = $this->log();

        $this->actingAs($employee)
            ->post(route('admin.whatsapp.logs.resend', $log))
            ->assertForbidden();

        $this->actingAs($employee)
            ->delete(route('admin.whatsapp.logs.clear'))
            ->assertForbidden();

        $this->assertDatabaseCount('whatsapp_message_logs', 1);
    }
}
