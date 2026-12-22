<?php

namespace App\Http\Controllers;

use App\Models\AktivitasIklan;
use App\Models\Fasilitas;
use App\Models\IklanUnggulan;
use App\Models\Kos;
use App\Models\Laporan;
use App\Models\TipeKamar;
use App\Support\Jarak;
use App\Support\KosPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman untuk pengunjung. Tidak ada yang butuh login.
 */
class KosController extends Controller
{
    private const RELASI_KARTU = ['fasilitas', 'foto', 'tipeKamar'];

    /** Pilihan radius (km) untuk "Kos di dekat saya". */
    public const PILIHAN_RADIUS = [1, 3, 5, 10, 20];

    /** Maksimal penanda di peta hasil pencarian. */
    private const BATAS_PETA = 300;

    public function beranda(): Response
    {
        $idUnggulan = IklanUnggulan::aktif()->where('posisi', 'beranda')->pluck('kos_id');

        $populer = Kos::tayang()->denganKetersediaan()->with(self::RELASI_KARTU)
            ->tersedia()
            ->withCount(['aktivitas as dilihat_count' => fn (Builder $q) => $q
                ->where('jenis', AktivitasIklan::LIHAT)
                ->where('created_at', '>=', now()->subDays(30))])
            ->orderByRaw('CASE WHEN id IN ('.($idUnggulan->implode(',') ?: '0').') THEN 0 ELSE 1 END')
            ->orderByDesc('dilihat_count')
            ->limit(8)
            ->get();

        // Semua kos tayang yang punya koordinat, untuk peta di beranda (yang penuh tampil abu-abu).
        $peta = Kos::tayang()->denganKetersediaan()
            ->addSelect(['harga_mulai' => TipeKamar::selectRaw('min(harga_bulanan)')->whereColumn('kos_id', 'kos.id')])
            ->whereNotNull('kos.lat')->whereNotNull('kos.lng')
            ->orderByRaw('CASE WHEN sisa_kamar_sum > 0 THEN 0 ELSE 1 END')
            ->limit(self::BATAS_PETA)
            ->get()
            ->map(fn (Kos $k) => KosPresenter::titikPeta($k));

        return Inertia::render('beranda', [
            'populer' => $populer->map(fn (Kos $k) => KosPresenter::kartu($k, $idUnggulan->contains($k->id))),
            'peta' => $peta,
            'kota' => Kos::tayang()->select('kota')->distinct()->orderBy('kota')->pluck('kota'),
            'jumlahKos' => Kos::tayang()->count(),
        ]);
    }

