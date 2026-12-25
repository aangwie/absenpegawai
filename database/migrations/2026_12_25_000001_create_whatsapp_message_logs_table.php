<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat pengiriman pesan WhatsApp melalui gateway.
 *
 * Setiap percobaan kirim dicatat sebagai satu baris: status awal `pending`,
 * lalu diperbarui menjadi `sent` (terkirim) atau `failed` (gagal) beserta
 * pesan kesalahannya. Data nomor, pengirim, dan isi pesan disimpan agar pesan
 * dapat dikirim ulang dari halaman admin WhatsApp.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_message_logs', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 30)->nullable();
            $table->string('sender', 30)->nullable();
            $table->text('message');
            $table->string('source', 40)->default('manual');
            $table->string('status', 20)->default('pending');
            $table->string('gateway_message_id', 190)->nullable();
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_message_logs');
    }
};
