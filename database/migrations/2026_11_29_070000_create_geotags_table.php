<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Titik lokasi (geotag) yang menempel pada foto absensi & foto lembur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geotags', function (Blueprint $table) {
            $table->id();

            // Pemilik foto: Attendance, OvertimeRequest, OvertimeProgressPhoto.
            $table->morphs('geotaggable');

            // Jenis foto: check_in, check_out, overtime_finish, overtime_progress.
            $table->string('kind', 30)->index();

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('accuracy', 10, 2)->nullable();
            $table->decimal('altitude', 10, 2)->nullable();
            $table->string('address', 255)->nullable();
            $table->timestamp('captured_at');

            $table->timestamps();

            $table->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geotags');
    }
};
