<?php

namespace App\Models;

use App\Services\WhatsAppGateway;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_EMPLOYEE = 'pegawai';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'employee_code',
        'phone',
        'whatsapp_sender',
        'whatsapp_recipient',
        'position',
        'is_active',
        'joined_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'joined_at' => 'date',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isEmployee(): bool
    {
        return $this->role === self::ROLE_EMPLOYEE;
    }

    public function homeRouteName(): string
    {
        return $this->isAdmin() ? 'admin.dashboard' : 'pegawai.dashboard';
    }

    /**
     * Nomor WhatsApp pengirim notifikasi (akun yang ditautkan ke gateway).
     */
    public function whatsappSenderNumber(): ?string
    {
        $number = trim((string) $this->whatsapp_sender);

        return $number !== '' ? $number : null;
    }

    /**
     * Nomor WhatsApp penerima notifikasi pengajuan pegawai.
     */
    public function whatsappRecipientNumber(): ?string
    {
        $number = trim((string) $this->whatsapp_recipient);

        return $number !== '' ? $number : null;
    }

    /**
     * Notifikasi WhatsApp hanya bisa dikirim bila kedua nomor admin terisi
     * dan **berbeda** (pengirim tidak boleh sekaligus menjadi penerima).
     */
    public function hasWhatsAppNotificationNumbers(): bool
    {
        $sender = $this->whatsappSenderNumber();
        $recipient = $this->whatsappRecipientNumber();

        if ($sender === null || $recipient === null) {
            return false;
        }

        return WhatsAppGateway::normalizePhone($sender) !== WhatsAppGateway::normalizePhone($recipient);
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return HasMany<OvertimeRequest, $this>
     */
    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(OvertimeRequest::class);
    }

    /**
     * @return HasMany<LeaveRequest, $this>
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Token FCM perangkat (untuk notifikasi push).
     *
     * @return HasMany<DeviceToken, $this>
     */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    /**
     * @return HasOne<SalarySetting, $this>
     */
    public function salarySetting(): HasOne
    {
        return $this->hasOne(SalarySetting::class);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeEmployees(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_EMPLOYEE);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function approvedOvertimeRequestFor(CarbonInterface|string $date): ?OvertimeRequest
    {
        $date = Carbon::parse($date)->toDateString();

        return $this->overtimeRequests()
            ->whereDate('requested_date', $date)
            ->where('status', OvertimeRequest::STATUS_APPROVED)
            ->first();
    }

    /**
     * Ijin/sakit/cuti yang sudah disetujui admin pada tanggal tertentu.
     */
    public function approvedLeaveFor(CarbonInterface|string $date): ?LeaveRequest
    {
        return $this->leaveRequests()
            ->approved()
            ->coveringDate($date)
            ->first();
    }
}
