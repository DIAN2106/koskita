<?php

namespace App\Filament\Shared;

use App\Models\Kos;
use App\Models\TipeKamar;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\DB;

/**
 * Kolom dan aksi ketersediaan kamar, dipakai sama persis oleh panel pemilik dan admin.
 * Setiap perubahan dicatat ke riwayat_status beserta siapa yang mengubah.
 */
class AksiKetersediaan
{
    /** @return array<int, TextColumn> */
    public static function kolom(): array
    {
        return [
            TextColumn::make('sisa_kamar_sum')
                ->label('Ketersediaan')
                ->badge()
                ->formatStateUsing(fn ($state, Kos $r) => (int) $state > 0
                    ? "Sisa {$state} dari ".(int) $r->total_kamar_sum
                    : 'Penuh')
                ->color(fn ($state) => (int) $state > 0 ? 'success' : 'danger')
                ->default(0)
                ->sortable(),
        ];
    }

    /** @return array<int, Action> */
    public static function aksi(): array
    {
        return [
            Action::make('aturKosong')
                ->label('Atur kamar kosong')
                ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                ->color('primary')
                ->modalHeading(fn (Kos $r) => "Kamar kosong · {$r->nama}")
                ->modalDescription('Ubah setiap kali ada penyewa masuk atau keluar, agar pencari tidak menghubungi kos yang sudah terisi.')
                ->modalSubmitActionLabel('Simpan')
                ->schema(fn (Kos $r) => [
                    ...$r->tipeKamar()->orderBy('id')->get()->map(fn (TipeKamar $t) => TextInput::make("kosong.{$t->id}")
                        ->label("{$t->nama} (dari {$t->jumlah_kamar} kamar)")
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue($t->jumlah_kamar)
                        ->required())->all(),
                    TextInput::make('alasan')
                        ->label('Catatan (opsional)')
                        ->placeholder('Contoh: 1 penyewa baru masuk')
                        ->maxLength(150),
                ])
                ->fillForm(fn (Kos $r) => [
                    'kosong' => $r->tipeKamar()->pluck('jumlah_kosong', 'id')->all(),
                ])
                ->action(function (Kos $record, array $data) {
                    DB::transaction(function () use ($record, $data) {
                        $sebelum = $record->sisaKamarSegar();
                        foreach ($record->tipeKamar as $tipe) {
                            if (array_key_exists($tipe->id, $data['kosong'] ?? [])) {
                                $tipe->update(['jumlah_kosong' => (int) $data['kosong'][$tipe->id]]);
                            }
                        }
                        $record->catatJikaBerubah($sebelum, auth()->user(), $data['alasan'] ?? null);
                    });

                    Notification::make()->success()
                        ->title($record->sisaKamarSegar() > 0
                            ? "Tersimpan. Sisa {$record->sisaKamarSegar()} kamar."
                            : 'Tersimpan. Kos sekarang tampil Penuh.')
                        ->send();
                }),

            Action::make('tandaiPenuh')
                ->label('Tandai penuh')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color('danger')
                ->visible(fn (Kos $r) => (int) $r->sisa_kamar_sum > 0)
                ->requiresConfirmation()
                ->modalHeading(fn (Kos $r) => "Tandai {$r->nama} penuh?")
                ->modalDescription('Semua kamar kosong menjadi 0. Iklan tetap tayang dengan label "Penuh" dan berada di urutan bawah pencarian.')
                ->modalSubmitActionLabel('Ya, tandai penuh')
                ->action(function (Kos $record) {
                    $record->tandaiPenuh(auth()->user());
                    Notification::make()->success()->title("{$record->nama} ditandai penuh.")->send();
                }),
        ];
    }
}
