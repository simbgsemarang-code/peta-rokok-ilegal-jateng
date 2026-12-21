<?php

namespace App\Http\Controllers;

use App\Services\RekapSurvei;
use App\Support\Instrumen;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Situs publik: beranda, informasi, dan data penindakan teragregat per kab/kota.
 * Tidak ada nama pemilik, nama toko, alamat, titik lokasi, ataupun tingkat desa/kecamatan di sini.
 * Hasil input survei juga hanya berupa angka gabungan (lihat App\Services\RekapSurvei).
 * Pengecualian: titik observasi survei (letak GPS dan jawaban pilihan, tanpa alamat/merek/nama) di peta hasil survei dan halaman detailnya.
 */
class PublikController extends Controller
{
    public function beranda()
    {
        return view('publik.beranda', ['ringkas' => $this->ringkas(), 'survei' => self::rekapSurvei()]);
    }

    /**
     * Rekap hasil survei per kab/kota. Bila sudah ada isian di menu Input survei, angkanya dihitung dari sana (tahun
     * yang diminta, atau yang terbaru); selama belum ada, dipakai berkas storage/app/private/survei/rekap_simulasi.json.
     * Angka simulasi dan isian tidak pernah dicampur. null bila tidak ada keduanya, atau simulasi belum dibuka untuk
     * publik ("publik": false) dan pengunjung belum masuk.
     */
    public static function rekapSurvei(?int $tahun = null): ?array
    {
        return once(function () use ($tahun) {
            try {
                $ada = RekapSurvei::tahun();
                if ($ada) {
                    return RekapSurvei::tersimpan(in_array($tahun, $ada, true) ? $tahun : $ada[0]) + ['tahun_tersedia' => $ada];
                }
            } catch (QueryException $e) {
                report($e);
            }

            $isi = Storage::disk('local')->get('survei/rekap_simulasi.json');
            $data = $isi ? json_decode($isi, true) : null;

            return $data && (($data['publik'] ?? false) || Auth::check()) ? $data : null;
        });
    }

    /**
     * Rincian satu titik observasi: dari isian survei sungguhan bila ada, selain itu dari data SIMULASI. Keduanya hanya
     * memuat jawaban pilihan (tanpa alamat outlet, merek, catatan, atau nama surveyor).
     */
    public function titikSurvei(string $kode)
    {
        $rekap = self::rekapSurvei();
        abort_unless($rekap, 404);
        // rincian titik survei sungguhan hanya untuk petugas yang sudah masuk; tamu diarahkan masuk (halaman ini juga
        // tidak membedakan kode yang ada dan yang tidak)
        if (! ($rekap['simulasi'] ?? false) && ! Auth::check()) {
            session()->put('url.intended', url()->current());

            return response()->view('publik.titik-masuk', ['kode' => $kode], 401);
        }
        $t = ($rekap['simulasi'] ?? false) ? $this->titikSimulasi($kode) : $this->titikIsian($kode, (int) $rekap['tahun']);
        abort_unless($t, 404);
        $simulasi = (bool) ($rekap['simulasi'] ?? false);

        // foto tetap tertutup untuk publik: hanya admin, atau surveyor kab/kota yang sama
        $p = Auth::user();
        $bolehFoto = $p && ($p->peran === 'admin' || ($p->peran === 'surveyor' && $p->kode_kab === $t['kode_kab']));
        $foto = $bolehFoto ? DB::select('SELECT id, keterangan FROM survei.foto_kegiatan WHERE kode_kab = ? ORDER BY id DESC LIMIT 30', [$t['kode_kab']]) : [];

        return view('publik.titik', ['kode' => $kode, 't' => $t, 'bolehFoto' => $bolehFoto, 'foto' => $foto, 'simulasi' => $simulasi]);
    }

    private function titikSimulasi(string $kode): ?array
    {
        $semua = json_decode((string) Storage::disk('local')->get('survei/titik_simulasi.json'), true) ?: [];

        return $semua[$kode] ?? null;
    }

