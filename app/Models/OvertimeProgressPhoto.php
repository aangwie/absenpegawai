<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Foto bukti proses lembur yang diambil pegawai selama sesi berjalan.
 */
class OvertimeProgressPhoto extends Model
{
    protected $fillable = [
        'overtime_request_id',
        'photo',
        'taken_at',
    ];

    protected function casts(): array
    {
        return [
            'taken_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<OvertimeRequest, $this>
     */
    public function overtimeRequest(): BelongsTo
    {
        return $this->belongsTo(OvertimeRequest::class);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? Storage::disk('public')->url($this->photo) : null;
    }

    public function timeLabel(): string
    {
        return $this->taken_at?->format('H:i') ?? '—';
    }
}
