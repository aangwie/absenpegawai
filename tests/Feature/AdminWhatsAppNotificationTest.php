<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminWhatsAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGateway(): void
    {
        Http::fake([
            'gateway.billnesia.com/send' => Http::response(['success' => true, 'messageId' => 'MSG-1']),
        ]);
    }

    private function adminWithNumbers(): User
    {
        return User::factory()->admin()->create([
            'whatsapp_sender' => '081211112222',
            'whatsapp_recipient' => '081233334444',
        ]);
    }

    private function employee(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_save_two_different_numbers(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('admin.user.whatsapp'), [
            'whatsapp_sender' => '081211112222',
            'whatsapp_recipient' => '081233334444',
        ]);

        $response->assertRedirect(route('admin.user.index'));
        $response->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('081211112222', $admin->whatsapp_sender);
        $this->assertSame('081233334444', $admin->whatsapp_recipient);
        $this->assertTrue($admin->hasWhatsAppNotificationNumbers());
    }

    public function test_admin_cannot_use_the_same_number_for_both_fields(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('admin.user.whatsapp'), [
            'whatsapp_sender' => '081211112222',
            'whatsapp_recipient' => '081211112222',
        ]);

        $response->assertSessionHasErrors('whatsapp_recipient');

        $admin->refresh();
        $this->assertNull($admin->whatsapp_sender);
        $this->assertFalse($admin->hasWhatsAppNotificationNumbers());
    }

    public function test_same_number_with_a_different_format_is_still_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('admin.user.whatsapp'), [
            'whatsapp_sender' => '0812-1111-2222',
            'whatsapp_recipient' => '+62 812 1111 2222',
        ]);

        $response->assertSessionHasErrors('whatsapp_recipient');
        $this->assertFalse($admin->fresh()->hasWhatsAppNotificationNumbers());
    }

    public function test_both_numbers_are_required(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.user.whatsapp'), [
            'whatsapp_sender' => '',
            'whatsapp_recipient' => '',
        ])->assertSessionHasErrors(['whatsapp_sender', 'whatsapp_recipient']);
    }

    public function test_employee_cannot_change_admin_whatsapp_numbers(): void
    {
        $employee = $this->employee();

        $this->actingAs($employee)->put(route('admin.user.whatsapp'), [
            'whatsapp_sender' => '081211112222',
            'whatsapp_recipient' => '081233334444',
        ])->assertForbidden();
    }

    public function test_user_menu_shows_the_whatsapp_numbers_card(): void
    {
        $admin = $this->adminWithNumbers();

        $this->actingAs($admin)
            ->get(route('admin.user.index'))
            ->assertOk()
            ->assertSee('Nomor WhatsApp notifikasi')
            ->assertSee('Nomor pengirim')
            ->assertSee('Nomor penerima')
            ->assertSee('081211112222')
            ->assertSee('081233334444')
            ->assertSee('Siap kirim notifikasi');
    }

    public function test_overtime_submission_notifies_the_admin_whatsapp(): void
    {
        $this->fakeGateway();
        $this->adminWithNumbers();
        $employee = $this->employee();

        $response = $this->actingAs($employee)->post(route('pegawai.lembur.store'), [
            'requested_date' => now()->addDay()->toDateString(),
            'reason' => 'Menyelesaikan laporan bulanan gudang.',
        ]);

        $response->assertRedirect(route('pegawai.lembur'));
        $this->assertDatabaseCount('overtime_requests', 1);

        Http::assertSent(function (Request $request) use ($employee) {
            return str_ends_with($request->url(), '/send')
                && $request['nomor_pengirim'] === '6281211112222'
                && $request['nomor_penerima'] === '6281233334444'
                && str_contains((string) $request['pesan'], 'Pengajuan lembur baru')
                && str_contains((string) $request['pesan'], $employee->name);
        });
    }

    public function test_leave_submission_notifies_the_admin_whatsapp(): void
    {
        $this->fakeGateway();
        $this->adminWithNumbers();
        $employee = $this->employee();

        $response = $this->actingAs($employee)->post(route('pegawai.izin.store'), [
            'type' => LeaveRequest::TYPE_SAKIT,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'reason' => 'Demam tinggi dan harus istirahat di rumah.',
        ]);

        $response->assertRedirect(route('pegawai.izin'));
        $this->assertDatabaseCount('leave_requests', 1);

        Http::assertSent(function (Request $request) use ($employee) {
            return str_ends_with($request->url(), '/send')
                && $request['nomor_pengirim'] === '6281211112222'
                && $request['nomor_penerima'] === '6281233334444'
                && str_contains((string) $request['pesan'], 'Pengajuan Sakit baru')
                && str_contains((string) $request->data()['pesan'], $employee->name);
        });
    }

    public function test_resubmitting_a_rejected_overtime_notifies_the_admin_again(): void
    {
        $this->fakeGateway();
        $this->adminWithNumbers();
        $employee = $this->employee();

        $date = now()->addDay()->toDateString();

        OvertimeRequest::create([
            'user_id' => $employee->id,
            'requested_date' => $date,
            'reason' => 'Pengajuan lama yang ditolak admin.',
            'status' => OvertimeRequest::STATUS_REJECTED,
        ]);

        $this->actingAs($employee)->post(route('pegawai.lembur.store'), [
            'requested_date' => $date,
            'reason' => 'Pengajuan ulang dengan alasan yang sudah diperbaiki.',
        ]);

        $this->assertDatabaseCount('overtime_requests', 1);
        Http::assertSent(fn (Request $request) => str_contains((string) $request['pesan'], 'Pengajuan lembur baru'));
    }

    public function test_no_whatsapp_message_when_admin_numbers_are_not_set(): void
    {
        $this->fakeGateway();
        User::factory()->admin()->create();
        $employee = $this->employee();

        $this->actingAs($employee)->post(route('pegawai.izin.store'), [
            'type' => LeaveRequest::TYPE_IZIN,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'reason' => 'Keperluan keluarga yang tidak bisa ditinggalkan.',
        ])->assertRedirect(route('pegawai.izin'));

        Http::assertNothingSent();
        $this->assertDatabaseCount('leave_requests', 1);
    }

    public function test_submission_still_succeeds_when_the_gateway_fails(): void
    {
        Http::fake([
            'gateway.billnesia.com/send' => Http::response(['error' => 'Device not connected.'], 400),
        ]);

        $this->adminWithNumbers();
        $employee = $this->employee();

        $this->actingAs($employee)->post(route('pegawai.lembur.store'), [
            'requested_date' => now()->addDay()->toDateString(),
            'reason' => 'Lembur perbaikan mesin produksi malam ini.',
        ])->assertRedirect(route('pegawai.lembur'));

        $this->assertDatabaseCount('overtime_requests', 1);
    }

    public function test_api_overtime_submission_notifies_the_admin_whatsapp(): void
    {
        $this->fakeGateway();
        $this->adminWithNumbers();
        $employee = $this->employee();
        $token = $employee->createToken('phpunit')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/overtime', [
                'requested_date' => now()->addDay()->toDateString(),
                'reason' => 'Pengajuan lembur dari aplikasi Android.',
            ]);

        $response->assertCreated();
        $this->assertStringContainsString('WhatsApp', (string) $response->json('message'));

        Http::assertSent(function (Request $request) use ($employee) {
            return str_ends_with($request->url(), '/send')
                && $request['nomor_pengirim'] === '6281211112222'
                && $request['nomor_penerima'] === '6281233334444'
                && str_contains((string) $request['pesan'], 'Pengajuan lembur baru')
                && str_contains((string) $request['pesan'], $employee->name);
        });
    }

    public function test_api_leave_submission_notifies_the_admin_whatsapp(): void
    {
        $this->fakeGateway();
        $this->adminWithNumbers();
        $employee = $this->employee();
        $token = $employee->createToken('phpunit')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/leaves', [
                'type' => LeaveRequest::TYPE_CUTI,
                'start_date' => now()->addDay()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
                'reason' => 'Cuti tahunan yang sudah disetujui atasan.',
            ]);

        $response->assertCreated();
        $this->assertStringContainsString('WhatsApp', (string) $response->json('message'));

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/send')
            && $request['nomor_penerima'] === '6281233334444'
            && str_contains((string) $request['pesan'], 'Pengajuan Cuti baru'));
    }

    public function test_api_submission_is_saved_without_admin_numbers(): void
    {
        $this->fakeGateway();
        User::factory()->admin()->create();
        $employee = $this->employee();
        $token = $employee->createToken('phpunit')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/leaves', [
                'type' => LeaveRequest::TYPE_IZIN,
                'start_date' => now()->addDay()->toDateString(),
                'end_date' => now()->addDay()->toDateString(),
                'reason' => 'Keperluan keluarga mendadak hari ini.',
            ])->assertCreated();

        Http::assertNothingSent();
        $this->assertDatabaseCount('leave_requests', 1);
    }
}
