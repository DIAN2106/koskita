<?php

namespace App\Http\Controllers;

use App\Models\Kos;
use App\Models\PesanKontak;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman informasi: Tentang KosKita dan Kontak admin.
 */
class HalamanController extends Controller
{
    public function tentang(): Response
    {
        return Inertia::render('tentang', [
            'angka' => [
                'kos' => Kos::tayang()->count(),
                'kota' => Kos::tayang()->distinct()->count('kota'),
                'pemilik' => User::where('peran', User::PERAN_PEMILIK)
                    ->where('status_ktp', 'terverifikasi')->whereNull('diblokir_at')->count(),
            ],
        ]);
    }

    public function kontak(): Response
    {
        $kontak = config('koskita.kontak');
        $wa = Kos::formatNomorWa($kontak['whatsapp'] ?? null);

        return Inertia::render('kontak', [
            'kontakAdmin' => [
                'email' => $kontak['email'] ?: null,
                'whatsapp' => $wa
                    ? "https://wa.me/{$wa}?text=".rawurlencode('Halo admin KosKita, saya ingin bertanya.')
                    : null,
                'jamLayanan' => $kontak['jam_layanan'],
            ],
            'topik' => PesanKontak::TOPIK,
        ]);
    }

    public function kirimKontak(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kontak' => ['required', 'string', 'max:100', function (string $atribut, string $nilai, \Closure $gagal) {
                $email = filter_var($nilai, FILTER_VALIDATE_EMAIL);
                $wa = preg_match('/^(\+?62|0)8[0-9\s-]{7,14}$/', $nilai);
                if (! $email && ! $wa) {
                    $gagal('Isi dengan email atau nomor WhatsApp yang valid.');
                }
            }],
            'topik' => ['required', Rule::in(array_keys(PesanKontak::TOPIK))],
            'isi' => ['required', 'string', 'min:10', 'max:2000'],
        ], [], [
            'nama' => 'nama',
            'kontak' => 'email atau WhatsApp',
            'isi' => 'pesan',
        ]);

        PesanKontak::create($data + [
            'ip_hash' => hash('sha256', $request->ip().config('app.key')),
        ]);

        return back()->with('sukses', 'Pesan terkirim. Admin akan membalas lewat kontak yang kamu tulis.');
    }
}
