import { Head, Link, router } from '@inertiajs/react';
import { LayoutGrid, LocateFixed, Map as IkonPeta, Search, SlidersHorizontal, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import KartuKos from '@/components/kartu-kos';
import PetaKos from '@/components/peta-kos';
import type { TitikPeta } from '@/components/peta-kos';
import TombolDekatSaya from '@/components/tombol-dekat-saya';
import { rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { KartuKos as DataKartu, Paginasi } from '@/types';

type Filter = {
    q: string;
    tipe: string;
    harga_maks: number | null;
    fasilitas: number[];
    semua: boolean;
    urut: string;
    lat: number | null;
    lng: number | null;
    radius: number;
};

type Props = {
    hasil: Paginasi<DataKartu>;
    /** Semua hasil (maks. 300) yang punya koordinat, untuk tampilan peta. */
    peta: TitikPeta[];
    filter: Filter;
    pilihanFasilitas: { id: number; nama: string }[];
    pilihanRadius: number[];
};

const PILIHAN_HARGA = [750000, 1000000, 1500000, 2000000];

export default function Cari({ hasil, peta, filter, pilihanFasilitas, pilihanRadius }: Props) {
    const lokasiAktif = filter.lat !== null && filter.lng !== null;
    // Saat mencari dari lokasi pengunjung, langsung tampilkan peta kos di sekitarnya.
    const [tampilan, setTampilan] = useState<'daftar' | 'peta'>(lokasiAktif ? 'peta' : 'daftar');
    const pusat = useMemo(
        () =>
            filter.lat !== null && filter.lng !== null
                ? { lat: filter.lat, lng: filter.lng, radiusKm: filter.radius }
                : null,
        [filter.lat, filter.lng, filter.radius],
    );
    const [kata, setKata] = useState(filter.q);
    const [panelBuka, setPanelBuka] = useState(false);

    /** Kirim filter ke server; nilai kosong tidak dimasukkan ke URL. */
    function terapkan(ubahan: Partial<Filter>) {
        router.get('/cari', parameter(ubahan), {
            preserveScroll: true,
            preserveState: true,
        });
    }

    /** Filter aktif + ubahan sebagai query string; nilai kosong tidak dimasukkan ke URL. */
    function parameter(ubahan: Partial<Filter> = {}) {
        const f = { ...filter, q: kata, ...ubahan };
        const adaLokasi = f.lat !== null && f.lng !== null;
        const urutBawaan = adaLokasi ? 'terdekat' : 'relevan';

        return {
            ...(f.q && { q: f.q }),
            ...(f.tipe && { tipe: f.tipe }),
            ...(f.harga_maks && { harga_maks: f.harga_maks }),
            ...(f.fasilitas.length > 0 && { fasilitas: f.fasilitas }),
            ...(f.semua && { semua: 1 }),
            ...(f.urut !== urutBawaan && !(f.urut === 'terdekat' && !adaLokasi) && { urut: f.urut }),
            ...(adaLokasi && { lat: f.lat, lng: f.lng, radius: f.radius }),
        };
    }

    function kirimKata(e: FormEvent) {
        e.preventDefault();
        terapkan({ q: kata });
    }

    const tombol = (aktif: boolean) =>
        cn(
            'rounded-full border px-3 py-1.5 text-sm font-semibold transition',
            aktif
                ? 'border-biru-600 bg-biru-600 text-white'
                : 'border-[#C9DDEA] bg-white text-teks hover:border-biru-300',
        );

    return (
        <>
            <Head title={filter.q ? `Kos di ${filter.q}` : 'Cari kos'} />

            <div className="border-b border-garis bg-white">
                <form
                    onSubmit={kirimKata}
                    className="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3 sm:px-6 lg:px-8"
                >
                    <label className="flex flex-1 items-center gap-2 rounded-xl border border-[#C9DDEA] bg-latar px-3">
                        <Search className="size-4 text-redup" />
                        <span className="sr-only">Cari lokasi, kampus, atau nama kos</span>
                        <input
                            value={kata}
                            onChange={(e) => setKata(e.target.value)}
                            placeholder="Cari lokasi, kampus, atau nama kos"
                            className="w-full bg-transparent py-2.5 text-sm focus:outline-none"
                        />
                    </label>
                    <label className="hidden items-center gap-2 text-sm sm:flex">
                        <span className="text-redup">Urutkan</span>
                        <select
                            value={filter.urut}
                            onChange={(e) => terapkan({ urut: e.target.value })}
                            className="rounded-lg border border-[#C9DDEA] bg-white px-2 py-2 font-semibold"
                        >
                            {lokasiAktif && <option value="terdekat">Terdekat dari lokasimu</option>}
                            <option value="relevan">Paling baru diperbarui</option>
                            <option value="termurah">Harga termurah</option>
                            <option value="termahal">Harga termahal</option>
                            <option value="terbaru">Iklan terbaru</option>
                        </select>
                    </label>
                    <button
                        type="button"
                        onClick={() => setPanelBuka((b) => !b)}
                        className="flex items-center gap-1.5 rounded-xl border border-[#C9DDEA] px-3 py-2.5 text-sm font-semibold lg:hidden"
                        aria-expanded={panelBuka}
                    >
                        <SlidersHorizontal className="size-4" /> Filter
                    </button>
                </form>
            </div>

            <div className="mx-auto grid max-w-7xl gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[260px_1fr] lg:px-8">
                <aside
                    className={cn(
                        'h-fit space-y-6 rounded-2xl border border-garis bg-white p-5 lg:sticky lg:top-24 lg:block',
                        !panelBuka && 'hidden',
                    )}
                >
                    <div className="flex items-center justify-between">
                        <h2 className="font-bold text-teks">Filter</h2>
                        <Link href="/cari" className="text-sm font-semibold text-biru-600">
                            Reset
                        </Link>
                    </div>

                    <label className="flex cursor-pointer items-center justify-between gap-3 rounded-xl bg-biru-50 p-3">
                        <span className="text-sm font-semibold text-teks">Hanya yang tersedia</span>
                        <input
                            type="checkbox"
                            role="switch"
                            checked={!filter.semua}
                            onChange={(e) => terapkan({ semua: !e.target.checked })}
                            className="peer sr-only"
                        />
                        <span className="relative h-5 w-9 rounded-full bg-[#C9DDEA] transition peer-checked:bg-biru-600 peer-focus-visible:ring-2 peer-focus-visible:ring-biru-500 after:absolute after:top-0.5 after:left-0.5 after:size-4 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-4" />
                    </label>

                    <fieldset>
                        <legend className="mb-2 text-sm font-semibold text-teks">Tipe kos</legend>
                        <div className="flex flex-wrap gap-2">
                            {[
                                ['', 'Semua'],
                                ['putra', 'Putra'],
                                ['putri', 'Putri'],
                                ['campur', 'Campur'],
                            ].map(([nilai, label]) => (
                                <button
                                    key={nilai}
                                    type="button"
                                    aria-pressed={filter.tipe === nilai}
                                    onClick={() => terapkan({ tipe: nilai })}
                                    className={tombol(filter.tipe === nilai)}
                                >
                                    {label}
                                </button>
                            ))}
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend className="mb-2 text-sm font-semibold text-teks">Harga maksimal / bulan</legend>
                        <div className="flex flex-wrap gap-2">
                            <button
                                type="button"
                                aria-pressed={!filter.harga_maks}
                                onClick={() => terapkan({ harga_maks: null })}
                                className={tombol(!filter.harga_maks)}
                            >
                                Bebas
                            </button>
                            {PILIHAN_HARGA.map((h) => (
                                <button
                                    key={h}
                                    type="button"
                                    aria-pressed={filter.harga_maks === h}
                                    onClick={() => terapkan({ harga_maks: h })}
                                    className={tombol(filter.harga_maks === h)}
                                >
                                    ≤ {rupiah(h)}
                                </button>
                            ))}
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend className="mb-2 text-sm font-semibold text-teks">Fasilitas</legend>
                        <div className="space-y-2">
                            {pilihanFasilitas.map((f) => {
                                const dipilih = filter.fasilitas.includes(f.id);

                                return (
                                    <label key={f.id} className="flex cursor-pointer items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            checked={dipilih}
                                            onChange={() =>
                                                terapkan({
                                                    fasilitas: dipilih
                                                        ? filter.fasilitas.filter((id) => id !== f.id)
                                                        : [...filter.fasilitas, f.id],
                                                })
                                            }
                                            className="size-4 rounded accent-biru-600"
                                        />
                                        {f.nama}
                                    </label>
                                );
                            })}
                        </div>
                    </fieldset>
                </aside>

                <section aria-live="polite">
                    {lokasiAktif ? (
                        <div className="mb-4 rounded-2xl border border-biru-100 bg-biru-50 p-4">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <p className="flex items-center gap-2 text-sm font-semibold text-biru-800">
                                    <LocateFixed className="size-4" /> Kos di sekitar lokasimu
                                </p>
                                <button
                                    type="button"
                                    onClick={() => terapkan({ lat: null, lng: null })}
                                    className="flex items-center gap-1 text-sm font-semibold text-biru-600 hover:underline"
                                >
                                    <X className="size-4" /> Hapus lokasi
                                </button>
                            </div>
                            <div
                                className="mt-3 flex flex-wrap items-center gap-2"
                                role="group"
                                aria-label="Radius pencarian"
                            >
                                <span className="text-sm text-redup">Radius:</span>
                                {pilihanRadius.map((r) => (
                                    <button
                                        key={r}
                                        type="button"
                                        aria-pressed={filter.radius === r}
                                        onClick={() => terapkan({ radius: r })}
                                        className={tombol(filter.radius === r)}
                                    >
                                        {r} km
                                    </button>
                                ))}
                            </div>
                            <p className="mt-3 text-xs text-redup">
                                Jarak dihitung garis lurus dari perkiraan lokasimu (± 100 m), jadi rute jalan bisa lebih
                                jauh. Tekan <b>Rute</b> di kartu untuk petunjuk jalan di Google Maps. Lokasimu tidak
                                disimpan.
                            </p>
                        </div>
                    ) : (
                        <div className="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-garis bg-white p-4">
                            <p className="text-sm text-redup">
                                Mau lihat kos yang paling dekat dari tempatmu sekarang?
                            </p>
                            <TombolDekatSaya ekstra={parameter()} />
                        </div>
                    )}

                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <p className="font-semibold text-teks">
                            {hasil.total} kos ditemukan
                            {filter.q && ` untuk “${filter.q}”`}
                            {lokasiAktif && ` dalam radius ${filter.radius} km`}
                        </p>
                        <div
                            className="flex rounded-xl border border-[#C9DDEA] bg-white p-1"
                            role="group"
                            aria-label="Tampilan hasil"
                        >
                            {(
                                [
                                    ['daftar', 'Daftar', LayoutGrid],
                                    ['peta', 'Peta', IkonPeta],
                                ] as const
                            ).map(([nilai, label, Ikon]) => (
                                <button
                                    key={nilai}
                                    type="button"
                                    aria-pressed={tampilan === nilai}
                                    onClick={() => setTampilan(nilai)}
                                    className={cn(
                                        'flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-semibold transition',
                                        tampilan === nilai ? 'bg-biru-600 text-white' : 'text-teks hover:bg-biru-50',
                                    )}
                                >
                                    <Ikon className="size-4" /> {label}
                                </button>
                            ))}
                        </div>
                    </div>

                    {tampilan === 'peta' && hasil.total > 0 ? (
                        <>
                            <PetaKos titik={peta} pusat={pusat} className="h-[520px] lg:h-[620px]" />
                            <p className="mt-3 text-xs text-redup">
                                Angka di penanda = harga termurah per bulan; abu-abu = penuh. Klik penanda untuk melihat
                                ringkasan kos.
                                {peta.length < hasil.total &&
                                    ` ${hasil.total - peta.length} kos belum punya titik lokasi, jadi hanya tampil di Daftar.`}
                            </p>
                        </>
                    ) : hasil.data.length === 0 ? (
                        <div className="rounded-2xl border border-garis bg-white p-10 text-center">
                            <p className="font-semibold text-teks">
                                {lokasiAktif
                                    ? `Belum ada kos dalam radius ${filter.radius} km dari lokasimu.`
                                    : 'Belum ada kos yang cocok.'}
                            </p>
                            <p className="mt-1 text-sm text-redup">
                                Coba kata kunci lain, longgarkan filter, atau tampilkan juga kos yang penuh.
                            </p>
                        </div>
                    ) : (
                        <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                            {hasil.data.map((k) => (
                                <KartuKos key={k.id} kos={k} modeRute={lokasiAktif} />
                            ))}
                        </div>
                    )}

                    {tampilan === 'daftar' && hasil.last_page > 1 && (
                        <nav className="mt-8 flex items-center justify-between text-sm" aria-label="Halaman">
                            <span className="text-redup">
                                Menampilkan {hasil.from}–{hasil.to} dari {hasil.total}
                            </span>
                            <div className="flex gap-2">
                                {hasil.prev_page_url && (
                                    <Link
                                        href={hasil.prev_page_url}
                                        preserveScroll
                                        className="rounded-lg border border-garis bg-white px-3 py-2 font-semibold text-biru-600"
                                    >
                                        ← Sebelumnya
                                    </Link>
                                )}
                                {hasil.next_page_url && (
                                    <Link
                                        href={hasil.next_page_url}
                                        className="rounded-lg border border-garis bg-white px-3 py-2 font-semibold text-biru-600"
                                    >
                                        Berikutnya →
                                    </Link>
                                )}
                            </div>
                        </nav>
                    )}
                </section>
            </div>
        </>
    );
}
