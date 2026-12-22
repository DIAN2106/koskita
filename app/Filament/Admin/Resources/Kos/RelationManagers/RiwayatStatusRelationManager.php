<?php

namespace App\Filament\Admin\Resources\Kos\RelationManagers;

use App\Models\RiwayatStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Siapa mengubah ketersediaan kamar, kapan, dan dari berapa ke berapa.
 */
class RiwayatStatusRelationManager extends RelationManager
{
    protected static string $relationship = 'riwayatStatus';

    protected static ?string $title = 'Riwayat ketersediaan kamar';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Belum ada perubahan')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y, H.i'),
                TextColumn::make('pengubah.name')
                    ->label('Diubah oleh')
                    ->description(fn (RiwayatStatus $r) => $r->peran_pengubah === 'admin' ? 'Admin' : 'Pemilik'),
                TextColumn::make('kosong_sebelum')
                    ->label('Kamar kosong')
                    ->formatStateUsing(fn (RiwayatStatus $r) => "{$r->kosong_sebelum} → {$r->kosong_sesudah}"
                        .($r->kosong_sesudah === 0 ? ' (penuh)' : '')),
                TextColumn::make('alasan')->label('Catatan')->placeholder('-')->wrap(),
            ]);
    }
}
