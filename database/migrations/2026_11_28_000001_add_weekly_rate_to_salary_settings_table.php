<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salary_settings', function (Blueprint $table) {
            // Gaji pokok mingguan. Dipakai saat pay_mode = weekly.
            $table->decimal('weekly_rate', 14, 2)->default(0)->after('monthly_rate');
        });

        // Skema lama "hourly" tidak dipakai lagi. Konversi ke gaji harian agar
        // data pegawai yang sudah ada tetap memiliki nilai gaji pokok.
        DB::table('salary_settings')
            ->where('pay_mode', 'hourly')
            ->get()
            ->each(function (object $row): void {
                DB::table('salary_settings')
                    ->where('id', $row->id)
                    ->update([
                        'pay_mode' => 'daily',
                        'daily_rate' => (float) ($row->hourly_rate ?? 0) * max(1, (int) $row->work_hours_per_day),
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('salary_settings', function (Blueprint $table) {
            $table->dropColumn('weekly_rate');
        });
    }
};
