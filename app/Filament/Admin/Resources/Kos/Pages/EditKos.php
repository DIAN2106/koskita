<?php

namespace App\Filament\Admin\Resources\Kos\Pages;

use App\Filament\Admin\Resources\Kos\KosResource;
use App\Filament\Shared\AksiGoogleMaps;
use App\Models\Kos;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKos extends EditRecord
{
    protected static string $resource = KosResource::class;

    private int $kosongSebelum = 0;

    protected function getHeaderActions(): array
    {
        return [
            AksiGoogleMaps::make(),
            DeleteAction::make()->label('Hapus iklan'),
        ];
    }

    protected function beforeSave(): void
    {
        /** @var Kos $kos */
        $kos = $this->record;
        $this->kosongSebelum = $kos->sisaKamarSegar();
    }

    protected function afterSave(): void
    {
        /** @var Kos $kos */
        $kos = $this->record;
        $kos->catatJikaBerubah($this->kosongSebelum, auth()->user(), 'Diubah admin lewat form');
    }
}
