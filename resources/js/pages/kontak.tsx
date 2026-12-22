import { Head, Link, useForm } from '@inertiajs/react';
import { Clock, Flag, Mail, MessageCircle, Send } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

type Props = {
    kontakAdmin: { email: string | null; whatsapp: string | null; jamLayanan: string };
    topik: Record<string, string>;
};

const kelasInput =
    'mt-1 w-full rounded-xl border border-[#C9DDEA] bg-white px-3 py-2.5 font-normal text-teks focus:border-biru-500 focus:outline-none';

export default function Kontak({ kontakAdmin, topik }: Props) {
    const form = useForm({ nama: '', kontak: '', topik: 'pertanyaan', isi: '' });

    function kirim(e: FormEvent) {
        e.preventDefault();
        form.post('/kontak', { preserveScroll: true, onSuccess: () => form.reset() });
    }

    return (
        <>
            <Head title="Kontak Admin" />

            <div className="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
                <h1 className="text-3xl font-bold text-teks">Hubungi admin KosKita</h1>
                <p className="mt-2 max-w-2xl text-redup">
                    Punya pertanyaan, kendala akun pemilik, atau ingin bekerja sama? Kirim pesan, admin akan
                    membalas lewat email atau WhatsApp yang kamu tulis.
                </p>

                <div className="mt-8 grid gap-8 lg:grid-cols-[1fr_340px]">
                    <form onSubmit={kirim} className="space-y-5 rounded-2xl border border-garis bg-white p-6 sm:p-8">
                        <div className="grid gap-5 sm:grid-cols-2">
                            <Isian label="Nama" galat={form.errors.nama}>
                                <input
                                    value={form.data.nama}
                                    onChange={(e) => form.setData('nama', e.target.value)}
                                    autoComplete="name"
                                    required
                                    maxLength={100}
                                    className={kelasInput}
                                />
                            </Isian>
                            <Isian label="Email atau WhatsApp" galat={form.errors.kontak}>
                                <input
                                    value={form.data.kontak}
                                    onChange={(e) => form.setData('kontak', e.target.value)}
                                    placeholder="nama@email.com atau 0812…"
                                    required
                                    maxLength={100}
                                    className={kelasInput}
                                />
                            </Isian>
                        </div>

                        <Isian label="Topik" galat={form.errors.topik}>
                            <select
                                value={form.data.topik}
                                onChange={(e) => form.setData('topik', e.target.value)}
                                className={kelasInput}
                            >
                                {Object.entries(topik).map(([nilai, label]) => (
                                    <option key={nilai} value={nilai}>
                                        {label}
                                    </option>
                                ))}
                            </select>
                        </Isian>

                        <Isian label="Pesan" galat={form.errors.isi}>
                            <textarea
                                value={form.data.isi}
                                onChange={(e) => form.setData('isi', e.target.value)}
                                rows={6}
                                required
                                minLength={10}
                                maxLength={2000}
                                placeholder="Tulis pertanyaan atau kendalamu. Sertakan nama kos jika berkaitan dengan iklan tertentu."
                                className={kelasInput}
                            />
                        </Isian>

                        <button
                            type="submit"
                            disabled={form.processing}
                            className="flex items-center gap-2 rounded-xl bg-biru-600 px-6 py-3 font-semibold text-white transition hover:bg-biru-800 disabled:opacity-60"
                        >
                            <Send className="size-4" /> {form.processing ? 'Mengirim…' : 'Kirim Pesan'}
                        </button>
                    </form>

                    <aside className="space-y-4">
                        {(kontakAdmin.whatsapp || kontakAdmin.email) && (
                            <div className="space-y-3 rounded-2xl border border-garis bg-white p-6">
                                <h2 className="font-bold text-teks">Kontak langsung</h2>
                                {kontakAdmin.whatsapp && (
                                    <a
                                        href={kontakAdmin.whatsapp}
                                        target="_blank"
                                        rel="noopener"
                                        className="flex items-center justify-center gap-2 rounded-xl bg-wa px-4 py-3 font-semibold text-white transition hover:brightness-110"
                                    >
                                        <MessageCircle className="size-5" /> WhatsApp Admin
                                    </a>
                                )}
                                {kontakAdmin.email && (
                                    <a
                                        href={`mailto:${kontakAdmin.email}`}
                                        className="flex items-center gap-2 text-sm font-semibold text-biru-600 hover:underline"
                                    >
                                        <Mail className="size-4" /> {kontakAdmin.email}
                                    </a>
                                )}
                            </div>
                        )}

                        <div className="flex gap-3 rounded-2xl bg-biru-50 p-5 text-sm text-teks">
                            <Clock className="mt-0.5 size-5 shrink-0 text-biru-600" />
                            <div>
                                <p className="font-semibold">Jam layanan</p>
                                <p className="text-redup">{kontakAdmin.jamLayanan}</p>
                            </div>
                        </div>

                        <div className="flex gap-3 rounded-2xl bg-peringatan-latar p-5 text-sm">
                            <Flag className="mt-0.5 size-5 shrink-0 text-peringatan" />
                            <p className="text-[#6B4300]">
                                Ingin melaporkan satu iklan kos? Lebih cepat lewat tombol{' '}
                                <span className="font-semibold">"Laporkan iklan ini"</span> di halaman kos tersebut.
                            </p>
                        </div>

                        <p className="px-1 text-sm text-redup">
                            Pertanyaan soal kamar, harga, atau jadwal survei langsung ke pemilik kos lewat tombol
                            WhatsApp di halaman kos. Baca juga{' '}
                            <Link href="/tentang" className="font-semibold text-biru-600 hover:underline">
                                cara kerja KosKita
                            </Link>
                            .
                        </p>
                    </aside>
                </div>
            </div>
        </>
    );
}

function Isian({ label, galat, children }: { label: string; galat?: string; children: ReactNode }) {
    return (
        <label className="block text-sm font-semibold text-teks">
            {label}
            {children}
            {galat && <span className="mt-1 block text-xs font-normal text-bahaya">{galat}</span>}
        </label>
    );
}
