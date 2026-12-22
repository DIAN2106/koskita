<?php

namespace Database\Seeders;

use App\Models\AktivitasIklan;
use App\Models\Fasilitas;
use App\Models\IklanUnggulan;
use App\Models\Kos;
use App\Models\Laporan;
use App\Models\PesanKontak;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Database\Seeders\Support\IlustrasiKos;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh yang sama dengan desain FigCraft.
 *
 * Akun uji (hanya untuk pengembangan lokal, kata sandi semuanya "password"):
 *   admin@koskita.test  → panel /admin
 *   sri@koskita.test    → panel /pemilik
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya folder foto contoh yang dibersihkan; foto unggahan pemilik tidak disentuh.
        Storage::disk('public')->deleteDirectory('kos/contoh');

        $admin = User::factory()->create([
            'name' => 'Admin KosKita',
            'email' => 'admin@koskita.test',
        ]);
        $admin->forceFill(['peran' => User::PERAN_ADMIN])->save();

        $sri = $this->pemilik('Sri Wahyuni', 'sri@koskita.test', '081234567788', 'terverifikasi');
        $ratna = $this->pemilik('Ratna Sari', 'ratna@koskita.test', '081298765432', 'terverifikasi');
        $asep = $this->pemilik('Asep Hidayat', 'asep@koskita.test', '082112345678', 'terverifikasi');
        $hendra = $this->pemilik('Hendra Wijaya', 'hendra@koskita.test', '085712340000', 'terverifikasi');
        $joko = $this->pemilik('Joko Santoso', 'joko@koskita.test', '081311112222', 'belum');
        $this->contohKtp($joko);
        $spam = $this->pemilik('Akun Promo Murah', 'promo.kos99@koskita.test', '089900001111', 'ditolak');
        $spam->forceFill(['diblokir_at' => now()->subDay(), 'alasan_blokir' => 'Meminta DP sebelum survei'])->save();

        $fasilitas = collect([
            'WiFi' => 'wifi', 'AC' => 'snowflake', 'Kamar mandi dalam' => 'bath', 'Kasur & lemari' => 'bed',
            'Parkir motor' => 'bike', 'Dapur bersama' => 'cooking-pot', 'Laundry' => 'shirt', 'CCTV' => 'cctv',
        ])->map(fn (string $ikon, string $nama) => Fasilitas::create(['nama' => $nama, 'ikon' => $ikon]));

        $peraturan = "Jam malam pukul 22.00\nTamu lawan jenis dilarang masuk kamar\nTidak boleh membawa hewan peliharaan\nDeposit Rp500.000, dikembalikan saat keluar";

        $melati = $this->kos($sri, [
            'nama' => 'Kos Melati Asri', 'tipe' => 'putri', 'alamat' => 'Jl. Banjarsari Selatan No. 12',
            'kecamatan' => 'Tembalang', 'kota' => 'Semarang', 'dekat_dengan' => '600 m dari UNDIP',
            'lat' => -7.0566, 'lng' => 110.4381, 'peraturan' => $peraturan,
            'deskripsi' => 'Kos putri bersih dan tenang, 5 menit jalan kaki ke kampus UNDIP. Ibu kos tinggal di lantai bawah.',
        ], [
            ['Tipe A', '3×4 m, kamar mandi dalam, AC', 1250000, 3, 0],
            ['Tipe B', '3×3 m, kamar mandi luar', 950000, 2, 2],
        ], ['WiFi', 'AC', 'Kamar mandi dalam', 'Kasur & lemari', 'Parkir motor'], $fasilitas, hariLalu: 2);

        $this->kos($ratna, [
            'nama' => 'Kos Griya Biru Exclusive', 'tipe' => 'putra', 'alamat' => 'Jl. Ngesrep Timur V No. 8',
            'kecamatan' => 'Banyumanik', 'kota' => 'Semarang', 'dekat_dengan' => '1,2 km dari UNDIP',
            'lat' => -7.0602, 'lng' => 110.4207, 'peraturan' => $peraturan,
        ], [
            ['Standar', '3×3 m, kamar mandi luar', 950000, 10, 5],
        ], ['WiFi', 'AC', 'Parkir motor'], $fasilitas, hariLalu: 5);

        $kenanga = $this->kos($sri, [
            'nama' => 'Kos Kenanga Residence', 'tipe' => 'campur', 'alamat' => 'Jl. Tirtasari No. 3',
            'kecamatan' => 'Tembalang', 'kota' => 'Semarang', 'dekat_dengan' => '900 m dari Polines',
            'lat' => -7.0521, 'lng' => 110.4352, 'peraturan' => $peraturan,
        ], [
            ['Studio', '3×5 m, dapur kecil, kamar mandi dalam', 1600000, 8, 1],
        ], ['WiFi', 'Kamar mandi dalam', 'Dapur bersama', 'Laundry'], $fasilitas, hariLalu: 32);

        $anggrek = $this->kos($sri, [
            'nama' => 'Kos Anggrek Putih', 'tipe' => 'putri', 'alamat' => 'Jl. Pleburan Barat No. 21',
            'kecamatan' => 'Pleburan', 'kota' => 'Semarang', 'dekat_dengan' => '400 m dari UNDIP Pleburan',
            'lat' => -6.9938, 'lng' => 110.4189, 'peraturan' => $peraturan,
        ], [
            ['Standar', '3×3 m, kamar mandi luar', 800000, 4, 0],
        ], ['WiFi', 'Kasur & lemari'], $fasilitas, hariLalu: 2);

        $dahlia = $this->kos($hendra, [
            'nama' => 'Kos Dahlia Tembalang', 'tipe' => 'putra', 'alamat' => 'Jl. Sirojudin No. 40',
            'kecamatan' => 'Tembalang', 'kota' => 'Semarang', 'dekat_dengan' => '700 m dari UNDIP',
            'lat' => -7.0503, 'lng' => 110.4410, 'peraturan' => $peraturan,
        ], [
            ['Standar', '3×3 m, kamar mandi dalam', 900000, 8, 3],
        ], ['WiFi', 'Kamar mandi dalam', 'Parkir motor'], $fasilitas, hariLalu: 41);

        $this->kos($asep, [
            'nama' => 'Griya Mahasiswa Dago', 'tipe' => 'campur', 'alamat' => 'Jl. Dago Asri No. 17',
            'kecamatan' => 'Coblong', 'kota' => 'Bandung', 'dekat_dengan' => '800 m dari ITB',
            'lat' => -6.8848, 'lng' => 107.6131, 'peraturan' => $peraturan,
        ], [
            ['Tipe A', '3×4 m, kamar mandi dalam', 1450000, 6, 2],
            ['Tipe B', '3×3 m, kamar mandi luar', 1050000, 8, 3],
        ], ['WiFi', 'Kamar mandi dalam', 'Laundry', 'CCTV'], $fasilitas, hariLalu: 3);

        $this->kos($asep, [
            'nama' => 'Kos Pogung Hijau', 'tipe' => 'putra', 'alamat' => 'Jl. Pogung Baru No. 5',
            'kecamatan' => 'Mlati', 'kota' => 'Yogyakarta', 'dekat_dengan' => '500 m dari UGM',
            'lat' => -7.7579, 'lng' => 110.3769, 'peraturan' => $peraturan,
        ], [
            ['Standar', '3×3 m, kamar mandi dalam', 850000, 12, 4],
        ], ['WiFi', 'Kamar mandi dalam', 'Parkir motor', 'CCTV'], $fasilitas, hariLalu: 6);

        // Iklan yang masih menunggu verifikasi admin.
        $this->kos($joko, [
            'nama' => 'Kos Cempaka Indah', 'tipe' => 'putra', 'alamat' => 'Jl. Kaliurang Km 5',
            'kecamatan' => 'Depok', 'kota' => 'Sleman', 'dekat_dengan' => '1 km dari UGM',
        ], [
            ['Standar', '3×3 m', 850000, 6, 6],
            ['Plus', '3×4 m, AC', 1100000, 4, 4],
        ], ['WiFi', 'Parkir motor', 'Dapur bersama'], $fasilitas, hariLalu: 0, status: Kos::STATUS_MENUNGGU);

        $this->kos($ratna, [
            'nama' => 'Kos Bougenville Mulawarman', 'tipe' => 'putri', 'alamat' => 'Jl. Mulawarman Raya No. 9',
            'kecamatan' => 'Tembalang', 'kota' => 'Semarang', 'dekat_dengan' => '1 km dari UNDIP',
        ], [
            ['Standar', '3×3 m, kamar mandi dalam', 1000000, 6, 6],
        ], ['WiFi', 'Kamar mandi dalam'], $fasilitas, hariLalu: 0, status: Kos::STATUS_MENUNGGU);

        $harmoni = $this->kos($spam, [
            'nama' => 'Kos Harmoni Jaya', 'tipe' => 'campur', 'alamat' => 'Jl. Setiabudi No. 99',
            'kecamatan' => 'Banyumanik', 'kota' => 'Semarang',
        ], [
            ['Standar', '3×4 m, AC, kamar mandi dalam', 600000, 10, 10],
        ], ['WiFi', 'AC'], $fasilitas, hariLalu: 10);

        // Laporan pengunjung.
        Laporan::create(['kos_id' => $harmoni->id, 'jenis' => 'penipuan',
            'isi' => 'Diminta transfer DP ke rekening pribadi lewat WhatsApp sebelum survei, lalu nomornya tidak aktif.']);
        Laporan::create(['kos_id' => $harmoni->id, 'jenis' => 'tidak_sesuai',
            'isi' => 'Kamar di foto ada AC dan kamar mandi dalam, ternyata kamar mandi luar dan tidak ada AC.']);
        Laporan::create(['kos_id' => $dahlia->id, 'jenis' => 'sudah_penuh',
            'isi' => 'Saya chat WhatsApp pemiliknya, katanya semua kamar sudah terisi sejak awal bulan.']);

        // Anggrek Putih pernah ditandai penuh oleh admin dari laporan.
        $anggrek->riwayatStatus()->create([
            'diubah_oleh' => $admin->id, 'peran_pengubah' => User::PERAN_ADMIN,
            'kosong_sebelum' => 1, 'kosong_sesudah' => 0, 'alasan' => 'Laporan pengunjung: kos sudah penuh',
        ]);

        // Iklan unggulan: satu aktif bulan ini, satu sudah berakhir.
        IklanUnggulan::create(['kos_id' => $melati->id, 'posisi' => 'beranda',
            'mulai' => now()->startOfMonth(), 'selesai' => now()->endOfMonth()]);
        IklanUnggulan::create(['kos_id' => $kenanga->id, 'posisi' => 'beranda',
            'mulai' => now()->subMonthNoOverflow()->startOfMonth(), 'selesai' => now()->subMonthNoOverflow()->endOfMonth()]);

        PesanKontak::create(['nama' => 'Dewi Lestari', 'kontak' => 'dewi@koskita.test', 'topik' => 'pertanyaan',
            'isi' => "Halo admin, apakah KosKita ada untuk daerah Solo?\nSaya mau cari kos dekat UNS."]);
        PesanKontak::create(['nama' => 'Bambang', 'kontak' => '081299998888', 'topik' => 'akun_pemilik',
            'isi' => 'Saya sudah unggah KTP dua hari lalu tapi status masih menunggu. Mohon dicek.']);

        $this->statistikContoh();
    }

    /**
     * Gambar KTP palsu (jelas bertuliskan CONTOH) supaya admin bisa mencoba alur pemeriksaan KTP.
     * Menyimpan foto_ktp memicu status "menunggu" lewat hook di model User.
     */
    private function contohKtp(User $user): void
    {
        $path = 'ktp/contoh-'.$user->id.'.svg';
        $nama = e(strtoupper($user->name));
        Storage::disk(User::DISK_KTP)->put($path, <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="856" height="540" viewBox="0 0 856 540">
              <rect width="856" height="540" rx="28" fill="#D6EEFC"/>
              <rect width="856" height="90" fill="#1673B8"/>
              <text x="428" y="58" font-family="Arial" font-size="32" font-weight="700" fill="#fff" text-anchor="middle">KARTU IDENTITAS (CONTOH)</text>
              <rect x="620" y="140" width="190" height="240" rx="12" fill="#8DD0F7"/>
              <text x="60" y="180" font-family="Arial" font-size="26" fill="#0F2A3D">NIK : 0000000000000000</text>
              <text x="60" y="240" font-family="Arial" font-size="26" fill="#0F2A3D">Nama : {$nama}</text>
              <text x="60" y="300" font-family="Arial" font-size="26" fill="#0F2A3D">Alamat : Data contoh KosKita</text>
              <text x="428" y="470" font-family="Arial" font-size="52" font-weight="700" fill="#C8302F" fill-opacity="0.4" text-anchor="middle">CONTOH, BUKAN KTP ASLI</text>
            </svg>
            SVG);
        $user->update(['foto_ktp' => $path]);
    }

    private function pemilik(string $nama, string $email, string $wa, string $ktp): User
    {
        $user = User::factory()->create(['name' => $nama, 'email' => $email, 'no_whatsapp' => $wa]);
        $user->forceFill(['peran' => User::PERAN_PEMILIK, 'status_ktp' => $ktp])->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{0: string, 1: string, 2: int, 3: int, 4: int}>  $tipe  [nama, keterangan, harga, jumlah, kosong]
     * @param  list<string>  $namaFasilitas
     * @param  Collection<string, Fasilitas>  $fasilitas
     */
    private function kos(User $pemilik, array $data, array $tipe, array $namaFasilitas, Collection $fasilitas, int $hariLalu, string $status = Kos::STATUS_DISETUJUI): Kos
    {
        $kos = Kos::create($data + ['pemilik_id' => $pemilik->id]);
        $kos->forceFill([
            'status_verifikasi' => $status,
            'diverifikasi_at' => $status === Kos::STATUS_DISETUJUI ? now()->subDays($hariLalu + 30) : null,
            'ketersediaan_diperbarui_at' => Carbon::now()->subDays($hariLalu),
        ])->save();

        foreach ($tipe as [$nama, $keterangan, $harga, $jumlah, $kosong]) {
            $kos->tipeKamar()->create([
                'nama' => $nama, 'keterangan' => $keterangan, 'harga_bulanan' => $harga,
                'jumlah_kamar' => $jumlah, 'jumlah_kosong' => $kosong,
            ]);
        }

        $kos->fasilitas()->attach($fasilitas->only($namaFasilitas)->pluck('id'));

        $this->fotoContoh($kos);

        return $kos;
    }

    private int $nomorKos = 0;

    /**
     * 4 foto ilustrasi (depan, kamar, kamar mandi, dapur) di disk public.
     * Urutannya diputar per kos supaya foto utama di kartu tidak selalu sama.
     */
    private function fotoContoh(Kos $kos): void
    {
        $varian = $this->nomorKos++;
        $jenis = IlustrasiKos::JENIS;
        $utama = $varian % 2 === 0 ? 'depan' : 'kamar';
        usort($jenis, fn ($a, $b) => ($b === $utama) <=> ($a === $utama));

        foreach ($jenis as $urutan => $j) {
            $path = "kos/contoh/{$kos->slug}-{$j}.svg";
            Storage::disk('public')->put($path, IlustrasiKos::buat($j, $kos->nama, $varian));
            $kos->foto()->create(['path' => $path, 'urutan' => $urutan]);
        }
    }

    /** Kunjungan dan klik WhatsApp acak selama 6 bulan terakhir. */
    private function statistikContoh(): void
    {
        $sekarang = now();
        $baris = [];

        foreach (Kos::where('status_verifikasi', Kos::STATUS_DISETUJUI)->pluck('id') as $kosId) {
            for ($bulan = 5; $bulan >= 0; $bulan--) {
                $awal = $sekarang->copy()->subMonthsNoOverflow($bulan)->startOfMonth();
                $akhir = $bulan === 0 ? $sekarang : $awal->copy()->endOfMonth();
                $rentangMenit = max(1, (int) $awal->diffInMinutes($akhir));

                $lihat = random_int(60, 220) + (5 - $bulan) * 15;
                $wa = intdiv($lihat, random_int(6, 10));

                foreach ([AktivitasIklan::LIHAT => $lihat, AktivitasIklan::WHATSAPP => $wa] as $jenis => $jumlah) {
                    for ($i = 0; $i < $jumlah; $i++) {
                        $baris[] = [
                            'kos_id' => $kosId,
                            'jenis' => $jenis,
                            'created_at' => $awal->copy()->addMinutes(random_int(0, $rentangMenit)),
                        ];
                    }
                }
            }
        }

        foreach (array_chunk($baris, 500) as $potongan) {
            AktivitasIklan::insert($potongan);
        }
    }
}
