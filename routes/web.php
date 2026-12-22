<?php

use App\Http\Controllers\HalamanController;
use App\Http\Controllers\KosController;
use Illuminate\Support\Facades\Route;

// Semua halaman pengunjung terbuka tanpa login.
Route::get('/', [KosController::class, 'beranda'])->name('beranda');
Route::get('/cari', [KosController::class, 'cari'])->name('cari');
Route::get('/favorit', [KosController::class, 'favorit'])->name('favorit');
Route::get('/kos/{kos:slug}', [KosController::class, 'detail'])->name('kos.detail');
Route::get('/kos/{kos:slug}/whatsapp', [KosController::class, 'whatsapp'])
    ->middleware('throttle:30,1')
    ->name('kos.whatsapp');
Route::post('/kos/{kos:slug}/laporan', [KosController::class, 'laporkan'])
    ->middleware('throttle:5,10')
    ->name('kos.laporan');

Route::get('/tentang', [HalamanController::class, 'tentang'])->name('tentang');
Route::get('/kontak', [HalamanController::class, 'kontak'])->name('kontak');
Route::post('/kontak', [HalamanController::class, 'kirimKontak'])
    ->middleware('throttle:3,10')
    ->name('kontak.kirim');

// Tautan lama "masuk/daftar" diarahkan ke panel pemilik.
Route::redirect('/login', '/pemilik/login')->name('login');
Route::redirect('/register', '/pemilik/register');
