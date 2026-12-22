<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu kunjungan halaman kos atau satu klik WhatsApp.
 *
 * @property int $id
 * @property int $kos_id
 * @property string $jenis lihat | whatsapp
 * @property string|null $ip_hash
 * @property Carbon $created_at
 */
class AktivitasIklan extends Model
{
    public const LIHAT = 'lihat';

    public const WHATSAPP = 'whatsapp';

    protected $table = 'aktivitas_iklan';

    public const UPDATED_AT = null;

    protected $fillable = ['kos_id', 'jenis', 'ip_hash'];

    /** @return BelongsTo<Kos, $this> */
    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }

    /** Catat aktivitas, paling banyak sekali per IP per jam supaya angka tidak membengkak. */
    public static function catat(Kos $kos, string $jenis, ?string $ip): void
    {
        $hash = $ip ? hash('sha256', $ip.config('app.key')) : null;

        $sudahAda = $hash && static::where('kos_id', $kos->id)
            ->where('jenis', $jenis)
            ->where('ip_hash', $hash)
            ->where('created_at', '>=', now()->subHour())
            ->exists();

        if (! $sudahAda) {
            static::create(['kos_id' => $kos->id, 'jenis' => $jenis, 'ip_hash' => $hash]);
        }
    }
}
