import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, BadgeCheck, MessageCircle, RefreshCw, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import KartuKos from '@/components/kartu-kos';
import PetaKos from '@/components/peta-kos';
import type { TitikPeta } from '@/components/peta-kos';
import TombolDekatSaya from '@/components/tombol-dekat-saya';
import type { KartuKos as DataKartu } from '@/types';

type Props = {
    populer: DataKartu[];
    /** Semua kos tayang yang punya koordinat, untuk peta. */
    peta: TitikPeta[];
    kota: string[];
    jumlahKos: number;
};

const KEUNGGULAN = [
    {
        ikon: BadgeCheck,
        judul: 'Kos terverifikasi',
        isi: 'Setiap iklan dicek tim KosKita: foto asli, alamat jelas, pemilik terdaftar.',
    },
    {
        ikon: RefreshCw,
        judul: 'Status kamar selalu baru',
        isi: 'Pemilik menandai kamar kosong atau penuh, jadi kamu tidak menghubungi kos yang sudah terisi.',
    },
    {
        ikon: MessageCircle,
        judul: 'Chat pemilik via WhatsApp',
        isi: 'Tanya ketersediaan dan jadwal survei langsung ke pemilik, tanpa perlu membuat akun.',
    },
];

export default function Beranda({ populer, peta, kota, jumlahKos }: Props) {
    const [kata, setKata] = useState('');
    const [tipe, setTipe] = useState('');

    function cari(e: FormEvent) {
        e.preventDefault();
        router.get('/cari', {
            ...(kata && { q: kata }),
            ...(tipe && { tipe }),
        });
    }

    return (
        <>
            <Head title="Cari kos dekat kampus dan kantor" />

            <section className="bg-gradient-to-b from-biru-100 to-latar">
                <div className="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 md:grid-cols-[1.2fr_1fr] lg:px-8 lg:py-20">
                    <div>
                        <span className="inline-block rounded-full bg-white px-3 py-1 text-xs font-semibold text-biru-800 shadow-sm">
                            {jumlahKos.toLocaleString('id-ID')} kos terverifikasi
                        </span>
                        <h1 className="mt-4 text-4xl leading-tight font-bold text-teks lg:text-5xl">
                            Temukan kos nyaman, dekat kampus dan kantormu
                        </h1>
                        <p className="mt-4 max-w-xl text-redup">
                            Bandingkan harga, fasilitas, dan lokasi kos. Cocok? Langsung chat pemiliknya lewat WhatsApp,
                            tanpa perlu daftar akun.
                        </p>

                        <form
                            onSubmit={cari}
                            className="mt-7 flex flex-col gap-3 rounded-2xl bg-white p-3 shadow-lg shadow-biru-600/10 sm:flex-row sm:items-center"
                        >
                            <label className="flex-1 px-3">
                                <span className="block text-xs font-semibold text-redup">Lokasi / Kampus</span>
                                <input
                                    value={kata}
                                    onChange={(e) => setKata(e.target.value)}
                                    placeholder="Contoh: Tembalang atau UNDIP"
                                    className="w-full border-0 bg-transparent p-0 py-1 text-teks placeholder:text-[#5F7587] focus:ring-0 focus:outline-none"
                                />
                            </label>
                            <label className="border-garis px-3 sm:border-l">
                                <span className="block text-xs font-semibold text-redup">Tipe kos</span>
                                <select
                                    value={tipe}
                                    onChange={(e) => setTipe(e.target.value)}
                                    className="w-full border-0 bg-transparent p-0 py-1 text-teks focus:outline-none"
                                >
                                    <option value="">Semua</option>
                                    <option value="putra">Putra</option>
                                    <option value="putri">Putri</option>
                                    <option value="campur">Campur</option>
                                </select>
                            </label>
                            <button
                                type="submit"
                                className="flex items-center justify-center gap-2 rounded-xl bg-biru-600 px-6 py-3 font-semibold text-white transition hover:bg-biru-800"
                            >
                                <Search className="size-4" /> Cari Kos
                            </button>
                        </form>

                        <div className="mt-4 flex flex-wrap items-center gap-3">
                            <TombolDekatSaya ekstra={tipe ? { tipe } : {}} />
                            <span className="text-sm text-redup">Pakai lokasimu sekarang, tanpa daftar akun.</span>
                        </div>
                    </div>

                    <div className="relative hidden md:block" aria-hidden>
                        <div className="mx-auto aspect-square max-w-sm rounded-full bg-white/70" />
                        <div className="absolute top-1/2 left-1/2 w-56 -translate-x-1/2 -translate-y-1/2 rounded-3xl bg-gradient-to-br from-biru-500 to-biru-600 p-6 shadow-xl">
                            <div className="grid grid-cols-3 gap-3">
                                {Array.from({ length: 9 }).map((_, i) => (
                                    <div
                                        key={i}
                                        className={`aspect-square rounded-md ${i % 4 === 0 ? 'bg-[#FFF3D6]' : 'bg-biru-100'}`}
                                    />
                                ))}
                            </div>
                        </div>
                        <div className="absolute top-8 right-6 rounded-xl bg-white px-3 py-2 text-xs shadow-md">
                            <p className="font-bold text-sukses">✓ Terverifikasi</p>
                            <p className="text-redup">pemilik asli</p>
                        </div>
                        <div className="absolute bottom-10 left-2 flex items-center gap-2 rounded-xl bg-white px-3 py-2 text-xs font-semibold shadow-md">
                            <span className="size-2 rounded-full bg-wa" /> Chat langsung via WhatsApp
                        </div>
                    </div>
                </div>
            </section>

            <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                {kota.length > 0 && (
                    <section>
                        <h2 className="text-xl font-bold text-teks">Cari di kota populer</h2>
                        <div className="mt-4 flex flex-wrap gap-2">
                            {kota.map((k) => (
                                <Link
                                    key={k}
                                    href={`/cari?q=${encodeURIComponent(k)}`}
                                    className="rounded-full border border-biru-300 bg-white px-4 py-1.5 text-sm font-semibold text-biru-800 transition hover:bg-biru-50"
                                >
                                    {k}
                                </Link>
                            ))}
                        </div>
                    </section>
                )}

                <section className="mt-12">
                    <div className="flex items-end justify-between">
                        <h2 className="text-xl font-bold text-teks">Kos populer yang masih tersedia</h2>
                        <Link
                            href="/cari"
                            className="flex items-center gap-1 text-sm font-semibold text-biru-600 hover:underline"
                        >
                            Lihat semua <ArrowRight className="size-4" />
                        </Link>
                    </div>
                    {populer.length === 0 ? (
                        <p className="mt-6 rounded-2xl bg-white p-8 text-center text-redup">
                            Belum ada kos yang tayang.
                        </p>
                    ) : (
                        <div className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            {populer.map((k) => (
                                <KartuKos key={k.id} kos={k} />
                            ))}
                        </div>
                    )}
                </section>

                {peta.length > 0 && <BagianPeta titik={peta} />}

                <section className="mt-14 grid gap-5 md:grid-cols-3">
                    {KEUNGGULAN.map(({ ikon: Ikon, judul, isi }) => (
                        <div key={judul} className="rounded-2xl border border-garis bg-white p-6">
                            <span className="flex size-10 items-center justify-center rounded-xl bg-biru-100 text-biru-600">
                                <Ikon className="size-5" />
                            </span>
                            <h3 className="mt-4 font-bold text-teks">{judul}</h3>
                            <p className="mt-1.5 text-sm leading-relaxed text-redup">{isi}</p>
                        </div>
                    ))}
                </section>

                <section className="mt-14 flex flex-col items-start justify-between gap-6 rounded-3xl bg-gradient-to-r from-biru-500 to-biru-600 p-8 text-white md:flex-row md:items-center md:p-10">
                    <div>
                        <h2 className="text-2xl font-bold">Punya kos? Pasang iklan gratis.</h2>
                        <p className="mt-2 max-w-xl text-biru-50">
                            Pasang iklan, tandai kamar terisi atau kosong, dan lihat berapa calon penyewa yang
                            menghubungi Anda.
                        </p>
                    </div>
                    <a
                        href="/pemilik/register"
                        className="rounded-xl bg-white px-6 py-3 font-semibold text-biru-800 transition hover:bg-biru-50"
                    >
                        Daftarkan Kos
                    </a>
                </section>
            </div>
        </>
    );
}

