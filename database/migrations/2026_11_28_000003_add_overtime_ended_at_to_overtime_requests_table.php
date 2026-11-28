<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            // Waktu lembur benar-benar diakhiri pegawai. Jika null, sesi
            // berjalan sampai batas waktu yang disetujui admin.
            $table->timestamp('overtime_ended_at')->nullable()->after('approved_hours');
        });
    }

    public function down(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->dropColumn('overtime_ended_at');
        });
    }
};
