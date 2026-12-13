<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\WhatsAppGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function fakeGateway(): void
    {
        Http::fake([
            'gateway.billnesia.com/*' => Http::response([
                'success' => true,
                'status' => 'connected',
                'phone_number' => '6281234567890',
                'engine' => 'Baileys',
                'dns' => 'ok',
            ]),
        ]);
    }

    public function test_admin_can_save_gateway_configuration(): void
    {
        $response = $this->actingAs($this->admin())->put(route('admin.whatsapp.update'), [
            'whatsapp_base_url' => 'https://gateway.test/server.js/',
            'whatsapp_device_id' => 'absen-utama',
        ]);

        $response->assertRedirect(route('admin.whatsapp.index'));
        $response->assertSessionHas('success');

        $this->assertSame('https://gateway.test', Setting::get(WhatsAppGateway::KEY_BASE_URL));
        $this->assertSame('absen-utama', Setting::get(WhatsAppGateway::KEY_DEVICE_ID));
    }

    public function test_gateway_url_and_device_id_are_validated(): void
    {
        $this->actingAs($this->admin())->put(route('admin.whatsapp.update'), [
            'whatsapp_base_url' => 'bukan url !',
            'whatsapp_device_id' => 'device id salah!',
        ])->assertSessionHasErrors([
            'whatsapp_base_url',
            'whatsapp_device_id',
        ]);
    }

    public function test_admin_can_save_the_manual_connection_status_form(): void
    {
        $this->fakeGateway();

        $response = $this->actingAs($this->admin())->put(route('admin.whatsapp.connection'), [
            'whatsapp_server_name' => 'Gateway Utama VPS',
            'whatsapp_connection_status' => WhatsAppGateway::STATUS_CONNECTED,
            'whatsapp_connection_note' => 'QR sudah dipindai, perangkat aktif.',
        ]);

        $response->assertRedirect(route('admin.whatsapp.index'));
        $response->assertSessionHas('success');

        $this->assertSame('Gateway Utama VPS', Setting::get(WhatsAppGateway::KEY_SERVER_NAME));
        $this->assertSame(WhatsAppGateway::STATUS_CONNECTED, Setting::get(WhatsAppGateway::KEY_MANUAL_STATUS));
        $this->assertSame('QR sudah dipindai, perangkat aktif.', Setting::get(WhatsAppGateway::KEY_MANUAL_NOTE));
        $this->assertNotNull(Setting::get(WhatsAppGateway::KEY_STATUS_CHECKED_AT));
    }

    public function test_connection_status_is_required_and_must_be_valid(): void
    {
        $this->actingAs($this->admin())->put(route('admin.whatsapp.connection'), [])
            ->assertSessionHasErrors('whatsapp_connection_status');

        $this->actingAs($this->admin())->put(route('admin.whatsapp.connection'), [
            'whatsapp_connection_status' => 'ngawur',
        ])->assertSessionHasErrors('whatsapp_connection_status');
    }

    public function test_employee_cannot_open_or_update_whatsapp_settings(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)->get(route('admin.whatsapp.index'))->assertForbidden();
        $this->actingAs($employee)->put(route('admin.whatsapp.update'), [
            'whatsapp_device_id' => 'absen-utama',
        ])->assertForbidden();
        $this->actingAs($employee)->put(route('admin.whatsapp.connection'), [
            'whatsapp_connection_status' => WhatsAppGateway::STATUS_CONNECTED,
        ])->assertForbidden();
        $this->actingAs($employee)->post(route('admin.whatsapp.test'), [])->assertForbidden();
    }

    public function test_admin_can_send_a_test_message(): void
    {
        $this->fakeGateway();

        $response = $this->actingAs($this->admin())->post(route('admin.whatsapp.test'), [
            'whatsapp_number' => '0812 3456 7890',
            'whatsapp_message' => 'Tes koneksi WhatsApp.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/send')
                && $request['nomor_penerima'] === '6281234567890'
                && $request['pesan'] === 'Tes koneksi WhatsApp.';
        });
    }

    public function test_whatsapp_page_shows_manual_status_and_saved_server(): void
    {
        $this->fakeGateway();

        Setting::put(WhatsAppGateway::KEY_SERVER_NAME, 'Server Hosting');
        Setting::put(WhatsAppGateway::KEY_MANUAL_STATUS, WhatsAppGateway::STATUS_CONNECTED);
        Setting::put(WhatsAppGateway::KEY_MANUAL_NOTE, 'Perangkat aktif');

        $this->actingAs($this->admin())
            ->get(route('admin.whatsapp.index'))
            ->assertOk()
            ->assertSee('Form status koneksi')
            ->assertSee('Server Hosting')
            ->assertSee('Terhubung')
            ->assertSee('Perangkat aktif')
            ->assertSee('Simpan Status Koneksi');
    }
}
