<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            // Batas jam lembur yang disetujui admin. Jam kerja melebihi batas
            // ini tidak dihitung sebagai lembur.
            $table->decimal('approved_hours', 4, 1)->nullable()->after('admin_note');
        });
    }

    public function down(): void
    {
        Schema::table('overtime_requests', function (Blueprint $table) {
            $table->dropColumn('approved_hours');
        });
    }
};
