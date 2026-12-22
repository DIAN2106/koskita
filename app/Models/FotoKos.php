<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $kos_id
 * @property string $path
 * @property int $urutan
 */
class FotoKos extends Model
{
    protected $table = 'foto_kos';

    protected $fillable = ['kos_id', 'path', 'urutan'];

    /** @return BelongsTo<Kos, $this> */
    public function kos(): BelongsTo
    {
        return $this->belongsTo(Kos::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
