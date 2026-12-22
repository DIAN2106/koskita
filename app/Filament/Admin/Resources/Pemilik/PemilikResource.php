<?php

namespace App\Filament\Admin\Resources\Pemilik;

use App\Filament\Admin\Resources\Pemilik\Pages\ListPemilik;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\HtmlString;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Akun pemilik kos. Pemilik mendaftar sendiri; admin memverifikasi dan bisa memblokir.
 * Iklan pemilik yang diblokir otomatis tidak tayang (lihat Kos::scopeTayang).
 */
class PemilikResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'pemilik-kos';

    protected static ?string $modelLabel = 'pemilik kos';

    protected static ?string $pluralModelLabel = 'Pemilik Kos';

    protected static ?string $navigationLabel = 'Pemilik Kos';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('peran', User::PERAN_PEMILIK)
            ->withCount('kos');
    }

    public static function getNavigationBadge(): ?string
    {
        $menunggu = User::where('peran', User::PERAN_PEMILIK)->where('status_ktp', 'menunggu')->count();

        return $menunggu > 0 ? (string) $menunggu : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama')->description(fn (User $r) => $r->email)->searchable(['name', 'email'])->weight('bold'),
                TextColumn::make('no_whatsapp')->label('WhatsApp')->placeholder('-')->searchable()
                    ->url(fn (User $r) => $r->no_whatsapp ? 'https://wa.me/'.\App\Models\Kos::formatNomorWa($r->no_whatsapp) : null, shouldOpenInNewTab: true),
                TextColumn::make('kos_count')->label('Jumlah kos')->numeric()->alignEnd()->sortable(),
                TextColumn::make('status_ktp')
                    ->label('Verifikasi')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'terverifikasi' => 'Terverifikasi',
                        'menunggu' => 'Menunggu',
                        'ditolak' => 'Ditolak',
                        default => 'Belum',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'terverifikasi' => 'success',
                        'menunggu' => 'warning',
                        'ditolak' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('diblokir_at')
                    ->label('Akun')
                    ->badge()
                    ->state(fn (User $r) => $r->isDiblokir() ? 'Diblokir' : 'Aktif')
                    ->color(fn (User $r) => $r->isDiblokir() ? 'danger' : 'success')
                    ->tooltip(fn (User $r) => $r->alasan_blokir),
                TextColumn::make('created_at')->label('Bergabung')->date('j M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status_ktp')->label('Verifikasi')->options([
                    'belum' => 'Belum', 'menunggu' => 'Menunggu', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak',
                ]),
                TernaryFilter::make('diblokir')
                    ->label('Diblokir')
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('diblokir_at'),
                        false: fn (Builder $query) => $query->whereNull('diblokir_at'),
                    ),
            ])
            ->recordActions([
                Action::make('periksaKtp')
                    ->label('Periksa KTP')
                    ->icon(Heroicon::OutlinedIdentification)
                    ->color('warning')
                    ->visible(fn (User $r) => $r->status_ktp === 'menunggu' && filled($r->foto_ktp))
                    ->modalHeading(fn (User $r) => "KTP {$r->name}")
                    ->modalDescription(fn (User $r) => 'Diunggah '.$r->ktp_diunggah_at?->translatedFormat('j M Y, H.i')
                        .'. Cocokkan nama dengan akun dan pastikan foto jelas.')
                    ->modalContent(fn (User $r) => new HtmlString(
                        '<img src="'.e($r->urlKtp()).'" alt="Foto KTP '.e($r->name).'" '
                        .'style="width:100%;max-height:60vh;object-fit:contain;border-radius:12px;background:#EEF2F5">'
                    ))
                    ->schema([
                        Radio::make('keputusan')
                            ->label('Keputusan')
                            ->options(['setujui' => 'Setujui, identitas sesuai', 'tolak' => 'Tolak, minta unggah ulang'])
                            ->default('setujui')
                            ->live()
                            ->required(),
                        Textarea::make('catatan')
                            ->label('Alasan penolakan (dilihat pemilik)')
                            ->placeholder('Contoh: foto buram, nama tidak sama dengan akun')
                            ->maxLength(255)
                            ->visible(fn (Get $get) => $get('keputusan') === 'tolak')
                            ->required(fn (Get $get) => $get('keputusan') === 'tolak'),
                    ])
                    ->modalSubmitActionLabel('Simpan keputusan')
                    ->action(function (User $record, array $data) {
                        $setujui = $data['keputusan'] === 'setujui';
                        $record->forceFill([
                            'status_ktp' => $setujui ? 'terverifikasi' : 'ditolak',
                            'catatan_ktp' => $setujui ? null : $data['catatan'],
                        ])->save();
                        Notification::make()->success()
                            ->title($setujui ? "{$record->name} terverifikasi." : "KTP {$record->name} ditolak.")
                            ->send();
                    }),
                Action::make('lihatKtp')
                    ->label('Lihat KTP')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->visible(fn (User $r) => $r->status_ktp !== 'menunggu' && filled($r->foto_ktp))
                    ->modalHeading(fn (User $r) => "KTP {$r->name}")
                    ->modalContent(fn (User $r) => new HtmlString(
                        '<img src="'.e($r->urlKtp()).'" alt="Foto KTP '.e($r->name).'" '
                        .'style="width:100%;max-height:60vh;object-fit:contain;border-radius:12px;background:#EEF2F5">'
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('blokir')
                    ->label('Blokir')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->visible(fn (User $r) => ! $r->isDiblokir())
                    ->modalHeading(fn (User $r) => "Blokir {$r->name}?")
                    ->modalDescription('Pemilik tidak bisa masuk dan semua iklannya langsung berhenti tayang.')
                    ->schema([
                        Textarea::make('alasan')->label('Alasan')->required()->maxLength(255),
                    ])
                    ->action(function (User $record, array $data) {
                        $record->forceFill(['diblokir_at' => now(), 'alasan_blokir' => $data['alasan']])->save();
                        Notification::make()->success()->title("{$record->name} diblokir.")->send();
                    }),
                Action::make('bukaBlokir')
                    ->label('Buka blokir')
                    ->icon(Heroicon::OutlinedLockOpen)
                    ->color('gray')
                    ->visible(fn (User $r) => $r->isDiblokir())
                    ->requiresConfirmation()
                    ->action(function (User $record) {
                        $record->forceFill(['diblokir_at' => null, 'alasan_blokir' => null])->save();
                        Notification::make()->success()->title("Blokir {$record->name} dibuka.")->send();
                    }),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListPemilik::route('/')];
    }
}
