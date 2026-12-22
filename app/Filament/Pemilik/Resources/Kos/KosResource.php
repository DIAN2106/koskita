<?php

namespace App\Filament\Pemilik\Resources\Kos;

use App\Filament\Pemilik\Resources\Kos\Pages\CreateKos;
use App\Filament\Pemilik\Resources\Kos\Pages\EditKos;
use App\Filament\Pemilik\Resources\Kos\Pages\ListKos;
use App\Filament\Pemilik\Resources\Kos\Schemas\KosForm;
use App\Filament\Pemilik\Resources\Kos\Tables\KosTable;
use App\Models\Kos;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Iklan kos milik pemilik yang sedang login. Pemilik tidak pernah melihat kos orang lain.
 */
class KosResource extends Resource
{
    protected static ?string $model = Kos::class;

    protected static ?string $slug = 'kos-saya';

    protected static ?string $modelLabel = 'kos';

    protected static ?string $pluralModelLabel = 'Kos Saya';

    protected static ?string $navigationLabel = 'Kos Saya';

    protected static ?string $recordTitleAttribute = 'nama';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('pemilik_id', auth()->id())
            ->denganKetersediaan();
    }

    public static function form(Schema $schema): Schema
    {
        return KosForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KosTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKos::route('/'),
            'create' => CreateKos::route('/pasang-iklan'),
            'edit' => EditKos::route('/{record}/ubah'),
        ];
    }
}
