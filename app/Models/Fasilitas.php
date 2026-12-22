<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $nama
 * @property string|null $ikon
 */
class Fasilitas extends Model
{
    protected $table = 'fasilitas';

    public $timestamps = false;

    protected $fillable = ['nama', 'ikon'];

    /** @return BelongsToMany<Kos, $this> */
    public function kos(): BelongsToMany
    {
        return $this->belongsToMany(Kos::class, 'fasilitas_kos');
    }
}
