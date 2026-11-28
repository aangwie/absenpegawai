<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            // Bukti foto yang diambil langsung dari kamera saat mengakhiri lembur.
            $table->string('overtime_photo')->nullable()->after('overtime_ended_at');
        });
    }

    public function down(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->dropColumn('overtime_photo');
        });
    }
};
