<?php

namespace App\Filament\Pemilik\Resources\Kos\Pages;

use App\Filament\Pemilik\Resources\Kos\KosResource;
use App\Filament\Shared\AksiGoogleMaps;
use App\Models\Kos;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKos extends EditRecord
{
    protected static string $resource = KosResource::class;

    protected static ?string $title = 'Ubah iklan kos';

    private int $kosongSebelum = 0;

    protected function getHeaderActions(): array
    {
        return [
            // Memakai data tersimpan; simpan dulu bila baru mengubah koordinat.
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
        $kos->catatJikaBerubah($this->kosongSebelum, auth()->user(), 'Diubah lewat form iklan');

        // Iklan yang ditolak dikirim ulang untuk dicek setelah diperbaiki.
        if ($kos->status_verifikasi === Kos::STATUS_DITOLAK) {
            $kos->forceFill(['status_verifikasi' => Kos::STATUS_MENUNGGU])->saveQuietly();
        }
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Iklan tersimpan.';
    }
}
