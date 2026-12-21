<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Tabel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Unggahan hasil survei: surveyor mengirim berkas instrumen yang sudah diisi (observasi outlet, kuesioner
 * pedagang, kuesioner konsumen) beserta foto bukti. Admin memeriksa dan menerima atau meminta perbaikan.
 * Akun surveyor terikat ke satu kab/kota (melihat semua klaster di kab/kota itu) atau, untuk akun lama,
 * ke satu kode surveyor (melihat klaster penugasannya).
 * Berkas disimpan di disk privat (storage/app/private/survei) dan hanya dapat diunduh lewat rute terautentikasi.
 */
class UnggahSurveiController extends Controller
{
    private const JENIS = [
        'observasi' => 'Observasi outlet',
        'pedagang' => 'Kuesioner pedagang',
        'konsumen' => 'Kuesioner konsumen',
    ];

    private const EKSTENSI_BERKAS = ['docx', 'doc', 'pdf', 'xlsx', 'xls'];


    private const EKSTENSI_LEMBAR = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    /** Jumlah lembar tiap instrumen (satu halaman = satu lembar, cetak bolak-balik dihitung dua). */
    private const LEMBAR = ['observasi' => 4, 'pedagang' => 6, 'konsumen' => 5];

    // kolom tabel unggahan yang bisa diurutkan => ekspresi SQL
    private const URUT = ['id' => 'u.id', 'surveyor' => 'COALESCE(kb.nama, pu.nama)', 'klaster' => 'u.id_klaster', 'instrumen' => 'u.jenis',
        'kode' => 'u.kode_responden', 'tanggal' => 'u.tanggal_survei', 'status' => 'u.status'];

