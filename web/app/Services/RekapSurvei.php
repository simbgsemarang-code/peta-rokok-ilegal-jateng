<?php

namespace App\Services;

use App\Support\Instrumen;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Rekap publik dari isian survei (survei.isian), per tahun. Bentuk hasilnya sama dengan berkas rekap simulasi
 * sehingga halaman publik memakai tampilan yang sama. Hanya angka gabungan per kab/kota dan se-Jawa Tengah:
 * tidak ada kode outlet, alamat, koordinat outlet, merek, nama surveyor, ataupun isian teks bebas. Satu-satunya
 * letak yang disertakan adalah titik tengah kecamatan untuk gelembung jumlah outlet terindikasi (lihat perKecamatan()).
 *
 * Aturan hitung: outlet "menjual" = O2 Ya, atau terlihat produk yang perlu diverifikasi; "terindikasi" = O6 tanpa
 * pita atau pita tidak wajar; jumlah bungkus = titik tengah kelas O7; konsumen = bersedia, 18 tahun ke atas, dan
 * merokok. Jawaban pedagang dipasangkan dengan observasi lewat kab/kota dan kode outlet.
 */
class RekapSurvei
{
    /** Titik tengah kelas jumlah bungkus (O7). */
    private const TENGAH = [1 => 3.0, 2 => 8.0, 3 => 15.5, 4 => 25.0];

    /** @return int[] tahun yang punya isian, terbaru dulu */
    public static function tahun(): array
    {
        return array_column(DB::select('SELECT DISTINCT EXTRACT(YEAR FROM tanggal)::int AS t FROM survei.isian ORDER BY t DESC'), 't');
    }

