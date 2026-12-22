const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

/** 1250000 → "Rp1.250.000" */
export function rupiah(angka: number | null | undefined): string {
    if (angka === null || angka === undefined) {
        return '-';
    }

    return rupiahFormatter.format(angka).replace(/\s/g, '');
}

export const LABEL_TIPE = {
    putra: 'Putra',
    putri: 'Putri',
    campur: 'Campur',
} as const;

/** Warna label tipe kos, sama dengan desain. */
export const WARNA_TIPE = {
    putra: 'bg-biru-100 text-biru-800',
    putri: 'bg-[#FCE7F0] text-[#A8336A]',
    campur: 'bg-sukses-latar text-sukses',
} as const;

export function teksSisa(sisa: number): string {
    return sisa > 0 ? `Sisa ${sisa} kamar` : 'Penuh';
}
