import { router } from '@inertiajs/react';
import { LoaderCircle, LocateFixed } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { cn } from '@/lib/utils';

type Props = {
    /** Parameter lain yang ikut dikirim ke /cari (mis. tipe, filter yang sedang aktif). */
    ekstra?: Record<string, unknown>;
    radius?: number;
    className?: string;
    label?: string;
};

const PESAN_GAGAL: Record<number, string> = {
    1: 'Izin lokasi ditolak. Aktifkan izin lokasi untuk situs ini di pengaturan browser, lalu coba lagi.',
    2: 'Lokasi kamu belum bisa ditemukan. Pastikan GPS atau layanan lokasi menyala.',
    3: 'Mencari lokasi terlalu lama. Coba lagi di tempat dengan sinyal yang lebih baik.',
};

/**
 * Minta lokasi pengunjung lewat browser, lalu buka /cari berisi kos terdekat.
 * Lokasi hanya dipakai untuk pencarian ini: dibulatkan ± 100 m dan tidak disimpan.
 */
export default function TombolDekatSaya({ ekstra = {}, radius = 5, className, label = 'Kos di dekat saya' }: Props) {
    const [mencari, setMencari] = useState(false);

    function cari() {
        if (!('geolocation' in navigator)) {
            toast.error('Browser ini tidak mendukung fitur lokasi.');

            return;
        }

        setMencari(true);
        navigator.geolocation.getCurrentPosition(
            ({ coords }) => {
                router.get(
                    '/cari',
                    {
                        ...ekstra,
                        lat: coords.latitude.toFixed(3),
                        lng: coords.longitude.toFixed(3),
                        radius,
                    },
                    { onFinish: () => setMencari(false) },
                );
            },
            (galat) => {
                setMencari(false);
                toast.error(PESAN_GAGAL[galat.code] ?? 'Lokasi kamu belum bisa diambil.');
            },
            {
                enableHighAccuracy: false,
                timeout: 15000,
                maximumAge: 5 * 60 * 1000,
            },
        );
    }

    return (
        <button
            type="button"
            onClick={cari}
            disabled={mencari}
            className={cn(
                'inline-flex items-center justify-center gap-2 rounded-xl border-[1.5px] border-biru-600 bg-white px-4 py-2.5 text-sm font-semibold text-biru-600 transition hover:bg-biru-50 disabled:cursor-wait disabled:opacity-70',
                className,
            )}
        >
            {mencari ? <LoaderCircle className="size-4 animate-spin" /> : <LocateFixed className="size-4" />}
            {mencari ? 'Mencari lokasimu…' : label}
        </button>
    );
}
