<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Satu iklan kos. Ketersediaan dihitung dari jumlah_kosong di tiap tipe kamar:
 * kos dianggap penuh bila totalnya 0.
 *
 * @property int $id
 * @property int $pemilik_id
 * @property string $nama
 * @property string $slug
 * @property string $tipe putra | putri | campur
 * @property string $alamat
 * @property string $kecamatan
 * @property string $kota
 * @property string|null $dekat_dengan
 * @property float|null $lat
 * @property float|null $lng
 * @property string|null $deskripsi
 * @property string|null $peraturan
 * @property string|null $no_whatsapp
 * @property bool $tampilkan_wa
 * @property string $status_verifikasi menunggu | disetujui | ditolak
 * @property string|null $catatan_verifikasi
 * @property Carbon|null $diverifikasi_at
 * @property Carbon|null $ketersediaan_diperbarui_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $sisa_kamar_sum
 * @property-read int|null $total_kamar_sum
 */
class Kos extends Model
{
    public const TIPE = ['putra' => 'Putra', 'putri' => 'Putri', 'campur' => 'Campur'];

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    protected $table = 'kos';

    protected $fillable = [
        'pemilik_id', 'nama', 'slug', 'tipe', 'alamat', 'kecamatan', 'kota', 'dekat_dengan',
        'lat', 'lng', 'deskripsi', 'peraturan', 'no_whatsapp', 'tampilkan_wa',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'tampilkan_wa' => 'boolean',
            'diverifikasi_at' => 'datetime',
            'ketersediaan_diperbarui_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Kos $kos) {
            if (blank($kos->slug)) {
                $kos->slug = static::buatSlugUnik($kos->nama);
            }
            $kos->ketersediaan_diperbarui_at ??= now();
        });
    }

    public static function buatSlugUnik(string $nama): string
    {
        $dasar = Str::slug($nama);
        $slug = $dasar;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = "{$dasar}-{$i}";
            $i++;
        }

        return $slug;
    }

    /** @return BelongsTo<User, $this> */
    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemilik_id');
    }

    /** @return HasMany<TipeKamar, $this> */
    public function tipeKamar(): HasMany
    {
        return $this->hasMany(TipeKamar::class);
    }

    /** @return HasMany<FotoKos, $this> */
    public function foto(): HasMany
    {
        return $this->hasMany(FotoKos::class)->orderBy('urutan');
    }

    /** @return BelongsToMany<Fasilitas, $this> */
    public function fasilitas(): BelongsToMany
    {
        return $this->belongsToMany(Fasilitas::class, 'fasilitas_kos');
    }

    /** @return HasMany<RiwayatStatus, $this> */
    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class)->latest('created_at');
    }

    /** @return HasMany<Laporan, $this> */
    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class);
    }

    /** @return HasMany<AktivitasIklan, $this> */
    public function aktivitas(): HasMany
    {
        return $this->hasMany(AktivitasIklan::class);
    }

    /** @return HasMany<IklanUnggulan, $this> */
    public function iklanUnggulan(): HasMany
    {
        return $this->hasMany(IklanUnggulan::class);
    }

    /** Hanya iklan yang sudah disetujui admin dan pemiliknya tidak diblokir. */
    public function scopeTayang(Builder $query): Builder
    {
        return $query->where('status_verifikasi', self::STATUS_DISETUJUI)
            ->whereHas('pemilik', fn (Builder $q) => $q->whereNull('diblokir_at'));
    }

    /** Tambahkan sisa_kamar_sum dan total_kamar_sum ke hasil query. */
    public function scopeDenganKetersediaan(Builder $query): Builder
    {
        return $query->withSum('tipeKamar as sisa_kamar_sum', 'jumlah_kosong')
            ->withSum('tipeKamar as total_kamar_sum', 'jumlah_kamar');
    }

    public function scopeTersedia(Builder $query): Builder
    {
        return $query->whereHas('tipeKamar', fn (Builder $q) => $q->where('jumlah_kosong', '>', 0));
    }

    /**
     * Kuadrat jarak "kasar" dalam derajat (selisih lng dikoreksi cos(lat)) beserta bindings-nya.
     * Dipakai karena SQLite tidak punya fungsi trigonometri. Cukup akurat untuk skala kota;
     * jarak yang ditampilkan dihitung ulang dengan haversine (App\Support\Jarak).
     *
     * @return array{0: string, 1: list<float>}
     */
    private static function ekspresiJarak(float $lat, float $lng): array
    {
        $koreksi = cos(deg2rad($lat));

        return [
            '((kos.lat - ?) * (kos.lat - ?) + ((kos.lng - ?) * ?) * ((kos.lng - ?) * ?))',
            [$lat, $lat, $lng, $koreksi, $lng, $koreksi],
        ];
    }

    /** Hanya kos yang punya koordinat dan berada dalam radius (km) dari sebuah titik. */
    public function scopeDekat(Builder $query, float $lat, float $lng, float $radiusKm): Builder
    {
        [$ekspresi, $bindings] = self::ekspresiJarak($lat, $lng);
        $batas = ($radiusKm / 111.32) ** 2; // 1 derajat ≈ 111,32 km

        return $query->whereNotNull('kos.lat')->whereNotNull('kos.lng')
            // CAST perlu: PDO mengirim parameter sebagai teks, dan di SQLite angka selalu "<" teks.
            ->whereRaw("{$ekspresi} <= CAST(? AS REAL)", [...$bindings, $batas]);
    }

    /** Urutkan dari yang terdekat ke sebuah titik; kos tanpa koordinat di paling akhir. */
    public function scopeUrutTerdekat(Builder $query, float $lat, float $lng): Builder
    {
        [$ekspresi, $bindings] = self::ekspresiJarak($lat, $lng);

        return $query->orderByRaw('CASE WHEN kos.lat IS NULL OR kos.lng IS NULL THEN 1 ELSE 0 END')
            ->orderByRaw($ekspresi, $bindings);
    }

    /** Jarak (km) dari suatu titik, atau null bila kos belum punya koordinat. */
    public function jarakDari(float $lat, float $lng): ?float
    {
        return $this->lat !== null && $this->lng !== null
            ? \App\Support\Jarak::km($lat, $lng, (float) $this->lat, (float) $this->lng)
            : null;
    }

    public function sisaKamar(): int
    {
        return (int) ($this->sisa_kamar_sum ?? $this->tipeKamar()->sum('jumlah_kosong'));
    }

    public function totalKamar(): int
    {
        return (int) ($this->total_kamar_sum ?? $this->tipeKamar()->sum('jumlah_kamar'));
    }

    public function isPenuh(): bool
    {
        return $this->sisaKamar() === 0;
    }

    public function hargaTermurah(): ?int
    {
        $harga = $this->relationLoaded('tipeKamar')
            ? $this->tipeKamar->min('harga_bulanan')
            : $this->tipeKamar()->min('harga_bulanan');

        return $harga === null ? null : (int) $harga;
    }

    /** Nomor WhatsApp dalam format internasional (62...), atau null bila disembunyikan. */
    public function nomorWhatsapp(): ?string
    {
        if (! $this->tampilkan_wa) {
            return null;
        }

        return static::formatNomorWa($this->no_whatsapp ?: $this->pemilik?->no_whatsapp);
    }

    public static function formatNomorWa(?string $nomor): ?string
    {
        $angka = preg_replace('/\D+/', '', (string) $nomor);
        if ($angka === '') {
            return null;
        }
        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '62'.$angka;
        }

        return $angka;
    }

    /** Link wa.me dengan pesan pembuka berisi nama kos. */
    public function linkWhatsapp(): ?string
    {
        $nomor = $this->nomorWhatsapp();
        if ($nomor === null) {
            return null;
        }

        $sapaan = $this->pemilik?->name ? 'Halo '.$this->pemilik->name : 'Halo';
        $pesan = "{$sapaan}, saya lihat {$this->nama} di KosKita. Apakah kamar masih tersedia?";

        return "https://wa.me/{$nomor}?text=".rawurlencode($pesan);
    }

    /**
     * Link Google Maps biasa (gratis, tanpa API key). Sama dengan resources/js/lib/maps.ts:
     * pakai koordinat bila ada, bila tidak cari berdasarkan nama dan alamat.
     */
    public function linkGoogleMaps(): string
    {
        $tujuan = $this->lat && $this->lng
            ? "{$this->lat},{$this->lng}"
            : "{$this->nama}, {$this->alamat}, {$this->kecamatan}, {$this->kota}";

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($tujuan);
    }

    /**
     * Ubah jumlah kamar kosong satu tipe dan catat ke riwayat.
     */
    public function ubahKosong(TipeKamar $tipe, int $kosongBaru, User $oleh, ?string $alasan = null): void
    {
        $kosongBaru = max(0, min($kosongBaru, $tipe->jumlah_kamar));
        if ($kosongBaru === $tipe->jumlah_kosong) {
            return;
        }

        DB::transaction(function () use ($tipe, $kosongBaru, $oleh, $alasan) {
            $sebelum = $this->sisaKamarSegar();
            $tipe->update(['jumlah_kosong' => $kosongBaru]);
            $this->catatPerubahan($sebelum, $oleh, $alasan);
        });
    }

    /**
     * Tandai seluruh kamar terisi (kos penuh). Dipakai pemilik dan admin.
     */
    public function tandaiPenuh(User $oleh, ?string $alasan = null): void
    {
        DB::transaction(function () use ($oleh, $alasan) {
            $sebelum = $this->sisaKamarSegar();
            if ($sebelum === 0) {
                return;
            }
            $this->tipeKamar()->update(['jumlah_kosong' => 0]);
            $this->catatPerubahan($sebelum, $oleh, $alasan ?? 'Ditandai penuh');
        });
    }

    /**
     * Dipakai setelah form disimpan: catat riwayat bila jumlah kamar kosong berubah.
     */
    public function catatJikaBerubah(int $sebelum, User $oleh, ?string $alasan = null): void
    {
        if ($this->sisaKamarSegar() !== $sebelum) {
            $this->catatPerubahan($sebelum, $oleh, $alasan);
        }
    }

    public function sisaKamarSegar(): int
    {
        return (int) $this->tipeKamar()->sum('jumlah_kosong');
    }

    private function catatPerubahan(int $sebelum, User $oleh, ?string $alasan): void
    {
        $sesudah = $this->sisaKamarSegar();
        $this->riwayatStatus()->create([
            'diubah_oleh' => $oleh->id,
            'peran_pengubah' => $oleh->peran,
            'kosong_sebelum' => $sebelum,
            'kosong_sesudah' => $sesudah,
            'alasan' => $alasan,
        ]);
        $this->forceFill(['ketersediaan_diperbarui_at' => now()])->saveQuietly();
        unset($this->sisa_kamar_sum);
    }
}
