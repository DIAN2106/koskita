<?php

namespace Database\Seeders\Support;

/**
 * Gambar ilustrasi (SVG, 1200x900 = 4:3) untuk foto contoh kos di data seeder.
 * Setiap kos mendapat palet warna sendiri agar kartu-kartunya tidak terlihat sama.
 * Semua gambar diberi tanda "Ilustrasi contoh" supaya tidak disangka foto asli.
 */
class IlustrasiKos
{
    public const JENIS = ['depan', 'kamar', 'kamar_mandi', 'dapur'];

    /** [dinding, aksen (seprai/pintu), lantai, atap/kusen] */
    private const PALET = [
        ['#F3E9DC', '#3FA9EE', '#C9A27E', '#1673B8'],
        ['#E8F1EA', '#E07A5F', '#B98B5E', '#2F6E4F'],
        ['#F6EFE6', '#8E7DBE', '#A97C50', '#5B4B8A'],
        ['#EAF2F8', '#F2B544', '#BF936B', '#0F4C7A'],
        ['#FBEDEA', '#2A9D8F', '#C29B72', '#9C3D2E'],
        ['#EFEFE8', '#D1495B', '#B08860', '#3D405B'],
    ];

    public static function buat(string $jenis, string $namaKos, int $varian): string
    {
        [$dinding, $aksen, $lantai, $gelap] = self::PALET[$varian % count(self::PALET)];
        $isi = match ($jenis) {
            'depan' => self::depan($dinding, $aksen, $gelap, e($namaKos)),
            'kamar' => self::kamar($dinding, $aksen, $lantai, $gelap),
            'kamar_mandi' => self::kamarMandi($aksen, $gelap),
            default => self::dapur($dinding, $aksen, $lantai, $gelap),
        };

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" width="1200" height="900" viewBox="0 0 1200 900">
            {$isi}
              <rect x="938" y="838" width="246" height="46" rx="23" fill="#0F2A3D" fill-opacity="0.55"/>
              <text x="1061" y="868" font-family="Arial, sans-serif" font-size="22" fill="#fff" text-anchor="middle">Ilustrasi contoh</text>
            </svg>
            SVG;
    }

    private static function depan(string $dinding, string $aksen, string $gelap, string $nama): string
    {
        $jendela = '';
        foreach ([250, 420] as $y) {
            foreach ([330, 470, 610, 750] as $x) {
                $jendela .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"100\" height=\"110\" rx=\"6\" fill=\"#BFE5FB\" stroke=\"{$gelap}\" stroke-width=\"8\"/>"
                    ."<line x1=\"".($x + 50)."\" y1=\"{$y}\" x2=\"".($x + 50)."\" y2=\"".($y + 110)."\" stroke=\"{$gelap}\" stroke-width=\"5\"/>";
            }
        }
        $pagar = '';
        for ($x = 60; $x < 1150; $x += 36) {
            $pagar .= "<rect x=\"{$x}\" y=\"700\" width=\"14\" height=\"90\" rx=\"4\" fill=\"#5B7285\"/>";
        }

        return <<<SVG
              <defs><linearGradient id="langit" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8DD0F7"/><stop offset="1" stop-color="#EEF8FE"/></linearGradient></defs>
              <rect width="1200" height="900" fill="url(#langit)"/>
              <circle cx="1040" cy="130" r="60" fill="#FFF3D6"/>
              <ellipse cx="200" cy="140" rx="110" ry="34" fill="#fff" fill-opacity="0.8"/>
              <rect y="760" width="1200" height="140" fill="#9BC48A"/>
              <rect x="0" y="790" width="1200" height="110" fill="#D9D4CB"/>
              <polygon points="250,200 600,90 950,200" fill="{$gelap}"/>
              <rect x="280" y="200" width="640" height="560" fill="{$dinding}"/>
              <rect x="280" y="390" width="640" height="14" fill="{$gelap}" fill-opacity="0.25"/>
              {$jendela}
              <rect x="545" y="590" width="110" height="170" rx="8" fill="{$aksen}"/>
              <circle cx="635" cy="680" r="7" fill="#fff"/>
              <rect x="430" y="560" width="340" height="0" fill="none"/>
              <rect x="400" y="575" width="120" height="100" rx="6" fill="#BFE5FB" stroke="{$gelap}" stroke-width="8"/>
              <rect x="680" y="575" width="120" height="100" rx="6" fill="#BFE5FB" stroke="{$gelap}" stroke-width="8"/>
              <rect x="400" y="215" width="400" height="0" fill="none"/>
              <rect x="430" y="140" width="340" height="56" rx="10" fill="#fff" stroke="{$gelap}" stroke-width="4"/>
              <text x="600" y="178" font-family="Arial, sans-serif" font-size="28" font-weight="700" fill="{$gelap}" text-anchor="middle">{$nama}</text>
              <rect x="1000" y="520" width="34" height="240" fill="#7A5236"/>
              <circle cx="1017" cy="470" r="110" fill="#4E9A5B"/>
              <circle cx="960" cy="520" r="70" fill="#5DAE69"/>
              <rect x="120" y="560" width="26" height="200" fill="#7A5236"/>
              <circle cx="133" cy="520" r="80" fill="#5DAE69"/>
              {$pagar}
              <rect x="40" y="710" width="1120" height="12" rx="6" fill="#5B7285"/>
            SVG;
    }