    /** Hasil buat() yang disimpan; kuncinya ikut berubah setiap ada formulir ditambah, diubah, atau dihapus. */
    public static function tersimpan(int $tahun): array
    {
        $cap = DB::selectOne('SELECT count(*) AS n, COALESCE(sum(id), 0) AS j, max(COALESCE(diubah_pada, diisi_pada)) AS t
                              FROM survei.isian WHERE EXTRACT(YEAR FROM tanggal) = ?', [$tahun]);

        return Cache::remember('publik.survei.v2.'.md5("{$tahun}|{$cap->n}|{$cap->j}|{$cap->t}"), 3600, fn () => self::buat($tahun));
    }

    public static function buat(int $tahun): array
    {
        $isian = [1 => [], 2 => [], 3 => []];
        foreach (DB::select('SELECT instrumen, kode_kab, upper(kode) AS kode, jawaban,
                                    COALESCE(kode_kec, substr(kode_desa, 1, 8)) AS kec
                             FROM survei.isian WHERE EXTRACT(YEAR FROM tanggal) = ?', [$tahun]) as $r) {
            $isian[$r->instrumen][] = ['kab' => $r->kode_kab, 'kec' => $r->kec, 'kunci' => $r->kode_kab.'|'.$r->kode] + (json_decode($r->jawaban, true) ?: []);
        }

        $kab = [];
        foreach (DB::select('SELECT kode, nama FROM ref.kabkota ORDER BY kode') as $k) {
            $kab[$k->kode] = ['kode' => $k->kode, 'nama' => $k->nama, 'outlet' => 0, 'menjual' => 0, 'indikasi' => 0, 'bungkus' => 0.0, 'konsumen' => 0, 'pernah' => 0, 'polos' => 0];
        }

        $indikasiYa = fn (array $j) => in_array($j['o6'] ?? 0, [2, 3], true);
        $menjualYa = fn (array $j) => ($j['o2'] ?? 0) === 1 || $indikasiYa($j);

        $outlet = [];
        foreach ($isian[1] as $j) {
            $outlet[$j['kunci']] = $j;
        }
        $indikasi = array_filter($outlet, $indikasiYa);
        $polos = array_filter($outlet, fn ($j) => ($j['o6'] ?? 0) === 2);
        foreach ($outlet as $j) {
            $r = &$kab[$j['kab']];
            $r['outlet']++;
            $r['menjual'] += (int) $menjualYa($j);
            if ($indikasiYa($j)) {
                $r['indikasi']++;
                $r['bungkus'] += self::TENGAH[$j['o7'] ?? 0] ?? 0;
                $r['polos'] += (int) (($j['o6'] ?? 0) === 2);
            }
            unset($r);
        }

        $konsumen = array_values(array_filter($isian[3], fn ($j) => ($j['k1'] ?? 0) === 1 && ($j['k2'] ?? 0) === 1 && ($j['k3'] ?? 0) === 1));
        foreach ($konsumen as $j) {
            $kab[$j['kab']]['konsumen']++;
            $kab[$j['kab']]['pernah'] += (int) (($j['k9'] ?? 0) === 1);
        }

        $bersedia = array_values(array_filter($isian[2], fn ($j) => ($j['p1'] ?? 0) === 1));
        // pembanding pedagang hanya bisa dibuat untuk outlet yang juga diobservasi
        $teramati = array_values(array_filter($bersedia, fn ($j) => isset($outlet[$j['kunci']])));
        $bagi = fn (array $daftar, array $himpunan, bool $ada) => array_values(array_filter($daftar, fn ($j) => isset($himpunan[$j['kunci']]) === $ada));
        $dua = [['Outlet terindikasi', $bagi($teramati, $indikasi, true)], ['Outlet lain', $bagi($teramati, $indikasi, false)]];
        $duaPolos = [['Ada rokok polos', $bagi($teramati, $polos, true)], ['Outlet lain', $bagi($teramati, $polos, false)]];
        $ob = [['Terindikasi', array_values($indikasi)], ['Seluruh outlet', array_values($outlet)]];
        $obPolos = [['Ada rokok polos', array_values($polos)], ['Seluruh outlet', array_values($outlet)]];
        $pernah = array_values(array_filter($konsumen, fn ($j) => ($j['k9'] ?? 0) === 1));

        $media = [];
        $namaMedia = collect(Instrumen::butir(1))->firstWhere('kode', 'o8_media')['opsi'];
        foreach ($indikasi as $j) {
            foreach ($j['o8_media'] ?? [] as $n) {
                $media[$namaMedia[$n]] = ($media[$namaMedia[$n]] ?? 0) + 1;
            }
        }
        arsort($media);

        $kebijakan = [];
        foreach (['Pernah menerima sosialisasi' => 1, 'Tidak pernah' => 2] as $nama => $ya) {
            $p = array_filter($teramati, fn ($j) => ($j['p13'] ?? 0) === $ya);
            $c = array_filter($konsumen, fn ($j) => ($j['k16'] ?? 0) === $ya);
            $kebijakan[] = ['kelompok' => $nama,
                'pedagang_n' => count($p), 'pedagang_indikasi' => count(array_filter($p, fn ($j) => isset($indikasi[$j['kunci']]))),
                'konsumen_n' => count($c), 'konsumen_pernah' => count(array_filter($c, fn ($j) => ($j['k9'] ?? 0) === 1))];
        }

        $sebaran = fn (int $i, string $kode, array $kelompok) => self::sebaran($i, $kode, $kelompok);
        $mutakhir = DB::selectOne('SELECT max(COALESCE(diubah_pada, diisi_pada)) AS t FROM survei.isian WHERE EXTRACT(YEAR FROM tanggal) = ?', [$tahun])->t;

        return [
            'simulasi' => false, 'publik' => true, 'tahun' => $tahun, 'dibuat' => $mutakhir,
            'jumlah' => [
                'formulir' => count($isian[1]) + count($isian[2]) + count($isian[3]),
                'kab' => count(array_unique(array_column(array_merge(...array_values($isian)), 'kab'))),
                'outlet' => count($outlet), 'menjual' => array_sum(array_column($kab, 'menjual')), 'indikasi' => count($indikasi),
                'bungkus' => array_sum(array_column($kab, 'bungkus')),
                'pedagang' => count($isian[2]), 'bersedia' => count($bersedia),
                'konsumen' => count($konsumen), 'pernah' => count($pernah),
            ],
            'kab' => array_values($kab),
            'kec' => self::perKecamatan($outlet, $indikasiYa),
            'pola' => [$sebaran(1, 'o1', $ob), $sebaran(1, 'o4', $ob), $sebaran(1, 'o8', $ob)],
            'media' => $media,
            'pasok' => array_map(fn ($k) => $sebaran(2, $k, $dua), ['p5', 'p6', 'p7', 'p8']),
            'jual' => array_map(fn ($k) => $sebaran(2, $k, $dua), ['p9', 'p11']),
            'beli' => array_map(fn ($k) => $sebaran(3, $k, [['Pernah membeli', $pernah]]), ['k10', 'k11', 'k12']),
            'saran' => [$sebaran(2, 'p17', [['Pedagang', $bersedia]]), $sebaran(3, 'k18', [['Konsumen', $konsumen]])],
            'kebijakan' => $kebijakan,
            'polos' => [
                'outlet' => count($polos), 'pita' => count($indikasi) - count($polos),
                'bungkus' => array_sum(array_map(fn ($j) => self::TENGAH[$j['o7'] ?? 0] ?? 0, $polos)),
                'pola' => [$sebaran(1, 'o1', $obPolos), $sebaran(1, 'o4', $obPolos)],
                'pasok' => array_map(fn ($k) => $sebaran(2, $k, $duaPolos), ['p5', 'p6', 'p9', 'p11']),
            ],
        ];
    }

    /**
     * Gelembung peta publik: jumlah outlet terindikasi per kecamatan, diletakkan di titik tengah kecamatan (bukan lokasi
     * outlet). Kecamatan tanpa outlet terindikasi tidak digambar. Bila yang terindikasi kurang dari 3, angka tidak
     * ditampilkan (label "1–2"), sama dengan aturan sebaran penindakan.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function perKecamatan(array $outlet, \Closure $indikasiYa): array
    {
        $per = [];
        foreach ($outlet as $j) {
            if (! ($j['kec'] ?? null)) {
                continue;
            }
            $per[$j['kec']]['outlet'] = ($per[$j['kec']]['outlet'] ?? 0) + 1;
            $per[$j['kec']]['indikasi'] = ($per[$j['kec']]['indikasi'] ?? 0) + (int) $indikasiYa($j);
        }
        $per = array_filter($per, fn ($p) => $p['indikasi'] > 0);
        if (! $per) {
            return [];
        }

        $in = implode(',', array_fill(0, count($per), '?'));
        $hasil = [];
        foreach (DB::select("SELECT c.kode, c.nama AS kecamatan, k.nama AS kab,
                                    ST_Y(ST_PointOnSurface(c.geom)) AS lat, ST_X(ST_PointOnSurface(c.geom)) AS lon
                             FROM ref.kecamatan c JOIN ref.kabkota k ON k.kode = c.kode_kab
                             WHERE c.geom IS NOT NULL AND c.kode IN ($in)", array_keys($per)) as $r) {
            $p = $per[$r->kode];
            $kecil = $p['indikasi'] < 3;
            $hasil[] = [
                'kecamatan' => $r->kecamatan, 'kab' => $r->kab,
                'lat' => round((float) $r->lat, 5), 'lon' => round((float) $r->lon, 5),
                'indikasi' => $kecil ? null : $p['indikasi'],
                'outlet' => $kecil ? null : $p['outlet'],
                'label' => $kecil ? '1–2' : (string) $p['indikasi'],
            ];
        }
        usort($hasil, fn ($a, $b) => ($b['indikasi'] ?? 0) <=> ($a['indikasi'] ?? 0) ?: strcmp($a['kecamatan'], $b['kecamatan']));

        return $hasil;
    }

    /** Persentase = yang memilih / yang menjawab, per kelompok. */
    private static function sebaran(int $instrumen, string $kode, array $kelompok): array
    {
        $butir = collect(Instrumen::butir($instrumen))->firstWhere('kode', $kode);
        $kolom = [];
        $hitung = [];
        foreach ($kelompok as $i => [$nama, $isi]) {
            $jawab = array_filter(array_map(fn ($j) => (array) ($j[$kode] ?? []), $isi));
            $kolom[] = ['nama' => $nama, 'n' => count($jawab)];
            $hitung[$i] = $jawab ? array_count_values(array_merge(...array_values($jawab))) : [];
        }
        $baris = [];
        foreach ($butir['opsi'] as $n => $pilihan) {
            $baris[] = ['pilihan' => $pilihan, 'nilai' => array_map(fn ($h) => $h[$n] ?? 0, $hitung)];
        }

        return ['tanya' => $butir['tanya'], 'kode' => strtoupper($kode), 'kolom' => $kolom, 'baris' => $baris];
    }
}
