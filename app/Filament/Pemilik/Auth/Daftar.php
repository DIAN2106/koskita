<?php

namespace App\Filament\Pemilik\Auth;

use Filament\Auth\Pages\Register;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/**
 * Pendaftaran pemilik kos. Akun yang dibuat di sini selalu berperan "pemilik"
 * (default kolom peran), dan peran tidak bisa diisi dari form.
 */
class Daftar extends Register
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getNameFormComponent()->label('Nama lengkap'),
            $this->getEmailFormComponent(),
            static::nomorWhatsapp(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
        ]);
    }

    public static function nomorWhatsapp(): TextInput
    {
        return TextInput::make('no_whatsapp')
            ->label('Nomor WhatsApp')
            ->tel()
            ->placeholder('0812xxxxxxxx')
            ->helperText('Calon penyewa menghubungi Anda lewat nomor ini.')
            ->regex('/^(\+?62|0)8[0-9\s-]{7,14}$/')
            ->required();
    }
}