    private static function kamar(string $dinding, string $aksen, string $lantai, string $gelap): string
    {
        return <<<SVG
              <rect width="1200" height="900" fill="{$dinding}"/>
              <polygon points="0,650 1200,650 1200,900 0,900" fill="{$lantai}"/>
              <g stroke="#000" stroke-opacity="0.08" stroke-width="3">
                <line x1="0" y1="720" x2="1200" y2="720"/><line x1="0" y1="800" x2="1200" y2="800"/>
              </g>
              <rect x="0" y="640" width="1200" height="14" fill="#fff" fill-opacity="0.7"/>
              <!-- jendela -->
              <rect x="430" y="130" width="300" height="260" rx="8" fill="#BFE5FB" stroke="#fff" stroke-width="16"/>
              <line x1="580" y1="130" x2="580" y2="390" stroke="#fff" stroke-width="10"/>
              <circle cx="660" cy="200" r="30" fill="#FFF3D6"/>
              <path d="M405 115 h70 v300 q-40 -20 -70 0 z" fill="{$aksen}" fill-opacity="0.85"/>
              <path d="M755 115 h-70 v300 q40 -20 70 0 z" fill="{$aksen}" fill-opacity="0.85"/>
              <rect x="395" y="105" width="370" height="14" rx="7" fill="{$gelap}"/>
              <!-- kasur -->
              <rect x="90" y="430" width="40" height="300" rx="10" fill="#8A6A4F"/>
              <rect x="90" y="560" width="520" height="120" rx="16" fill="#fff"/>
              <rect x="130" y="590" width="480" height="110" rx="18" fill="{$aksen}"/>
              <rect x="140" y="520" width="150" height="70" rx="26" fill="#fff" stroke="#DCE9F2" stroke-width="4"/>
              <rect x="110" y="690" width="20" height="60" fill="#8A6A4F"/>
              <rect x="580" y="690" width="20" height="60" fill="#8A6A4F"/>
              <!-- meja belajar -->
              <rect x="760" y="500" width="230" height="20" rx="6" fill="#8A6A4F"/>
              <rect x="775" y="520" width="16" height="200" fill="#8A6A4F"/>
              <rect x="960" y="520" width="16" height="200" fill="#8A6A4F"/>
              <rect x="800" y="440" width="90" height="60" rx="6" fill="#0F2A3D"/>
              <rect x="835" y="500" width="20" height="0" fill="none"/>
              <line x1="935" y1="500" x2="935" y2="440" stroke="#5B7285" stroke-width="6"/>
              <path d="M910 440 h50 l-12 -30 h-26 z" fill="{$gelap}"/>
              <!-- lemari -->
              <rect x="1020" y="250" width="160" height="470" rx="10" fill="#A9825F"/>
              <line x1="1100" y1="260" x2="1100" y2="710" stroke="#7A5A3F" stroke-width="5"/>
              <circle cx="1088" cy="480" r="6" fill="#7A5A3F"/><circle cx="1112" cy="480" r="6" fill="#7A5A3F"/>
              <!-- karpet -->
              <ellipse cx="560" cy="800" rx="260" ry="50" fill="{$aksen}" fill-opacity="0.35"/>
              <!-- AC -->
              <rect x="120" y="150" width="220" height="70" rx="14" fill="#fff" stroke="#DCE9F2" stroke-width="4"/>
              <line x1="140" y1="200" x2="320" y2="200" stroke="#DCE9F2" stroke-width="4"/>
            SVG;
    }

