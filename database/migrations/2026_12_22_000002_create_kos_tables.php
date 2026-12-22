<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemilik_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama');
            $table->string('slug')->unique();
            $table->string('tipe', 10); // putra | putri | campur
            $table->string('alamat');
            $table->string('kecamatan', 80);
            $table->string('kota', 80)->index();
            $table->string('dekat_dengan')->nullable(); // contoh: "600 m dari UNDIP"
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('peraturan')->nullable();
            $table->string('no_whatsapp', 20)->nullable(); // kosong = pakai nomor pemilik
            $table->boolean('tampilkan_wa')->default(true);
            // menunggu | disetujui | ditolak
            $table->string('status_verifikasi', 20)->default('menunggu')->index();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamp('ketersediaan_diperbarui_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tipe_kamar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->cascadeOnDelete();
            $table->string('nama', 60); // Tipe A
            $table->string('keterangan')->nullable(); // 3×4 m, kamar mandi dalam
            $table->unsignedInteger('harga_bulanan');
            $table->unsignedSmallInteger('jumlah_kamar');
            $table->unsignedSmallInteger('jumlah_kosong');
            $table->timestamps();
        });

        Schema::create('fasilitas', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60)->unique();
            $table->string('ikon', 40)->nullable();
        });

        Schema::create('fasilitas_kos', function (Blueprint $table) {
            $table->foreignId('kos_id')->constrained('kos')->cascadeOnDelete();
            $table->foreignId('fasilitas_id')->constrained('fasilitas')->cascadeOnDelete();
            $table->primary(['kos_id', 'fasilitas_id']);
        });

        Schema::create('foto_kos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        // Catatan setiap perubahan ketersediaan: siapa, kapan, dari berapa ke berapa.
        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->cascadeOnDelete();
            $table->foreignId('diubah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('peran_pengubah', 20); // pemilik | admin
            $table->unsignedSmallInteger('kosong_sebelum');
            $table->unsignedSmallInteger('kosong_sesudah');
            $table->string('alasan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Laporan dari pengunjung (tanpa akun).
        Schema::create('laporan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->cascadeOnDelete();
            $table->string('jenis', 30); // tidak_sesuai | penipuan | sudah_penuh | lainnya
            $table->text('isi');
            $table->string('kontak_pelapor')->nullable();
            $table->string('ip_hash', 64)->nullable();
            // baru | ditindaklanjuti | diabaikan
            $table->string('status', 20)->default('baru')->index();
            $table->text('tindakan')->nullable();
            $table->timestamps();
        });

        // Statistik iklan: halaman dilihat dan klik WhatsApp.
        Schema::create('aktivitas_iklan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->cascadeOnDelete();
            $table->string('jenis', 10); // lihat | whatsapp
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['kos_id', 'jenis', 'created_at']);
        });

        Schema::create('iklan_unggulan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kos_id')->constrained('kos')->cascadeOnDelete();
            $table->string('posisi', 20); // beranda | pencarian
            $table->string('area')->nullable(); // untuk posisi pencarian
            $table->date('mulai');
            $table->date('selesai');
            $table->boolean('tampilkan_label')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iklan_unggulan');
        Schema::dropIfExists('aktivitas_iklan');
        Schema::dropIfExists('laporan');
        Schema::dropIfExists('riwayat_status');
        Schema::dropIfExists('foto_kos');
        Schema::dropIfExists('fasilitas_kos');
        Schema::dropIfExists('fasilitas');
        Schema::dropIfExists('tipe_kamar');
        Schema::dropIfExists('kos');
    }
};
