<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kos_id
 * @property string $posisi beranda | pencarian
 * @property string|null $area
 * @property Carbon $mulai
 * @property Carbon $selesai
 * @property bool $tampilkan_label
 */
class IklanUnggulan extends Model
{
    public const POSISI = ['beranda' => 'Banner beranda', 'pencarian' => 'Teratas di pencarian'];

    protected $table = 'iklan_unggulan';

    protected $fillable = ['kos_id', 'posisi', 'area', 'mulai', 'selesai', 'tampilkan_label'];

    protected function casts(): array
    {
        return [
            'mulai' => 'date',
            'selesai' => 'date',
            'tampilkan_label' => 'boolean',
        ];
    }

    /** @return BelongsTo<Kos, $this> */
    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }

    public function scopeAktif(Builder $query): Builder
    {
        $hariIni = now()->toDateString();

        return $query->whereDate('mulai', '<=', $hariIni)->whereDate('selesai', '>=', $hariIni);
    }

    public function status(): string
    {
        $hariIni = now()->startOfDay();
        if ($this->mulai->gt($hariIni)) {
            return 'Terjadwal';
        }

        return $this->selesai->lt($hariIni) ? 'Berakhir' : 'Aktif';
    }
}
