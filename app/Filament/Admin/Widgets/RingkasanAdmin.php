<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\Kos\KosResource;
use App\Filament\Admin\Resources\Laporan\LaporanResource;
use App\Models\AktivitasIklan;
use App\Models\Kos;
use App\Models\Laporan;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RingkasanAdmin extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $menunggu = Kos::where('status_verifikasi', Kos::STATUS_MENUNGGU)->count();
        $tayang = Kos::tayang()->count();
        $penuh = Kos::tayang()->whereDoesntHave('tipeKamar', fn ($q) => $q->where('jumlah_kosong', '>', 0))->count();
        $laporan = Laporan::where('status', 'baru')->count();
        $wa = AktivitasIklan::where('jenis', AktivitasIklan::WHATSAPP)->where('created_at', '>=', now()->subDays(30))->count();

        return [
            Stat::make('Menunggu verifikasi', $menunggu)
                ->description($menunggu > 0 ? 'Klik untuk mengecek' : 'Semua iklan sudah dicek')
                ->icon(Heroicon::OutlinedClock)
                ->color($menunggu > 0 ? 'warning' : 'success')
                ->url(KosResource::getUrl('index', ['tab' => 'menunggu'])),
            Stat::make('Kos tayang', $tayang)
                ->description("{$penuh} penuh · ".User::where('peran', User::PERAN_PEMILIK)->count().' pemilik')
                ->icon(Heroicon::OutlinedHomeModern)
                ->color('primary'),
            Stat::make('Laporan baru', $laporan)
                ->description($laporan > 0 ? 'Perlu ditindak' : 'Tidak ada laporan baru')
                ->icon(Heroicon::OutlinedFlag)
                ->color($laporan > 0 ? 'danger' : 'success')
                ->url(LaporanResource::getUrl('index')),
            Stat::make('Klik WhatsApp', number_format($wa, 0, ',', '.'))
                ->description('30 hari terakhir, semua kos')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('success'),
        ];
    }
}
