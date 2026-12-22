<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_kontak', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('kontak', 100); // email atau nomor WhatsApp pengirim
            $table->string('topik', 30);
            $table->text('isi');
            $table->string('ip_hash', 64)->nullable();
            $table->string('status', 20)->default('baru')->index(); // baru | selesai
            $table->string('catatan_admin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_kontak');
    }
};
