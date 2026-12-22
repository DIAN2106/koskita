<?php

namespace App\Filament\Admin\Resources\Laporan;

use App\Filament\Admin\Resources\Laporan\Pages\ListLaporan;
use App\Filament\Shared\AksiGoogleMaps;
use App\Models\Kos;
use App\Models\Laporan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Laporan dari pengunjung tentang iklan yang bermasalah.
 */
class LaporanResource extends Resource
{
    public const STATUS = ['baru' => 'Baru', 'selesai' => 'Ditindak', 'diabaikan' => 'Diabaikan'];

    protected static ?string $model = Laporan::class;

    protected static ?string $slug = 'laporan';

    protected static ?string $modelLabel = 'laporan';

    protected static ?string $pluralModelLabel = 'Laporan Iklan';

    protected static ?string $navigationLabel = 'Laporan Iklan';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    public static function getNavigationBadge(): ?string
    {
        $baru = Laporan::where('status', 'baru')->count();

        return $baru > 0 ? (string) $baru : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        $selesai = fn (Laporan $laporan, string $tindakan, string $status = 'selesai') => $laporan
            ->forceFill(['status' => $status, 'tindakan' => $tindakan])->save();

        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('kos.pemilik'))
            ->columns([
                TextColumn::make('kos.nama')
                    ->label('Iklan')
                    ->description(fn (Laporan $r) => $r->kos?->pemilik?->name)
                    ->url(fn (Laporan $r) => $r->kos ? route('kos.detail', $r->kos) : null, shouldOpenInNewTab: true)
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Laporan::JENIS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'penipuan' => 'danger',
                        'sudah_penuh' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('isi')->label('Isi laporan')->limit(80)->tooltip(fn (Laporan $r) => $r->isi)->wrap(),
                TextColumn::make('kontak_pelapor')->label('Kontak')->placeholder('-')->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => self::STATUS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'baru' => 'danger',
                        'selesai' => 'success',
                        default => 'gray',
                    })
                    ->description(fn (Laporan $r) => $r->tindakan),
                TextColumn::make('created_at')->label('Masuk')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(self::STATUS)->default('baru'),
                SelectFilter::make('jenis')->options(Laporan::JENIS),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('tandaiPenuh')
                        ->label('Tandai kos penuh')
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('Semua kamar kosong kos ini menjadi 0. Perubahan tercatat atas nama Anda.')
                        ->visible(fn (Laporan $r) => $r->kos !== null && $r->status === 'baru')
                        ->action(function (Laporan $record) use ($selesai) {
                            $record->kos->tandaiPenuh(auth()->user(), 'Dari laporan pengunjung #'.$record->id);
                            $selesai($record, 'Kos ditandai penuh oleh admin');
                            Notification::make()->success()->title('Kos ditandai penuh.')->send();
                        }),
                    Action::make('turunkan')
                        ->label('Turunkan iklan')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->visible(fn (Laporan $r) => $r->kos?->status_verifikasi === Kos::STATUS_DISETUJUI)
                        ->schema([
                            Textarea::make('catatan')->label('Alasan untuk pemilik')->required()->maxLength(500),
                        ])
                        ->action(function (Laporan $record, array $data) use ($selesai) {
                            $record->kos->forceFill([
                                'status_verifikasi' => Kos::STATUS_DITOLAK,
                                'catatan_verifikasi' => $data['catatan'],
                            ])->save();
                            $selesai($record, 'Iklan diturunkan');
                            Notification::make()->success()->title('Iklan diturunkan.')->send();
                        }),
                    Action::make('selesai')
                        ->label('Tandai sudah ditindak')
                        ->icon(Heroicon::OutlinedCheck)
                        ->visible(fn (Laporan $r) => $r->status === 'baru')
                        ->schema([
                            Textarea::make('tindakan')->label('Apa yang dilakukan?')->required()->maxLength(255),
                        ])
                        ->action(fn (Laporan $record, array $data) => $selesai($record, $data['tindakan'])),
                    Action::make('abaikan')
                        ->label('Abaikan')
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->color('gray')
                        ->visible(fn (Laporan $r) => $r->status === 'baru')
                        ->requiresConfirmation()
                        ->action(fn (Laporan $record) => $selesai($record, 'Tidak terbukti', 'diabaikan')),
                    // Membantu mengecek laporan "lokasi/info tidak sesuai".
                    AksiGoogleMaps::make(fn (Laporan $r) => $r->kos),
                ])->button()->label('Tindak'),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListLaporan::route('/')];
    }
}
