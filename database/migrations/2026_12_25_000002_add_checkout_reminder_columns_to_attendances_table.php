<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->timestamp('checkout_warning_sent_at')->nullable()->after('check_out_at');
            $table->timestamp('checkout_due_sent_at')->nullable()->after('checkout_warning_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['checkout_warning_sent_at', 'checkout_due_sent_at']);
        });
    }
};
