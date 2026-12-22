<?php

namespace App\Filament\Admin\Resources\Kos\Pages;

use App\Filament\Admin\Resources\Kos\KosResource;
use App\Models\Kos;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListKos extends ListRecords
{
    protected static string $resource = KosResource::class;

    public function getTabs(): array
    {
        $jumlah = fn (string $status) => Kos::where('status_verifikasi', $status)->count();

        return [
            'menunggu' => Tab::make('Menunggu verifikasi')
                ->badge($jumlah(Kos::STATUS_MENUNGGU))
                ->badgeColor('warning')
                ->query(fn (Builder $query) => $query->where('status_verifikasi', Kos::STATUS_MENUNGGU)),
            'tayang' => Tab::make('Tayang')
                ->query(fn (Builder $query) => $query->where('status_verifikasi', Kos::STATUS_DISETUJUI)),
            'penuh' => Tab::make('Penuh')
                ->query(fn (Builder $query) => $query->where('status_verifikasi', Kos::STATUS_DISETUJUI)
                    ->whereDoesntHave('tipeKamar', fn (Builder $t) => $t->where('jumlah_kosong', '>', 0))),
            'basi' => Tab::make('Belum diperbarui >30 hari')
                ->query(fn (Builder $query) => $query->where('status_verifikasi', Kos::STATUS_DISETUJUI)
                    ->where('ketersediaan_diperbarui_at', '<', now()->subDays(30))),
            'ditolak' => Tab::make('Ditolak')
                ->query(fn (Builder $query) => $query->where('status_verifikasi', Kos::STATUS_DITOLAK)),
            'semua' => Tab::make('Semua'),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return Kos::where('status_verifikasi', Kos::STATUS_MENUNGGU)->exists() ? 'menunggu' : 'tayang';
    }
}
