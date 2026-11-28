<?php

namespace App\Support;

use App\Rules\AttendancePhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Penyimpanan foto hasil jepretan kamera (bukan unggahan galeri).
 */
class PhotoStorage
{
    /**
     * Simpan foto ke disk publik dengan nama acak dan ekstensi yang aman.
     */
    public static function store(UploadedFile $photo, string $directory): string
    {
        return $photo->storeAs(
            $directory,
            Str::random(40).'.'.(AttendancePhoto::extensionFor($photo) ?? 'jpg'),
            'public'
        );
    }
}
