<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan ijin/sakit/cuti pegawai.
 *
 * Dipakai pegawai untuk memberi tahu admin bahwa mereka tidak masuk pada
 * tanggal tertentu (mis. hari libur atau keperluan pribadi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Jenis: izin, sakit, cuti.
            $table->string('type', 20)->default('izin');

            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason');

            $table->string('status', 20)->default('pending')->index();
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'start_date']);
            $table->index('start_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
