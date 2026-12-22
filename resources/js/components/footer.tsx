import { Link } from '@inertiajs/react';

const KOLOM = [
    {
        judul: 'Jelajahi',
        tautan: [
            { href: '/cari?q=Semarang', label: 'Kos di Semarang' },
            { href: '/cari?q=Yogyakarta', label: 'Kos di Yogyakarta' },
            { href: '/cari?q=Bandung', label: 'Kos di Bandung' },
        ],
    },
    {
        judul: 'KosKita',
        tautan: [
            { href: '/tentang', label: 'Tentang Kami' },
            { href: '/kontak', label: 'Kontak Admin' },
            { href: '/favorit', label: 'Kos Favorit' },
        ],
    },
    {
        judul: 'Untuk Pemilik',
        tautan: [
            { href: '/pemilik/register', label: 'Pasang Iklan Gratis' },
            { href: '/pemilik/login', label: 'Tandai Kamar Penuh' },
            { href: '/pemilik/login', label: 'Masuk Pemilik' },
        ],
    },
];

export default function Footer() {
    return (
        <footer className="bg-biru-800 text-biru-100">
            <div className="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[2fr_1fr_1fr_1fr] lg:px-8">
                <div className="max-w-sm">
                    <p className="font-display text-xl font-bold text-white">KosKita</p>
                    <p className="mt-3 text-sm leading-relaxed">
                        Cari dan bandingkan kos idamanmu, lalu hubungi pemiliknya langsung lewat WhatsApp.
                        Semua pemilik terverifikasi.
                    </p>
                </div>
                {KOLOM.map((k) => (
                    <div key={k.judul}>
                        <p className="font-semibold text-white">{k.judul}</p>
                        <ul className="mt-3 space-y-2 text-sm">
                            {k.tautan.map((t) => (
                                <li key={t.label}>
                                    {t.href.startsWith('/pemilik') ? (
                                        <a href={t.href} className="hover:text-white">
                                            {t.label}
                                        </a>
                                    ) : (
                                        <Link href={t.href} className="hover:text-white">
                                            {t.label}
                                        </Link>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </div>
                ))}
            </div>
            <div className="mx-auto max-w-7xl border-t border-white/15 px-4 py-5 text-xs sm:px-6 lg:px-8">
                © {new Date().getFullYear()} KosKita. KosKita tidak menerima pembayaran sewa.
            </div>
        </footer>
    );
}
