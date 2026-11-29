<?php

namespace App\Support;

use App\Models\Geotag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Validasi & penyimpanan titik lokasi (geotag) yang dikirim aplikasi Android
 * bersama foto absensi / foto lembur.
 */
class PhotoGeotag
{
    /**
     * Aturan validasi koordinat.
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'altitude' => ['nullable', 'numeric', 'between:-500,9000'],
            'address' => ['nullable', 'string', 'max:255'],
            'captured_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(string $label = 'Lokasi absen'): array
    {
        return [
            'latitude.required' => $label.' wajib dikirim. Aktifkan GPS lalu ambil foto ulang.',
            'latitude.numeric' => 'Koordinat lintang tidak valid.',
            'latitude.between' => 'Koordinat lintang harus antara -90 sampai 90.',
            'longitude.required' => $label.' wajib dikirim. Aktifkan GPS lalu ambil foto ulang.',
            'longitude.numeric' => 'Koordinat bujur tidak valid.',
            'longitude.between' => 'Koordinat bujur harus antara -180 sampai 180.',
            'accuracy.numeric' => 'Nilai akurasi lokasi tidak valid.',
            'altitude.numeric' => 'Nilai ketinggian tidak valid.',
            'address.max' => 'Alamat lokasi maksimal 255 karakter.',
            'captured_at.date' => 'Waktu pengambilan lokasi tidak valid.',
        ];
    }

    /**
     * Simpan geotag untuk sebuah model (Attendance / OvertimeRequest / foto).
     */
    public static function store(Request $request, Model $geotaggable, string $kind): Geotag
    {
        $capturedAt = $request->filled('captured_at')
            ? Carbon::parse((string) $request->input('captured_at'))
            : now();

        return $geotaggable->geotags()->create([
            'kind' => $kind,
            'latitude' => (float) $request->input('latitude'),
            'longitude' => (float) $request->input('longitude'),
            'accuracy' => $request->filled('accuracy')
                ? (float) $request->input('accuracy')
                : null,
            'altitude' => $request->filled('altitude')
                ? (float) $request->input('altitude')
                : null,
            'address' => $request->filled('address')
                ? mb_substr((string) $request->input('address'), 0, 255)
                : null,
            'captured_at' => $capturedAt,
        ]);
    }
}
