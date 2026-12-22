import { Link } from '@inertiajs/react';
import { House } from 'lucide-react';

export default function Logo({ terang = false }: { terang?: boolean }) {
    return (
        <Link href="/" className="flex items-center gap-2" aria-label="KosKita, ke beranda">
            <span className="flex size-9 items-center justify-center rounded-xl bg-gradient-to-br from-biru-500 to-biru-600 text-white">
                <House className="size-5" strokeWidth={2.5} />
            </span>
            <span
                className={`font-display text-xl font-bold ${terang ? 'text-white' : 'text-biru-800'}`}
            >
                KosKita
            </span>
        </Link>
    );
}
