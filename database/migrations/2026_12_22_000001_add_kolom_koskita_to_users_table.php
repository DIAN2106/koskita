<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Hanya pemilik dan admin yang punya akun. Pengunjung tidak perlu login.
            $table->string('peran', 20)->default('pemilik')->after('email');
            $table->string('no_whatsapp', 20)->nullable()->after('peran');
            // belum | menunggu | terverifikasi | ditolak
            $table->string('status_ktp', 20)->default('belum')->after('no_whatsapp');
            $table->timestamp('diblokir_at')->nullable()->after('status_ktp');
            $table->string('alasan_blokir')->nullable()->after('diblokir_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['peran', 'no_whatsapp', 'status_ktp', 'diblokir_at', 'alasan_blokir']);
        });
    }
};