/** Peta semua kos, bisa difokuskan per kota. */
function BagianPeta({ titik }: { titik: TitikPeta[] }) {
    const daftarKota = useMemo(
        () => [...new Set(titik.map((t) => t.kota).filter((k): k is string => Boolean(k)))].sort(),
        [titik],
    );
    const [kotaDipilih, setKotaDipilih] = useState('');
    const tampil = useMemo(
        () => (kotaDipilih ? titik.filter((t) => t.kota === kotaDipilih) : titik),
        [titik, kotaDipilih],
    );
    const tersedia = tampil.filter((t) => t.sisaKamar > 0).length;

    const chip = (aktif: boolean) =>
        `rounded-full border px-3 py-1.5 text-sm font-semibold transition ${
            aktif ? 'border-biru-600 bg-biru-600 text-white' : 'border-biru-300 bg-white text-biru-800 hover:bg-biru-50'
        }`;

    return (
        <section className="mt-14" aria-labelledby="judul-peta">
            <div className="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="judul-peta" className="text-xl font-bold text-teks">
                        Peta kos KosKita
                    </h2>
                    <p className="mt-1 text-sm text-redup">
                        {tampil.length} kos{kotaDipilih && ` di ${kotaDipilih}`}, {tersedia} masih ada kamar kosong.
                        Klik penanda untuk melihat ringkasannya.
                    </p>
                </div>
                <TombolDekatSaya label="Kos di sekitar saya" />
            </div>

            {daftarKota.length > 1 && (
                <div className="mt-4 flex flex-wrap gap-2" role="group" aria-label="Pilih kota di peta">
                    <button
                        type="button"
                        aria-pressed={kotaDipilih === ''}
                        onClick={() => setKotaDipilih('')}
                        className={chip(kotaDipilih === '')}
                    >
                        Semua kota
                    </button>
                    {daftarKota.map((k) => (
                        <button
                            key={k}
                            type="button"
                            aria-pressed={kotaDipilih === k}
                            onClick={() => setKotaDipilih(k)}
                            className={chip(kotaDipilih === k)}
                        >
                            {k}
                        </button>
                    ))}
                </div>
            )}

            <PetaKos titik={tampil} className="mt-4 h-[420px] md:h-[500px]" />
            <p className="mt-2 text-xs text-redup">Angka di penanda = harga termurah per bulan; abu-abu = penuh.</p>
        </section>
    );
}
