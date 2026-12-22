<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pesan dari halaman Kontak. Pengirim tidak perlu akun.
 *
 * @property int $id
 * @property string $nama
 * @property string $kontak
 * @property string $topik
 * @property string $isi
 * @property string|null $ip_hash
 * @property string $status baru | selesai
 * @property string|null $catatan_admin
 * @property Carbon|null $created_at
 */
class PesanKontak extends Model
{
    public const TOPIK = [
        'pertanyaan' => 'Pertanyaan umum',
        'akun_pemilik' => 'Kendala akun pemilik kos',
        'penipuan' => 'Melaporkan dugaan penipuan',
        'kerja_sama' => 'Kerja sama / iklan unggulan',
        'lainnya' => 'Lainnya',
    ];

    protected $table = 'pesan_kontak';

    protected $fillable = ['nama', 'kontak', 'topik', 'isi', 'ip_hash'];

    /** Link balasan: mailto untuk email, wa.me untuk nomor WhatsApp. */
    public function linkBalas(): ?string
    {
        if (filter_var($this->kontak, FILTER_VALIDATE_EMAIL)) {
            return 'mailto:'.$this->kontak.'?subject='.rawurlencode('Balasan dari KosKita');
        }

        $nomor = Kos::formatNomorWa($this->kontak);

        return $nomor ? "https://wa.me/{$nomor}" : null;
    }
}
