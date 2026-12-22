<?php

namespace App\Filament\Shared;

use App\Models\Kos;
use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Tombol "Buka di Google Maps" untuk panel pemilik dan admin (gratis, tanpa API key).
 */
class AksiGoogleMaps
{
    /**
     * @param  Closure|null  $ambilKos  mengambil Kos dari record bila record-nya bukan Kos (mis. Laporan)
     */
    public static function make(?Closure $ambilKos = null): Action
    {
        $kos = fn ($record): ?Kos => $ambilKos ? $ambilKos($record) : $record;

        return Action::make('googleMaps')
            ->label('Buka di Google Maps')
            ->icon(Heroicon::OutlinedMap)
            ->color('gray')
            ->url(fn ($record) => $kos($record)?->linkGoogleMaps(), shouldOpenInNewTab: true)
            ->visible(fn ($record) => $kos($record) !== null);
    }
}
