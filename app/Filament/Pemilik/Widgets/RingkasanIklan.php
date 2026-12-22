<?php

namespace App\Filament\Pemilik\Widgets;

use App\Models\AktivitasIklan;
use App\Models\Kos;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RingkasanIklan extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $idKos = Kos::where('pemilik_id', auth()->id())->pluck('id');
        $kos = Kos::whereIn('id', $idKos)->denganKetersediaan()->get();

        $aktivitas = fn (string $jenis, int $dariHari, int $sampaiHari = 0) => AktivitasIklan::whereIn('kos_id', $idKos)
            ->where('jenis', $jenis)
            ->whereBetween('created_at', [now()->subDays($dariHari), now()->subDays($sampaiHari)])
            ->count();

        $lihat = $aktivitas(AktivitasIklan::LIHAT, 30);
        $lihatLalu = $aktivitas(AktivitasIklan::LIHAT, 60, 30);
        $wa = $aktivitas(AktivitasIklan::WHATSAPP, 30);
        $waLalu = $aktivitas(AktivitasIklan::WHATSAPP, 60, 30);

        $perubahan = function (int $kini, int $lalu): string {
            if ($lalu === 0) {
                return '30 hari terakhir';
            }
            $persen = (int) round(($kini - $lalu) / $lalu * 100);

            return ($persen >= 0 ? "+{$persen}%" : "{$persen}%").' dari 30 hari sebelumnya';
        };

        $penuh = $kos->filter(fn (Kos $k) => (int) $k->sisa_kamar_sum === 0)->count();
        $menunggu = $kos->where('status_verifikasi', Kos::STATUS_MENUNGGU)->count();

        return [
            Stat::make('Kamar kosong', (int) $kos->sum('sisa_kamar_sum'))
                ->description('dari '.(int) $kos->sum('total_kamar_sum').' kamar di '.$kos->count().' kos')
                ->icon(Heroicon::OutlinedKey)
                ->color('primary'),
            Stat::make('Iklan dilihat', number_format($lihat, 0, ',', '.'))
                ->description($perubahan($lihat, $lihatLalu))
                ->icon(Heroicon::OutlinedEye)
                ->color($lihat >= $lihatLalu ? 'success' : 'warning'),
            Stat::make('Klik WhatsApp', number_format($wa, 0, ',', '.'))
                ->description($perubahan($wa, $waLalu))
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color($wa >= $waLalu ? 'success' : 'warning'),
            Stat::make('Kos penuh', $penuh)
                ->description($menunggu > 0 ? "{$menunggu} iklan menunggu dicek admin" : 'Tandai penuh agar tidak dihubungi')
                ->icon(Heroicon::OutlinedLockClosed)
                ->color($penuh > 0 ? 'danger' : 'gray'),
        ];
    }
}
