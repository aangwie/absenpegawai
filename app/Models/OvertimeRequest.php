<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class OvertimeRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /**
     * Status sesi lembur untuk ditampilkan pada halaman pegawai.
     */
    public const SESSION_INACTIVE = 'inactive';

    public const SESSION_WAITING = 'waiting';

    public const SESSION_RUNNING = 'running';

    public const SESSION_ENDED = 'ended';

    public const SESSION_EXPIRED = 'expired';

    protected $fillable = [
        'user_id',
        'requested_date',
        'reason',
        'status',
        'admin_note',
        'approved_hours',
        'overtime_ended_at',
        'overtime_photo',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
            'approved_hours' => 'float',
            'overtime_ended_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Cache absensi yang terkait pengajuan ini agar tidak query berulang.
     */
    private ?Attendance $resolvedAttendance = null;

    private bool $attendanceResolved = false;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Foto bukti proses lembur (bisa lebih dari satu).
     *
     * @return HasMany<OvertimeProgressPhoto, $this>
     */
    public function progressPhotos(): HasMany
    {
        return $this->hasMany(OvertimeProgressPhoto::class)->orderBy('taken_at');
    }

    /**
     * Titik lokasi foto bukti lembur (geotag dari aplikasi Android).
     *
     * @return MorphMany<Geotag, $this>
     */
    public function geotags(): MorphMany
    {
        return $this->morphMany(Geotag::class, 'geotaggable');
    }

    /**
     * Geotag foto saat mengakhiri lembur.
     */
    public function finishGeotag(): ?Geotag
    {
        return $this->geotags->firstWhere('kind', Geotag::KIND_OVERTIME_FINISH);
    }

    /**
     * Jalur penyimpanan seluruh foto bukti proses lembur.
     *
     * @return list<string>
     */
    public function progressPhotoPaths(): array
    {
        return $this->progressPhotos()->pluck('photo')->filter()->values()->all();
    }

    /**
     * @param  Builder<OvertimeRequest>  $query
     * @return Builder<OvertimeRequest>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * @param  Builder<OvertimeRequest>  $query
     * @return Builder<OvertimeRequest>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    /**
     * Batas lembur yang disetujui admin dalam satuan menit.
     */
    public function approvedMinutes(): int
    {
        return max(0, (int) round(((float) $this->approved_hours) * 60));
    }

    public function hasApprovedHours(): bool
    {
        return $this->approvedMinutes() > 0;
    }

    public function approvedHoursLabel(): string
    {
        return $this->hasApprovedHours() ? duration_label($this->approvedMinutes()) : '—';
    }

    /**
     * Absensi pegawai pada tanggal lembur (jika sudah ada).
     */
    public function attendanceRecord(?Attendance $attendance = null): ?Attendance
    {
        if ($attendance instanceof Attendance
            && $attendance->user_id === $this->user_id
            && $attendance->work_date->isSameDay($this->requested_date)) {
            $this->resolvedAttendance = $attendance;
            $this->attendanceResolved = true;

            return $attendance;
        }

        if ($this->attendanceResolved) {
            return $this->resolvedAttendance;
        }

        $this->attendanceResolved = true;

        return $this->resolvedAttendance = Attendance::query()
            ->where('user_id', $this->user_id)
            ->whereDate('work_date', $this->requested_date->toDateString())
            ->first();
    }

    /**
     * Awal sesi lembur.
     *
     * - Hari kerja: setelah batas jam kerja normal, atau saat admin menyetujui
     *   bila persetujuan diberikan saat pegawai masih bekerja.
     * - Hari Minggu: saat absen masuk.
     *
     * Null berarti sesi belum bisa dimulai (belum absen masuk).
     */
    public function sessionStartAt(?Attendance $attendance = null, ?SalarySetting $setting = null): ?Carbon
    {
        if (! $this->isApproved() || ! $this->hasApprovedHours()) {
            return null;
        }

        $attendance ??= $this->attendanceRecord();

        if (! $attendance?->check_in_at) {
            return null;
        }

        if ($this->requested_date->isSunday()) {
            $start = $attendance->check_in_at->copy();
        } else {
            $setting ??= $this->user?->salarySetting ?? SalarySetting::fallback();
            $start = $attendance->check_in_at->copy()->addMinutes($setting->overtimeThresholdMinutes());
        }

        $approvedAt = $this->reviewed_at?->copy();

        // Persetujuan sebelum tanggal lembur tidak membatasi awal sesi, dan
        // persetujuan setelah absen pulang dianggap persetujuan susulan.
        if ($approvedAt
            && $approvedAt->isSameDay($this->requested_date)
            && $approvedAt->greaterThan($start)
            && (! $attendance->check_out_at || $approvedAt->lessThan($attendance->check_out_at))) {
            $start = $approvedAt;
        }

        return $start;
    }

    /**
     * Batas akhir sesi lembur = awal sesi + jam yang disetujui admin.
     */
    public function sessionDeadlineAt(?Attendance $attendance = null, ?SalarySetting $setting = null): ?Carbon
    {
        return $this->sessionStartAt($attendance, $setting)?->copy()->addMinutes($this->approvedMinutes());
    }

    /**
     * Akhir sesi lembur yang dipakai untuk perhitungan upah.
     *
     * Sesi berhenti otomatis saat batas waktu tercapai, saat pegawai menekan
     * "Akhiri Lembur", atau saat pegawai absen pulang.
     */
    public function sessionEndAt(?Attendance $attendance = null, ?SalarySetting $setting = null): ?Carbon
    {
        $start = $this->sessionStartAt($attendance, $setting);

        if (! $start) {
            return null;
        }

        $deadline = $start->copy()->addMinutes($this->approvedMinutes());
        $end = $this->overtime_ended_at?->copy() ?? $deadline;

        // Tidak boleh melewati batas waktu yang disetujui admin.
        if ($end->greaterThan($deadline)) {
            $end = $deadline->copy();
        }

        // Sesi juga berakhir saat pegawai absen pulang.
        $attendance ??= $this->attendanceRecord();

        if ($attendance?->check_out_at && $attendance->check_out_at->lessThan($end)) {
            $end = $attendance->check_out_at->copy();
        }

        return $end->lessThan($start) ? $start->copy() : $end;
    }

    /**
     * Menit lembur yang dibayar berdasarkan waktu pengerjaan sebenarnya.
     */
    public function paidOvertimeMinutes(?Attendance $attendance = null, ?SalarySetting $setting = null): int
    {
        $start = $this->sessionStartAt($attendance, $setting);
        $end = $this->sessionEndAt($attendance, $setting);

        if (! $start || ! $end) {
            return 0;
        }

        $minutes = (int) round($start->diffInMinutes($end));

        return max(0, min($minutes, $this->approvedMinutes()));
    }

    public function hasSessionEnded(): bool
    {
        return $this->overtime_ended_at !== null;
    }

    /**
     * Sesi lembur masih berjalan atau menunggu waktu mulai (belum diakhiri
     * pegawai dan belum melewati batas waktu).
     */
    public function isSessionActive(
        ?Attendance $attendance = null,
        ?SalarySetting $setting = null,
        ?CarbonInterface $now = null,
    ): bool {
        return in_array($this->sessionState($attendance, $setting, $now), [
            self::SESSION_WAITING,
            self::SESSION_RUNNING,
        ], true);
    }

    public function getOvertimePhotoUrlAttribute(): ?string
    {
        return $this->overtime_photo ? Storage::disk('public')->url($this->overtime_photo) : null;
    }

    /**
     * Status sesi lembur: inactive, waiting, running, ended, atau expired.
     */
    public function sessionState(
        ?Attendance $attendance = null,
        ?SalarySetting $setting = null,
        ?CarbonInterface $now = null,
    ): string {
        if (! $this->isApproved() || ! $this->hasApprovedHours()) {
            return self::SESSION_INACTIVE;
        }

        $start = $this->sessionStartAt($attendance, $setting);

        if (! $start) {
            return self::SESSION_WAITING;
        }

        $deadline = $start->copy()->addMinutes($this->approvedMinutes());
        $attendance ??= $this->attendanceRecord();

        if ($this->overtime_ended_at) {
            return $this->overtime_ended_at->greaterThanOrEqualTo($deadline)
                ? self::SESSION_EXPIRED
                : self::SESSION_ENDED;
        }

        // Pegawai sudah absen pulang: sesi otomatis berakhir.
        if ($attendance?->check_out_at) {
            return $attendance->check_out_at->greaterThanOrEqualTo($deadline)
                ? self::SESSION_EXPIRED
                : self::SESSION_ENDED;
        }

        $now ??= now();

        if ($now->lessThan($start)) {
            return self::SESSION_WAITING;
        }

        return $now->greaterThanOrEqualTo($deadline)
            ? self::SESSION_EXPIRED
            : self::SESSION_RUNNING;
    }

    public function sessionRemainingSeconds(
        ?Attendance $attendance = null,
        ?SalarySetting $setting = null,
        ?CarbonInterface $now = null,
    ): int {
        $deadline = $this->sessionDeadlineAt($attendance, $setting);

        if (! $deadline) {
            return 0;
        }

        return max(0, (int) ceil(($now ?? now())->diffInSeconds($deadline, false)));
    }

    /**
     * Akhiri sesi lembur lebih awal. Mengembalikan false bila sesi belum
     * berjalan atau sudah diakhiri.
     */
    public function endSession(?CarbonInterface $at = null, ?SalarySetting $setting = null): bool
    {
        if (! $this->isApproved() || ! $this->hasApprovedHours() || $this->overtime_ended_at) {
            return false;
        }

        $start = $this->sessionStartAt(null, $setting);

        if (! $start) {
            return false;
        }

        $at ??= now();
        $deadline = $start->copy()->addMinutes($this->approvedMinutes());

        if ($at->lessThan($start)) {
            return false;
        }

        if ($at->greaterThan($deadline)) {
            $at = $deadline;
        }

        $this->forceFill(['overtime_ended_at' => $at->copy()])->save();

        return true;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
            default => 'Menunggu',
        };
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            self::STATUS_REJECTED => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            default => 'bg-amber-50 text-amber-700 ring-amber-600/20',
        };
    }
}
