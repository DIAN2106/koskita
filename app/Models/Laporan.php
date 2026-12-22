<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Laporan pengunjung tentang sebuah iklan.
 *
 * @property int $id
 * @property int $kos_id
 * @property string $jenis
 * @property string $isi
 * @property string|null $kontak_pelapor
 * @property string|null $ip_hash
 * @property string $status baru | ditindaklanjuti | diabaikan
 * @property string|null $tindakan
 */
class Laporan extends Model
{
    public const JENIS = [
        'tidak_sesuai' => 'Foto atau info tidak sesuai',
        'penipuan' => 'Dugaan penipuan',
        'sudah_penuh' => 'Kos sudah penuh',
        'lainnya' => 'Lainnya',
    ];

    protected $table = 'laporan';

    protected $fillable = ['kos_id', 'jenis', 'isi', 'kontak_pelapor', 'ip_hash', 'status', 'tindakan'];

    /** @return BelongsTo<Kos, $this> */
    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }
}
