<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Nomor pengirim notifikasi (akun WhatsApp admin yang ditautkan via QR).
            $table->string('whatsapp_sender', 30)->nullable()->after('phone');
            // Nomor penerima notifikasi pengajuan pegawai.
            $table->string('whatsapp_recipient', 30)->nullable()->after('whatsapp_sender');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_sender', 'whatsapp_recipient']);
        });
    }
};
