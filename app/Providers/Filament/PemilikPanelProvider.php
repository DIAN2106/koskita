<?php

namespace App\Providers\Filament;

use App\Filament\Pemilik\Auth\Daftar;
use App\Filament\Pemilik\Auth\Profil;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Navigation\NavigationItem;
use Filament\Support\Icons\Heroicon;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel untuk pemilik kos: pasang iklan, tandai kamar terisi/kosong, lihat statistik.
 */
class PemilikPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('pemilik')
            ->path('pemilik')
            ->login()
            ->registration(Daftar::class)
            ->passwordReset()
            ->profile(Profil::class)
            ->brandName('KosKita · Pemilik')
            ->colors([
                'primary' => '#1673B8',
                'success' => '#157A52',
                'warning' => '#8F5200',
                'danger' => '#C8302F',
            ])
            ->font('Inter')
            ->sidebarCollapsibleOnDesktop()
            ->navigationItems([
                // Pengingat verifikasi, hilang setelah KTP disetujui admin.
                NavigationItem::make('Verifikasi akun')
                    ->url(fn () => filament()->getProfileUrl())
                    ->icon(Heroicon::OutlinedIdentification)
                    ->badge(fn () => match (auth()->user()?->status_ktp) {
                        'menunggu' => 'Dicek',
                        'ditolak' => 'Ditolak',
                        default => 'Belum',
                    }, color: fn () => match (auth()->user()?->status_ktp) {
                        'menunggu' => 'warning',
                        'ditolak' => 'danger',
                        default => 'gray',
                    })
                    ->visible(fn () => auth()->user()?->status_ktp !== 'terverifikasi')
                    ->sort(50),
                NavigationItem::make('Lihat situs KosKita')
                    ->url('/', shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->sort(99),
            ])
            ->discoverResources(in: app_path('Filament/Pemilik/Resources'), for: 'App\Filament\Pemilik\Resources')
            ->discoverPages(in: app_path('Filament/Pemilik/Pages'), for: 'App\Filament\Pemilik\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Pemilik/Widgets'), for: 'App\Filament\Pemilik\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