    public function cari(Request $request): Response
    {
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tipe' => ['nullable', Rule::in(array_keys(Kos::TIPE))],
            'harga_maks' => ['nullable', 'integer', 'min:0'],
            'fasilitas' => ['nullable', 'array'],
            'fasilitas.*' => ['integer'],
            'semua' => ['nullable', 'boolean'], // true = tampilkan juga kos penuh
            'urut' => ['nullable', Rule::in(['relevan', 'terdekat', 'termurah', 'termahal', 'terbaru'])],
            // Lokasi pengunjung (opsional, dari tombol "Kos di dekat saya").
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'radius' => ['nullable', 'integer', Rule::in(self::PILIHAN_RADIUS)],
        ]);

        $titik = isset($filter['lat'], $filter['lng'])
            ? Jarak::bulatkan((float) $filter['lat'], (float) $filter['lng'])
            : null;
        $radius = (int) ($filter['radius'] ?? 5);
        $urut = $filter['urut'] ?? ($titik ? 'terdekat' : 'relevan');
        if ($urut === 'terdekat' && ! $titik) {
            $urut = 'relevan';
        }

        $idUnggulan = IklanUnggulan::aktif()->where('posisi', 'pencarian')
            ->when($filter['q'] ?? null, fn ($q, $kata) => $q->where(fn ($w) => $w
                ->whereNull('area')->orWhere('area', 'like', "%{$kata}%")))
            ->pluck('kos_id');

        $query = Kos::tayang()->denganKetersediaan()->with(self::RELASI_KARTU)
            ->addSelect(['harga_mulai' => TipeKamar::selectRaw('min(harga_bulanan)')
                ->whereColumn('kos_id', 'kos.id')])
            ->when($filter['q'] ?? null, function (Builder $q, string $kata) {
                $q->where(fn (Builder $w) => $w
                    ->where('nama', 'like', "%{$kata}%")
                    ->orWhere('kota', 'like', "%{$kata}%")
                    ->orWhere('kecamatan', 'like', "%{$kata}%")
                    ->orWhere('alamat', 'like', "%{$kata}%")
                    ->orWhere('dekat_dengan', 'like', "%{$kata}%"));
            })
            ->when($filter['tipe'] ?? null, fn (Builder $q, string $tipe) => $q->where('tipe', $tipe))
            ->when($filter['harga_maks'] ?? null, fn (Builder $q, $maks) => $q
                ->whereHas('tipeKamar', fn (Builder $t) => $t->where('harga_bulanan', '<=', (int) $maks)))
            ->when($filter['fasilitas'] ?? [], function (Builder $q, array $ids) {
                foreach ($ids as $id) {
                    $q->whereHas('fasilitas', fn (Builder $f) => $f->where('fasilitas.id', $id));
                }
            })
            ->unless($request->boolean('semua'), fn (Builder $q) => $q->tersedia())
            ->when($titik, fn (Builder $q) => $q->dekat($titik[0], $titik[1], $radius));

        // Iklan unggulan di atas (kecuali saat mencari yang terdekat), kos penuh di bawah.
        if ($urut !== 'terdekat') {
            $query->orderByRaw('CASE WHEN id IN ('.($idUnggulan->implode(',') ?: '0').') THEN 0 ELSE 1 END');
        }
        $query->orderByRaw('CASE WHEN sisa_kamar_sum > 0 THEN 0 ELSE 1 END');

        match ($urut) {
            'terdekat' => $query->urutTerdekat($titik[0], $titik[1]),
            'termurah' => $query->orderBy('harga_mulai'),
            'termahal' => $query->orderByDesc('harga_mulai'),
            'terbaru' => $query->latest('diverifikasi_at'),
            default => $query->orderByDesc('ketersediaan_diperbarui_at'),
        };

        // Semua hasil (bukan cuma 1 halaman) untuk tampilan peta; data dibuat seringan mungkin.
        $peta = (clone $query)->setEagerLoads([])
            ->whereNotNull('kos.lat')->whereNotNull('kos.lng')
            ->limit(self::BATAS_PETA)
            ->get()
            ->map(fn (Kos $k) => KosPresenter::titikPeta($k, $titik));

        $hasil = $query->paginate(12)->withQueryString()
            ->through(fn (Kos $k) => KosPresenter::kartu($k, $idUnggulan->contains($k->id), $titik));

        return Inertia::render('cari', [
            'hasil' => $hasil,
            'peta' => $peta,
            'filter' => [
                'q' => $filter['q'] ?? '',
                'tipe' => $filter['tipe'] ?? '',
                'harga_maks' => isset($filter['harga_maks']) ? (int) $filter['harga_maks'] : null,
                'fasilitas' => array_map('intval', $filter['fasilitas'] ?? []),
                'semua' => $request->boolean('semua'),
                'urut' => $urut,
                'lat' => $titik[0] ?? null,
                'lng' => $titik[1] ?? null,
                'radius' => $radius,
            ],
            'pilihanRadius' => self::PILIHAN_RADIUS,
            'pilihanFasilitas' => Fasilitas::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function detail(Request $request, Kos $kos): Response
    {
        abort_unless(Kos::tayang()->whereKey($kos->id)->exists(), 404);

        $kos->load(['pemilik', 'fasilitas', 'foto', 'tipeKamar'])->loadSum('tipeKamar as sisa_kamar_sum', 'jumlah_kosong')
            ->loadSum('tipeKamar as total_kamar_sum', 'jumlah_kamar');

        AktivitasIklan::catat($kos, AktivitasIklan::LIHAT, $request->ip());

        // Kos lain di sekitar: bila kos ini punya koordinat, ambil yang terdekat (maks. 10 km);
        // bila tidak, ambil yang sekota.
        $titikKos = $kos->lat !== null && $kos->lng !== null ? [(float) $kos->lat, (float) $kos->lng] : null;
        $serupa = Kos::tayang()->denganKetersediaan()->with(self::RELASI_KARTU)->tersedia()
            ->whereKeyNot($kos->id)
            ->when(
                $titikKos,
                fn (Builder $q) => $q->dekat($titikKos[0], $titikKos[1], 10)->urutTerdekat($titikKos[0], $titikKos[1]),
                fn (Builder $q) => $q->where('kota', $kos->kota),
            )
            ->limit(4)->get();

        return Inertia::render('kos/detail', [
            'kos' => KosPresenter::detail($kos),
            'serupa' => $serupa->map(fn (Kos $k) => KosPresenter::kartu($k, false, $titikKos)),
            'jenisLaporan' => Laporan::JENIS,
        ]);
    }

    /**
     * Catat klik lalu teruskan ke wa.me. Nomor pemilik tidak pernah muncul di HTML.
     */
    public function whatsapp(Request $request, Kos $kos): RedirectResponse
    {
        abort_unless(Kos::tayang()->whereKey($kos->id)->exists(), 404);

        $link = $kos->linkWhatsapp();
        abort_if($link === null, 404);

        AktivitasIklan::catat($kos, AktivitasIklan::WHATSAPP, $request->ip());

        return redirect()->away($link);
    }

    public function laporkan(Request $request, Kos $kos): RedirectResponse
    {
        abort_unless(Kos::tayang()->whereKey($kos->id)->exists(), 404);

        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(Laporan::JENIS))],
            'isi' => ['required', 'string', 'min:10', 'max:1000'],
            'kontak_pelapor' => ['nullable', 'string', 'max:100'],
        ]);

        $kos->laporan()->create($data + [
            'ip_hash' => hash('sha256', $request->ip().config('app.key')),
        ]);

        return back()->with('sukses', 'Terima kasih, laporan kamu akan ditinjau admin.');
    }

    /**
     * Favorit disimpan di browser pengunjung. Halaman ini hanya mengambil data kos
     * berdasarkan daftar slug yang dikirim dari localStorage.
     */
    public function favorit(Request $request): Response
    {
        $slug = collect(explode(',', (string) $request->query('slug')))
            ->map(fn ($s) => trim($s))->filter()->take(50);

        $kos = $slug->isEmpty() ? collect() : Kos::tayang()->denganKetersediaan()
            ->with(self::RELASI_KARTU)->whereIn('slug', $slug)->get()
            ->sortBy(fn (Kos $k) => $slug->search($k->slug))->values();

        return Inertia::render('favorit', [
            'kos' => $kos->map(fn (Kos $k) => KosPresenter::kartu($k)),
            'dimuat' => $request->has('slug'),
        ]);
    }
}
