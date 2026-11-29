<?php

namespace App\Http\Resources;

use App\Models\Geotag;
use App\Models\OvertimeRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin OvertimeRequest
 */
class OvertimeRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $setting = $this->user?->salarySetting;

        return [
            'id' => $this->id,
            'requested_date' => $this->requested_date?->toDateString(),
            'requested_date_label' => $this->requested_date
                ? tanggal_indonesia($this->requested_date, 'l, j F Y')
                : null,
            'reason' => $this->reason,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'admin_note' => $this->admin_note,
            'approved_hours' => $this->approved_hours !== null ? (float) $this->approved_hours : null,
            'approved_label' => $this->approvedHoursLabel(),
            'session_state' => $this->sessionState(null, $setting),
            'session_remaining_seconds' => $this->sessionRemainingSeconds(null, $setting),
            'paid_minutes' => $this->paidOvertimeMinutes(null, $setting),
            'paid_label' => duration_label($this->paidOvertimeMinutes(null, $setting)),
            'overtime_ended_at' => $this->overtime_ended_at?->toIso8601String(),
            'overtime_ended_time' => $this->overtime_ended_at?->format('H:i'),
            'overtime_photo_url' => $this->overtime_photo_url,
            'overtime_location' => $this->finishLocationPayload(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'progress_photos' => $this->whenLoaded('progressPhotos', fn () => $this->progressPhotos->map(fn ($photo) => [
                'id' => $photo->id,
                'url' => $photo->photo_url,
                'taken_at' => $photo->taken_at?->toIso8601String(),
                'taken_time' => $photo->taken_at?->format('H:i'),
                'location' => $this->geotagPayload($photo->geotags->first()),
            ])->values()),
            'progress_photos_count' => $this->whenCounted('progressPhotos'),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function finishLocationPayload(): ?array
    {
        if (! $this->relationLoaded('geotags')) {
            return null;
        }

        return $this->geotagPayload(
            $this->geotags->firstWhere('kind', Geotag::KIND_OVERTIME_FINISH)
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function geotagPayload(?Geotag $geotag): ?array
    {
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
