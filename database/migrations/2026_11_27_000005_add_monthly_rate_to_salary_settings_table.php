<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salary_settings', function (Blueprint $table) {
            // Gaji pokok bulanan. Dipakai saat pay_mode = monthly.
            $table->decimal('monthly_rate', 14, 2)->default(0)->after('pay_mode');
        });
    }

    public function down(): void
    {
        Schema::table('salary_settings', function (Blueprint $table) {
            $table->dropColumn('monthly_rate');
        });
    }
};
