<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Pengajuan ijin / sakit / cuti pegawai.
 *
 * Hari yang sudah disetujui admin ditandai pada rekap sehingga pegawai
 * tidak dianggap alpha ketika tidak masuk.
 */
class LeaveRequest extends Model
{
    public const TYPE_IZIN = 'izin';

    public const TYPE_SAKIT = 'sakit';

    public const TYPE_CUTI = 'cuti';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id',
        'type',
        'start_date',
        'end_date',
        'reason',
        'status',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'reviewed_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_IZIN => 'Ijin',
            self::TYPE_SAKIT => 'Sakit',
            self::TYPE_CUTI => 'Cuti',
        ];
    }

    /**
     * @param  Builder<LeaveRequest>  $query
     * @return Builder<LeaveRequest>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * @param  Builder<LeaveRequest>  $query
     * @return Builder<LeaveRequest>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * Pengajuan yang rentang tanggalnya beririsan dengan rentang tertentu.
     *
     * @param  Builder<LeaveRequest>  $query
     * @return Builder<LeaveRequest>
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString());
    }

    /**
     * Pengajuan yang mencakup satu tanggal tertentu.
     *
     * @param  Builder<LeaveRequest>  $query
     * @return Builder<LeaveRequest>
     */
    public function scopeCoveringDate(Builder $query, CarbonInterface|string $date): Builder
    {
        $date = Carbon::parse($date)->toDateString();

        return $query->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date);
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

    public function typeLabel(): string
    {
        return self::typeOptions()[$this->type] ?? ucfirst((string) $this->type);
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

    /**
     * Jumlah hari yang diajukan (inklusif).
     */
    public function daysCount(): int
    {
        return (int) $this->start_date->diffInDays($this->end_date) + 1;
    }

    /**
     * Label rentang tanggal, mis. "29 November 2026" atau
     * "29 – 30 November 2026".
     */
    public function periodLabel(): string
    {
        if ($this->start_date->isSameDay($this->end_date)) {
            return tanggal_indonesia($this->start_date, 'j F Y');
        }

        $sameMonth = $this->start_date->month === $this->end_date->month
            && $this->start_date->year === $this->end_date->year;

        return $sameMonth
            ? $this->start_date->format('j').' – '.tanggal_indonesia($this->end_date, 'j F Y')
            : tanggal_indonesia($this->start_date, 'j F Y').' – '.tanggal_indonesia($this->end_date, 'j F Y');
    }

    public function coversDate(CarbonInterface|string $date): bool
    {
        $date = Carbon::parse($date)->startOfDay();

        return $date->greaterThanOrEqualTo($this->start_date->copy()->startOfDay())
            && $date->lessThanOrEqualTo($this->end_date->copy()->startOfDay());
    }
}
