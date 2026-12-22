<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * Akun KosKita. Hanya pemilik kos dan admin yang punya akun.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $peran pemilik | admin
 * @property string|null $no_whatsapp
 * @property string $status_ktp belum | menunggu | terverifikasi | ditolak
 * @property string|null $foto_ktp path di disk local (privat)
 * @property string|null $catatan_ktp alasan bila KTP ditolak
 * @property Carbon|null $ktp_diunggah_at
 * @property Carbon|null $diblokir_at
 * @property string|null $alasan_blokir
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'no_whatsapp', 'foto_ktp'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, PasskeyUser
{
    public const PERAN_PEMILIK = 'pemilik';

    public const PERAN_ADMIN = 'admin';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'diblokir_at' => 'datetime',
            'ktp_diunggah_at' => 'datetime',
        ];
    }

    public const DISK_KTP = 'local';

    protected static function booted(): void
    {
        // KTP baru diunggah: kembali menunggu dicek admin, dan file lama dihapus.
        static::updating(function (User $user) {
            if (! $user->isDirty('foto_ktp')) {
                return;
            }

            $lama = $user->getOriginal('foto_ktp');
            if ($lama && $lama !== $user->foto_ktp) {
                Storage::disk(self::DISK_KTP)->delete($lama);
            }

            if (filled($user->foto_ktp)) {
                $user->status_ktp = 'menunggu';
                $user->catatan_ktp = null;
                $user->ktp_diunggah_at = now();
            } else {
                $user->status_ktp = 'belum';
                $user->ktp_diunggah_at = null;
            }
        });
    }

    /** Link sementara (10 menit) untuk melihat foto KTP. Hanya dipakai di panel. */
    public function urlKtp(): ?string
    {
        return $this->foto_ktp
            ? Storage::disk(self::DISK_KTP)->temporaryUrl($this->foto_ktp, now()->addMinutes(10))
            : null;
    }

    /** @return HasMany<Kos, $this> */
    public function kos(): HasMany
    {
        return $this->hasMany(Kos::class, 'pemilik_id');
    }

    public function isAdmin(): bool
    {
        return $this->peran === self::PERAN_ADMIN;
    }

    public function isPemilik(): bool
    {
        return $this->peran === self::PERAN_PEMILIK;
    }

    public function isDiblokir(): bool
    {
        return $this->diblokir_at !== null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->isDiblokir()) {
            return false;
        }

        return match ($panel->getId()) {
            'admin' => $this->isAdmin(),
            'pemilik' => $this->isPemilik(),
            default => false,
        };
    }
}
