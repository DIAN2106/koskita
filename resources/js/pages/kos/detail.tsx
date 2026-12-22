import { Head, Link, useForm } from '@inertiajs/react';
import { BadgeCheck, Flag, Heart, MapPin, MessageCircle, Navigation, Route, TriangleAlert } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import FotoKos from '@/components/foto-kos';
import KartuKos from '@/components/kartu-kos';
import PetaKos from '@/components/peta-kos';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useFavorit } from '@/hooks/use-favorit';
import { LABEL_TIPE, WARNA_TIPE, rupiah } from '@/lib/format';
import { linkGoogleMaps, linkRuteGoogleMaps } from '@/lib/maps';
import { cn } from '@/lib/utils';
import type { DetailKos, KartuKos as DataKartu } from '@/types';

type Props = {
    kos: DetailKos;
    serupa: DataKartu[];
    jenisLaporan: Record<string, string>;
};

export default function Detail({ kos, serupa, jenisLaporan }: Props) {
    const { ada, ubah } = useFavorit();
    const favorit = ada(kos.slug);
    const penuh = kos.sisaKamar === 0;
    const [fotoAktif, setFotoAktif] = useState(0);
    // Kos ini (disorot) + kos lain di sekitarnya untuk peta Lokasi.
    const titikPeta = useMemo(() => [kos, ...serupa], [kos, serupa]);
    const [laporanBuka, setLaporanBuka] = useState(false);

    return (
        <>
            <Head title={`${kos.nama} · ${kos.lokasi}`}>
                <meta
                    name="description"
                    content={`${kos.nama}, kos ${LABEL_TIPE[kos.tipe].toLowerCase()} di ${kos.lokasi}. Mulai ${rupiah(kos.hargaMulai)} per bulan.`}
                />
            </Head>

            <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <nav aria-label="Jejak" className="text-sm text-redup">
                    <Link href="/" className="hover:text-biru-600">
                        Beranda
                    </Link>
                    {' / '}
                    <Link
                        href={`/cari?q=${encodeURIComponent(kos.lokasi.split(', ')[1] ?? '')}`}
                        className="hover:text-biru-600"
                    >
                        {kos.lokasi.split(', ')[1]}
                    </Link>
                    {' / '}
                    <span className="text-teks">{kos.nama}</span>
                </nav>

                {/* Galeri */}
                <div className="mt-4 grid gap-3 md:grid-cols-[2fr_1fr]">
                    <div className="aspect-[16/10] overflow-hidden rounded-2xl">
                        <FotoKos src={kos.semuaFoto[fotoAktif] ?? null} alt={kos.nama} />
                    </div>
                    {kos.semuaFoto.length > 1 ? (
                        <div className="grid grid-cols-4 gap-3 md:grid-cols-2 md:grid-rows-2">
                            {kos.semuaFoto.slice(0, 4).map((src, i) => (
                                <button
                                    key={src}
                                    type="button"
                                    onClick={() => setFotoAktif(i)}
                                    className={cn(
                                        'aspect-[4/3] overflow-hidden rounded-xl ring-biru-600 md:aspect-auto md:h-full',
                                        fotoAktif === i && 'ring-3',
                                    )}
                                    aria-label={`Lihat foto ${i + 1}`}
                                >
                                    <FotoKos src={src} alt="" />
                                </button>
                            ))}
                        </div>
                    ) : (
                        <div className="hidden grid-cols-2 gap-3 md:grid" aria-hidden>
                            {['from-biru-100', 'from-biru-200', 'from-biru-200', 'from-biru-100'].map((w, i) => (
                                <div key={i} className={`rounded-xl bg-gradient-to-br ${w} to-biru-300`} />
                            ))}
                        </div>
                    )}
                </div>

                <div className="mt-8 grid gap-8 lg:grid-cols-[1fr_380px]">
                    <div className="space-y-8">
                        <header>
                            <div className="flex flex-wrap gap-2">
                                <span
                                    className={cn('rounded-md px-2.5 py-1 text-xs font-semibold', WARNA_TIPE[kos.tipe])}
                                >
                                    Kos {LABEL_TIPE[kos.tipe]}
                                </span>
                                {kos.pemilik.terverifikasi && (
                                    <span className="flex items-center gap-1 rounded-md bg-sukses-latar px-2.5 py-1 text-xs font-semibold text-sukses">
                                        <BadgeCheck className="size-3.5" /> Terverifikasi
                                    </span>
                                )}
                            </div>
                            <h1 className="mt-3 text-3xl font-bold text-teks">{kos.nama}</h1>
                            <p className="mt-2 flex flex-wrap items-center gap-1 text-redup">
                                <MapPin className="size-4" /> {kos.alamat}
                                {kos.dekatDengan && <span>· {kos.dekatDengan}</span>}
                            </p>
                        </header>

                        {kos.deskripsi && <p className="leading-relaxed text-teks">{kos.deskripsi}</p>}

                        <section>
                            <h2 className="text-lg font-bold text-teks">Fasilitas</h2>
                            <ul className="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                {kos.fasilitas.map((f) => (
                                    <li
                                        key={f}
                                        className="flex items-center gap-3 rounded-xl border border-garis bg-white px-4 py-3 text-sm"
                                    >
                                        <span className="size-2 rounded-full bg-biru-500" /> {f}
                                    </li>
                                ))}
                            </ul>
                        </section>

                        {kos.peraturan.length > 0 && (
                            <section>
                                <h2 className="text-lg font-bold text-teks">Peraturan kos</h2>
                                <ul className="mt-3 list-inside list-disc space-y-1.5 text-teks">
                                    {kos.peraturan.map((p) => (
                                        <li key={p}>{p}</li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        <section>
                            <h2 className="text-lg font-bold text-teks">Lokasi</h2>
                            {kos.lat && kos.lng ? (
                                <>
                                    <PetaKos
                                        titik={titikPeta}
                                        sorot={kos.slug}
                                        labelJarak="dari kos ini"
                                        className="mt-3 h-80"
                                    />
                                    {serupa.length > 0 && (
                                        <p className="mt-2 text-xs text-redup">
                                            ★ = kos ini. Penanda lain: {serupa.length} kos tersedia di sekitarnya (maks.
                                            10 km), angkanya harga termurah per bulan.
                                        </p>
                                    )}
                                </>
                            ) : (
                                <p className="mt-2 text-sm text-redup">{kos.alamat}</p>
                            )}
                            <a
                                href={linkGoogleMaps(kos)}
                                target="_blank"
                                rel="noopener"
                                className="mt-3 inline-flex items-center gap-2 rounded-xl border-[1.5px] border-biru-600 bg-white px-4 py-2.5 text-sm font-semibold text-biru-600 transition hover:bg-biru-50"
                            >
                                <Navigation className="size-4" /> Buka di Google Maps
                            </a>
                            {/* Titik awal rute = lokasi pengunjung saat itu (diisi Google Maps, bukan KosKita). */}
                            <a
                                href={linkRuteGoogleMaps(kos)}
                                target="_blank"
                                rel="noopener"
                                className="mt-3 ml-2 inline-flex items-center gap-2 rounded-xl bg-biru-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-biru-800"
                            >
                                <Route className="size-4" /> Rute dari lokasiku
                            </a>
                            <p className="mt-2 text-xs text-redup">
                                Rute dibuka di Google Maps dan memakai lokasimu saat ini sebagai titik awal.
                            </p>
                        </section>
                    </div>

                    {/* Kotak kontak */}
                    <aside className="h-fit space-y-4 rounded-2xl border border-garis bg-white p-6 shadow-lg shadow-biru-600/5 lg:sticky lg:top-24">
                        <p>
                            <span className="text-xs text-redup">mulai </span>
                            <span className="font-display text-3xl font-bold text-biru-600">
                                {rupiah(kos.hargaMulai)}
                            </span>
                            <span className="text-sm text-redup"> / bulan</span>
                        </p>

                        <p className={cn('text-sm font-semibold', penuh ? 'text-bahaya' : 'text-sukses')}>
                            ● {penuh ? 'Sedang penuh' : `Tersedia · sisa ${kos.sisaKamar} dari ${kos.totalKamar} kamar`}
                        </p>

                        <ul className="space-y-2 rounded-xl bg-biru-50 p-4 text-sm">
                            {kos.tipeKamar.map((t) => (
                                <li key={t.id} className="flex justify-between gap-3">
                                    <span className="text-teks">
                                        <span className="font-semibold">{t.nama}</span>
                                        {t.keterangan && <span className="text-redup"> · {t.keterangan}</span>}
                                        <span className="block text-xs text-redup">{rupiah(t.harga)} / bulan</span>
                                    </span>
                                    <span
                                        className={cn(
                                            'shrink-0 font-semibold',
                                            t.jumlahKosong > 0 ? 'text-sukses' : 'text-bahaya',
                                        )}
                                    >
                                        {t.jumlahKosong > 0 ? `Sisa ${t.jumlahKosong}` : 'Penuh'}
                                    </span>
                                </li>
                            ))}
                            {kos.diperbarui && (
                                <li className="flex justify-between border-t border-garis pt-2 text-xs text-redup">
                                    <span>Diperbarui pemilik</span>
                                    <span>{kos.diperbarui}</span>
                                </li>
                            )}
                        </ul>

                        {kos.adaWhatsapp && !penuh ? (
                            <a
                                href={`/kos/${kos.slug}/whatsapp`}
                                target="_blank"
                                rel="noopener"
                                className="flex w-full items-center justify-center gap-2 rounded-xl bg-wa px-4 py-3 font-semibold text-white transition hover:brightness-110"
                            >
                                <MessageCircle className="size-5" /> Chat via WhatsApp
                            </a>
                        ) : (
                            <p className="rounded-xl bg-[#EEF2F5] px-4 py-3 text-center text-sm font-semibold text-[#4E6577]">
                                {penuh
                                    ? 'Kos sedang penuh. Simpan ke favorit untuk cek lagi nanti.'
                                    : 'Pemilik menyembunyikan kontak WhatsApp.'}
                            </p>
                        )}

                        <button
                            type="button"
                            onClick={() => ubah(kos.slug)}
                            aria-pressed={favorit}
                            className="flex w-full items-center justify-center gap-2 rounded-xl border-[1.5px] border-biru-600 px-4 py-3 font-semibold text-biru-600 transition hover:bg-biru-50"
                        >
                            <Heart className={cn('size-5', favorit && 'fill-biru-600')} />
                            {favorit ? 'Tersimpan di Favorit' : 'Simpan ke Favorit'}
                        </button>

                        <div className="flex items-center gap-3">
                            <span className="flex size-10 items-center justify-center rounded-full bg-biru-600 font-bold text-white">
                                {kos.pemilik.nama.charAt(0)}
                            </span>
                            <div>
                                <p className="text-sm font-bold text-teks">{kos.pemilik.nama}</p>
                                <p className="text-xs text-redup">
                                    {kos.pemilik.terverifikasi ? 'Pemilik terverifikasi' : 'Pemilik'} · bergabung sejak{' '}
                                    {kos.pemilik.bergabung}
                                </p>
                            </div>
                        </div>

                        <div className="rounded-xl bg-peringatan-latar p-4">
                            <p className="flex items-center gap-1.5 text-sm font-bold text-peringatan">
                                <TriangleAlert className="size-4" /> Jangan transfer sebelum survei
                            </p>
                            <p className="mt-1 text-xs leading-relaxed text-[#6B4300]">
                                KosKita tidak menerima pembayaran. Pastikan kamar sesuai foto sebelum membayar ke
                                pemilik.
                            </p>
                        </div>

                        <button
                            type="button"
                            onClick={() => setLaporanBuka(true)}
                            className="flex items-center gap-1.5 text-sm font-semibold text-redup hover:text-bahaya"
                        >
                            <Flag className="size-4" /> Laporkan iklan ini
                        </button>
                    </aside>
                </div>

                {serupa.length > 0 && (
                    <section className="mt-14">
                        <h2 className="text-xl font-bold text-teks">Kos lain yang masih tersedia di sekitar</h2>
                        {kos.lat && kos.lng ? (
                            <p className="mt-1 text-sm text-redup">
                                Diurutkan dari yang paling dekat dengan kos ini (maks. 10 km).
                            </p>
                        ) : null}
                        <div className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {serupa.map((k) => (
                                <KartuKos key={k.id} kos={k} labelJarak="dari kos ini" />
                            ))}
                        </div>
                    </section>
                )}
            </div>

            <DialogLaporan slug={kos.slug} buka={laporanBuka} setBuka={setLaporanBuka} jenisLaporan={jenisLaporan} />
        </>
    );
}

function DialogLaporan({
    slug,
    buka,
    setBuka,
    jenisLaporan,
}: {
    slug: string;
    buka: boolean;
    setBuka: (b: boolean) => void;
    jenisLaporan: Record<string, string>;
}) {
    const form = useForm({
        jenis: 'tidak_sesuai',
        isi: '',
        kontak_pelapor: '',
    });

    function kirim(e: FormEvent) {
        e.preventDefault();
        form.post(`/kos/${slug}/laporan`, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setBuka(false);
            },
        });
    }

    return (
        <Dialog open={buka} onOpenChange={setBuka}>
            <DialogContent>
                <form onSubmit={kirim} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>Laporkan iklan</DialogTitle>
                        <DialogDescription>Laporan dibaca admin KosKita. Kamu tidak perlu login.</DialogDescription>
                    </DialogHeader>

                    <fieldset className="space-y-2">
                        <legend className="text-sm font-semibold">Masalahnya</legend>
                        {Object.entries(jenisLaporan).map(([nilai, label]) => (
                            <label key={nilai} className="flex items-center gap-2 text-sm">
                                <input
                                    type="radio"
                                    name="jenis"
                                    value={nilai}
                                    checked={form.data.jenis === nilai}
                                    onChange={() => form.setData('jenis', nilai)}
                                    className="accent-biru-600"
                                />
                                {label}
                            </label>
                        ))}
                    </fieldset>

                    <label className="block text-sm font-semibold">
                        Ceritakan singkat
                        <textarea
                            value={form.data.isi}
                            onChange={(e) => form.setData('isi', e.target.value)}
                            rows={4}
                            required
                            minLength={10}
                            className="mt-1 w-full rounded-xl border border-[#C9DDEA] p-3 font-normal focus:border-biru-500 focus:outline-none"
                        />
                        {form.errors.isi && <span className="text-xs text-bahaya">{form.errors.isi}</span>}
                    </label>

                    <label className="block text-sm font-semibold">
                        Kontak kamu (opsional)
                        <input
                            value={form.data.kontak_pelapor}
                            onChange={(e) => form.setData('kontak_pelapor', e.target.value)}
                            placeholder="Email atau WhatsApp, jika admin perlu bertanya"
                            className="mt-1 w-full rounded-xl border border-[#C9DDEA] p-3 font-normal focus:border-biru-500 focus:outline-none"
                        />
                    </label>

                    <DialogFooter>
                        <button
                            type="button"
                            onClick={() => setBuka(false)}
                            className="rounded-xl border border-garis px-4 py-2.5 font-semibold"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="rounded-xl bg-biru-600 px-4 py-2.5 font-semibold text-white disabled:opacity-60"
                        >
                            Kirim Laporan
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
