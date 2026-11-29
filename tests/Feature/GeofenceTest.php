<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\SalarySetting;
use App\Models\Setting;
use App\Models\User;
use App\Support\Geofence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GeofenceTest extends TestCase
{
    use RefreshDatabase;

    /** Koordinat pusat kantor untuk pengujian. */
    private const CENTER_LAT = -6.2000000;

    private const CENTER_LNG = 106.8166667;

    private function employee(): User
    {
        $employee = User::factory()->create([
            'role' => User::ROLE_EMPLOYEE,
            'is_active' => true,
        ]);

        $employee->salarySetting()->create([
            'pay_mode' => SalarySetting::MODE_DAILY,
            'monthly_rate' => 0,
            'weekly_rate' => 0,
            'daily_rate' => 200000,
            'overtime_rate' => 30000,
            'work_hours_per_day' => 8,
            'overtime_threshold_hours' => 9,
        ]);

        return $employee;
    }

    private function enableGeofence(float $radiusKm = 30): void
    {
        Setting::put(Geofence::KEY_ENABLED, '1');
        Setting::put(Geofence::KEY_LATITUDE, (string) self::CENTER_LAT);
        Setting::put(Geofence::KEY_LONGITUDE, (string) self::CENTER_LNG);
        Setting::put(Geofence::KEY_RADIUS_KM, (string) $radiusKm);
    }

    private function tokenFor(User $user, string $device = 'phpunit'): string
    {
        return $user->createToken($device)->plainTextToken;
    }

    private function checkIn(User $employee, float $latitude, float $longitude)
    {
        return $this->post('/api/attendance/check-in', [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
            'latitude' => $latitude,
            'longitude' => $longitude,
        ], [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ]);
    }

    public function test_geofence_is_disabled_by_default(): void
    {
        $this->assertFalse(Geofence::isEnabled());
        $this->assertNull(Geofence::latitude());
        $this->assertSame((float) Geofence::DEFAULT_RADIUS_KM, Geofence::radiusKm());
    }

    public function test_max_radius_is_thirty_kilometres(): void
    {
        $this->assertSame(30, Geofence::MAX_RADIUS_KM);
    }

    public function test_haversine_distance_is_accurate(): void
    {
        // 1 derajat lintang ≈ 111,2 km.
        $distance = Geofence::haversine(0, 0, 1, 0);

        $this->assertEqualsWithDelta(111195, $distance, 200);
    }

    public function test_check_in_is_allowed_from_anywhere_when_geofence_disabled(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 08:05:00'));
        $employee = $this->employee();

        // Koordinat jauh tetap diterima karena geofence nonaktif.
        $this->checkIn($employee, -8.5000000, 115.2000000)->assertCreated();

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_check_in_inside_radius_is_allowed(): void
    {
        Storage::fake('public');
        $this->enableGeofence();
        $this->travelTo(Carbon::parse('2026-11-23 08:05:00'));
        $employee = $this->employee();

        // ~1,1 km dari titik pusat.
        $this->checkIn($employee, -6.2100000, 106.8166667)->assertCreated();

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_check_in_outside_radius_is_rejected(): void
    {
        Storage::fake('public');
        $this->enableGeofence();
        $this->travelTo(Carbon::parse('2026-11-23 08:05:00'));
        $employee = $this->employee();

        // ~33 km dari titik pusat (di luar radius 30 km).
        $this->checkIn($employee, -6.5000000, 106.8166667)
            ->assertStatus(422)
            ->assertJsonValidationErrors('latitude');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_small_radius_rejects_location_that_large_radius_allows(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 08:05:00'));
        $employee = $this->employee();

        // ~5,5 km dari pusat.
        $this->enableGeofence(1);
        $this->checkIn($employee, -6.2500000, 106.8166667)
            ->assertStatus(422)
            ->assertJsonValidationErrors('latitude');

        $this->enableGeofence(10);
        $this->checkIn($employee, -6.2500000, 106.8166667)->assertCreated();
    }

    public function test_check_out_outside_radius_is_rejected(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));
        $employee = $this->employee();
        $headers = [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
            'Accept' => 'application/json',
        ];

        $this->post('/api/attendance/check-in', [
            'photo' => UploadedFile::fake()->image('masuk.jpg'),
            'latitude' => self::CENTER_LAT,
            'longitude' => self::CENTER_LNG,
        ], $headers)->assertCreated();

        $this->enableGeofence();
        $this->travelTo(Carbon::parse('2026-11-23 16:30:00'));

        $this->post('/api/attendance/check-out', [
            'photo' => UploadedFile::fake()->image('pulang.jpg'),
            'latitude' => -6.5000000,
            'longitude' => 106.8166667,
        ], $headers)->assertStatus(422)->assertJsonValidationErrors('latitude');

        $attendance = Attendance::firstOrFail();
        $this->assertNull($attendance->check_out_at);
    }

    public function test_geofence_payload_is_sent_to_android(): void
    {
        $this->enableGeofence(12);
        $this->travelTo(Carbon::parse('2026-11-23 10:00:00'));
        $employee = $this->employee();

        $this->getJson('/api/dashboard', [
            'Authorization' => 'Bearer '.$this->tokenFor($employee),
        ])->assertOk()
            ->assertJsonPath('geofence.enabled', true)
            ->assertJsonPath('geofence.radius_km', 12)
            ->assertJsonPath('geofence.latitude', self::CENTER_LAT)
            ->assertJsonPath('geofence.longitude', self::CENTER_LNG);

        $this->getJson('/api/attendance/today', [
            'Authorization' => 'Bearer '.$this->tokenFor($employee, 'second'),
        ])->assertOk()
            ->assertJsonPath('geofence.enabled', true);
    }

    public function test_admin_can_save_geofence_settings(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.pengaturan.geofence'), [
            Geofence::KEY_ENABLED => '1',
            Geofence::KEY_LATITUDE => '-6.2154161',
            Geofence::KEY_LONGITUDE => '111.0927795',
            Geofence::KEY_RADIUS_KM => '25',
        ])->assertSessionHas('success');

        $this->assertTrue(Geofence::isEnabled());
        $this->assertEqualsWithDelta(-6.2154161, Geofence::latitude(), 0.0000001);
        $this->assertEqualsWithDelta(111.0927795, Geofence::longitude(), 0.0000001);
        $this->assertSame(25.0, Geofence::radiusKm());
    }

    public function test_radius_above_thirty_kilometres_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.pengaturan.geofence'), [
            Geofence::KEY_ENABLED => '1',
            Geofence::KEY_LATITUDE => (string) self::CENTER_LAT,
            Geofence::KEY_LONGITUDE => (string) self::CENTER_LNG,
            Geofence::KEY_RADIUS_KM => '31',
        ])->assertSessionHasErrors(Geofence::KEY_RADIUS_KM);

        $this->assertFalse(Geofence::isEnabled());
    }

    public function test_coordinates_are_required_when_geofence_enabled(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.pengaturan.geofence'), [
            Geofence::KEY_ENABLED => '1',
            Geofence::KEY_RADIUS_KM => '10',
        ])->assertSessionHasErrors([
            Geofence::KEY_LATITUDE,
            Geofence::KEY_LONGITUDE,
        ]);
    }

    public function test_geofence_form_is_visible_on_settings_page(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.pengaturan.index'))
            ->assertOk()
            ->assertSee('Area absensi (geofence)')
            ->assertSee('Maks. 30 km')
            ->assertSee('Simpan Area Absensi');
    }

    /**
     * Admin menentukan titik pusat lewat peta; latitude/longitude hanya
     * terisi otomatis (readonly), bukan diketik manual.
     */
    public function test_geofence_form_provides_map_picker_with_readonly_coordinates(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.pengaturan.index'));

        $response->assertOk();

        $html = $response->getContent();

        // Kontainer peta + target input untuk diisi otomatis.
        $this->assertStringContainsString('data-geofence-map', $html);
        $this->assertStringContainsString('data-geofence-canvas', $html);
        $this->assertStringContainsString('data-geofence-locate', $html);
        $this->assertStringContainsString('data-geofence-reset', $html);
        $this->assertStringContainsString('data-latitude-target="geofence_latitude"', $html);
        $this->assertStringContainsString('data-longitude-target="geofence_longitude"', $html);

        // Latitude & longitude wajib readonly.
        $this->assertMatchesRegularExpression(
            '/<input[^>]*id="geofence_latitude"[^>]*readonly/s',
            $html,
            'Input latitude harus readonly.'
        );
        $this->assertMatchesRegularExpression(
            '/<input[^>]*id="geofence_longitude"[^>]*readonly/s',
            $html,
            'Input longitude harus readonly.'
        );

        // Radius tetap dapat diubah admin.
        $this->assertMatchesRegularExpression(
            '/<input[^>]*id="geofence_radius_km"(?![^>]*readonly)/s',
            $html,
            'Input radius tidak boleh readonly.'
        );
    }

    public function test_geofence_accepts_coordinates_produced_by_the_map(): void
    {
        $admin = User::factory()->admin()->create();

        // Nilai persis seperti yang dihasilkan peta (7 desimal).
        $this->actingAs($admin)->put(route('admin.pengaturan.geofence'), [
            Geofence::KEY_ENABLED => '1',
            Geofence::KEY_LATITUDE => '-6.2154161',
            Geofence::KEY_LONGITUDE => '111.0927795',
            Geofence::KEY_RADIUS_KM => '30',
        ])->assertSessionHas('success');

        $this->assertTrue(Geofence::isEnabled());
        $this->assertSame(30.0, Geofence::radiusKm());
    }

    public function test_employee_cannot_change_geofence(): void
    {
        $this->actingAs($this->employee())
            ->put(route('admin.pengaturan.geofence'), [
                Geofence::KEY_RADIUS_KM => '30',
            ])->assertForbidden();
    }
}
