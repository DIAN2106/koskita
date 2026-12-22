import { Head, Link } from '@inertiajs/react';
import {
    BadgeCheck,
    Ban,
    Eye,
    HandCoins,
    MessageCircle,
    RefreshCw,
    Search,
    ShieldCheck,
    Store,
    TriangleAlert,
} from 'lucide-react';

type Props = {
    angka: { kos: number; kota: number; pemilik: number };
};

const LANGKAH_PENCARI = [
    { ikon: Search, judul: 'Cari dan bandingkan', isi: 'Saring kos berdasarkan lokasi, harga, tipe, dan fasilitas. Kos yang penuh otomatis di bawah.' },
    { ikon: Eye, judul: 'Cek detailnya', isi: 'Lihat foto, peraturan, sisa kamar per tipe, dan kapan pemilik terakhir memperbarui status kamar.' },
    { ikon: MessageCircle, judul: 'Chat pemilik via WhatsApp', isi: 'Tanya ketersediaan dan atur jadwal survei langsung ke pemilik. Tidak perlu daftar akun.' },
];

const LANGKAH_PEMILIK = [
    { ikon: Store, judul: 'Pasang iklan gratis', isi: 'Daftar, isi data kos, tipe kamar, dan foto. Iklan tayang setelah dicek admin.' },
    { ikon: RefreshCw, judul: 'Perbarui kamar kosong', isi: 'Ubah jumlah kamar kosong atau tandai kos penuh kapan saja, agar tidak dihubungi saat sudah terisi.' },
    { ikon: BadgeCheck, judul: 'Verifikasi akun', isi: 'Unggah KTP di profil. Setelah dicek, iklan Anda berlabel "Terverifikasi".' },
];

const KEAMANAN = [
    { ikon: HandCoins, teks: 'KosKita tidak menerima pembayaran apa pun. Semua pembayaran sewa langsung antara kamu dan pemilik.' },
    { ikon: TriangleAlert, teks: 'Jangan transfer uang muka sebelum survei dan memastikan kamar sesuai foto.' },
    { ikon: ShieldCheck, teks: 'Utamakan kos berlabel "Terverifikasi": identitas pemiliknya sudah dicek admin.' },
    { ikon: Ban, teks: 'Menemukan iklan palsu atau mencurigakan? Tekan "Laporkan iklan ini" di halaman kos.' },
];

export default function Tentang({ angka }: Props) {
    return (
        <>
            <Head title="Tentang KosKita">
                <meta
                    name="description"
                    content="KosKita adalah situs iklan kos. Cari kos, bandingkan, lalu hubungi pemiliknya langsung lewat WhatsApp."
                />
            </Head>

            <section className="bg-gradient-to-b from-biru-100 to-latar">
                <div className="mx-auto max-w-4xl px-4 py-16 text-center sm:px-6">
                    <p className="text-sm font-semibold text-biru-600">Tentang KosKita</p>
                    <h1 className="mt-3 text-4xl leading-tight font-bold text-teks">
                        Tempat bertemunya pencari kos dan pemilik kos
                    </h1>
                    <p className="mx-auto mt-4 max-w-2xl text-redup">
                        KosKita adalah situs iklan kos. Kami membantu kamu menemukan kos yang masih ada kamar
                        kosong, lalu mempertemukanmu langsung dengan pemiliknya lewat WhatsApp. Tanpa akun, tanpa
                        perantara, tanpa biaya.
                    </p>

                    <dl className="mx-auto mt-10 grid max-w-2xl grid-cols-3 gap-4">
                        {[
                            ['Kos tayang', angka.kos],
                            ['Kota', angka.kota],
                            ['Pemilik terverifikasi', angka.pemilik],
                        ].map(([label, nilai]) => (
                            <div key={label} className="rounded-2xl bg-white p-5 shadow-sm">
                                <dt className="text-xs text-redup sm:text-sm">{label}</dt>
                                <dd className="font-display text-3xl font-bold text-biru-600">
                                    {Number(nilai).toLocaleString('id-ID')}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </div>
            </section>

            <div className="mx-auto max-w-6xl space-y-16 px-4 py-14 sm:px-6 lg:px-8">
                <div className="grid gap-10 md:grid-cols-2">
                    <Alur judul="Untuk pencari kos" langkah={LANGKAH_PENCARI} />
                    <Alur judul="Untuk pemilik kos" langkah={LANGKAH_PEMILIK} />
                </div>

                <section className="rounded-3xl border border-garis bg-white p-8">
                    <h2 className="text-2xl font-bold text-teks">Aman mencari kos</h2>
                    <ul className="mt-6 grid gap-4 sm:grid-cols-2">
                        {KEAMANAN.map(({ ikon: Ikon, teks }) => (
                            <li key={teks} className="flex gap-3 rounded-xl bg-biru-50 p-4 text-sm leading-relaxed text-teks">
                                <Ikon className="mt-0.5 size-5 shrink-0 text-biru-600" />
                                {teks}
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="flex flex-col items-start justify-between gap-6 rounded-3xl bg-gradient-to-r from-biru-500 to-biru-600 p-8 text-white md:flex-row md:items-center">
                    <div>
                        <h2 className="text-2xl font-bold">Ada pertanyaan?</h2>
                        <p className="mt-1 text-biru-50">Tim admin KosKita siap membantu pencari dan pemilik kos.</p>
                    </div>
                    <div className="flex gap-3">
                        <Link
                            href="/kontak"
                            className="rounded-xl bg-white px-5 py-3 font-semibold text-biru-800 transition hover:bg-biru-50"
                        >
                            Hubungi Admin
                        </Link>
                        <Link
                            href="/cari"
                            className="rounded-xl border-[1.5px] border-white px-5 py-3 font-semibold text-white transition hover:bg-white/10"
                        >
                            Cari Kos
                        </Link>
                    </div>
                </section>
            </div>
        </>
    );
}

function Alur({
    judul,
    langkah,
}: {
    judul: string;
    langkah: { ikon: typeof Search; judul: string; isi: string }[];
}) {
    return (
        <section>
            <h2 className="text-2xl font-bold text-teks">{judul}</h2>
            <ol className="mt-6 space-y-5">
                {langkah.map(({ ikon: Ikon, judul: j, isi }, i) => (
                    <li key={j} className="flex gap-4">
                        <span className="relative flex size-11 shrink-0 items-center justify-center rounded-xl bg-biru-100 text-biru-600">
                            <Ikon className="size-5" />
                            <span className="absolute -top-1.5 -right-1.5 flex size-5 items-center justify-center rounded-full bg-biru-600 text-[11px] font-bold text-white">
                                {i + 1}
                            </span>
                        </span>
                        <div>
                            <h3 className="font-bold text-teks">{j}</h3>
                            <p className="mt-1 text-sm leading-relaxed text-redup">{isi}</p>
                        </div>
                    </li>
                ))}
            </ol>
        </section>
    );
}
