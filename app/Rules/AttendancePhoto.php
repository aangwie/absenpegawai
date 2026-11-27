<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Validasi foto absensi tanpa bergantung pada ekstensi `fileinfo`.
 *
 * Rule bawaan `image`/`mimes` memakai deteksi MIME Symfony yang dapat
 * memicu error `Class "finfo" not found`. Rule ini hanya memakai
 * getimagesize() yang tersedia pada PHP standar.
 */
class AttendancePhoto implements ValidationRule
{
    /**
     * MIME type gambar yang diterima beserta ekstensi penyimpanannya.
     *
     * @var array<string, string>
     */
    public const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public const MAX_KILOBYTES = 5120;

    public function __construct(protected string $label = 'Foto absen') {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail($this->label.' gagal diunggah. Silakan ambil foto ulang.');

            return;
        }

        if ($value->getSize() > self::MAX_KILOBYTES * 1024) {
            $fail('Ukuran '.mb_strtolower($this->label).' maksimal 5 MB.');

            return;
        }

        if (self::extensionFor($value) === null) {
            $fail('Format '.mb_strtolower($this->label).' harus JPG, PNG, atau WEBP.');
        }
    }

    /**
     * Tentukan ekstensi penyimpanan berdasarkan isi gambar.
     */
    public static function extensionFor(UploadedFile $file): ?string
    {
        $info = @getimagesize($file->getRealPath());
        $mimeType = is_array($info) ? ($info['mime'] ?? null) : null;

        return is_string($mimeType) ? (self::EXTENSIONS[$mimeType] ?? null) : null;
    }
}
