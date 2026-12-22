<?php

namespace App\Filament\Pemilik\Resources\Kos\Pages;

use App\Filament\Pemilik\Resources\Kos\KosResource;
use App\Models\Kos;
use Filament\Resources\Pages\CreateRecord;

class CreateKos extends CreateRecord
{
    protected static string $resource = KosResource::class;

    protected static ?string $title = 'Pasang iklan kos';

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['pemilik_id'] = auth()->id();

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Iklan terkirim. Admin akan mengeceknya, biasanya kurang dari 1x24 jam.';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    /** status_verifikasi tidak bisa diisi lewat form, jadi defaultnya "menunggu" dari database. */
    protected function afterCreate(): void
    {
        /** @var Kos $kos */
        $kos = $this->record;
        $kos->forceFill(['ketersediaan_diperbarui_at' => now()])->saveQuietly();
    }
}
