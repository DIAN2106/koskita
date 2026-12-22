<?php

namespace App\Filament\Pemilik\Resources\Kos\Schemas;

use App\Models\Kos;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

/**
 * Form iklan kos. Dipakai pemilik, dan juga admin lewat KosForm::bagian().
 */
class KosForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(static::bagian());
    }

    /** @return array<int, Section> */
    public static function bagian(): array
    {
        return [
            Section::make('Informasi kos')
                ->columns(2)
                ->schema([
                    TextInput::make('nama')
                        ->label('Nama kos')
                        ->placeholder('Kos Melati Asri')
                        ->required()
                        ->maxLength(100),
                    ToggleButtons::make('tipe')
                        ->label('Tipe kos')
                        ->options(Kos::TIPE)
                        ->default('campur')
                        ->inline()
                        ->required(),
                    Textarea::make('deskripsi')
                        ->label('Deskripsi')
                        ->placeholder('Ceritakan suasana kos, jarak ke kampus, dan hal menarik lainnya.')
                        ->rows(3)
                        ->maxLength(2000)
                        ->columnSpanFull(),
                    Textarea::make('peraturan')
                        ->label('Peraturan kos')
                        ->helperText('Satu peraturan per baris.')
                        ->placeholder("Tamu lawan jenis dilarang menginap\nJam malam pukul 22.00")
                        ->rows(3)
                        ->maxLength(2000)
                        ->columnSpanFull(),
                ]),

            Section::make('Lokasi')
                ->columns(2)
                ->schema([
                    TextInput::make('alamat')
                        ->label('Alamat lengkap')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    TextInput::make('kecamatan')->required()->maxLength(100),
                    TextInput::make('kota')->label('Kota / Kabupaten')->required()->maxLength(100),
                    TextInput::make('dekat_dengan')
                        ->label('Dekat dengan')
                        ->placeholder('600 m dari UNDIP')
                        ->maxLength(150)
                        ->columnSpanFull(),
                    TextInput::make('lat')->label('Latitude')->numeric()->minValue(-90)->maxValue(90)
                        ->helperText(new HtmlString(
                            'Opsional, untuk peta. Buka <a href="https://www.google.com/maps" target="_blank" rel="noopener" '
                            .'style="color:#1673B8;font-weight:600;text-decoration:underline">Google Maps</a>, '
                            .'klik kanan titik kos, lalu klik angka koordinat untuk menyalin. '
                            .'Angka pertama latitude, angka kedua longitude.'
                        )),
                    TextInput::make('lng')->label('Longitude')->numeric()->minValue(-180)->maxValue(180),
                ]),

            Section::make('Tipe kamar dan ketersediaan')
                ->description('Kos tampil "Penuh" bila kamar kosong di semua tipe bernilai 0.')
                ->schema([
                    Repeater::make('tipeKamar')
                        ->hiddenLabel()
                        ->relationship()
                        ->minItems(1)
                        ->defaultItems(1)
                        ->addActionLabel('Tambah tipe kamar')
                        ->itemLabel(fn (array $state): ?string => $state['nama'] ?? null)
                        ->columns(4)
                        ->schema([
                            TextInput::make('nama')
                                ->label('Nama tipe')
                                ->placeholder('Tipe A')
                                ->required()
                                ->maxLength(50),
                            TextInput::make('harga_bulanan')
                                ->label('Harga / bulan')
                                ->prefix('Rp')
                                ->numeric()
                                ->minValue(0)
                                ->required(),
                            TextInput::make('jumlah_kamar')
                                ->label('Jumlah kamar')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->live(onBlur: true)
                                ->required(),
                            TextInput::make('jumlah_kosong')
                                ->label('Kamar kosong')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->maxValue(fn (Get $get) => (int) $get('jumlah_kamar') ?: null)
                                ->default(0)
                                ->required(),
                            TextInput::make('keterangan')
                                ->label('Keterangan')
                                ->placeholder('3x4 m, kamar mandi dalam')
                                ->maxLength(150)
                                ->columnSpanFull(),
                        ]),
                ]),

            Section::make('Fasilitas')
                ->schema([
                    CheckboxList::make('fasilitas')
                        ->hiddenLabel()
                        ->relationship('fasilitas', 'nama')
                        ->columns(['default' => 2, 'md' => 4]),
                ]),

            Section::make('Foto')
                ->description('Foto asli kos membuat iklan lebih cepat disetujui.')
                ->schema([
                    Repeater::make('foto')
                        ->hiddenLabel()
                        ->relationship()
                        ->orderColumn('urutan')
                        ->reorderable()
                        ->grid(['default' => 1, 'md' => 3])
                        ->addActionLabel('Tambah foto')
                        ->maxItems(10)
                        ->defaultItems(0)
                        ->schema([
                            FileUpload::make('path')
                                ->hiddenLabel()
                                ->image()
                                ->disk('public')
                                ->directory('kos')
                                ->maxSize(4096)
                                ->required(),
                        ]),
                ]),

            Section::make('Kontak WhatsApp')
                ->columns(2)
                ->schema([
                    Toggle::make('tampilkan_wa')
                        ->label('Tampilkan tombol "Chat via WhatsApp"')
                        ->default(true)
                        ->live()
                        ->columnSpanFull(),
                    TextInput::make('no_whatsapp')
                        ->label('Nomor WhatsApp khusus kos ini')
                        ->tel()
                        ->placeholder('0812xxxxxxxx')
                        ->helperText('Kosongkan untuk memakai nomor di profil Anda.')
                        ->regex('/^(\+?62|0)8[0-9\s-]{7,14}$/')
                        ->visible(fn (Get $get) => $get('tampilkan_wa')),
                ]),
        ];
    }
}
