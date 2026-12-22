<?php

namespace App\Filament\Admin\Resources\IklanUnggulan;

use App\Filament\Admin\Resources\IklanUnggulan\Pages\ManageIklanUnggulan;
use App\Models\IklanUnggulan;
use App\Models\Kos;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Slot iklan unggulan: kos yang ditampilkan paling atas di beranda atau hasil pencarian.
 */
class IklanUnggulanResource extends Resource
{
    protected static ?string $model = IklanUnggulan::class;

    protected static ?string $slug = 'iklan-unggulan';

    protected static ?string $modelLabel = 'iklan unggulan';

    protected static ?string $pluralModelLabel = 'Iklan Unggulan';

    protected static ?string $navigationLabel = 'Iklan Unggulan';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('kos_id')
                ->label('Kos')
                ->relationship('kos', 'nama', fn ($query) => $query->tayang())
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            Select::make('posisi')->options(IklanUnggulan::POSISI)->default('pencarian')->required()->live(),
            TextInput::make('area')
                ->label('Area pencarian')
                ->placeholder('Tembalang')
                ->helperText('Kosongkan agar tampil di semua pencarian.')
                ->maxLength(100),
            DatePicker::make('mulai')->default(now())->required()->native(false),
            DatePicker::make('selesai')->default(now()->addDays(30))->afterOrEqual('mulai')->required()->native(false),
            Toggle::make('tampilkan_label')->label('Tampilkan label "Unggulan" di kartu kos')->default(true)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('selesai', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('kos'))
            ->columns([
                TextColumn::make('kos.nama')->label('Kos')->description(fn (IklanUnggulan $r) => $r->kos?->kota)->searchable()->weight('bold'),
                TextColumn::make('posisi')->formatStateUsing(fn (string $state) => IklanUnggulan::POSISI[$state] ?? $state),
                TextColumn::make('area')->placeholder('Semua area'),
                TextColumn::make('mulai')->date('j M Y'),
                TextColumn::make('selesai')->date('j M Y')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (IklanUnggulan $r) => $r->status())
                    ->color(fn (string $state) => match ($state) {
                        'Aktif' => 'success',
                        'Terjadwal' => 'info',
                        default => 'gray',
                    }),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageIklanUnggulan::route('/')];
    }
}
