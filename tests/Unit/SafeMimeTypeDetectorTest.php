<?php

namespace Tests\Unit;

use App\Filesystem\SafeMimeTypeDetector;
use Tests\TestCase;

class SafeMimeTypeDetectorTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    private function temporaryImage(string $format = 'jpeg', string $extension = 'jpg'): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mime').'.'.$extension;
        $image = imagecreatetruecolor(8, 8);

        $format === 'png' ? imagepng($image, $path) : imagejpeg($image, $path);

        imagedestroy($image);
        $this->temporaryFiles[] = $path;

        return $path;
    }

    public function test_detects_image_mime_type_from_file(): void
    {
        $path = $this->temporaryImage();

        $this->assertSame('image/jpeg', (new SafeMimeTypeDetector)->detectMimeTypeFromFile($path));
    }

    public function test_detects_image_mime_type_from_buffer(): void
    {
        $path = $this->temporaryImage();
        $contents = (string) file_get_contents($path);

        $this->assertSame('image/jpeg', (new SafeMimeTypeDetector)->detectMimeTypeFromBuffer($contents));
    }

    public function test_detects_content_instead_of_relying_on_extension(): void
    {
        $path = $this->temporaryImage('png', 'jpg');

        $this->assertSame('image/png', (new SafeMimeTypeDetector)->detectMimeTypeFromFile($path));
    }

    public function test_falls_back_to_extension_map(): void
    {
        $detector = new SafeMimeTypeDetector;

        $this->assertSame('text/plain', $detector->detectMimeTypeFromPath('/tmp/catatan.txt'));
        $this->assertSame('image/jpeg', $detector->detectMimeTypeFromPath('/tmp/foto.JPG'));
        $this->assertContains('jpg', $detector->lookupAllExtensions('image/jpeg'));
        $this->assertSame('png', $detector->lookupExtension('image/png'));
    }

    public function test_detects_mime_type_for_path_and_contents_pair(): void
    {
        $path = $this->temporaryImage();

        $this->assertSame(
            'image/jpeg',
            (new SafeMimeTypeDetector)->detectMimeType($path, (string) file_get_contents($path))
        );
    }
}
