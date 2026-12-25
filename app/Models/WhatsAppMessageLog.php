<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Log pengiriman pesan WhatsApp (uji kirim, notifikasi, reset password,
 * dan kirim ulang).
 */
class WhatsAppMessageLog extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_SENT,
        self::STATUS_FAILED,
    ];

    protected $table = 'whatsapp_message_logs';

    protected $fillable = [
        'phone',
        'sender',
        'message',
        'source',
        'status',
        'gateway_message_id',
        'error',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isSent(): bool
    {
        return $this->status === self::STATUS_SENT;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_SENT => 'Terkirim',
            self::STATUS_FAILED => 'Gagal',
            default => 'Pending',
        };
    }

    public function statusClasses(): string
    {
        return match ($this->status) {
            self::STATUS_SENT => 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 ring-emerald-600/20 dark:ring-emerald-500/30',
            self::STATUS_FAILED => 'bg-rose-50 dark:bg-rose-500/10 text-rose-700 dark:text-rose-300 ring-rose-600/20 dark:ring-rose-500/30',
            default => 'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 ring-amber-600/20 dark:ring-amber-500/30',
        };
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            'uji_kirim' => 'Uji kirim',
            'pengajuan_lembur' => 'Notifikasi lembur',
            'pengajuan_ijin' => 'Notifikasi ijin',
            'reset_password' => 'Reset password',
            'kirim_ulang' => 'Kirim ulang',
            'pengingat_pulang_30' => 'Pengingat 30 menit pulang',
            'pengingat_pulang' => 'Pengingat absen pulang',
            default => 'Manual',
        };
    }

    public function canBeResent(): bool
    {
        return filled($this->phone) && filled($this->message);
    }
}
