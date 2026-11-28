<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('overtime_progress_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('overtime_request_id')->constrained()->cascadeOnDelete();
            // Foto bukti proses lembur yang diambil langsung dari kamera.
            $table->string('photo');
            $table->timestamp('taken_at');
            $table->timestamps();

            $table->index(['overtime_request_id', 'taken_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_progress_photos');
    }
};
