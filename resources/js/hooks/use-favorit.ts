import { useCallback, useSyncExternalStore } from 'react';

/**
 * Favorit pengunjung disimpan di localStorage (tanpa akun).
 * Isinya daftar slug kos, yang terbaru di depan.
 */
const KUNCI = 'koskita:favorit';
const PERISTIWA = 'koskita:favorit-berubah';

function baca(): string[] {
    if (typeof window === 'undefined') {
        return [];
    }
    try {
        const isi = JSON.parse(window.localStorage.getItem(KUNCI) ?? '[]');

        return Array.isArray(isi) ? isi.filter((s) => typeof s === 'string') : [];
    } catch {
        return [];
    }
}

function tulis(daftar: string[]): void {
    window.localStorage.setItem(KUNCI, JSON.stringify(daftar));
    window.dispatchEvent(new Event(PERISTIWA));
}

// useSyncExternalStore butuh snapshot yang stabil, jadi simpan string mentahnya.
function snapshot(): string {
    return typeof window === 'undefined'
        ? '[]'
        : (window.localStorage.getItem(KUNCI) ?? '[]');
}

function langganan(ubah: () => void): () => void {
    window.addEventListener(PERISTIWA, ubah);
    window.addEventListener('storage', ubah);

    return () => {
        window.removeEventListener(PERISTIWA, ubah);
        window.removeEventListener('storage', ubah);
    };
}

export function useFavorit() {
    const mentah = useSyncExternalStore(langganan, snapshot, () => '[]');
    const daftar: string[] = (() => {
        try {
            const isi = JSON.parse(mentah);

            return Array.isArray(isi) ? isi : [];
        } catch {
            return [];
        }
    })();

    const ada = useCallback((slug: string) => daftar.includes(slug), [daftar]);

    const ubah = useCallback((slug: string) => {
        const sekarang = baca();
        tulis(
            sekarang.includes(slug)
                ? sekarang.filter((s) => s !== slug)
                : [slug, ...sekarang].slice(0, 50),
        );
    }, []);

    const hapusSemua = useCallback(() => tulis([]), []);

    return { daftar, ada, ubah, hapusSemua };
}
