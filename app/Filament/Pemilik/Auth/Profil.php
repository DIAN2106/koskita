<?php

namespace App\Filament\Pemilik\Auth;

use App\Models\User;
use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;

class Profil extends EditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getNameFormComponent()->label('Nama lengkap'),
            $this->getEmailFormComponent(),
            Daftar::nomorWhatsapp(),
            static::fotoKtp(),
            $this->getPasswordFormComponent(),
            $this->getPasswordConfirmationFormComponent(),
            $this->getCurrentPasswordFormComponent(),
        ]);
    }

    public static function fotoKtp(): FileUpload
    {
        return FileUpload::make('foto_ktp')
            ->label('Foto KTP')
            ->disk(User::DISK_KTP)
            ->directory('ktp')
            ->visibility('private')
            ->image()
            ->maxSize(4096)
            ->helperText(function (): string {
                /** @var User $user */
                $user = auth()->user();

                return match ($user->status_ktp) {
                    'terverifikasi' => 'Akun Anda terverifikasi, iklan Anda berlabel "Terverifikasi". Mengganti foto KTP akan memulai pengecekan ulang.',
                    'menunggu' => 'Sedang dicek admin, biasanya kurang dari 1x24 jam.',
                    'ditolak' => 'Ditolak: '.($user->catatan_ktp ?: 'foto tidak jelas').'. Unggah ulang foto KTP yang jelas.',
                    default => 'Unggah foto KTP agar iklan Anda mendapat label "Terverifikasi". Foto hanya bisa dilihat admin KosKita.',
                };
            });
    }
}
