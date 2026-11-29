<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Support\Geofence;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Menolak permintaan absensi yang titik lokasinya berada di luar area kantor.
 */
trait GuardsGeofence
{
    /**
     * @throws ValidationException
     */
    protected function ensureWithinGeofence(Request $request, string $label): void
    {
        if (! Geofence::isEnabled()) {
            return;
        }

        $latitude = (float) $request->input('latitude');
        $longitude = (float) $request->input('longitude');

        $message = Geofence::violationMessage($latitude, $longitude, $label);

        if ($message !== null) {
            throw ValidationException::withMessages([
                'latitude' => $message,
            ]);
        }
    }
}
