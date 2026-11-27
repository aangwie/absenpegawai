<?php

namespace App\Filesystem;

use League\MimeTypeDetection\ExtensionLookup;
use League\MimeTypeDetection\ExtensionMimeTypeDetector;
use League\MimeTypeDetection\MimeTypeDetector;
use Throwable;

/**
 * Detektor MIME type yang tetap berjalan saat ekstensi PHP `fileinfo`
 * (class finfo) tidak tersedia pada server hosting.
 *
 * Flysystem secara bawaan membuat FinfoMimeTypeDetector saat disk lokal
 * dibuat, sehingga memunculkan error `Class "finfo" not found`. Detektor ini
 * memakai getimagesize() dan peta ekstensi murni PHP sebagai gantinya, lalu
 * memakai finfo hanya jika ekstensinya memang aktif.
 */
class SafeMimeTypeDetector implements ExtensionLookup, MimeTypeDetector
{
    /**
     * MIME type yang dianggap tidak meyakinkan, sehingga perlu fallback
     * ke deteksi berbasis ekstensi.
     */
    protected const INCONCLUSIVE_MIME_TYPES = [
        'application/x-empty',
        'text/plain',
        'text/x-asm',
        'application/octet-stream',
        'inode/x-empty',
    ];

    protected ExtensionMimeTypeDetector $extensions;

    public function __construct(?ExtensionMimeTypeDetector $extensions = null)
    {
        $this->extensions = $extensions ?? new ExtensionMimeTypeDetector;
    }

    /**
     * @param  string|resource  $contents
     */
    public function detectMimeType(string $path, $contents): ?string
    {
        if (is_string($contents) && $contents !== '') {
            $mimeType = $this->detectMimeTypeFromBuffer($contents);

            if ($mimeType !== null && ! in_array($mimeType, self::INCONCLUSIVE_MIME_TYPES, true)) {
                return $mimeType;
            }
        }

        return $this->detectMimeTypeFromFile($path) ?? $this->detectMimeTypeFromPath($path);
    }

    public function detectMimeTypeFromBuffer(string $contents): ?string
    {
        if ($contents === '') {
            return null;
        }

        if (function_exists('getimagesizefromstring')) {
            $info = @getimagesizefromstring($contents);

            if (is_array($info) && is_string($info['mime'] ?? null)) {
                return $info['mime'];
            }
        }

        return $this->viaFinfo(fn ($finfo) => @$finfo->buffer($contents));
    }

    public function detectMimeTypeFromPath(string $path): ?string
    {
        return $this->extensions->detectMimeTypeFromPath($path);
    }

    public function detectMimeTypeFromFile(string $path): ?string
    {
        if (! is_file($path)) {
            return $this->detectMimeTypeFromPath($path);
        }

        if (function_exists('getimagesize')) {
            $info = @getimagesize($path);

            if (is_array($info) && is_string($info['mime'] ?? null)) {
                return $info['mime'];
            }
        }

        $mimeType = $this->viaFinfo(fn ($finfo) => @$finfo->file($path));

        if ($mimeType !== null) {
            return $mimeType;
        }

        if (function_exists('mime_content_type')) {
            try {
                $mimeType = @mime_content_type($path);

                if (is_string($mimeType) && $mimeType !== '') {
                    return $mimeType;
                }
            } catch (Throwable) {
                // Abaikan: lanjut ke deteksi berbasis ekstensi.
            }
        }

        return $this->detectMimeTypeFromPath($path);
    }

    public function lookupExtension(string $mimetype): ?string
    {
        return $this->extensions->lookupExtension($mimetype);
    }

    /**
     * @return list<string>
     */
    public function lookupAllExtensions(string $mimetype): array
    {
        return $this->extensions->lookupAllExtensions($mimetype);
    }

    /**
     * Jalankan pemanggilan finfo hanya jika class-nya benar-benar tersedia.
     */
    protected function viaFinfo(callable $callback): ?string
    {
        if (! class_exists(\finfo::class) || ! function_exists('finfo_open')) {
            return null;
        }

        try {
            $mimeType = $callback(new \finfo(FILEINFO_MIME_TYPE));
        } catch (Throwable) {
            return null;
        }

        return is_string($mimeType) && $mimeType !== '' ? $mimeType : null;
    }
}
