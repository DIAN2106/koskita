/**
 * Link Google Maps biasa (tanpa API key, gratis). Pakai koordinat bila ada;
 * bila tidak, pakai nama kos + alamat/lokasi sebagai kata pencarian.
 */
export function linkGoogleMaps(kos: {
    nama: string;
    lat: number | null;
    lng: number | null;
    alamat?: string;
    lokasi?: string;
}): string {
    const tujuan = kos.lat && kos.lng ? `${kos.lat},${kos.lng}` : `${kos.nama}, ${kos.alamat ?? kos.lokasi ?? ''}`;

    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(tujuan)}`;
}

/**
 * Link rute Google Maps ke kos. Titik awal sengaja tidak diisi: Google Maps
 * memakai lokasi pengunjung saat itu, jadi lokasinya tidak perlu lewat server KosKita.
 */
export function linkRuteGoogleMaps(kos: {
    nama: string;
    lat: number | null;
    lng: number | null;
    alamat?: string;
    lokasi?: string;
}): string {
    const tujuan = kos.lat && kos.lng ? `${kos.lat},${kos.lng}` : `${kos.nama}, ${kos.alamat ?? kos.lokasi ?? ''}`;

    return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(tujuan)}`;
}

/** 0.4 → "400 m", 2.35 → "2,4 km" (jarak garis lurus). */
export function teksJarak(km: number): string {
    if (km < 1) {
        return `${Math.max(100, Math.round((km * 1000) / 100) * 100)} m`;
    }

    return `${km.toLocaleString('id-ID', { maximumFractionDigits: 1 })} km`;
}
