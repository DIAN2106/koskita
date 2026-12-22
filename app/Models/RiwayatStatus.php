<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Catatan perubahan ketersediaan kos.
 *
 * @property int $id
 * @property int $kos_id
 * @property int|null $diubah_oleh
 * @property string $peran_pengubah
 * @property int $kosong_sebelum
 * @property int $kosong_sesudah
 * @property string|null $alasan
 * @property Carbon $created_at
 */
class RiwayatStatus extends Model
{
    protected $table = 'riwayat_status';

    public const UPDATED_AT = null;

    protected $fillable = ['kos_id', 'diubah_oleh', 'peran_pengubah', 'kosong_sebelum', 'kosong_sesudah', 'alasan'];

    /** @return BelongsTo<Kos, $this> */
    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
