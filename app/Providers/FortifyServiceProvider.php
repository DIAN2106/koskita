<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

/**
 * Pengunjung KosKita tidak punya akun, dan pemilik/admin login lewat Filament.
 * Rute login/daftar bawaan Fortify (dari starter kit) dimatikan.
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }
}
