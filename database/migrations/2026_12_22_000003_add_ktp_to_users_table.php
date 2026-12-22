<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Disimpan di disk "local" (storage/app/private), tidak bisa dibuka publik.
            $table->string('foto_ktp')->nullable()->after('status_ktp');
            $table->string('catatan_ktp')->nullable()->after('foto_ktp');
            $table->timestamp('ktp_diunggah_at')->nullable()->after('catatan_ktp');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['foto_ktp', 'catatan_ktp', 'ktp_diunggah_at']);
        });
    }
};
