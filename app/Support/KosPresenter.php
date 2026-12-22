<?php

namespace App\Support;

use App\Models\Kos;
use App\Models\TipeKamar;

/**
 * Mengubah model Kos menjadi data yang aman dikirim ke halaman pengunjung.
 * Nomor WhatsApp tidak pernah dikirim: tombol WA lewat route /kos/{slug}/whatsapp.
 */
class KosPresenter
{
    /**
     * Data minimal satu penanda peta. Kos sebaiknya punya kolom harga_mulai dan sisa_kamar_sum.
     *
     * @param  array{0: float, 1: float}|null  $titik  lokasi acuan untuk menghitung jarak
     * @return array<string, mixed>
     */
    public static function titikPeta(Kos $kos, ?array $titik = null): array
    {
        $jarak = $titik ? $kos->jarakDari($titik[0], $titik[1]) : null;

        return [
            'slug' => $kos->slug,
            'nama' => $kos->nama,
            'kota' => $kos->kota,
            'lat' => (float) $kos->lat,
            'lng' => (float) $kos->lng,
            'hargaMulai' => $kos->harga_mulai !== null ? (int) $kos->harga_mulai : $kos->hargaTermurah(),
            'sisaKamar' => $kos->sisaKamar(),
            'jarakKm' => $jarak !== null ? round($jarak, 1) : null,
        ];
    }

    /**
     * Data ringkas untuk kartu kos. Kos sebaiknya sudah di-load dengan
     * denganKetersediaan(), tipeKamar, fasilitas, dan foto.
     *
     * @param  array{0: float, 1: float}|null  $titik  lokasi acuan untuk menghitung jarak
     * @return array<string, mixed>
     */
    public static function kartu(Kos $kos, bool $unggulan = false, ?array $titik = null): array
    {
        // $titik = [lat, lng] lokasi pengunjung (sudah dibulatkan); bila ada, sertakan jarak.
        $jarak = $titik ? $kos->jarakDari($titik[0], $titik[1]) : null;

        return [
            'id' => $kos->id,
            'slug' => $kos->slug,
            'nama' => $kos->nama,
            'tipe' => $kos->tipe,
            'lokasi' => "{$kos->kecamatan}, {$kos->kota}",
            'dekatDengan' => $kos->dekat_dengan,
            'fasilitas' => $kos->fasilitas->pluck('nama')->take(4)->values(),
            'hargaMulai' => $kos->hargaTermurah(),
            'sisaKamar' => $kos->sisaKamar(),
            'totalKamar' => $kos->totalKamar(),
            'foto' => $kos->foto->first()?->url(),
            'unggulan' => $unggulan,
            'lat' => $kos->lat,
            'lng' => $kos->lng,
            'jarakKm' => $jarak !== null ? round($jarak, 1) : null,
        ];
    }

    /** @return array<string, mixed> */
    public static function detail(Kos $kos): array
    {
        $pemilik = $kos->pemilik;

        return [
            ...static::kartu($kos),
            'fasilitas' => $kos->fasilitas->pluck('nama')->values(),
            'alamat' => "{$kos->alamat}, {$kos->kecamatan}, {$kos->kota}",
            'deskripsi' => $kos->deskripsi,
            'peraturan' => array_values(array_filter(array_map('trim', explode("\n", (string) $kos->peraturan)))),
            'tipeKamar' => $kos->tipeKamar->map(fn (TipeKamar $t) => [
                'id' => $t->id,
                'nama' => $t->nama,
                'keterangan' => $t->keterangan,
                'harga' => $t->harga_bulanan,
                'jumlahKamar' => $t->jumlah_kamar,
                'jumlahKosong' => $t->jumlah_kosong,
            ])->values(),
            'semuaFoto' => $kos->foto->map->url()->values(),
            'pemilik' => [
                'nama' => $pemilik->name,
                'terverifikasi' => $pemilik->status_ktp === 'terverifikasi',
                'bergabung' => $pemilik->created_at?->translatedFormat('Y') ?? '',
            ],
            'adaWhatsapp' => $kos->nomorWhatsapp() !== null,
            'diperbarui' => $kos->ketersediaan_diperbarui_at?->locale('id')->diffForHumans(),
        ];
    }
}
