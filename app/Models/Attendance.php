<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class Attendance extends Model
{
    protected $fillable = [
        'user_id',
        'work_date',
        'check_in_at',
        'check_in_photo',
        'check_out_at',
        'check_out_photo',
        'worked_minutes',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'worked_minutes' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<Attendance>  $query
     * @return Builder<Attendance>
     */
    public function scopeForMonth(Builder $query, CarbonInterface $month): Builder
    {
        return $query->whereBetween('work_date', [
            $month->copy()->startOfMonth()->toDateString(),
            $month->copy()->endOfMonth()->toDateString(),
        ]);
    }

    /**
     * @param  Builder<Attendance>  $query
     * @return Builder<Attendance>
     */
    public function scopeBetweenDates(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query->whereBetween('work_date', [$start->toDateString(), $end->toDateString()]);
    }

    public function isComplete(): bool
    {
        return $this->check_out_at !== null;
    }

    /**
     * Waktu paling awal absen pulang boleh dilakukan (absen masuk + jam kerja normal).
     */
    public function checkOutAvailableAt(int $workHours = 8): CarbonInterface
    {
        return $this->check_in_at->copy()->addMinutes(max(1, $workHours) * 60);
    }

    /**
     * Apakah tombol absen pulang sudah boleh ditekan pada waktu tertentu.
     */
    public function canCheckOut(int $workHours = 8, ?CarbonInterface $now = null): bool
    {
        return $this->check_out_at === null
            && ($now ?? now())->greaterThanOrEqualTo($this->checkOutAvailableAt($workHours));
    }

    /**
     * Sisa menit menuju waktu absen pulang (0 jika sudah bisa).
     */
    public function minutesUntilCheckOut(int $workHours = 8, ?CarbonInterface $now = null): int
    {
        $remaining = ($now ?? now())->diffInMinutes($this->checkOutAvailableAt($workHours), false);

        return max(0, (int) ceil($remaining));
    }

    public function isSunday(): bool
    {
        return $this->work_date->isSunday();
    }

    public function normalMinutes(SalarySetting $setting): int
    {
        return min(max(0, $this->worked_minutes), $setting->normalMinutesCap());
    }

    public function overtimeMinutes(SalarySetting $setting): int
    {
        return $setting->overtimeMinutes($this->worked_minutes);
    }

    public function getCheckInPhotoUrlAttribute(): ?string
    {
        return $this->check_in_photo ? Storage::disk('public')->url($this->check_in_photo) : null;
    }

    public function getCheckOutPhotoUrlAttribute(): ?string
    {
        return $this->check_out_photo ? Storage::disk('public')->url($this->check_out_photo) : null;
    }

    /**
     * Work duration in whole minutes between check-in and check-out.
     */
    public static function calculateWorkedMinutes(CarbonInterface $checkIn, CarbonInterface $checkOut): int
    {
        return max(0, (int) round($checkIn->diffInMinutes($checkOut)));
    }

    public static function findForToday(User $user): ?self
    {
        return $user->attendances()
            ->whereDate('work_date', Carbon::today()->toDateString())
            ->first();
    }
}
