<?php

namespace App\Http\Resources;

use App\Models\Attendance;
use App\Models\Geotag;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Attendance
 */
class AttendanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'work_date' => $this->work_date?->toDateString(),
            'work_date_label' => $this->work_date ? tanggal_indonesia($this->work_date, 'l, j F Y') : null,
            'check_in_at' => $this->check_in_at?->toIso8601String(),
            'check_in_time' => $this->check_in_at?->format('H:i'),
            'check_in_photo_url' => $this->check_in_photo_url,
            'check_in_location' => $this->locationPayload(Geotag::KIND_CHECK_IN),
            'check_out_at' => $this->check_out_at?->toIso8601String(),
            'check_out_time' => $this->check_out_at?->format('H:i'),
            'check_out_photo_url' => $this->check_out_photo_url,
            'check_out_location' => $this->locationPayload(Geotag::KIND_CHECK_OUT),
            'worked_minutes' => (int) $this->worked_minutes,
            'worked_label' => duration_label($this->worked_minutes),
            'note' => $this->note,
            'is_complete' => $this->isComplete(),
            'is_sunday' => $this->isSunday(),
        ];
    }

    /**
     * Titik lokasi (geotag) untuk jenis foto tertentu.
     *
     * @return array<string, mixed>|null
     */
    private function locationPayload(string $kind): ?array
    {
        if (! $this->relationLoaded('geotags')) {
            return null;
        }

        $geotag = $this->geotags->firstWhere('kind', $kind);

        if (! $geotag instanceof Geotag) {
            return null;
        }

        return [
            'latitude' => $geotag->latitude,
            'longitude' => $geotag->longitude,
            'accuracy' => $geotag->accuracy,
            'accuracy_label' => $geotag->accuracyLabel(),
            'altitude' => $geotag->altitude,
            'address' => $geotag->address,
            'coordinate_label' => $geotag->coordinateLabel(),
            'maps_url' => $geotag->mapsUrl(),
            'captured_at' => $geotag->captured_at?->toIso8601String(),
        ];
    }
}
