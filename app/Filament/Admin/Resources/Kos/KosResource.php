<?php

namespace App\Filament\Admin\Resources\Kos;

use App\Filament\Admin\Resources\Kos\Pages\EditKos;
use App\Filament\Admin\Resources\Kos\Pages\ListKos;
use App\Filament\Admin\Resources\Kos\RelationManagers\RiwayatStatusRelationManager;
use App\Filament\Pemilik\Resources\Kos\Schemas\KosForm;
use App\Filament\Shared\AksiGoogleMaps;
use App\Filament\Shared\AksiKetersediaan;
use App\Models\Kos;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Semua iklan kos untuk admin: verifikasi, ubah ketersediaan, dan lihat riwayatnya.
 */
class KosResource extends Resource
{
    protected static ?string $model = Kos::class;

    protected static ?string $slug = 'iklan-kos';

    protected static ?string $modelLabel = 'iklan kos';

    protected static ?string $pluralModelLabel = 'Iklan Kos';

    protected static ?string $navigationLabel = 'Iklan Kos';

    protected static ?string $recordTitleAttribute = 'nama';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    public static function getNavigationBadge(): ?string
    {
        $menunggu = Kos::where('status_verifikasi', Kos::STATUS_MENUNGGU)->count();

        return $menunggu > 0 ? (string) $menunggu : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Menunggu verifikasi';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('pemilik')->denganKetersediaan();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(KosForm::bagian());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('nama')
                    ->label('Kos')
                    ->description(fn (Kos $r) => "{$r->kecamatan}, {$r->kota}")
                    ->searchable(['nama', 'kota', 'kecamatan'])
                    ->weight('bold'),
                TextColumn::make('pemilik.name')
                    ->label('Pemilik')
                    ->description(fn (Kos $r) => $r->pemilik?->isDiblokir() ? 'Diblokir' : $r->pemilik?->email)
                    ->searchable(),
                TextColumn::make('status_verifikasi')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        Kos::STATUS_DISETUJUI => 'Tayang',
                        Kos::STATUS_DITOLAK => 'Ditolak',
                        default => 'Menunggu',
                    })
                    ->color(fn (string $state) => match ($state) {
                        Kos::STATUS_DISETUJUI => 'success',
                        Kos::STATUS_DITOLAK => 'danger',
                        default => 'warning',
                    }),
                ...AksiKetersediaan::kolom(),
                TextColumn::make('ketersediaan_diperbarui_at')
                    ->label('Status kamar diperbarui')
                    ->since()
                    ->color(fn (Kos $r) => $r->ketersediaan_diperbarui_at?->lt(now()->subDays(30)) ? 'danger' : null)
                    ->sortable(),
                TextColumn::make('created_at')->label('Dibuat')->date('j M Y')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kota')
                    ->options(fn () => Kos::query()->distinct()->orderBy('kota')->pluck('kota', 'kota')->all()),
                SelectFilter::make('tipe')->options(Kos::TIPE),
            ])
            ->recordActions([
                Action::make('setujui')
                    ->label('Setujui')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Kos $r) => $r->status_verifikasi !== Kos::STATUS_DISETUJUI)
                    ->requiresConfirmation()
                    ->modalHeading(fn (Kos $r) => "Tayangkan {$r->nama}?")
                    ->modalDescription('Iklan langsung tampil di pencarian KosKita.')
                    ->action(function (Kos $record) {
                        $record->forceFill([
                            'status_verifikasi' => Kos::STATUS_DISETUJUI,
                            'catatan_verifikasi' => null,
                            'diverifikasi_at' => now(),
                        ])->save();
                        Notification::make()->success()->title("{$record->nama} sekarang tayang.")->send();
                    }),
                Action::make('tolak')
                    ->label(fn (Kos $r) => $r->status_verifikasi === Kos::STATUS_DISETUJUI ? 'Turunkan' : 'Tolak')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Kos $r) => $r->status_verifikasi !== Kos::STATUS_DITOLAK)
                    ->modalHeading(fn (Kos $r) => "Tolak atau turunkan {$r->nama}")
                    ->modalDescription('Pemilik melihat alasan ini dan bisa memperbaiki iklannya.')
                    ->schema([
                        Textarea::make('catatan')
                            ->label('Alasan')
                            ->placeholder('Contoh: foto bukan foto asli kos, alamat tidak lengkap')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (Kos $record, array $data) {
                        $record->forceFill([
                            'status_verifikasi' => Kos::STATUS_DITOLAK,
                            'catatan_verifikasi' => $data['catatan'],
                        ])->save();
                        Notification::make()->success()->title("{$record->nama} tidak tayang.")->send();
                    }),
                ActionGroup::make([
                    ...AksiKetersediaan::aksi(),
                    EditAction::make()->label('Ubah & riwayat'),
                    Action::make('lihat')
                        ->label('Lihat halaman iklan')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Kos $r) => route('kos.detail', $r), shouldOpenInNewTab: true)
                        ->visible(fn (Kos $r) => $r->status_verifikasi === Kos::STATUS_DISETUJUI),
                    AksiGoogleMaps::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [RiwayatStatusRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKos::route('/'),
            'edit' => EditKos::route('/{record}/ubah'),
        ];
    }
}
