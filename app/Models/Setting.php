<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'encrypted',
    ];

    protected function casts(): array
    {
        return [
            'encrypted' => 'boolean',
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::query()->where('key', $key)->first();

        if (! $row) {
            return $default;
        }

        $value = $row->value;

        if ($row->encrypted && filled($value)) {
            try {
                $value = Crypt::decryptString($value);
            } catch (Throwable) {
                return $default;
            }
        }

        return $value ?? $default;
    }

    public static function put(string $key, mixed $value, bool $encrypted = false): void
    {
        $stored = $value;

        if ($encrypted && filled($value)) {
            $stored = Crypt::encryptString((string) $value);
        }

        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $stored, 'encrypted' => $encrypted]
        );
    }

    public static function forget(string $key): void
    {
        static::query()->where('key', $key)->delete();
    }
}