    private static function kamarMandi(string $aksen, string $gelap): string
    {
        $ubin = '';
        for ($y = 0; $y < 620; $y += 80) {
            for ($x = 0; $x < 1200; $x += 80) {
                $ubin .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"78\" height=\"78\" fill=\"#F4F8FB\"/>";
            }
        }

        return <<<SVG
              <rect width="1200" height="900" fill="#DCE9F2"/>
              {$ubin}
              <rect y="620" width="1200" height="280" fill="#B9C7D2"/>
              <g stroke="#fff" stroke-opacity="0.5" stroke-width="3"><line x1="0" y1="700" x2="1200" y2="700"/><line x1="300" y1="620" x2="200" y2="900"/><line x1="700" y1="620" x2="720" y2="900"/></g>
              <!-- shower -->
              <rect x="120" y="120" width="12" height="260" fill="#8FA3B3"/>
              <rect x="120" y="120" width="110" height="12" fill="#8FA3B3"/>
              <ellipse cx="230" cy="150" rx="46" ry="16" fill="#8FA3B3"/>
              <g stroke="#3FA9EE" stroke-opacity="0.5" stroke-width="4"><line x1="205" y1="175" x2="195" y2="330"/><line x1="230" y1="175" x2="230" y2="340"/><line x1="255" y1="175" x2="265" y2="330"/></g>
              <rect x="80" y="610" width="300" height="20" rx="6" fill="#8FA3B3"/>
              <!-- kloset -->
              <rect x="510" y="440" width="120" height="110" rx="14" fill="#fff" stroke="#C9D6E0" stroke-width="4"/>
              <path d="M470 560 h200 q0 90 -100 90 q-100 0 -100 -90 z" fill="#fff" stroke="#C9D6E0" stroke-width="4"/>
              <rect x="520" y="640" width="100" height="50" fill="#fff" stroke="#C9D6E0" stroke-width="4"/>
              <!-- wastafel dan cermin -->
              <rect x="820" y="160" width="220" height="260" rx="110" fill="#BFE5FB" stroke="{$gelap}" stroke-width="10"/>
              <path d="M860 200 l60 -10" stroke="#fff" stroke-width="10" stroke-linecap="round"/>
              <path d="M800 470 h260 q0 80 -130 80 q-130 0 -130 -80 z" fill="#fff" stroke="#C9D6E0" stroke-width="4"/>
              <rect x="912" y="430" width="36" height="40" rx="6" fill="#8FA3B3"/>
              <rect x="905" y="550" width="50" height="140" fill="#fff" stroke="#C9D6E0" stroke-width="4"/>
              <!-- handuk -->
              <rect x="1090" y="300" width="80" height="10" rx="5" fill="#8FA3B3"/>
              <rect x="1100" y="305" width="60" height="180" rx="8" fill="{$aksen}"/>
              <!-- tanaman -->
              <rect x="300" y="560" width="60" height="70" rx="8" fill="#fff"/>
              <path d="M330 560 q-40 -70 -10 -120 q10 60 10 120 q10 -70 45 -100 q-10 60 -45 100" fill="#5DAE69"/>
            SVG;
    }