    /** Satu outlet dari isian observasi (instrumen 1), dalam bentuk yang sama dengan titik simulasi. */
    private function titikIsian(string $kode, int $tahun): ?array
    {
        $r = DB::selectOne('SELECT i.lintang, i.bujur, i.kode_kab, kb.nama AS kab, kc.nama AS kecamatan, d.nama AS desa,
                                   i.tanggal, i.waktu, i.jawaban
                            FROM survei.isian i
                            JOIN ref.kabkota kb ON kb.kode = i.kode_kab
                            LEFT JOIN ref.kecamatan kc ON kc.kode = COALESCE(i.kode_kec, substr(i.kode_desa, 1, 8))
                            LEFT JOIN ref.desa d ON d.kode = i.kode_desa
                            WHERE i.instrumen = 1 AND upper(i.kode) = upper(?) AND EXTRACT(YEAR FROM i.tanggal) = ?
                              AND i.lintang IS NOT NULL AND i.bujur IS NOT NULL', [$kode, $tahun]);
        if (! $r) {
            return null;
        }

        $j = json_decode($r->jawaban, true) ?: [];
        $tampil = ['o1', 'o2', 'o3', 'o4', 'o6', 'o7', 'o8', 'o9'];   // sama dengan rincian simulasi: tanpa merek dan media
        $jawaban = [];
        foreach (Instrumen::butir(1) as $b) {
            if (in_array($b['kode'], $tampil, true) && isset($j[$b['kode']], $b['opsi'][$j[$b['kode']]])) {
                $jawaban[] = [$b['tanya'], $b['opsi'][$j[$b['kode']]]];
            }
        }

        return [
            'lintang' => (float) $r->lintang, 'bujur' => (float) $r->bujur, 'kode_kab' => $r->kode_kab, 'kab' => $r->kab,
            'status' => in_array($j['o6'] ?? 0, [2, 3], true) ? 2 : 1,
            'kecamatan' => $r->kecamatan ?? '–', 'desa' => $r->desa ?? '–',
            'tanggal' => Carbon::parse($r->tanggal)->format('d-m-Y'),
            'waktu' => $r->waktu ? str_replace(':', '.', substr($r->waktu, 0, 5)).' WIB' : '–',
            'jawaban' => $jawaban,
        ];
    }

    /** Hasil survei menurut butir KAK: angka gabungan per kab/kota, tanpa titik lokasi. */
    public function survei(Request $request)
    {
        $data = self::rekapSurvei($request->integer('tahun') ?: null);
        abort_unless($data, 404);

        $prioritas = null;
        if (config('publik.tampilkan_data')) {
            try {
                $prioritas = self::prioritas($data['kab'], DB::select('
                    SELECT k.kode, COALESCE(sum(r.pelanggar), 0) AS pelanggar, COALESCE(sum(r.jumlah_batang), 0) AS batang
                    FROM ref.kabkota k LEFT JOIN penindakan.v_rekap_kabkota r ON r.kode_kab = k.kode GROUP BY k.kode'));
            } catch (QueryException $e) {
                report($e);
            }
        }

        return view('publik.survei', ['r' => $data, 'prioritas' => $prioritas]);
    }

    /**
     * Daftar prioritas penindakan (usulan): anggota utama = daerah rawan tinggi menurut data penindakan seluruh
     * tahun (sama dengan halaman Peta); survei hanya menentukan urutan dan jenis tindakan. Daerah di 12 besar
     * survei yang bukan rawan tinggi dicantumkan terpisah untuk diperiksa.
     */
    public static function prioritas(array $survei, array $rows): array
    {
        $zona = self::zonaRawan($rows);
        $pelaku = array_column($rows, 'pelanggar', 'kode');
        $kab = collect($survei)
            ->map(fn ($k) => $k + [
                'persen' => $k['menjual'] ? 100 * $k['indikasi'] / $k['menjual'] : 0,
                'zona' => $zona[$k['kode']] ?? 0,
                'pelaku' => (int) ($pelaku[$k['kode']] ?? 0),
            ])
            ->sortBy([['persen', 'desc'], ['bungkus', 'desc'], ['nama', 'asc']])->values();
        $atas = $kab->where('indikasi', '>', 0)->take(12)->pluck('kode')->all();
        $kab = $kab->map(fn ($k) => $k + ['atas' => in_array($k['kode'], $atas, true)]);

        return [
            'utama' => $kab->where('zona', 3)->values()->all(),
            'cek' => $kab->where('zona', '!=', 3)->where('atas', true)->values()->all(),
            'sedang' => $kab->where('zona', 2)->where('atas', false)->pluck('nama')->all(),
        ];
    }

    /** Grafik ringkas penindakan (data operasi) dan hasil survei (rekap). Hanya angka gabungan. */
    public function statistik()
    {
        $tindak = config('publik.tampilkan_data') ? $this->statistikPenindakan() : null;
        $survei = self::rekapSurvei();
        abort_unless($tindak || $survei, 404);

        return view('publik.statistik', ['tindak' => $tindak, 'r' => $survei]);
    }

    private function statistikPenindakan(): ?array
    {
        $ringkas = $this->ringkas();
        if (! $ringkas['per_tahun']) {
            return null;
        }

        $rinci = Cache::remember('publik.statistik', 300, function () {
            try {
                return [
                    'bulan' => array_map(fn ($r) => (array) $r, DB::select('
                        SELECT tahun, bulan, pelanggar, jumlah_batang AS batang
                        FROM penindakan.v_rekap_bulanan WHERE bulan BETWEEN 1 AND 12')),
                    'kab' => array_map(fn ($r) => (array) $r, DB::select('
                        SELECT k.nama, sum(r.pelanggar) AS pelanggar, sum(r.jumlah_batang) AS batang
                        FROM penindakan.v_rekap_kabkota r JOIN ref.kabkota k ON k.kode = r.kode_kab
                        GROUP BY k.nama')),
                    'hasil' => array_map(fn ($r) => (array) $r, DB::select("
                        SELECT o.hasil, count(*) AS n
                        FROM penindakan.operasi o JOIN app.batch_impor b ON b.id = o.batch_id AND b.status = 'disimpan'
                        WHERE o.aktif GROUP BY o.hasil ORDER BY n DESC")),
                ];
            } catch (QueryException $e) {
                report($e);

                return ['bulan' => [], 'kab' => [], 'hasil' => []];
            }
        });

        return $ringkas + $rinci;
    }

    public function tentang()
    {
        return view('publik.tentang');
    }

    public function kenali()
    {
        return view('publik.kenali');
    }

    public function data()
    {
        abort_unless(config('publik.tampilkan_data'), 404);
        $r = $this->ringkas();

        return view('publik.data', ['ringkas' => $r, 'tahun' => array_column($r['per_tahun'], 'tahun')]);
    }

    public function kontak()
    {
        return view('publik.kontak');
    }

    /** Peta layar penuh: kab/kota berwarna menurut angka penindakan dan sebaran per kecamatan. */
    public function peta()
    {
        abort_unless(config('publik.tampilkan_data'), 404);
        $r = $this->ringkas();

        return view('publik.peta', ['ringkas' => $r, 'tahun' => array_column($r['per_tahun'], 'tahun'), 'survei' => self::rekapSurvei()]);
    }

    /**
     * Sebaran per kecamatan untuk publik: satu gelembung per kecamatan di titik tengah wilayahnya (bukan lokasi
     * usaha). Perlindungan angka kecil: kecamatan dengan kurang dari 3 pelaku hanya diberi label "1–2" dan jumlah
     * batangnya disembunyikan, supaya satu usaha tidak dapat dikenali dari angkanya. Tanpa nama, alamat, atau titik
     * perkiraan per alamat; titik terperinci hanya ada di aplikasi petugas.
     */
    public function sebaran(Request $request)
    {
        abort_unless(config('publik.tampilkan_data'), 404);
        $tahun = $request->integer('tahun') ?: null;

        return response()->json(Cache::remember('publik.sebaran.'.($tahun ?: 'semua'), 300, function () use ($tahun) {
            try {
                $rows = DB::select('
                    SELECT c.kode, c.nama AS kecamatan, k.nama AS kab,
                           ST_Y(ST_PointOnSurface(c.geom)) AS lat, ST_X(ST_PointOnSurface(c.geom)) AS lon,
                           count(*) AS pelanggar, COALESCE(sum(v.jumlah_batang), 0) AS batang
                    FROM penindakan.v_pelanggar v
                    JOIN ref.kecamatan c ON c.kode = v.kode_kec
                    JOIN ref.kabkota k ON k.kode = c.kode_kab
                    WHERE c.geom IS NOT NULL'.($tahun ? ' AND v.tahun = ?' : '').'
                    GROUP BY c.kode, c.nama, k.nama, c.geom
                    ORDER BY pelanggar DESC', $tahun ? [$tahun] : []);
            } catch (QueryException $e) {
                report($e);

                return [];
            }

            return array_map(function ($r) {
                $kecil = (int) $r->pelanggar < 3;

                return [
                    'kecamatan' => $r->kecamatan, 'kab' => $r->kab,
                    'lat' => round((float) $r->lat, 5), 'lon' => round((float) $r->lon, 5),
                    'pelanggar' => $kecil ? null : (int) $r->pelanggar,
                    'label' => $kecil ? '1–2' : (string) (int) $r->pelanggar,
                    'batang' => $kecil ? null : (int) $r->batang,
                ];
            }, $rows);
        }));
    }

    /** GeoJSON kab/kota (disederhanakan) dengan angka teragregat; opsional per tahun. */
    public function kabkota(Request $request)
    {
        abort_unless(config('publik.tampilkan_data'), 404);
        $tahun = $request->integer('tahun') ?: null;

        return response()->json(Cache::remember('publik.kabkota2.'.($tahun ?: 'semua'), 300, function () use ($tahun) {
            try {
                $rows = DB::select('
                    SELECT k.kode, k.nama, ST_AsGeoJSON(ST_SimplifyPreserveTopology(k.geom, 0.003), 4) AS geom,
                           COALESCE(r.operasi, 0) AS operasi, COALESCE(r.pelanggar, 0) AS pelanggar, COALESCE(r.jumlah_batang, 0) AS batang
                    FROM ref.kabkota k
                    LEFT JOIN (SELECT kode_kab, sum(operasi) AS operasi, sum(pelanggar) AS pelanggar, sum(jumlah_batang) AS jumlah_batang
                               FROM penindakan.v_rekap_kabkota'.($tahun ? ' WHERE tahun = ?' : '').' GROUP BY kode_kab) r ON r.kode_kab = k.kode
                    ORDER BY k.kode', $tahun ? [$tahun] : []);
            } catch (QueryException $e) {
                report($e);

                return ['type' => 'FeatureCollection', 'features' => [], 'galat' => 'Data peta belum tersedia.'];
            }

            $zona = self::zonaRawan($rows);

            return [
                'type' => 'FeatureCollection',
                'features' => array_map(fn ($r) => [
                    'type' => 'Feature',
                    'geometry' => $r->geom ? json_decode($r->geom) : null,
                    'properties' => ['kode' => $r->kode, 'nama' => $r->nama, 'operasi' => (int) $r->operasi, 'pelanggar' => (int) $r->pelanggar, 'batang' => (int) $r->batang, 'zona' => $zona[$r->kode]],
                ], $rows),
            ];
        }));
    }

    /**
     * Klasifikasi zona rawan per kab/kota (usulan, belum disetujui Satpol PP). Di antara daerah yang ada temuan,
     * jumlah pelaku dan jumlah batang masing-masing diberi nilai 1–3 menurut sepertiga urutan; jumlah nilai
     * 5–6 = 3 (tinggi), 4 = 2 (sedang), 2–3 = 1 (rendah). 0 = belum ada temuan. Relatif terhadap tahun yang dipilih.
     */
    public static function zonaRawan(array $rows): array
    {
        $ada = array_values(array_filter($rows, fn ($r) => (int) $r->pelanggar > 0));
        $nilai = function (string $kunci, int $x) use ($ada): int {
            $dibawah = count(array_filter($ada, fn ($r) => (int) $r->$kunci < $x));

            return 1 + intdiv(3 * $dibawah, count($ada));
        };
        $zona = [];
        foreach ($rows as $r) {
            if ((int) $r->pelanggar <= 0) {
                $zona[$r->kode] = 0;

                continue;
            }
            $total = $nilai('pelanggar', (int) $r->pelanggar) + $nilai('batang', (int) $r->batang);
            $zona[$r->kode] = $total >= 5 ? 3 : ($total === 4 ? 2 : 1);
        }

        return $zona;
    }

    /** Unduh CSV angka teragregat kab/kota per tahun. */
    public function csv()
    {
        abort_unless(config('publik.tampilkan_data'), 404);
        $rows = DB::select('
            SELECT r.tahun, k.nama, r.operasi, r.pelanggar, r.jumlah_batang
            FROM penindakan.v_rekap_kabkota r JOIN ref.kabkota k ON k.kode = r.kode_kab
            ORDER BY r.tahun, k.nama');

        return response()->streamDownload(function () use ($rows) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
            fputcsv($f, ['Tahun', 'Kabupaten/Kota', 'Jumlah operasi', 'Jumlah pelaku ditemukan melanggar', 'Jumlah batang disita']);
            foreach ($rows as $r) {
                fputcsv($f, [$r->tahun, $r->nama, $r->operasi, $r->pelanggar, $r->jumlah_batang]);
            }
            fclose($f);
        }, 'penindakan-rokok-ilegal-jateng-per-kabkota.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Angka kunci untuk beranda dan halaman data. */
    private function ringkas(): array
    {
        return Cache::remember('publik.ringkas', 300, function () {
            try {
                $tahun = DB::select('
                    SELECT tahun, sum(operasi) AS operasi, sum(pelanggar) AS pelanggar, sum(jumlah_batang) AS batang
                    FROM penindakan.v_rekap_kabkota GROUP BY tahun ORDER BY tahun DESC');
                $kab = DB::selectOne('SELECT count(DISTINCT kode_kab) AS n FROM penindakan.v_rekap_kabkota WHERE pelanggar > 0')->n;
                $mutakhir = DB::selectOne("SELECT max(disimpan_pada) AS t FROM app.batch_impor WHERE jenis = 'penindakan' AND status = 'disimpan'")->t;
            } catch (QueryException $e) {
                report($e);
                $tahun = [];
                $kab = 0;
                $mutakhir = null;
            }
            $per = array_map(fn ($r) => ['tahun' => (int) $r->tahun, 'operasi' => (int) $r->operasi, 'pelanggar' => (int) $r->pelanggar, 'batang' => (int) $r->batang], $tahun);

            return [
                'per_tahun' => $per,
                'operasi' => array_sum(array_column($per, 'operasi')),
                'pelanggar' => array_sum(array_column($per, 'pelanggar')),
                'batang' => array_sum(array_column($per, 'batang')),
                'kab_bertemuan' => (int) $kab,
                'tahun_awal' => $per ? min(array_column($per, 'tahun')) : null,
                'tahun_akhir' => $per ? max(array_column($per, 'tahun')) : null,
                'mutakhir' => $mutakhir,
            ];
        });
    }
}
