<?php

namespace Tests\Feature;

use App\Models\AktivitasIklan;
use App\Models\Kos;
use App\Models\Laporan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use App\Filament\Admin\Resources\Pemilik\Pages\ListPemilik;
use App\Filament\Admin\Resources\PesanKontak\Pages\ListPesanKontak;
use App\Filament\Pemilik\Auth\Profil;
use App\Models\PesanKontak;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KosKitaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Foto contoh kos ditulis ke disk palsu. Disk KTP sengaja tetap asli: tes link
        // bertanda tangan butuh rute "serve" milik disk local.
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('peran', User::PERAN_ADMIN)->firstOrFail();
    }

    private function pemilik(string $email = 'sri@koskita.test'): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    // ---------- Pengunjung ----------

    public function test_setiap_kos_contoh_punya_empat_foto(): void
    {
        foreach (Kos::with('foto')->get() as $kos) {
            $this->assertCount(4, $kos->foto, $kos->nama);
            foreach ($kos->foto as $foto) {
                Storage::disk('public')->assertExists($foto->path);
                $this->assertStringContainsString('<svg', Storage::disk('public')->get($foto->path));
            }
        }

        $melati = Kos::where('nama', 'Kos Melati Asri')->firstOrFail();
        $this->get("/kos/{$melati->slug}")
            ->assertInertia(fn ($p) => $p->has('kos.semuaFoto', 4)->where('kos.foto', fn ($url) => str_contains($url, '/storage/kos/contoh/')));
    }

    public function test_cari_kos_di_dekat_lokasi_pengunjung(): void
    {
        $namaHasil = fn (string $url) => collect($this->get($url)->assertOk()
            ->viewData('page')['props']['hasil']['data'])->pluck('nama')->all();

        // Lokasi pengunjung tepat di Kos Melati Asri (Tembalang): radius 1 km hanya kos sekitar.
        $dekat = $namaHasil('/cari?lat=-7.0566&lng=110.4381&radius=1');
        $this->assertSame('Kos Melati Asri', $dekat[0]);
        $this->assertContains('Kos Kenanga Residence', $dekat);
        $this->assertNotContains('Kos Griya Biru Exclusive', $dekat); // ± 1,9 km
        $this->assertNotContains('Griya Mahasiswa Dago', $dekat);    // Bandung

        $this->assertContains('Kos Griya Biru Exclusive', $namaHasil('/cari?lat=-7.0566&lng=110.4381&radius=3'));

        $this->get('/cari?lat=-7.0566&lng=110.4381&radius=1')->assertInertia(fn ($p) => $p
            ->where('filter.urut', 'terdekat')
            ->where('filter.radius', 1)
            ->where('hasil.data.0.jarakKm', 0)
            ->where('hasil.data.1.jarakKm', fn ($km) => $km > 0 && $km < 1));

        // Koordinat dibulatkan ± 100 m sebelum dipakai.
        $this->get('/cari?lat=-7.056612345&lng=110.438198765')
            ->assertInertia(fn ($p) => $p->where('filter.lat', -7.057)->where('filter.lng', 110.438));

        // Tanpa lokasi tidak ada jarak; urut "terdekat" tanpa lokasi jatuh ke bawaan.
        $this->get('/cari?urut=terdekat')
            ->assertInertia(fn ($p) => $p->where('filter.urut', 'relevan')->where('hasil.data.0.jarakKm', null));

        // Peta berisi semua hasil yang punya koordinat (bukan cuma halaman 1), dengan jarak.
        $this->get('/cari?lat=-7.0566&lng=110.4381&radius=1')->assertInertia(fn ($p) => $p
            ->has('peta', 3)
            ->where('peta.0.slug', 'kos-melati-asri')
            ->where('peta.0.jarakKm', 0)
            ->where('peta.1.hargaMulai', fn ($h) => $h > 0));
        $this->get('/cari?semua=1')->assertInertia(fn ($p) => $p
            ->where('peta', fn ($titik) => count($titik) === Kos::tayang()->whereNotNull('lat')->whereNotNull('lng')->count()));

        // Input tidak valid ditolak.
        $this->get('/cari?lat=200&lng=110')->assertSessionHasErrors('lat');
        $this->get('/cari?lat=-7&lng=110&radius=7')->assertSessionHasErrors('radius');
    }

    public function test_beranda_punya_peta_semua_kos(): void
    {
        $jumlah = Kos::tayang()->whereNotNull('lat')->whereNotNull('lng')->count();

        $this->get('/')->assertInertia(fn ($p) => $p
            ->has('peta', $jumlah)
            ->where('peta', fn ($titik) => collect($titik)->every(fn ($t) => $t['kota'] && $t['lat'] && $t['hargaMulai'] > 0)));
    }

    public function test_kos_sekitar_di_detail_diurutkan_dari_yang_terdekat(): void
    {
        $this->get('/kos/kos-melati-asri')->assertInertia(fn ($p) => $p
            ->where('serupa.0.jarakKm', fn ($km) => $km !== null && $km < 1)
            ->where('serupa', fn ($daftar) => collect($daftar)->every(fn ($k) => $k['jarakKm'] <= 10)));
    }

    public function test_halaman_tentang_dan_kontak_terbuka(): void
    {
        config(['koskita.kontak.whatsapp' => '0812-3456-0000', 'koskita.kontak.email' => 'bantuan@koskita.test']);

        $this->get('/tentang')->assertOk()
            ->assertInertia(fn ($p) => $p->component('tentang')->where('angka.kos', Kos::tayang()->count()));

        $this->get('/kontak')->assertOk()
            ->assertInertia(fn ($p) => $p->component('kontak')
                ->where('kontakAdmin.email', 'bantuan@koskita.test')
                ->where('kontakAdmin.whatsapp', fn ($url) => str_starts_with($url, 'https://wa.me/6281234560000?text=')));

        // Kontak admin yang tidak diisi tidak dikirim ke halaman.
        config(['koskita.kontak.whatsapp' => null, 'koskita.kontak.email' => null]);
        $this->get('/kontak')->assertInertia(fn ($p) => $p->where('kontakAdmin.email', null)->where('kontakAdmin.whatsapp', null));
    }

    public function test_pengunjung_mengirim_pesan_kontak_dan_admin_menyelesaikannya(): void
    {
        $this->from('/kontak')->post('/kontak', [
            'nama' => 'Rina', 'kontak' => 'bukan-kontak', 'topik' => 'pertanyaan', 'isi' => 'Halo admin, tanya dong.',
        ])->assertSessionHasErrors('kontak');

        $this->from('/kontak')->post('/kontak', [
            'nama' => 'Rina', 'kontak' => '0812 3456 7890', 'topik' => 'kerja_sama', 'isi' => 'Saya ingin pasang iklan unggulan.',
        ])->assertRedirect('/kontak')->assertSessionHas('sukses');

        $pesan = PesanKontak::where('nama', 'Rina')->firstOrFail();
        $this->assertSame('baru', $pesan->status);
        $this->assertSame('https://wa.me/6281234567890', $pesan->linkBalas());

        $this->actingAs($this->admin());
        Filament::setCurrentPanel('admin');
        $this->get('/admin/pesan-kontak')->assertOk()->assertSee('Rina');

        Livewire::test(ListPesanKontak::class)
            ->callTableAction('selesai', $pesan, ['catatan' => 'Dibalas via WA'])
            ->assertHasNoTableActionErrors();
        $this->assertSame(['selesai', 'Dibalas via WA'], [$pesan->fresh()->status, $pesan->fresh()->catatan_admin]);
    }

    public function test_halaman_pengunjung_terbuka_tanpa_login(): void
    {
        $kos = Kos::tayang()->firstOrFail();

        $this->get('/')->assertOk();
        $this->get('/cari?q=Semarang&tipe=putri&harga_maks=1500000&urut=termurah')->assertOk();
        $this->get('/favorit?slug='.$kos->slug)->assertOk();
        $this->get("/kos/{$kos->slug}")->assertOk();
    }

    public function test_kos_yang_belum_disetujui_atau_pemiliknya_diblokir_tidak_tampil(): void
    {
        $menunggu = Kos::where('status_verifikasi', Kos::STATUS_MENUNGGU)->firstOrFail();
        $diblokir = Kos::whereHas('pemilik', fn ($q) => $q->whereNotNull('diblokir_at'))->firstOrFail();

        $this->get("/kos/{$menunggu->slug}")->assertNotFound();
        $this->get("/kos/{$diblokir->slug}")->assertNotFound();
        $this->get("/kos/{$diblokir->slug}/whatsapp")->assertNotFound();
    }

    public function test_tombol_whatsapp_mencatat_klik_lalu_mengarah_ke_wa_me(): void
    {
        $kos = Kos::tayang()->where('nama', 'Kos Melati Asri')->firstOrFail();
        $sebelum = AktivitasIklan::where('kos_id', $kos->id)->where('jenis', 'whatsapp')->count();

        $this->get("/kos/{$kos->slug}/whatsapp")
            ->assertRedirect()
            ->assertRedirectContains('https://wa.me/6281234567788?text=');

        $this->assertSame($sebelum + 1, AktivitasIklan::where('kos_id', $kos->id)->where('jenis', 'whatsapp')->count());
    }

    public function test_pengunjung_bisa_melaporkan_iklan(): void
    {
        $kos = Kos::tayang()->firstOrFail();

        $this->from("/kos/{$kos->slug}")
            ->post("/kos/{$kos->slug}/laporan", ['jenis' => 'sudah_penuh', 'isi' => 'Saya telepon katanya sudah penuh semua.'])
            ->assertRedirect("/kos/{$kos->slug}")
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('laporan', ['kos_id' => $kos->id, 'jenis' => 'sudah_penuh', 'status' => 'baru']);
    }

    // ---------- Panel pemilik ----------

    public function test_pemilik_bisa_membuka_panelnya_tapi_tidak_panel_admin(): void
    {
        $pemilik = $this->pemilik();
        $kos = $pemilik->kos()->firstOrFail();

        $this->actingAs($pemilik)->get('/pemilik')->assertOk();
        $this->get('/pemilik/kos-saya')->assertOk()->assertSee($kos->nama);
        $this->get('/pemilik/kos-saya/pasang-iklan')->assertOk();
        $this->get("/pemilik/kos-saya/{$kos->id}/ubah")->assertOk();
        $this->get('/pemilik/profile')->assertOk();
        $this->get('/admin')->assertForbidden();
    }

    public function test_link_google_maps_pakai_koordinat_atau_alamat(): void
    {
        $kos = Kos::where('nama', 'Kos Melati Asri')->firstOrFail();
        $this->assertSame('https://www.google.com/maps/search/?api=1&query=-7.0566%2C110.4381', $kos->linkGoogleMaps());

        $kos->lat = null;
        $this->assertStringContainsString(rawurlencode('Kos Melati Asri, '), $kos->linkGoogleMaps());

        $this->actingAs($this->pemilik());
        $this->get('/pemilik/kos-saya')->assertSee('Buka di Google Maps');
        $this->get("/pemilik/kos-saya/{$kos->id}/ubah")->assertSee('Buka di Google Maps')->assertSee('google.com/maps', false);
    }

    public function test_pemilik_tidak_bisa_membuka_kos_milik_orang_lain(): void
    {
        $kosLain = Kos::where('pemilik_id', '!=', $this->pemilik()->id)->firstOrFail();

        $this->actingAs($this->pemilik())->get("/pemilik/kos-saya/{$kosLain->id}/ubah")->assertNotFound();
    }

    public function test_pemilik_yang_diblokir_tidak_bisa_masuk(): void
    {
        $diblokir = User::whereNotNull('diblokir_at')->firstOrFail();

        $this->actingAs($diblokir)->get('/pemilik')->assertForbidden();
    }

    public function test_halaman_daftar_pemilik_terbuka(): void
    {
        $this->get('/pemilik/register')->assertOk()->assertSee('Nomor WhatsApp');
    }

    // ---------- Panel admin ----------

    public function test_admin_bisa_membuka_semua_halaman_admin(): void
    {
        $kos = Kos::firstOrFail();

        $this->actingAs($this->admin());
        $this->get('/admin')->assertOk();
        $this->get('/admin/iklan-kos')->assertOk();
        $this->get('/admin/iklan-kos?tab=semua')->assertOk();
        $this->get("/admin/iklan-kos/{$kos->id}/ubah")->assertOk();
        $this->get('/admin/pemilik-kos')->assertOk();
        $this->get('/admin/laporan')->assertOk();
        $this->get('/admin/iklan-unggulan')->assertOk();

        // Tombol Google Maps di tabel iklan, halaman ubah, dan laporan.
        $this->get('/admin/iklan-kos?tab=semua')->assertSee('Buka di Google Maps')->assertSee($kos->linkGoogleMaps());
        $this->get("/admin/iklan-kos/{$kos->id}/ubah")->assertSee('Buka di Google Maps');
        $this->get('/admin/laporan')->assertSee('Buka di Google Maps');
    }

    public function test_tandai_penuh_dan_ubah_kosong_tercatat_di_riwayat(): void
    {
        $admin = $this->admin();
        $kos = Kos::tayang()->where('nama', 'Kos Melati Asri')->firstOrFail();

        $kos->tandaiPenuh($admin);
        $this->assertTrue($kos->fresh()->isPenuh());
        $this->assertDatabaseHas('riwayat_status', [
            'kos_id' => $kos->id, 'diubah_oleh' => $admin->id, 'peran_pengubah' => 'admin', 'kosong_sesudah' => 0,
        ]);

        // Kos penuh tidak muncul di pencarian default, tapi muncul bila "semua".
        $this->get('/cari?q=Melati')->assertInertia(fn ($p) => $p->where('hasil.total', 0));
        $this->get('/cari?q=Melati&semua=1')->assertInertia(fn ($p) => $p->where('hasil.total', 1));

        $tipe = $kos->tipeKamar()->firstOrFail();
        $kos->ubahKosong($tipe, 99, $this->pemilik());
        $this->assertSame($tipe->jumlah_kamar, $tipe->fresh()->jumlah_kosong, 'jumlah kosong dibatasi jumlah kamar');
        $this->assertGreaterThanOrEqual(2, $kos->riwayatStatus()->count());
    }

    public function test_laporan_seeder_ada_untuk_admin(): void
    {
        $this->assertGreaterThan(0, Laporan::where('status', 'baru')->count());
    }

    // ---------- Aksi Filament ----------

    public function test_pemilik_mengatur_kamar_kosong_lewat_tabel(): void
    {
        $pemilik = $this->pemilik();
        $kos = $pemilik->kos()->where('nama', 'Kos Melati Asri')->firstOrFail();
        $tipe = $kos->tipeKamar()->orderBy('id')->get();

        $this->actingAs($pemilik);
        Filament::setCurrentPanel('pemilik');

        Livewire::test(\App\Filament\Pemilik\Resources\Kos\Pages\ListKos::class)
            ->callTableAction('aturKosong', $kos, [
                'kosong' => [$tipe[0]->id => 1, $tipe[1]->id => 0],
                'alasan' => 'Satu penyewa keluar',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame(1, $kos->sisaKamarSegar());
        $this->assertDatabaseHas('riwayat_status', [
            'kos_id' => $kos->id, 'peran_pengubah' => 'pemilik', 'kosong_sesudah' => 1, 'alasan' => 'Satu penyewa keluar',
        ]);

        Livewire::test(\App\Filament\Pemilik\Resources\Kos\Pages\ListKos::class)
            ->callTableAction('tandaiPenuh', $kos);
        $this->assertSame(0, $kos->sisaKamarSegar());
    }

    // ---------- Verifikasi KTP ----------

    public function test_pemilik_mengunggah_ktp_lalu_status_menunggu(): void
    {
        Storage::fake(User::DISK_KTP);
        $pemilik = $this->pemilik('ratna@koskita.test');
        $pemilik->forceFill(['status_ktp' => 'belum'])->save();

        $this->actingAs($pemilik);
        Filament::setCurrentPanel('pemilik');

        Livewire::test(Profil::class)
            ->fillForm(['foto_ktp' => UploadedFile::fake()->image('ktp.jpg', 856, 540)])
            ->call('save')
            ->assertHasNoFormErrors();

        $pemilik->refresh();
        $this->assertSame('menunggu', $pemilik->status_ktp);
        $this->assertNotNull($pemilik->ktp_diunggah_at);
        Storage::disk(User::DISK_KTP)->assertExists($pemilik->foto_ktp);
        $this->assertStringStartsWith('ktp/', $pemilik->foto_ktp);
    }

    public function test_foto_ktp_tidak_bisa_dibuka_tanpa_link_bertanda_tangan(): void
    {
        $joko = $this->pemilik('joko@koskita.test');

        // Tanpa tanda tangan (atau di disk publik) ditolak; hanya link sementara dari panel yang bisa.
        $this->get(parse_url($joko->urlKtp(), PHP_URL_PATH))->assertForbidden();
        $this->assertFalse(Storage::disk('public')->exists($joko->foto_ktp));
        $this->get($joko->urlKtp())->assertOk();
    }

    public function test_admin_menolak_lalu_menyetujui_ktp(): void
    {
        $joko = $this->pemilik('joko@koskita.test');
        $this->assertSame('menunggu', $joko->status_ktp);

        $this->actingAs($this->admin());
        Filament::setCurrentPanel('admin');

        Livewire::test(ListPemilik::class)
            ->callTableAction('periksaKtp', $joko, ['keputusan' => 'tolak', 'catatan' => ''])
            ->assertHasTableActionErrors(['catatan' => 'required']);

        Livewire::test(ListPemilik::class)
            ->callTableAction('periksaKtp', $joko, ['keputusan' => 'tolak', 'catatan' => 'Foto buram'])
            ->assertHasNoTableActionErrors();
        $this->assertSame(['ditolak', 'Foto buram'], [$joko->fresh()->status_ktp, $joko->fresh()->catatan_ktp]);

        // Pemilik mengunggah ulang: status kembali menunggu, catatan hilang.
        $joko->fresh()->update(['foto_ktp' => 'ktp/ulang.svg']);
        $this->assertSame('menunggu', $joko->fresh()->status_ktp);
        $this->assertNull($joko->fresh()->catatan_ktp);

        Livewire::test(ListPemilik::class)
            ->callTableAction('periksaKtp', $joko->fresh(), ['keputusan' => 'setujui'])
            ->assertHasNoTableActionErrors();
        $this->assertSame('terverifikasi', $joko->fresh()->status_ktp);
    }

    public function test_admin_menyetujui_iklan(): void
    {
        $kos = Kos::where('status_verifikasi', Kos::STATUS_MENUNGGU)->firstOrFail();

        $this->actingAs($this->admin());
        Filament::setCurrentPanel('admin');

        Livewire::test(\App\Filament\Admin\Resources\Kos\Pages\ListKos::class)
            ->callTableAction('setujui', $kos)
            ->assertHasNoTableActionErrors();

        $this->assertSame(Kos::STATUS_DISETUJUI, $kos->fresh()->status_verifikasi);
        $this->get("/kos/{$kos->slug}")->assertOk();
    }
}
