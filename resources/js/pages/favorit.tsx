import { Head, Link, router } from '@inertiajs/react';
import { Info } from 'lucide-react';
import { useEffect } from 'react';
import KartuKos from '@/components/kartu-kos';
import { useFavorit } from '@/hooks/use-favorit';
import type { KartuKos as DataKartu } from '@/types';

type Props = {
    kos: DataKartu[];
    /** false pada kunjungan pertama, sebelum slug dari localStorage dikirim. */
    dimuat: boolean;
};

export default function Favorit({ kos, dimuat }: Props) {
    const { daftar, hapusSemua } = useFavorit();
    const kunci = daftar.join(',');

    // Ambil data kos sesuai isi localStorage, dan ambil ulang setiap kali favorit berubah.
    useEffect(() => {
        router.reload({ data: { slug: kunci }, only: ['kos', 'dimuat'] });
    }, [kunci]);

    // Sembunyikan kartu yang baru saja dihapus tanpa menunggu server.
    const tampil = kos.filter((k) => daftar.includes(k.slug));

    return (
        <>
            <Head title="Favorit" />
            <div className="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-3xl font-bold text-teks">Kos favorit kamu</h1>
                        <p className="mt-1 text-redup">
                            {daftar.length} kos tersimpan di browser ini · tidak perlu akun
                        </p>
                    </div>
                    {daftar.length > 0 && (
                        <button
                            type="button"
                            onClick={hapusSemua}
                            className="text-sm font-semibold text-biru-600 hover:underline"
                        >
                            Hapus semua
                        </button>
                    )}
                </div>

                {daftar.length === 0 ? (
                    <div className="mt-8 rounded-2xl border border-garis bg-white p-10 text-center">
                        <p className="font-semibold text-teks">Belum ada kos favorit.</p>
                        <p className="mt-1 text-sm text-redup">Tekan ikon hati di kartu kos untuk menyimpannya di sini.</p>
                        <Link
                            href="/cari"
                            className="mt-5 inline-block rounded-xl bg-biru-600 px-5 py-2.5 font-semibold text-white"
                        >
                            Cari kos
                        </Link>
                    </div>
                ) : !dimuat ? (
                    <p className="mt-8 text-redup">Memuat…</p>
                ) : (
                    <div className="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        {tampil.map((k) => (
                            <KartuKos key={k.id} kos={k} />
                        ))}
                    </div>
                )}

                <p className="mt-8 flex items-center gap-2 rounded-xl bg-biru-50 px-4 py-3 text-sm text-[#3E5568]">
                    <Info className="size-4 shrink-0 text-biru-600" />
                    Favorit hilang jika data browser dihapus. Kos yang sudah penuh tetap tersimpan agar bisa kamu cek
                    lagi nanti.
                </p>
            </div>
        </>
    );
}
