<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $kos_id
 * @property string $nama
 * @property string|null $keterangan
 * @property int $harga_bulanan
 * @property int $jumlah_kamar
 * @property int $jumlah_kosong
 */
class TipeKamar extends Model
{
    protected $table = 'tipe_kamar';

    protected $fillable = ['kos_id', 'nama', 'keterangan', 'harga_bulanan', 'jumlah_kamar', 'jumlah_kosong'];

    protected function casts(): array
    {
        return [
            'harga_bulanan' => 'integer',
            'jumlah_kamar' => 'integer',
            'jumlah_kosong' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Kamar kosong tidak boleh melebihi jumlah kamar.
        static::saving(function (TipeKamar $tipe) {
            $tipe->jumlah_kosong = max(0, min($tipe->jumlah_kosong, $tipe->jumlah_kamar));
        });
    }

    /** @return BelongsTo<Kos, $this> */
    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }
}