    private static function dapur(string $dinding, string $aksen, string $lantai, string $gelap): string
    {
        return <<<SVG
              <rect width="1200" height="900" fill="{$dinding}"/>
              <rect y="680" width="1200" height="220" fill="{$lantai}"/>
              <!-- lemari atas -->
              <rect x="60" y="110" width="560" height="170" rx="10" fill="{$aksen}"/>
              <line x1="246" y1="120" x2="246" y2="270" stroke="#fff" stroke-opacity="0.5" stroke-width="5"/>
              <line x1="433" y1="120" x2="433" y2="270" stroke="#fff" stroke-opacity="0.5" stroke-width="5"/>
              <!-- dinding keramik -->
              <rect x="60" y="300" width="560" height="160" fill="#fff" fill-opacity="0.6"/>
              <!-- meja dapur -->
              <rect x="40" y="460" width="600" height="26" rx="6" fill="#5B7285"/>
              <rect x="60" y="486" width="560" height="200" fill="{$aksen}"/>
              <line x1="246" y1="500" x2="246" y2="680" stroke="#fff" stroke-opacity="0.5" stroke-width="5"/>
              <line x1="433" y1="500" x2="433" y2="680" stroke="#fff" stroke-opacity="0.5" stroke-width="5"/>
              <!-- kompor dan wajan -->
              <rect x="110" y="440" width="180" height="22" rx="6" fill="#0F2A3D"/>
              <ellipse cx="200" cy="428" rx="70" ry="16" fill="#3D4A55"/>
              <rect x="268" y="420" width="80" height="10" rx="5" fill="#3D4A55"/>
              <!-- bak cuci -->
              <rect x="440" y="448" width="140" height="16" rx="6" fill="#8FA3B3"/>
              <path d="M500 448 v-60 h40" stroke="#8FA3B3" stroke-width="10" fill="none"/>
              <!-- kulkas -->
              <rect x="680" y="230" width="190" height="450" rx="18" fill="#F4F8FB" stroke="#C9D6E0" stroke-width="5"/>
              <line x1="680" y1="390" x2="870" y2="390" stroke="#C9D6E0" stroke-width="5"/>
              <rect x="840" y="300" width="10" height="60" rx="5" fill="#8FA3B3"/>
              <rect x="840" y="420" width="10" height="90" rx="5" fill="#8FA3B3"/>
              <!-- meja makan -->
              <rect x="900" y="560" width="270" height="20" rx="6" fill="#8A6A4F"/>
              <rect x="920" y="580" width="16" height="150" fill="#8A6A4F"/>
              <rect x="1134" y="580" width="16" height="150" fill="#8A6A4F"/>
              <rect x="930" y="620" width="70" height="14" rx="4" fill="{$gelap}"/>
              <rect x="935" y="520" width="12" height="220" fill="{$gelap}" fill-opacity="0"/>
              <rect x="1070" y="620" width="70" height="14" rx="4" fill="{$gelap}"/>
              <circle cx="1035" cy="540" r="18" fill="#F2B544"/>
              <!-- lampu -->
              <line x1="1035" y1="0" x2="1035" y2="200" stroke="#5B7285" stroke-width="4"/>
              <path d="M995 240 h80 l-15 -40 h-50 z" fill="{$gelap}"/>
              <!-- jendela -->
              <rect x="920" y="250" width="230" height="200" rx="8" fill="#BFE5FB" stroke="#fff" stroke-width="12"/>
              <line x1="1035" y1="250" x2="1035" y2="450" stroke="#fff" stroke-width="8"/>
            SVG;
    }
}
