<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Titik koordinat tempat sebuah foto diambil (geotag).
 *
 * Dipakai untuk membuktikan pegawai benar-benar berada di lokasi saat
 * melakukan absen masuk/pulang maupun saat mengirim bukti lembur.
 */
class Geotag extends Model
{
    /** Foto absen masuk. */
    public const KIND_CHECK_IN = 'check_in';

    /** Foto absen pulang. */
    public const KIND_CHECK_OUT = 'check_out';

    /** Foto bukti saat mengakhiri lembur. */
    public const KIND_OVERTIME_FINISH = 'overtime_finish';

    /** Foto bukti proses selama lembur berjalan. */
    public const KIND_OVERTIME_PROGRESS = 'overtime_progress';

    protected $fillable = [
        'geotaggable_type',
        'geotaggable_id',
        'kind',
        'latitude',
        'longitude',
        'accuracy',
        'altitude',
        'address',
        'captured_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy' => 'float',
            'altitude' => 'float',
            'captured_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function geotaggable(): MorphTo
    {
        return $this->morphTo();
    }

    public function kindLabel(): string
    {
        return match ($this->kind) {
            self::KIND_CHECK_IN => 'Absen masuk',
            self::KIND_CHECK_OUT => 'Absen pulang',
            self::KIND_OVERTIME_FINISH => 'Bukti lembur',
            self::KIND_OVERTIME_PROGRESS => 'Proses lembur',
            default => 'Foto',
        };
    }

    /**
     * Koordinat ringkas, mis. "-6.2000000, 106.8166667".
     */
    public function coordinateLabel(): string
    {
        return number_format($this->latitude, 7, '.', '').', '
            .number_format($this->longitude, 7, '.', '');
    }

    /**
     * Tautan peta untuk melihat posisi foto diambil.
     */
    public function mapsUrl(): string
    {
        return 'https://www.google.com/maps?q='.$this->latitude.','.$this->longitude;
    }

    /**
     * Tautan peta berbasis teks alamat (bila tersedia).
     */
    public function addressMapsUrl(): ?string
    {
        return filled($this->address)
            ? 'https://www.google.com/maps/search/?api=1&query='.urlencode((string) $this->address)
            : null;
    }

    /**
     * Akurasi GPS dalam meter, mis. "±12 m".
     */
    public function accuracyLabel(): ?string
    {
        if ($this->accuracy === null) {
            return null;
        }

        return '±'.number_format($this->accuracy, 0, ',', '.').' m';
    }
}
