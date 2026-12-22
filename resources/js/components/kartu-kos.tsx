import { Link } from '@inertiajs/react';
import { Heart, MapPin, Navigation } from 'lucide-react';
import FotoKos from '@/components/foto-kos';
import { useFavorit } from '@/hooks/use-favorit';
import { LABEL_TIPE, WARNA_TIPE, rupiah, teksSisa } from '@/lib/format';
import { linkGoogleMaps, linkRuteGoogleMaps, teksJarak } from '@/lib/maps';
import { cn } from '@/lib/utils';
import type { KartuKos as DataKartu } from '@/types';

type Props = {
    kos: DataKartu;
    /** Keterangan setelah jarak, mis. "dari lokasimu" atau "dari kos ini". */
    labelJarak?: string;
    /** true = tombol Maps membuka rute dari lokasi pengunjung. */
    modeRute?: boolean;
};

export default function KartuKos({ kos, labelJarak = 'dari lokasimu', modeRute = false }: Props) {
    const { ada, ubah } = useFavorit();
    const favorit = ada(kos.slug);
    const penuh = kos.sisaKamar === 0;

    return (
        <article className="group relative flex flex-col overflow-hidden rounded-2xl border border-garis bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
            <div className="relative aspect-[4/3] overflow-hidden">
                <FotoKos src={kos.foto} alt={kos.nama} className={cn(penuh && 'grayscale-[40%]')} />
                <span
                    className={cn(
                        'absolute top-3 left-3 rounded-md px-2.5 py-1 text-xs font-semibold',
                        WARNA_TIPE[kos.tipe],
                    )}
                >
                    {LABEL_TIPE[kos.tipe]}
                </span>
                {kos.unggulan && (
                    <span className="absolute bottom-3 left-3 rounded-md bg-biru-800 px-2.5 py-1 text-xs font-semibold text-white">
                        Unggulan
                    </span>
                )}
                <button
                    type="button"
                    onClick={() => ubah(kos.slug)}
                    aria-pressed={favorit}
                    aria-label={favorit ? `Hapus ${kos.nama} dari favorit` : `Simpan ${kos.nama} ke favorit`}
                    className="absolute top-3 right-3 z-10 flex size-9 items-center justify-center rounded-full bg-white/95 shadow-sm transition hover:scale-105"
                >
                    <Heart className={cn('size-5', favorit ? 'fill-[#C8302F] text-[#C8302F]' : 'text-redup')} />
                </button>
            </div>

            <div className="flex flex-1 flex-col gap-1.5 p-4">
                <p className={cn('text-xs font-semibold', penuh ? 'text-bahaya' : 'text-sukses')}>
                    ● {teksSisa(kos.sisaKamar)}
                </p>
                <h3 className="font-display text-base leading-snug font-bold text-teks">
                    {/* Seluruh kartu bisa diklik lewat pseudo-element ini. */}
                    <Link href={`/kos/${kos.slug}`} className="after:absolute after:inset-0">
                        {kos.nama}
                    </Link>
                </h3>
                <p className="flex items-center gap-1 text-sm text-redup">
                    <MapPin className="size-3.5 shrink-0" />
                    <span className="truncate">{kos.lokasi}</span>
                </p>
                {kos.jarakKm !== null && (
                    <p
                        className="text-xs font-semibold text-biru-800"
                        title="Jarak garis lurus, rute jalan bisa lebih jauh"
                    >
                        ± {teksJarak(kos.jarakKm)} {labelJarak}
                    </p>
                )}
                <p className="line-clamp-1 text-xs text-redup">{kos.fasilitas.join(' · ')}</p>
                <div className="mt-auto flex items-baseline gap-1 border-t border-garis pt-3">
                    <span className="text-xs text-redup">mulai</span>
                    <span className="text-lg font-bold text-biru-600">{rupiah(kos.hargaMulai)}</span>
                    <span className="text-xs text-redup">/ bulan</span>
                    {/* z-10 agar bisa diklik di atas link kartu (after:inset-0). */}
                    {/* Saat pengunjung mencari dari lokasinya, tombol jadi petunjuk rute. */}
                    <a
                        href={modeRute ? linkRuteGoogleMaps(kos) : linkGoogleMaps(kos)}
                        target="_blank"
                        rel="noopener"
                        aria-label={
                            modeRute
                                ? `Lihat rute dari lokasimu ke ${kos.nama} di Google Maps`
                                : `Buka lokasi ${kos.nama} di Google Maps`
                        }
                        title={modeRute ? 'Rute dari lokasimu (Google Maps)' : 'Buka di Google Maps'}
                        className="relative z-10 ml-auto flex items-center gap-1 self-center rounded-lg border border-garis px-2 py-1 text-xs font-semibold text-biru-600 transition hover:border-biru-300 hover:bg-biru-50"
                    >
                        <Navigation className="size-3.5" /> {modeRute ? 'Rute' : 'Maps'}
                    </a>
                </div>
            </div>
        </article>
    );
}
