<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // daily = gaji dihitung per 8 jam, hourly = gaji dihitung per jam.
            $table->string('pay_mode', 20)->default('daily');
            $table->decimal('daily_rate', 14, 2)->default(0);
            $table->decimal('hourly_rate', 14, 2)->nullable();
            $table->decimal('overtime_rate', 14, 2)->default(0);
            $table->unsignedTinyInteger('work_hours_per_day')->default(8);
            $table->decimal('overtime_threshold_hours', 4, 1)->default(9);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_settings');
    }
};
