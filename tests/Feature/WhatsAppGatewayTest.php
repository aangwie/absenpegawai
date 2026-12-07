<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\WhatsAppGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppGatewayTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * Tiru seluruh endpoint gateway (sesuai `server.js` pada billnesia).
     */
    private function fakeGateway(): void
    {
        Http::fake([
            'gateway.billnesia.com/health' => Http::response([
                'status' => 'ok',
                'engine' => 'Baileys',
                'activeSessions' => 1,
                'dns' => 'Connected',
            ]),
            'gateway.billnesia.com/status/*' => Http::response([
                'status' => 'connected',
                'phone_number' => '6281234567890',
            ]),
            'gateway.billnesia.com/qr/*' => Http::response([
                'status' => 'pending',
                'qr' => 'data:image/png;base64,AAAA',
            ]),
            'gateway.billnesia.com/send' => Http::response([
                'success' => true,
                'messageId' => 'MSG-1',
            ]),
            'gateway.billnesia.com/disconnect/*' => Http::response([
                'success' => true,
                'message' => 'Disconnected',
            ]),
        ]);
    }

    public function test_employee_cannot_access_whatsapp_menu(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)->get(route('admin.whatsapp.index'))->assertForbidden();
        $this->actingAs($employee)->get(route('admin.whatsapp.status'))->assertForbidden();
        $this->actingAs($employee)->get(route('admin.whatsapp.qr'))->assertForbidden();
        $this->actingAs($employee)->post(route('admin.whatsapp.qr.reset'))->assertForbidden();
        $this->actingAs($employee)->post(route('admin.whatsapp.test'), [])->assertForbidden();
        $this->actingAs($employee)->post(route('admin.whatsapp.disconnect'))->assertForbidden();
        $this->actingAs($employee)->put(route('admin.whatsapp.update'), [])->assertForbidden();
    }

    public function test_admin_can_view_whatsapp_menu_with_connection_state(): void
    {
        $this->fakeGateway();

        $response = $this->actingAs($this->admin())->get(route('admin.whatsapp.index'));

        $response->assertOk()
            ->assertSee('Gateway WhatsApp')
            ->assertSee('Status koneksi')
            ->assertSee('QR pairing')
            ->assertSee('Terhubung')
            ->assertSee('+6281234567890')
            ->assertSee('Baileys')
            ->assertSee('Simpan Pengaturan')
            ->assertSee('data-wa-panel', false)
            ->assertSee('data-wa-qr', false);
    }

    public function test_status_endpoint_returns_gateway_state(): void
    {
        $this->fakeGateway();

        $response = $this->actingAs($this->admin())->getJson(route('admin.whatsapp.status'));

        $response->assertOk()->assertJson([
            'success' => true,
            'status' => 'connected',
            'phone_number' => '6281234567890',
        ]);
    }

    public function test_qr_endpoint_returns_scannable_data_url(): void
    {
        $this->fakeGateway();

        $response = $this->actingAs($this->admin())->getJson(route('admin.whatsapp.qr'));

        $response->assertOk()->assertJson([
            'success' => true,
            'status' => 'pending',
            'qr' => 'data:image/png;base64,AAAA',
        ]);
    }

    public function test_menu_still_renders_when_gateway_is_down(): void
    {
        Http::fake([
            'gateway.billnesia.com/*' => Http::response(['error' => 'Gateway down'], 500),
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.whatsapp.index'))
            ->assertOk()
            ->assertSee('Gateway WhatsApp')
            ->assertSee('Gateway down');
    }

    public function test_admin_can_send_a_test_message(): void
    {
        $this->fakeGateway();

        $response = $this->actingAs($this->admin())->post(route('admin.whatsapp.test'), [
            'whatsapp_number' => '081234567890',
            'whatsapp_message' => 'Halo dari pengujian.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        Http::assertSent(function (Request $request) {
            return str_ends_with($request->url(), '/send')
                && $request['device_id'] === WhatsAppGateway::DEFAULT_DEVICE_ID
                && $request['nomor_penerima'] === '6281234567890'
                && $request['pesan'] === 'Halo dari pengujian.';
        });
    }

    public function test_gateway_error_is_shown_when_sending_fails(): void
    {
        Http::fake([
            'gateway.billnesia.com/send' => Http::response(['error' => 'Device absenpegawai not connected.'], 400),
        ]);

        $response = $this->actingAs($this->admin())->post(route('admin.whatsapp.test'), [
            'whatsapp_number' => '081234567890',
            'whatsapp_message' => 'Tes.',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('not connected', (string) session('error'));
    }

    public function test_saving_settings_normalizes_the_gateway_script_url(): void
    {
        $this->fakeGateway();

        $response = $this->actingAs($this->admin())->put(route('admin.whatsapp.update'), [
            'whatsapp_base_url' => 'https://gateway.billnesia.com/server.js',
            'whatsapp_device_id' => 'kantor-pusat',
        ]);

        $response->assertRedirect(route('admin.whatsapp.index'));
        $response->assertSessionHas('success');

        $this->assertSame('https://gateway.billnesia.com', Setting::get(WhatsAppGateway::KEY_BASE_URL));
        $this->assertSame('kantor-pusat', Setting::get(WhatsAppGateway::KEY_DEVICE_ID));
    }

    public function test_device_id_only_accepts_safe_characters(): void
    {
        $response = $this->actingAs($this->admin())->put(route('admin.whatsapp.update'), [
            'whatsapp_base_url' => 'https://gateway.billnesia.com',
            'whatsapp_device_id' => 'device id!',
        ]);

        $response->assertSessionHasErrors('whatsapp_device_id');
    }

    public function test_admin_can_disconnect_the_device(): void
    {
        $this->fakeGateway();

        $response = $this->actingAs($this->admin())->post(route('admin.whatsapp.disconnect'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/disconnect/'));
    }

    public function test_reloading_qr_forces_a_new_session(): void
    {
        $this->fakeGateway();

        $this->actingAs($this->admin())->post(route('admin.whatsapp.qr.reset'))->assertSessionHas('success');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'force=true'));
    }

    public function test_menu_warns_about_employees_without_whatsapp_number(): void
    {
        $this->fakeGateway();

        User::factory()->create(['phone' => null]);

        $this->actingAs($this->admin())
            ->get(route('admin.whatsapp.index'))
            ->assertOk()
            ->assertSee('belum punya nomor WhatsApp');
    }

    public function test_base_url_is_normalized_to_the_gateway_root(): void
    {
        $this->assertSame('https://gateway.billnesia.com', WhatsAppGateway::normalizeBaseUrl('https://gateway.billnesia.com/server.js'));
        $this->assertSame('https://gateway.billnesia.com', WhatsAppGateway::normalizeBaseUrl('https://gateway.billnesia.com/server.js/'));
        $this->assertSame('https://gateway.billnesia.com', WhatsAppGateway::normalizeBaseUrl('gateway.billnesia.com'));
        $this->assertSame('http://localhost:3123', WhatsAppGateway::normalizeBaseUrl('http://localhost:3123/'));
        $this->assertSame(WhatsAppGateway::DEFAULT_BASE_URL, WhatsAppGateway::normalizeBaseUrl(''));
    }

    public function test_phone_numbers_are_normalized_to_62_format(): void
    {
        $gateway = app(WhatsAppGateway::class);

        $this->assertSame('6281234567890', $gateway->normalizePhone('081234567890'));
        $this->assertSame('6281234567890', $gateway->normalizePhone('+62 812-3456-7890'));
        $this->assertSame('6281234567890', $gateway->normalizePhone('81234567890'));
        $this->assertSame('6281234567890', $gateway->normalizePhone('006281234567890'));
        $this->assertSame('', $gateway->normalizePhone(null));
    }
}
