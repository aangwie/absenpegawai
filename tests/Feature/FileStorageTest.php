<?php

namespace Tests\Feature;

use App\Filesystem\FilesystemManager;
use App\Filesystem\SafeMimeTypeDetector;
use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Local\LocalFilesystemAdapter;
use ReflectionProperty;
use Tests\TestCase;

class FileStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_uses_finfo_safe_filesystem_manager(): void
    {
        $this->assertInstanceOf(FilesystemManager::class, app('filesystem'));

        $disk = app('filesystem')->createLocalDriver([
            'root' => storage_path('framework/testing/disks/finfo-safe'),
            'throw' => false,
        ]);

        $adapter = $disk->getAdapter();

        $this->assertInstanceOf(LocalFilesystemAdapter::class, $adapter);

        $detector = (new ReflectionProperty($adapter, 'mimeTypeDetector'))->getValue($adapter);

        // Detektor bawaan Flysystem memakai class finfo yang belum tentu ada.
        $this->assertInstanceOf(SafeMimeTypeDetector::class, $detector);
    }

    public function test_public_disk_can_store_and_detect_image_mime_type(): void
    {
        Storage::fake('public');

        $contents = UploadedFile::fake()->image('contoh.jpg', 40, 40)->getContent();

        Storage::disk('public')->put('attendance/contoh.jpg', $contents);

        Storage::disk('public')->assertExists('attendance/contoh.jpg');
        $this->assertSame('image/jpeg', Storage::disk('public')->mimeType('attendance/contoh.jpg'));
    }

    public function test_check_in_stores_photo_with_explicit_extension(): void
    {
        Storage::fake('public');
        $employee = User::factory()->create();
        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));

        $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->image('masuk.jpg', 40, 40),
        ])->assertSessionHasNoErrors();

        $attendance = Attendance::firstOrFail();

        $this->assertStringEndsWith('.jpg', $attendance->check_in_photo);
        Storage::disk('public')->assertExists($attendance->check_in_photo);
    }

    public function test_check_in_rejects_non_image_upload(): void
    {
        Storage::fake('public');
        $employee = User::factory()->create();
        $this->travelTo(Carbon::parse('2026-11-23 08:00:00'));

        $this->actingAs($employee)->post(route('pegawai.absensi.masuk'), [
            'photo' => UploadedFile::fake()->createWithContent('absen.txt', 'bukan gambar'),
        ])->assertSessionHasErrors('photo');

        $this->assertDatabaseCount('attendances', 0);
    }
}
