<?php

/*
 * Pengaturan khusus KosKita. Isi nilainya di .env.
 * Kontak yang kosong tidak ditampilkan di halaman Kontak.
 */
return [
    'kontak' => [
        'email' => env('KOSKITA_EMAIL_ADMIN'),
        // Format bebas (0812..., +62812...); diubah ke 62... saat membuat link wa.me.
        'whatsapp' => env('KOSKITA_WA_ADMIN'),
        'jam_layanan' => env('KOSKITA_JAM_LAYANAN', 'Senin–Jumat, 09.00–17.00 WIB'),
    ],
];
