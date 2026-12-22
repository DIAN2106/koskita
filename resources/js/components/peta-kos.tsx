import { router } from '@inertiajs/react';
import type { Map as PetaLeaflet } from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { useEffect, useRef } from 'react';
import { rupiah } from '@/lib/format';
import { teksJarak } from '@/lib/maps';
import { cn } from '@/lib/utils';

/** Satu titik kos di peta. */
export type TitikPeta = {
    slug: string;
    nama: string;
    kota?: string;
    lat: number | null;
    lng: number | null;
    hargaMulai: number | null;
    sisaKamar: number;
    jarakKm?: number | null;
};

type Props = {
    titik: TitikPeta[];
    /** Lokasi pengunjung (titik biru) dan radius pencariannya. */
    pusat?: { lat: number; lng: number; radiusKm?: number } | null;
    /** Slug kos yang sedang dibuka (penanda disorot). */
    sorot?: string;
    className?: string;
    labelJarak?: string;
};

/** 950000 → "950rb", 1250000 → "1,25jt". */
function hargaSingkat(harga: number | null): string {
    if (!harga) {
        return '–';
    }

    return harga >= 1_000_000
        ? `${(harga / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 2 })}jt`
        : `${Math.round(harga / 1000)}rb`;
}

function aman(teks: string): string {
    return teks.replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
}

/**
 * Peta interaktif berisi kos (Leaflet + OpenStreetMap; gratis, tanpa API key).
 * Penanda menampilkan harga termurah; klik untuk ringkasan dan link ke halaman kos.
 */
export default function PetaKos({ titik, pusat, sorot, className, labelJarak = 'dari lokasimu' }: Props) {
    const wadah = useRef<HTMLDivElement>(null);
    const peta = useRef<PetaLeaflet | null>(null);

    useEffect(() => {
        let batal = false;

        // Leaflet butuh `window`, jadi dimuat saat komponen tampil.
        import('leaflet').then((L) => {
            if (batal || !wadah.current) {
                return;
            }

            const p = L.map(wadah.current, { scrollWheelZoom: false });
            peta.current = p;
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            }).addTo(p);

            const batas = L.latLngBounds([]);

            for (const k of titik) {
                if (k.lat === null || k.lng === null) {
                    continue;
                }

                const penuh = k.sisaKamar === 0;
                const disorot = k.slug === sorot;
                const ikon = L.divIcon({
                    className: '',
                    html: `<span class="penanda-kos${penuh ? ' penuh' : ''}${disorot ? ' sorot' : ''}">${disorot ? '★ ' : ''}${hargaSingkat(k.hargaMulai)}</span>`,
                    iconSize: undefined,
                    iconAnchor: [0, 0],
                });
                const jarak =
                    k.jarakKm !== null && k.jarakKm !== undefined
                        ? `<p class="text-xs text-biru-800 font-semibold">± ${teksJarak(k.jarakKm)} ${aman(labelJarak)}</p>`
                        : '';

                L.marker([k.lat, k.lng], {
                    icon: ikon,
                    title: k.nama,
                    zIndexOffset: disorot ? 1000 : 0,
                    keyboard: true,
                })
                    .addTo(p)
                    .bindPopup(
                        `<div class="space-y-1" style="min-width:180px">
                            <p class="font-bold text-teks" style="margin:0">${aman(k.nama)}</p>
                            <p style="margin:0" class="text-sm"><b class="text-biru-600">${aman(rupiah(k.hargaMulai))}</b> / bulan</p>
                            <p style="margin:0" class="text-xs font-semibold ${penuh ? 'text-bahaya' : 'text-sukses'}">● ${penuh ? 'Penuh' : `Sisa ${k.sisaKamar} kamar`}</p>
                            ${jarak}
                            ${disorot ? '<p style="margin:0" class="text-xs text-redup">Kos yang sedang kamu lihat</p>' : `<a href="/kos/${encodeURIComponent(k.slug)}" data-kunjungi class="inline-block pt-1 text-sm font-semibold text-biru-600">Lihat detail →</a>`}
                        </div>`,
                    );
                batas.extend([k.lat, k.lng]);
            }

            if (pusat) {
                L.circleMarker([pusat.lat, pusat.lng], {
                    radius: 8,
                    color: '#ffffff',
                    weight: 3,
                    fillColor: '#1673B8',
                    fillOpacity: 1,
                })
                    .addTo(p)
                    .bindTooltip('Perkiraan lokasimu');
                batas.extend([pusat.lat, pusat.lng]);

                if (pusat.radiusKm) {
                    L.circle([pusat.lat, pusat.lng], {
                        radius: pusat.radiusKm * 1000,
                        color: '#1673B8',
                        weight: 1.5,
                        fillOpacity: 0.06,
                        dashArray: '6 6',
                        interactive: false,
                    }).addTo(p);
                    // Hitung batas dari titik pusat: getBounds() lingkaran baru bisa dipakai setelah peta punya posisi.
                    batas.extend(L.latLng(pusat.lat, pusat.lng).toBounds(pusat.radiusKm * 2000));
                }
            }

            if (batas.isValid()) {
                p.fitBounds(batas, { padding: [40, 40], maxZoom: 16 });
            } else {
                p.setView([-2.5, 118], 5); // Indonesia
            }
        });

        return () => {
            batal = true;
            peta.current?.remove();
            peta.current = null;
        };
    }, [titik, pusat, sorot, labelJarak]);

    // Link "Lihat detail" di popup dibuka lewat Inertia (tanpa muat ulang halaman).
    useEffect(() => {
        const el = wadah.current;
        const klik = (e: MouseEvent) => {
            const a = (e.target as HTMLElement).closest<HTMLAnchorElement>('a[data-kunjungi]');

            if (a && !e.ctrlKey && !e.metaKey && !e.shiftKey) {
                e.preventDefault();
                router.visit(a.getAttribute('href') ?? '/');
            }
        };

        el?.addEventListener('click', klik);

        return () => el?.removeEventListener('click', klik);
    }, []);

    return (
        <div
            ref={wadah}
            role="region"
            aria-label="Peta lokasi kos"
            className={cn('relative z-0 overflow-hidden rounded-2xl border border-garis bg-biru-50', className)}
        />
    );
}
