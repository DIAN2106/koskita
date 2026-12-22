/** Kos dalam bentuk kartu (beranda, hasil cari, favorit). */
export type KartuKos = {
    id: number;
    slug: string;
    nama: string;
    tipe: 'putra' | 'putri' | 'campur';
    lokasi: string;
    dekatDengan: string | null;
    fasilitas: string[];
    hargaMulai: number | null;
    sisaKamar: number;
    totalKamar: number;
    foto: string | null;
    unggulan: boolean;
    lat: number | null;
    lng: number | null;
    /** Jarak garis lurus (km) dari lokasi pengunjung / kos acuan; null bila tidak dihitung. */
    jarakKm: number | null;
};

export type TipeKamar = {
    id: number;
    nama: string;
    keterangan: string | null;
    harga: number;
    jumlahKamar: number;
    jumlahKosong: number;
};

/** Kos lengkap untuk halaman detail. */
export type DetailKos = KartuKos & {
    alamat: string;
    deskripsi: string | null;
    peraturan: string[];
    tipeKamar: TipeKamar[];
    semuaFoto: string[];
    pemilik: { nama: string; terverifikasi: boolean; bergabung: string };
    adaWhatsapp: boolean;
    diperbarui: string | null;
};

export type Paginasi<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};
