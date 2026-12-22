<?php

namespace App\Filament\Pemilik\Resources\Kos\Tables;

use App\Filament\Shared\AksiGoogleMaps;
use App\Filament\Shared\AksiKetersediaan;
use App\Models\Kos;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->emptyStateHeading('Belum ada iklan kos')
            ->emptyStateDescription('Pasang iklan pertama Anda. Gratis, dan tayang setelah dicek admin.')
            ->columns([
                TextColumn::make('nama')
                    ->label('Kos')
                    ->description(fn (Kos $r) => "{$r->kecamatan}, {$r->kota}")
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('status_verifikasi')
                    ->label('Status iklan')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        Kos::STATUS_DISETUJUI => 'Tayang',
                        Kos::STATUS_DITOLAK => 'Ditolak',
                        default => 'Menunggu dicek',
                    })
                    ->color(fn (string $state) => match ($state) {
                        Kos::STATUS_DISETUJUI => 'success',
                        Kos::STATUS_DITOLAK => 'danger',
                        default => 'warning',
                    })
                    ->tooltip(fn (Kos $r) => $r->status_verifikasi === Kos::STATUS_DITOLAK ? $r->catatan_verifikasi : null),
                ...AksiKetersediaan::kolom(),
                TextColumn::make('dilihat_count')
                    ->label('Dilihat (30 hari)')
                    ->counts(['aktivitas as dilihat_count' => fn ($q) => $q
                        ->where('jenis', 'lihat')->where('created_at', '>=', now()->subDays(30))])
                    ->numeric()
                    ->alignEnd(),
                TextColumn::make('wa_count')
                    ->label('Klik WA (30 hari)')
                    ->counts(['aktivitas as wa_count' => fn ($q) => $q
                        ->where('jenis', 'whatsapp')->where('created_at', '>=', now()->subDays(30))])
                    ->numeric()
                    ->alignEnd(),
            ])
            ->recordActions([
                AksiKetersediaan::aksi()[0],
                ActionGroup::make([
                    AksiKetersediaan::aksi()[1],
                    EditAction::make()->label('Ubah iklan'),
                    Action::make('lihat')
                        ->label('Lihat halaman iklan')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Kos $r) => route('kos.detail', $r), shouldOpenInNewTab: true)
                        ->visible(fn (Kos $r) => $r->status_verifikasi === Kos::STATUS_DISETUJUI),
                    AksiGoogleMaps::make(),
                ]),
            ]);
    }
}
