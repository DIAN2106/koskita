<?php

namespace App\Filament\Pemilik\Widgets;

use App\Models\AktivitasIklan;
use App\Models\Kos;
use Filament\Widgets\ChartWidget;
use Carbon\CarbonInterface;

/**
 * Grafik harian: berapa kali iklan dilihat dan tombol WhatsApp diklik, 30 hari terakhir.
 */
class GrafikMinat extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Minat calon penyewa';

    protected ?string $description = '30 hari terakhir, semua kos Anda';

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $idKos = Kos::where('pemilik_id', auth()->id())->pluck('id');
        $mulai = now()->subDays(29)->startOfDay();

        $hitung = AktivitasIklan::whereIn('kos_id', $idKos)
            ->where('created_at', '>=', $mulai)
            ->selectRaw('date(created_at) as tanggal, jenis, count(*) as jumlah')
            ->groupBy('tanggal', 'jenis')
            ->get()
            ->groupBy('jenis')
            ->map(fn ($baris) => $baris->pluck('jumlah', 'tanggal'));

        $hari = collect(range(0, 29))->map(fn (int $i) => $mulai->copy()->addDays($i));
        $seri = fn (string $jenis) => $hari->map(fn (CarbonInterface $h) => (int) ($hitung[$jenis][$h->toDateString()] ?? 0))->all();

        return [
            'labels' => $hari->map(fn (CarbonInterface $h) => $h->translatedFormat('j M'))->all(),
            'datasets' => [
                [
                    'label' => 'Dilihat',
                    'data' => $seri(AktivitasIklan::LIHAT),
                    'borderColor' => '#1673B8',
                    'backgroundColor' => 'rgba(22, 115, 184, 0.12)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Klik WhatsApp',
                    'data' => $seri(AktivitasIklan::WHATSAPP),
                    'borderColor' => '#128C4A',
                    'backgroundColor' => 'rgba(18, 140, 74, 0.10)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
            ],
        ];
    }
}
