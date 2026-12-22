import { Link, usePage } from '@inertiajs/react';
import { Heart, Menu, X } from 'lucide-react';
import { useState } from 'react';
import Logo from '@/components/logo';
import { useFavorit } from '@/hooks/use-favorit';
import { cn } from '@/lib/utils';

const MENU = [
    { href: '/cari', label: 'Cari Kos' },
    { href: '/favorit', label: 'Favorit' },
    { href: '/tentang', label: 'Tentang' },
    { href: '/kontak', label: 'Kontak' },
];

export default function Navbar() {
    const { url } = usePage();
    const { daftar } = useFavorit();
    const [buka, setBuka] = useState(false);

    const aktif = (href: string) => url === href || url.startsWith(`${href}?`);

    return (
        <header className="sticky top-0 z-40 border-b border-garis bg-white/95 backdrop-blur">
            <nav className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
                <div className="flex items-center gap-10">
                    <Logo />
                    <ul className="hidden items-center gap-7 md:flex">
                        {MENU.map((m) => (
                            <li key={m.href}>
                                <Link
                                    href={m.href}
                                    className={cn(
                                        'flex items-center gap-1.5 text-sm font-semibold transition hover:text-biru-600',
                                        aktif(m.href) ? 'text-biru-600' : 'text-teks',
                                    )}
                                >
                                    {m.label}
                                    {m.href === '/favorit' && daftar.length > 0 && (
                                        <span className="rounded-full bg-biru-600 px-1.5 text-[11px] text-white">
                                            {daftar.length}
                                        </span>
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>

                <div className="hidden items-center gap-3 md:flex">
                    <a
                        href="/pemilik/login"
                        className="rounded-xl border-[1.5px] border-biru-600 px-4 py-2 text-sm font-semibold text-biru-600 transition hover:bg-biru-50"
                    >
                        Masuk Pemilik
                    </a>
                    <a
                        href="/pemilik/register"
                        className="rounded-xl bg-biru-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-biru-800"
                    >
                        Pasang Iklan
                    </a>
                </div>

                <div className="flex items-center gap-1 md:hidden">
                    <Link href="/favorit" className="relative p-2" aria-label="Favorit">
                        <Heart className="size-6 text-teks" />
                        {daftar.length > 0 && (
                            <span className="absolute top-1 right-1 size-2.5 rounded-full bg-[#C8302F]" />
                        )}
                    </Link>
                    <button
                        type="button"
                        className="p-2"
                        onClick={() => setBuka((b) => !b)}
                        aria-expanded={buka}
                        aria-label="Menu"
                    >
                        {buka ? <X className="size-6" /> : <Menu className="size-6" />}
                    </button>
                </div>
            </nav>

            {buka && (
                <div className="border-t border-garis bg-white px-4 py-3 md:hidden">
                    {MENU.map((m) => (
                        <Link
                            key={m.href}
                            href={m.href}
                            className="block rounded-lg px-3 py-2.5 font-semibold text-teks hover:bg-biru-50"
                        >
                            {m.label}
                        </Link>
                    ))}
                    <a
                        href="/pemilik/register"
                        className="mt-2 block rounded-xl bg-biru-600 px-3 py-2.5 text-center font-semibold text-white"
                    >
                        Pasang Iklan
                    </a>
                    <a
                        href="/pemilik/login"
                        className="mt-2 block rounded-xl border-[1.5px] border-biru-600 px-3 py-2.5 text-center font-semibold text-biru-600"
                    >
                        Masuk Pemilik
                    </a>
                </div>
            )}
        </header>
    );
}