    public function index(Request $request)
    {
        $p = Auth::user();
        $admin = $p->peran === 'admin';

        $filter = ['kab' => '', 'surveyor' => '', 'status' => '', 'jenis' => ''];
        $kondisi = [];
        $param = [];
        if ($admin) {
            foreach (array_keys($filter) as $k) {
                $filter[$k] = (string) $request->query($k, '');
            }
            if ($filter['kab'] !== '') {
                $kondisi[] = 'COALESCE(k.kode_kab, u.kode_kab) = ?';
                $param[] = $filter['kab'];
            }
            if ($filter['surveyor'] !== '') {
                $kondisi[] = 'u.kode_kab = ?'; // surveyor dibagi per kab/kota; pilihannya nama kab/kota
                $param[] = $filter['surveyor'];
            }
            if (in_array($filter['status'], ['terunggah', 'diterima', 'perbaikan'], true)) {
                $kondisi[] = 'u.status = ?';
                $param[] = $filter['status'];
            }
            if (isset(self::JENIS[$filter['jenis']])) {
                $kondisi[] = 'u.jenis = ?';
                $param[] = $filter['jenis'];
            }
        }
        $where = $kondisi ? 'WHERE '.implode(' AND ', $kondisi) : '';

        $data = [
            'admin' => $admin,
            'jenis' => self::JENIS,
            'jumlahLembar' => self::LEMBAR,
            'mode' => $request->routeIs('unggah.lembar') ? 'lembar' : 'file',
            'filter' => $filter,
        ];

        if ($admin) {
            $tabel = Tabel::pengaturan($request, self::URUT, 'u.id DESC', 'u.id');
            $total = (int) DB::selectOne("SELECT count(*) AS n FROM survei.unggahan u LEFT JOIN survei.klaster k ON k.id_klaster = u.id_klaster {$where}", $param)->n;
            $halaman = Tabel::halaman($request, $total, $tabel['perHalaman']);
            $offset = ($halaman - 1) * $tabel['perHalaman'];
            $data += ['total' => $total, 'halaman' => $halaman] + $tabel;

            $data['unggahan'] = DB::select("
                SELECT u.id, u.lembar, u.id_klaster, u.surveyor_kode, u.jenis, u.kode_responden, u.tanggal_survei, u.nama_asli, u.ukuran,
                       u.catatan, u.status, u.catatan_pemeriksa, u.diunggah_pada, u.diperiksa_pada, u.lintang, u.bujur,
                       kb.nama AS kab, pu.nama AS pengunggah
                FROM survei.unggahan u
                LEFT JOIN survei.klaster k ON k.id_klaster = u.id_klaster
                LEFT JOIN ref.kabkota kb ON kb.kode = COALESCE(k.kode_kab, u.kode_kab)
                LEFT JOIN app.pengguna pu ON pu.id = u.diunggah_oleh
                {$where}
                ORDER BY {$tabel['orderBy']}
                LIMIT {$tabel['perHalaman']} OFFSET {$offset}", $param);

            // titik peta mengikuti filter yang sama untuk semua halaman tabel
            $data['titik'] = DB::select("
                SELECT u.id, u.kode_responden, u.lintang, u.bujur, (u.path LIKE 'survei/dummy/%') AS simulasi, kb.nama AS kab
                FROM survei.unggahan u
                LEFT JOIN survei.klaster k ON k.id_klaster = u.id_klaster
                LEFT JOIN ref.kabkota kb ON kb.kode = COALESCE(k.kode_kab, u.kode_kab)
                ".($where ? $where.' AND' : 'WHERE').' u.lintang IS NOT NULL AND u.bujur IS NOT NULL', $param);

            // titik dari Input survei: koordinat observasi outlet yang formulirnya sudah dimasukkan ke aplikasi.
            // Mengikuti filter kab/kota dan instrumen yang sama; status memakai status PDF observasi klaster itu.
            $data['titikInput'] = [];
            if (! isset(self::JENIS[$filter['jenis']]) || $filter['jenis'] === 'observasi') {
                $kondI = ['i.instrumen = 1', 'i.lintang IS NOT NULL', 'i.bujur IS NOT NULL'];
                $parI = [];
                foreach (['kab', 'surveyor'] as $k) {
                    if ($filter[$k] !== '') {
                        $kondI[] = 'i.kode_kab = ?';
                        $parI[] = $filter[$k];
                    }
                }
                if (in_array($filter['status'], ['terunggah', 'diterima', 'perbaikan'], true)) {
                    // unggahan lama belum menyimpan id_klaster; kode klaster ada di awal nama berkas ("3301-3 Outlet.pdf")
                    $kondI[] = "(SELECT u.status FROM survei.unggahan u WHERE u.jenis = 'observasi' AND (u.id_klaster = i.id_klaster OR u.nama_asli LIKE i.id_klaster || ' %') ORDER BY u.id DESC LIMIT 1) = ?";
                    $parI[] = $filter['status'];
                }
                $data['titikInput'] = DB::select('
                    SELECT i.id, i.kode, i.lintang, i.bujur, kb.nama AS kab,
                           COALESCE(ST_Covers(d.geom, ST_SetSRID(ST_MakePoint(i.bujur::float8, i.lintang::float8), 4326)), false) AS di_desa
                    FROM survei.isian i
                    LEFT JOIN ref.kabkota kb ON kb.kode = i.kode_kab
                    LEFT JOIN ref.desa d ON d.kode = i.kode_desa
                    WHERE '.implode(' AND ', $kondI).' ORDER BY i.id', $parI);
            }

            $data['foto'] = [];
            if ($data['unggahan']) {
                $in = implode(',', array_map(fn ($u) => (int) $u->id, $data['unggahan'])); // bilangan bulat, aman dipakai langsung
                foreach (DB::select("SELECT id, unggahan_id, nama_asli FROM survei.unggahan_foto WHERE unggahan_id IN ({$in}) ORDER BY id") as $f) {
                    $data['foto'][$f->unggahan_id][] = $f;
                }
            }

            $data['kabkota'] = DB::select('SELECT kode, nama FROM ref.kabkota ORDER BY kode');
            $data['ringkas'] = DB::selectOne("
                SELECT count(*) AS total,
                       count(*) FILTER (WHERE status = 'terunggah') AS menunggu,
                       count(*) FILTER (WHERE status = 'diterima') AS diterima,
                       count(*) FILTER (WHERE status = 'perbaikan') AS perbaikan
                FROM survei.unggahan");

            return view('unggah.index', $data);
        }

        $data['namaSurveyor'] = DB::selectOne('SELECT kode, nama FROM survei.surveyor WHERE kode = ?', [$p->surveyor_kode]);
        $data['namaKab'] = $p->kode_kab ? DB::selectOne('SELECT nama FROM ref.kabkota WHERE kode = ?', [$p->kode_kab])?->nama : null;
        $milik = $p->kode_kab ? 'kode_kab = ?' : 'surveyor_kode = ?';
        $pemilik = [$p->kode_kab ?: $p->surveyor_kode];

        if ($data['mode'] === 'lembar') {
            $data['paket'] = DB::select("
                SELECT paket, jenis, min(diunggah_pada) AS diunggah_pada,
                       string_agg(id::text || ':' || lembar || ':' || lower(substring(path from '[^.]+$')), ',' ORDER BY lembar) AS berkas,
                       bool_or(status = 'perbaikan') AS perbaikan, bool_and(status = 'diterima') AS diterima,
                       string_agg(DISTINCT catatan_pemeriksa, '; ') AS catatan_pemeriksa
                FROM survei.unggahan
                WHERE paket IS NOT NULL AND lembar IS NOT NULL AND {$milik}
                GROUP BY paket, jenis
                ORDER BY min(id)", $pemilik);
        } else {
            // satu baris tabel = satu kiriman, berisi paling banyak satu berkas per instrumen
            $data['kiriman'] = [];
            foreach (DB::select("
                SELECT paket, id, jenis, status, nama_asli, lower(substring(path from '[^.]+$')) AS tipe, diunggah_pada, catatan_pemeriksa
                FROM survei.unggahan
                WHERE paket IS NOT NULL AND lembar IS NULL AND {$milik}
                ORDER BY id", $pemilik) as $r) {
                $data['kiriman'][$r->paket][$r->jenis] = $r;
            }
        }

        return view('unggah.index', $data);
    }

    /** Halaman tambah per file: satu isian berkas untuk tiap instrumen. */
    public function tambah()
    {
        return view('unggah.isi_file', ['jenis' => self::JENIS, 'paket' => null, 'lama' => []]);
    }

    public function edit(string $paket)
    {
        return view('unggah.isi_file', ['jenis' => self::JENIS, 'paket' => $paket, 'lama' => array_column($this->ambilPaket($paket, true), null, 'jenis')]);
    }

    /** Unggah per file: kiriman baru berisi satu sampai tiga berkas instrumen. */
    public function simpan(Request $request)
    {
        $kiriman = $this->periksaBerkas($request);
        if (! $this->simpanBerkas($kiriman, Str::uuid()->toString(), [])) {
            return back()->withErrors(['berkas' => 'Unggahan gagal disimpan. Coba lagi; bila berulang, hubungi admin.']);
        }

        return redirect()->route('unggah')->with('info', count($kiriman).' berkas instrumen tersimpan.');
    }

    /** Ganti berkas instrumen tertentu atau isi yang masih kosong; yang tidak dipilih tetap. */
    public function ubah(Request $request, string $paket)
    {
        $lama = array_column($this->ambilPaket($paket, true), null, 'jenis');
        $kiriman = $this->periksaBerkas($request);
        foreach (array_keys($kiriman) as $jenis) {
            if (isset($lama[$jenis]) && $lama[$jenis]->status === 'diterima') {
                return back()->withErrors(['berkas' => self::JENIS[$jenis].' sudah diterima admin dan tidak dapat diganti.']);
            }
        }
        if (! $this->simpanBerkas($kiriman, $paket, $lama)) {
            return back()->withErrors(['berkas' => 'Perubahan gagal disimpan. Coba lagi; bila berulang, hubungi admin.']);
        }

        return redirect()->route('unggah')->with('info', 'Perubahan tersimpan.');
    }

    public function hapus(string $paket)
    {
        return $this->hapusKiriman($this->ambilPaket($paket, true), 'unggah');
    }

    /** Berkas yang dipilih, terurut per instrumen: ['observasi' => UploadedFile, ...]. */
    private function periksaBerkas(Request $request): array
    {
        $request->validate([
            'berkas' => ['required', 'array:'.implode(',', array_keys(self::JENIS))],
            'berkas.*' => ['file', 'mimes:docx,doc,pdf,xlsx,xls', 'max:20480'],
        ], [
            'berkas.required' => 'Pilih berkas untuk minimal satu instrumen.',
            'berkas.array' => 'Instrumen tidak dikenal.',
            'berkas.*.mimes' => 'Berkas instrumen harus berformat .docx, .doc, .pdf, .xlsx, atau .xls.',
            'berkas.*.max' => 'Ukuran tiap berkas instrumen maksimal 20 MB.',
            'berkas.*.uploaded' => 'Salah satu berkas gagal diunggah. Ukurannya mungkin melebihi batas server.',
        ]);

        return array_filter(array_merge(array_fill_keys(array_keys(self::JENIS), null), $request->file('berkas')));
    }

    /** Simpan berkas ke dalam satu kiriman; baris lama diperbarui dan diperiksa ulang. */
    private function simpanBerkas(array $kiriman, string $paket, array $lama): bool
    {
        $p = Auth::user();
        $disk = Storage::disk('local');
        $dir = 'survei/file/'.($p->kode_kab ?: $p->surveyor_kode);
        $tersimpan = [];
        $diganti = [];

        try {
            $baris = [];
            foreach ($kiriman as $jenis => $f) {
                $path = $disk->putFileAs($dir, $f, $this->namaAman($f, self::EKSTENSI_BERKAS));
                $tersimpan[] = $path;
                $baris[$jenis] = ['nama_asli' => $this->namaTampil($f->getClientOriginalName()), 'path' => $path, 'ukuran' => $f->getSize(), 'diunggah_oleh' => $p->id];
            }
            Audit::jalankan(function () use ($baris, $paket, $lama, $p, &$diganti) {
                foreach ($baris as $jenis => $berkas) {
                    if (isset($lama[$jenis])) {
                        $diganti[] = $lama[$jenis]->path;
                        DB::table('survei.unggahan')->where('id', $lama[$jenis]->id)->update($berkas + [
                            'diunggah_pada' => DB::raw('now()'), 'status' => 'terunggah', 'catatan_pemeriksa' => null, 'diperiksa_oleh' => null, 'diperiksa_pada' => null,
                        ]);
                    } else {
                        DB::table('survei.unggahan')->insert($berkas + [
                            'paket' => $paket, 'jenis' => $jenis, 'kode_kab' => $p->kode_kab, 'surveyor_kode' => $p->surveyor_kode,
                        ]);
                    }
                }
            });
        } catch (\Throwable $e) {
            report($e);
            if ($tersimpan) {
                $disk->delete($tersimpan);
            }

            return false;
        }
        $disk->delete($diganti);

        return true;
    }
    /** Halaman tambah instrumen: pilih instrumen, lalu muncul isian berkas sebanyak lembarnya. */
    public function tambahLembar()
    {
        return view('unggah.tambah', ['jenis' => self::JENIS, 'jumlahLembar' => self::LEMBAR]);
    }

    /** Unggah per lembar: pilih instrumen, kirim semua lembarnya sekaligus. */
    public function simpanLembar(Request $request)
    {
        $p = Auth::user();

        $data = $request->validate([
            'jenis' => ['required', 'in:observasi,pedagang,konsumen'],
            'lembar' => ['required', 'array'],
            'lembar.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'jenis.required' => 'Pilih instrumen.',
            'jenis.in' => 'Instrumen tidak dikenal.',
            'lembar.required' => 'Pilih berkas untuk setiap lembar.',
            'lembar.*.mimes' => 'Setiap lembar harus berupa foto JPG, PNG, WebP, atau PDF.',
            'lembar.*.max' => 'Setiap lembar maksimal 5 MB.',
            'lembar.*.uploaded' => 'Salah satu lembar gagal diunggah. Ukuran total kiriman mungkin melebihi batas server.',
        ]);

        $jumlah = self::LEMBAR[$data['jenis']];
        $kiriman = $request->file('lembar');
        ksort($kiriman);
        if (array_keys($kiriman) !== range(1, $jumlah)) {
            return back()->withErrors(['lembar' => "Instrumen ini terdiri dari {$jumlah} lembar; pilih berkas untuk semuanya."])->withInput();
        }

        $disk = Storage::disk('local');
        $dir = 'survei/lembar/'.($p->kode_kab ?: $p->surveyor_kode);
        $paket = Str::uuid()->toString();
        $tersimpan = [];

        try {
            $baris = [];
            foreach ($kiriman as $n => $f) {
                $path = $disk->putFileAs($dir, $f, $this->namaAman($f, self::EKSTENSI_LEMBAR));
                $tersimpan[] = $path;
                $baris[] = [
                    'paket' => $paket, 'jenis' => $data['jenis'], 'lembar' => $n,
                    'kode_kab' => $p->kode_kab, 'surveyor_kode' => $p->surveyor_kode, 'diunggah_oleh' => $p->id,
                    'nama_asli' => $this->namaTampil($f->getClientOriginalName()), 'path' => $path, 'ukuran' => $f->getSize(),
                ];
            }
            Audit::jalankan(fn () => DB::table('survei.unggahan')->insert($baris));
        } catch (\Throwable $e) {
            report($e);
            if ($tersimpan) {
                $disk->delete($tersimpan);
            }

            return back()->withErrors(['lembar' => 'Unggahan gagal disimpan. Coba lagi; bila berulang, hubungi admin.'])->withInput();
        }

        return redirect()->route('unggah.lembar')->with('info', self::JENIS[$data['jenis']]." tersimpan ({$jumlah} lembar).");
    }

    public function editPaket(string $paket)
    {
        $baris = $this->ambilPaket($paket);
        $jenis = $baris[0]->jenis;

        return view('unggah.ubah', [
            'paket' => $paket,
            'baris' => $baris,
            'label' => self::JENIS[$jenis],
            'nomor' => array_search($jenis, array_keys(self::JENIS)) + 1,
        ]);
    }

    /** Ganti berkas lembar tertentu; lembar yang tidak dipilih tetap. Yang diganti diperiksa ulang. */
    public function ubahPaket(Request $request, string $paket)
    {
        $p = Auth::user();
        $lama = array_column($this->ambilPaket($paket), null, 'lembar');

        $request->validate([
            'lembar' => ['required', 'array'],
            'lembar.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'lembar.required' => 'Pilih berkas pengganti untuk minimal satu lembar.',
            'lembar.*.mimes' => 'Setiap lembar harus berupa foto JPG, PNG, WebP, atau PDF.',
            'lembar.*.max' => 'Setiap lembar maksimal 5 MB.',
            'lembar.*.uploaded' => 'Salah satu lembar gagal diunggah. Ukuran total kiriman mungkin melebihi batas server.',
        ]);
        $kiriman = $request->file('lembar');
        ksort($kiriman);
        foreach (array_keys($kiriman) as $n) {
            if (! isset($lama[$n])) {
                return back()->withErrors(['lembar' => "Instrumen ini tidak punya lembar {$n}."]);
            }
            if ($lama[$n]->status === 'diterima') {
                return back()->withErrors(['lembar' => "Lembar {$n} sudah diterima admin dan tidak dapat diganti."]);
            }
        }

        $disk = Storage::disk('local');
        $dir = 'survei/lembar/'.($p->kode_kab ?: $p->surveyor_kode);
        $tersimpan = [];
        $diganti = [];

        try {
            $baru = [];
            foreach ($kiriman as $n => $f) {
                $path = $disk->putFileAs($dir, $f, $this->namaAman($f, self::EKSTENSI_LEMBAR));
                $tersimpan[] = $path;
                $diganti[] = $lama[$n]->path;
                $baru[$lama[$n]->id] = ['nama_asli' => $this->namaTampil($f->getClientOriginalName()), 'path' => $path, 'ukuran' => $f->getSize()];
            }
            Audit::jalankan(function () use ($baru, $p) {
                foreach ($baru as $id => $berkas) {
                    DB::table('survei.unggahan')->where('id', $id)->update($berkas + [
                        'diunggah_oleh' => $p->id, 'diunggah_pada' => DB::raw('now()'),
                        'status' => 'terunggah', 'catatan_pemeriksa' => null, 'diperiksa_oleh' => null, 'diperiksa_pada' => null,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            report($e);
            if ($tersimpan) {
                $disk->delete($tersimpan);
            }

            return back()->withErrors(['lembar' => 'Perubahan gagal disimpan. Coba lagi; bila berulang, hubungi admin.']);
        }
        $disk->delete($diganti);

        return redirect()->route('unggah.lembar')->with('info', 'Lembar '.implode(', ', array_keys($kiriman)).' diganti.');
    }

    /** Hapus satu paket unggah per lembar beserta semua berkasnya. */
    public function hapusPaket(string $paket)
    {
        return $this->hapusKiriman($this->ambilPaket($paket), 'unggah.lembar');
    }

    private function hapusKiriman(array $baris, string $tujuan)
    {
        foreach ($baris as $r) {
            if ($r->status === 'diterima') {
                return back()->withErrors(['status' => 'Instrumen yang sudah diterima tidak dapat dihapus. Hubungi admin bila ada kesalahan.']);
            }
        }

        Audit::jalankan(fn () => DB::table('survei.unggahan')->whereIn('id', array_column($baris, 'id'))->delete());
        Storage::disk('local')->delete(array_column($baris, 'path'));

        return redirect()->route($tujuan)->with('info', 'Instrumen dihapus.');
    }
    public function berkas(int $id)
    {
        $u = $this->ambilBoleh($id);
        $nama = $u->nama_asli;
        if ($u->lembar) {
            $nama = preg_replace('/[^A-Za-z0-9-]+/', '_', (string) ($u->kode_responden ?: $u->kode_kab ?: $u->id)).'_'.$u->jenis.'_lembar'.$u->lembar.'.'.pathinfo($u->path, PATHINFO_EXTENSION);
        }

        return Storage::disk('local')->download($u->path, $nama);
    }

    /** Tampilkan lembar (foto atau PDF) di peramban tanpa mengunduhnya. */
    public function lihat(int $id)
    {
        $u = $this->ambilBoleh($id);
        abort_unless(in_array(strtolower(pathinfo($u->path, PATHINFO_EXTENSION)), self::EKSTENSI_LEMBAR, true), 404);
        abort_if(! Storage::disk('local')->exists($u->path), 404);

        return Storage::disk('local')->response($u->path, basename($u->path), ['Content-Disposition' => 'inline', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function foto(int $id)
    {
        $f = DB::selectOne('SELECT f.path, f.nama_asli, u.surveyor_kode, k.kode_kab FROM survei.unggahan_foto f
            JOIN survei.unggahan u ON u.id = f.unggahan_id JOIN survei.klaster k ON k.id_klaster = u.id_klaster WHERE f.id = ?', [$id]);
        abort_if(! $f, 404);
        $this->pastikanBoleh($f->surveyor_kode, $f->kode_kab);
        abort_if(! Storage::disk('local')->exists($f->path), 404);

        return Storage::disk('local')->response($f->path, $f->nama_asli, ['Content-Disposition' => 'inline']);
    }

    public function periksa(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', 'in:diterima,perbaikan'],
            'catatan_pemeriksa' => ['nullable', 'required_if:status,perbaikan', 'string', 'max:500'],
        ], [
            'status.required' => 'Pilih hasil pemeriksaan.',
            'status.in' => 'Hasil pemeriksaan tidak dikenal.',
            'catatan_pemeriksa.required_if' => 'Tuliskan bagian yang perlu diperbaiki.',
            'catatan_pemeriksa.max' => 'Catatan pemeriksa maksimal 500 karakter.',
        ]);

        $ada = DB::selectOne('SELECT id FROM survei.unggahan WHERE id = ?', [$id]);
        abort_if(! $ada, 404);

        Audit::jalankan(fn () => DB::update(
            'UPDATE survei.unggahan SET status = ?, catatan_pemeriksa = ?, diperiksa_oleh = ?, diperiksa_pada = now() WHERE id = ?',
            [$data['status'], ($data['catatan_pemeriksa'] ?? '') !== '' ? $data['catatan_pemeriksa'] : null, Auth::id(), $id]
        ));

        return back()->with('info', "Unggahan #{$id} ditandai ".($data['status'] === 'diterima' ? 'diterima' : 'perlu perbaikan').'.');
    }

    /** Semua baris satu kiriman (per lembar atau per file), setelah dipastikan milik akun ini. */
    private function ambilPaket(string $paket, bool $perFile = false): array
    {
        $baris = DB::select('SELECT id, jenis, lembar, status, path, nama_asli, surveyor_kode, kode_kab FROM survei.unggahan
            WHERE paket = ? AND lembar IS '.($perFile ? '' : 'NOT ').'NULL ORDER BY lembar, id', [$paket]);
        abort_if(! $baris, 404);
        $this->pastikanBoleh($baris[0]->surveyor_kode, $baris[0]->kode_kab);

        return $baris;
    }

    private function ambilBoleh(int $id): object
    {
        $u = DB::selectOne('SELECT u.id, u.surveyor_kode, u.path, u.nama_asli, u.status, u.lembar, u.jenis, u.kode_responden, COALESCE(k.kode_kab, u.kode_kab) AS kode_kab
            FROM survei.unggahan u LEFT JOIN survei.klaster k ON k.id_klaster = u.id_klaster WHERE u.id = ?', [$id]);
        abort_if(! $u, 404);
        $this->pastikanBoleh($u->surveyor_kode, $u->kode_kab);

        return $u;
    }

    /** Admin boleh semua; surveyor hanya unggahan miliknya. */
    private function pastikanBoleh(?string $surveyorKode, ?string $kodeKab): void
    {
        if (Auth::user()->peran !== 'admin' && ! $this->milikSaya($surveyorKode, $kodeKab)) {
            abort(403, 'Anda tidak memiliki hak untuk membuka berkas ini.');
        }
    }

    /** Akun kab/kota: seluruh isi kab/kotanya. Akun berkode surveyor: penugasannya sendiri. */
    private function milikSaya(?string $surveyorKode, ?string $kodeKab): bool
    {
        $p = Auth::user();
        if ($p->kode_kab) {
            return $kodeKab === $p->kode_kab;
        }

        return $p->surveyor_kode !== null && $surveyorKode === $p->surveyor_kode;
    }

    /** Nama berkas di disk: acak, dengan ekstensi dari daftar putih (bukan dari nama asli mentah). */
    private function namaAman(\Illuminate\Http\UploadedFile $f, array $boleh): string
    {
        $ext = strtolower($f->getClientOriginalExtension());
        if (! in_array($ext, $boleh, true)) {
            $ext = strtolower((string) $f->guessExtension());
        }
        if (! in_array($ext, $boleh, true)) {
            $ext = $boleh[0];
        }

        return Str::uuid()->toString().'.'.$ext;
    }

    /** Nama berkas yang ditampilkan: tanpa jalur dan dibatasi panjangnya. */
    private function namaTampil(string $nama): string
    {
        return Str::limit(basename(str_replace('\\', '/', $nama)), 150, '');
    }
}
