<?php

namespace App\Filament\Admin\Resources\PesanKontak;

use App\Filament\Admin\Resources\PesanKontak\Pages\ListPesanKontak;
use App\Models\PesanKontak;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/**
 * Pesan yang dikirim pengunjung atau pemilik dari halaman /kontak.
 */
class PesanKontakResource extends Resource
{
    protected static ?string $model = PesanKontak::class;

    protected static ?string $slug = 'pesan-kontak';

    protected static ?string $modelLabel = 'pesan';

    protected static ?string $pluralModelLabel = 'Pesan Kontak';

    protected static ?string $navigationLabel = 'Pesan Kontak';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    public static function getNavigationBadge(): ?string
    {
        $baru = PesanKontak::where('status', 'baru')->count();

        return $baru > 0 ? (string) $baru : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Belum ada pesan')
            ->columns([
                TextColumn::make('nama')->description(fn (PesanKontak $r) => $r->kontak)->searchable(['nama', 'kontak'])->weight('bold'),
                TextColumn::make('topik')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => PesanKontak::TOPIK[$state] ?? $state)
                    ->color(fn (string $state) => $state === 'penipuan' ? 'danger' : 'gray'),
                TextColumn::make('isi')->label('Pesan')->limit(90)->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'baru' ? 'Baru' : 'Selesai')
                    ->color(fn (string $state) => $state === 'baru' ? 'warning' : 'success')
                    ->description(fn (PesanKontak $r) => $r->catatan_admin),
                TextColumn::make('created_at')->label('Masuk')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['baru' => 'Baru', 'selesai' => 'Selesai'])->default('baru'),
                SelectFilter::make('topik')->options(PesanKontak::TOPIK),
            ])
            ->recordActions([
                Action::make('baca')
                    ->label('Baca')
                    ->icon(Heroicon::OutlinedEnvelopeOpen)
                    ->modalHeading(fn (PesanKontak $r) => PesanKontak::TOPIK[$r->topik] ?? 'Pesan')
                    ->modalDescription(fn (PesanKontak $r) => "Dari {$r->nama} ({$r->kontak}), ".$r->created_at?->translatedFormat('j M Y, H.i'))
                    ->modalContent(fn (PesanKontak $r) => new HtmlString(
                        '<div style="white-space:pre-line;line-height:1.6">'.e($r->isi).'</div>'
                    ))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->extraModalFooterActions(fn (PesanKontak $r) => array_filter([
                        $r->linkBalas() ? Action::make('balas')
                            ->label(str_starts_with($r->linkBalas(), 'mailto:') ? 'Balas lewat email' : 'Balas lewat WhatsApp')
                            ->icon(Heroicon::OutlinedArrowUturnLeft)
                            ->url($r->linkBalas(), shouldOpenInNewTab: true) : null,
                    ])),
                Action::make('selesai')
                    ->label('Selesai')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (PesanKontak $r) => $r->status === 'baru')
                    ->schema([
                        TextInput::make('catatan')
                            ->label('Catatan (opsional)')
                            ->placeholder('Contoh: sudah dibalas via WhatsApp')
                            ->maxLength(255),
                    ])
                    ->action(function (PesanKontak $record, array $data) {
                        $record->forceFill(['status' => 'selesai', 'catatan_admin' => $data['catatan'] ?: null])->save();
                        Notification::make()->success()->title('Pesan ditandai selesai.')->send();
                    }),
                DeleteAction::make()->iconButton(),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListPesanKontak::route('/')];
    }
}
