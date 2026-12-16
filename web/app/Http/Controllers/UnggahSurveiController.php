<?php

namespace App\Http\Controllers;

use App\Support\Audit;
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

    private const EKSTENSI_FOTO = ['jpg', 'jpeg', 'png', 'webp'];

    private const EKSTENSI_LEMBAR = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    /** Jumlah lembar tiap instrumen (satu halaman = satu lembar, cetak bolak-balik dihitung dua). */
    private const LEMBAR = ['observasi' => 4, 'pedagang' => 6, 'konsumen' => 5];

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
                $kondisi[] = 'k.kode_kab = ?';
                $param[] = $filter['kab'];
            }
            if ($filter['surveyor'] !== '') {
                $kondisi[] = 'u.surveyor_kode = ?';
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
        } elseif ($p->kode_kab) {
            $kondisi[] = 'k.kode_kab = ?';
            $param[] = $p->kode_kab;
        } else {
            $kondisi[] = 'u.surveyor_kode = ?';
            $param[] = $p->surveyor_kode;
        }
        $where = $kondisi ? 'WHERE '.implode(' AND ', $kondisi) : '';

        $unggahan = DB::select("
            SELECT u.id, u.lembar, u.id_klaster, u.surveyor_kode, u.jenis, u.kode_responden, u.tanggal_survei, u.nama_asli, u.ukuran,
                   u.catatan, u.status, u.catatan_pemeriksa, u.diunggah_pada, u.diperiksa_pada,
                   kb.nama AS kab, s.nama AS nama_surveyor, pu.nama AS pengunggah
            FROM survei.unggahan u
            JOIN survei.klaster k ON k.id_klaster = u.id_klaster
            JOIN ref.kabkota kb ON kb.kode = k.kode_kab
            LEFT JOIN survei.surveyor s ON s.kode = u.surveyor_kode
            LEFT JOIN app.pengguna pu ON pu.id = u.diunggah_oleh
            {$where}
            ORDER BY u.id DESC
            LIMIT 300", $param);

        $foto = [];
        if ($unggahan) {
            $ids = array_map(fn ($u) => (int) $u->id, $unggahan);
            $in = implode(',', $ids); // bilangan bulat hasil cast, aman dipakai langsung
            foreach (DB::select("SELECT id, unggahan_id, nama_asli FROM survei.unggahan_foto WHERE unggahan_id IN ({$in}) ORDER BY id") as $f) {
                $foto[$f->unggahan_id][] = $f;
            }
        }

        $data = [
            'admin' => $admin,
            'unggahan' => $unggahan,
            'foto' => $foto,
            'jenis' => self::JENIS,
            'jumlahLembar' => self::LEMBAR,
            'mode' => $request->routeIs('unggah.lembar') ? 'lembar' : 'file',
            'filter' => $filter,
        ];

        if ($admin) {
            $data['kabkota'] = DB::select('SELECT kode, nama FROM ref.kabkota ORDER BY kode');
            $data['surveyor'] = DB::select('SELECT kode, nama FROM survei.surveyor ORDER BY kode');
            $data['ringkas'] = DB::selectOne("
                SELECT count(*) AS total,
                       count(*) FILTER (WHERE status = 'terunggah') AS menunggu,
                       count(*) FILTER (WHERE status = 'diterima') AS diterima,
                       count(*) FILTER (WHERE status = 'perbaikan') AS perbaikan
                FROM survei.unggahan");
        } else {
            $milik = $p->kode_kab ? 'k.kode_kab = ?' : 'k.surveyor_kode = ?';
            $data['klaster'] = DB::select("
                SELECT k.id_klaster, kb.nama AS kab, d.nama AS desa, k.outlet_target, k.konsumen_target,
                       count(DISTINCT u.kode_responden) FILTER (WHERE u.jenis = 'observasi') AS n_observasi,
                       count(DISTINCT u.kode_responden) FILTER (WHERE u.jenis = 'pedagang') AS n_pedagang,
                       count(DISTINCT u.kode_responden) FILTER (WHERE u.jenis = 'konsumen') AS n_konsumen
                FROM survei.klaster k
                JOIN ref.kabkota kb ON kb.kode = k.kode_kab
                LEFT JOIN ref.desa d ON d.kode = CASE WHEN k.desa_cadangan_dipakai THEN k.kode_desa_cadangan ELSE k.kode_desa END
                LEFT JOIN ({$this->sqlLengkap()}) u ON u.id_klaster = k.id_klaster
                WHERE {$milik}
                GROUP BY k.id_klaster, kb.nama, d.nama, k.outlet_target, k.konsumen_target, k.kode_kab, k.nomor
                ORDER BY k.kode_kab, k.nomor", [$p->kode_kab ?: $p->surveyor_kode]);
            $data['namaSurveyor'] = DB::selectOne('SELECT kode, nama FROM survei.surveyor WHERE kode = ?', [$p->surveyor_kode]);
            $data['namaKab'] = $p->kode_kab ? DB::selectOne('SELECT nama FROM ref.kabkota WHERE kode = ?', [$p->kode_kab])?->nama : null;
            if ($data['mode'] === 'lembar') {
                $data['kelengkapan'] = DB::select("
                    SELECT u.id_klaster, u.jenis, u.kode_responden, string_agg(u.lembar::text, ',' ORDER BY u.lembar) AS ada,
                           count(*) FILTER (WHERE u.status = 'perbaikan') AS perbaikan
                    FROM survei.unggahan u JOIN survei.klaster k ON k.id_klaster = u.id_klaster
                    WHERE u.lembar IS NOT NULL AND {$milik}
                    GROUP BY u.id_klaster, u.jenis, u.kode_responden
                    ORDER BY u.id_klaster, u.kode_responden, u.jenis", [$p->kode_kab ?: $p->surveyor_kode]);
            }
        }

        return view('unggah.index', $data);
    }

    public function simpan(Request $request)
    {
        $p = Auth::user();

        $data = $request->validate([
            'id_klaster' => ['required', 'string', 'max:10'],
            'jenis' => ['required', 'in:observasi,pedagang,konsumen'],
            'kode_responden' => ['required', 'string', 'max:30'],
            'tanggal_survei' => ['required', 'date', 'after_or_equal:2026-01-01', 'before_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'berkas' => ['required', 'file', 'mimes:docx,doc,pdf,xlsx,xls', 'max:8192'],
            'foto' => ['required', 'array', 'min:1', 'max:5'],
            'foto.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'id_klaster.required' => 'Pilih klaster.',
            'jenis.required' => 'Pilih jenis instrumen.',
            'jenis.in' => 'Jenis instrumen tidak dikenal.',
            'kode_responden.required' => 'Isi kode outlet atau nomor responden.',
            'kode_responden.max' => 'Kode outlet/responden maksimal 30 karakter.',
            'tanggal_survei.required' => 'Isi tanggal survei.',
            'tanggal_survei.date' => 'Format tanggal survei tidak benar.',
            'tanggal_survei.after_or_equal' => 'Tanggal survei tidak boleh sebelum 1 Januari 2026.',
            'tanggal_survei.before_or_equal' => 'Tanggal survei tidak boleh di masa depan.',
            'catatan.max' => 'Catatan maksimal 1.000 karakter.',
            'berkas.required' => 'Pilih berkas instrumen yang sudah diisi.',
            'berkas.mimes' => 'Berkas instrumen harus berformat .docx, .doc, .pdf, .xlsx, atau .xls.',
            'berkas.max' => 'Ukuran berkas instrumen maksimal 8 MB.',
            'berkas.uploaded' => 'Berkas instrumen gagal diunggah. Ukuran total kiriman mungkin melebihi batas server (40 MB).',
            'foto.required' => 'Lampirkan minimal satu foto bukti.',
            'foto.min' => 'Lampirkan minimal satu foto bukti.',
            'foto.max' => 'Foto bukti maksimal 5 berkas.',
            'foto.*.image' => 'Foto bukti harus berupa gambar.',
            'foto.*.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WebP.',
            'foto.*.max' => 'Setiap foto maksimal 5 MB.',
            'foto.*.uploaded' => 'Salah satu foto gagal diunggah. Ukuran total kiriman mungkin melebihi batas server (40 MB).',
        ]);

        // Klaster harus berada di kab/kota akun ini (atau penugasan surveyor ini)
        $klaster = DB::selectOne('SELECT id_klaster, kode_kab, surveyor_kode FROM survei.klaster WHERE id_klaster = ?', [$data['id_klaster']]);
        if (! $klaster || ! $this->milikSaya($klaster->surveyor_kode, $klaster->kode_kab)) {
            return back()->withErrors(['id_klaster' => 'Klaster tersebut bukan penugasan Anda.'])->withInput();
        }

        $kode = trim($data['kode_responden']);
        if ($data['jenis'] !== 'konsumen' && ! preg_match('/^'.preg_quote($klaster->id_klaster, '/').'-\d{1,2}$/', $kode)) {
            return back()->withErrors(['kode_responden' => "Kode outlet harus berformat {$klaster->id_klaster}-01, {$klaster->id_klaster}-02, dan seterusnya."])->withInput();
        }

        $disk = Storage::disk('local');
        $dir = 'survei/'.$klaster->id_klaster;
        $tersimpan = [];

        try {
            $berkas = $request->file('berkas');
            $pathBerkas = $disk->putFileAs($dir, $berkas, $this->namaAman($berkas, self::EKSTENSI_BERKAS));
            $tersimpan[] = $pathBerkas;

            $daftarFoto = [];
            foreach ($request->file('foto') as $f) {
                $pathFoto = $disk->putFileAs($dir.'/foto', $f, $this->namaAman($f, self::EKSTENSI_FOTO));
                $tersimpan[] = $pathFoto;
                $daftarFoto[] = ['nama_asli' => $this->namaTampil($f->getClientOriginalName()), 'path' => $pathFoto, 'ukuran' => $f->getSize()];
            }

            $surveyorKode = $p->surveyor_kode ?: $klaster->surveyor_kode;
            $id = Audit::jalankan(function () use ($data, $kode, $p, $surveyorKode, $berkas, $pathBerkas, $daftarFoto) {
                $id = DB::table('survei.unggahan')->insertGetId([
                    'id_klaster' => $data['id_klaster'],
                    'surveyor_kode' => $surveyorKode,
                    'jenis' => $data['jenis'],
                    'kode_responden' => $kode,
                    'tanggal_survei' => $data['tanggal_survei'],
                    'nama_asli' => $this->namaTampil($berkas->getClientOriginalName()),
                    'path' => $pathBerkas,
                    'ukuran' => $berkas->getSize(),
                    'catatan' => ($data['catatan'] ?? '') !== '' ? $data['catatan'] : null,
                    'diunggah_oleh' => $p->id,
                ]);
                foreach ($daftarFoto as $f) {
                    DB::table('survei.unggahan_foto')->insert($f + ['unggahan_id' => $id]);
                }

                return $id;
            });
        } catch (\Throwable $e) {
            report($e);
            if ($tersimpan) {
                $disk->delete($tersimpan);
            }

            return back()->withErrors(['berkas' => 'Unggahan gagal disimpan. Coba lagi; bila berulang, hubungi admin.'])->withInput();
        }

        return redirect()->route('unggah')->with('info', 'Unggahan #'.$id.' tersimpan ('.self::JENIS[$data['jenis']].', '.$kode.'). Admin akan memeriksanya.');
    }

    /** Unggah per lembar: foto/pindaian tiap lembar, boleh sebagian dulu; nomor yang diunggah ulang diganti. */
    public function simpanLembar(Request $request)
    {
        $p = Auth::user();

        $data = $request->validate([
            'id_klaster' => ['required', 'string', 'max:10'],
            'jenis' => ['required', 'in:observasi,pedagang,konsumen'],
            'kode_responden' => ['required', 'string', 'max:30'],
            'tanggal_survei' => ['required', 'date', 'after_or_equal:2026-01-01', 'before_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'lembar' => ['required', 'array', 'min:1'],
            'lembar.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'foto' => ['nullable', 'array', 'max:5'],
            'foto.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'id_klaster.required' => 'Pilih klaster.',
            'jenis.required' => 'Pilih jenis instrumen.',
            'jenis.in' => 'Jenis instrumen tidak dikenal.',
            'kode_responden.required' => 'Isi kode outlet atau nomor responden.',
            'kode_responden.max' => 'Kode outlet/responden maksimal 30 karakter.',
            'tanggal_survei.required' => 'Isi tanggal survei.',
            'tanggal_survei.date' => 'Format tanggal survei tidak benar.',
            'tanggal_survei.after_or_equal' => 'Tanggal survei tidak boleh sebelum 1 Januari 2026.',
            'tanggal_survei.before_or_equal' => 'Tanggal survei tidak boleh di masa depan.',
            'catatan.max' => 'Catatan maksimal 1.000 karakter.',
            'lembar.required' => 'Pilih berkas untuk minimal satu lembar.',
            'lembar.*.mimes' => 'Setiap lembar harus berupa foto JPG, PNG, WebP, atau PDF.',
            'lembar.*.max' => 'Setiap lembar maksimal 5 MB.',
            'lembar.*.uploaded' => 'Salah satu lembar gagal diunggah. Ukuran total kiriman mungkin melebihi batas server (40 MB).',
            'foto.max' => 'Foto bukti maksimal 5 berkas.',
            'foto.*.image' => 'Foto bukti harus berupa gambar.',
            'foto.*.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WebP.',
            'foto.*.max' => 'Setiap foto maksimal 5 MB.',
            'foto.*.uploaded' => 'Salah satu foto gagal diunggah. Ukuran total kiriman mungkin melebihi batas server (40 MB).',
        ]);
        $ingat = $request->only('id_klaster', 'jenis', 'kode_responden', 'tanggal_survei');

        $klaster = DB::selectOne('SELECT id_klaster, kode_kab, surveyor_kode FROM survei.klaster WHERE id_klaster = ?', [$data['id_klaster']]);
        if (! $klaster || ! $this->milikSaya($klaster->surveyor_kode, $klaster->kode_kab)) {
            return back()->withErrors(['id_klaster' => 'Klaster tersebut bukan penugasan Anda.'])->withInput();
        }
        $kode = trim($data['kode_responden']);
        if ($data['jenis'] !== 'konsumen' && ! preg_match('/^'.preg_quote($klaster->id_klaster, '/').'-\d{1,2}$/', $kode)) {
            return back()->withErrors(['kode_responden' => "Kode outlet harus berformat {$klaster->id_klaster}-01, {$klaster->id_klaster}-02, dan seterusnya."])->withInput();
        }

        $jumlah = self::LEMBAR[$data['jenis']];
        $kiriman = $request->file('lembar');
        ksort($kiriman);
        foreach (array_keys($kiriman) as $n) {
            if (! ctype_digit((string) $n) || $n < 1 || $n > $jumlah) {
                return back()->withErrors(['lembar' => "Instrumen ini hanya punya lembar 1 sampai {$jumlah}."])->withInput();
            }
        }

        $kunci = [$klaster->id_klaster, $data['jenis'], $kode];
        $lama = [];
        foreach (DB::select('SELECT id, lembar, status, path FROM survei.unggahan WHERE id_klaster = ? AND jenis = ? AND kode_responden = ? AND lembar IS NOT NULL', $kunci) as $r) {
            $lama[(int) $r->lembar] = $r;
        }
        foreach (array_keys($kiriman) as $n) {
            if (isset($lama[$n]) && $lama[$n]->status === 'diterima') {
                return back()->withErrors(['lembar' => "Lembar {$n} sudah diterima admin dan tidak dapat diganti."])->withInput();
            }
        }
        $adaFoto = DB::selectOne('SELECT 1 AS ada FROM survei.unggahan_foto f JOIN survei.unggahan u ON u.id = f.unggahan_id WHERE u.id_klaster = ? AND u.jenis = ? AND u.kode_responden = ? LIMIT 1', $kunci);
        if (! $adaFoto && ! $request->file('foto')) {
            return back()->withErrors(['foto' => 'Lampirkan minimal satu foto bukti pada unggahan pertama untuk kode ini.'])->withInput();
        }

        $disk = Storage::disk('local');
        $dir = 'survei/'.$klaster->id_klaster;
        $tersimpan = [];
        $diganti = [];

        try {
            $lembar = [];
            foreach ($kiriman as $n => $f) {
                $path = $disk->putFileAs($dir.'/lembar', $f, $this->namaAman($f, self::EKSTENSI_LEMBAR));
                $tersimpan[] = $path;
                $lembar[(int) $n] = ['nama_asli' => $this->namaTampil($f->getClientOriginalName()), 'path' => $path, 'ukuran' => $f->getSize()];
            }
            $daftarFoto = [];
            foreach ($request->file('foto') ?? [] as $f) {
                $pathFoto = $disk->putFileAs($dir.'/foto', $f, $this->namaAman($f, self::EKSTENSI_FOTO));
                $tersimpan[] = $pathFoto;
                $daftarFoto[] = ['nama_asli' => $this->namaTampil($f->getClientOriginalName()), 'path' => $pathFoto, 'ukuran' => $f->getSize()];
            }

            $surveyorKode = $p->surveyor_kode ?: $klaster->surveyor_kode;
            Audit::jalankan(function () use ($data, $kode, $p, $surveyorKode, $lembar, $lama, $daftarFoto, &$diganti) {
                $pertama = null;
                foreach ($lembar as $n => $berkas) {
                    $isi = $berkas + [
                        'surveyor_kode' => $surveyorKode,
                        'tanggal_survei' => $data['tanggal_survei'],
                        'catatan' => ($data['catatan'] ?? '') !== '' ? $data['catatan'] : null,
                        'diunggah_oleh' => $p->id,
                    ];
                    if (isset($lama[$n])) {
                        $id = $lama[$n]->id;
                        DB::table('survei.unggahan')->where('id', $id)->update($isi + [
                            'status' => 'terunggah', 'catatan_pemeriksa' => null, 'diperiksa_oleh' => null, 'diperiksa_pada' => null, 'diunggah_pada' => now(),
                        ]);
                        $diganti[] = $lama[$n]->path;
                    } else {
                        $id = DB::table('survei.unggahan')->insertGetId($isi + [
                            'id_klaster' => $data['id_klaster'], 'jenis' => $data['jenis'], 'kode_responden' => $kode, 'lembar' => $n,
                        ]);
                    }
                    $pertama ??= $id;
                }
                foreach ($daftarFoto as $f) {
                    DB::table('survei.unggahan_foto')->insert($f + ['unggahan_id' => $pertama]);
                }
            });
        } catch (\Throwable $e) {
            report($e);
            if ($tersimpan) {
                $disk->delete($tersimpan);
            }

            return back()->withErrors(['lembar' => 'Unggahan gagal disimpan. Coba lagi; bila berulang, hubungi admin.'])->withInput();
        }
        if ($diganti) {
            $disk->delete($diganti);
        }

        $kurang = array_diff(range(1, $jumlah), array_keys($lembar + $lama));
        $pesan = 'Lembar '.implode(', ', array_keys($lembar)).' tersimpan ('.self::JENIS[$data['jenis']].', '.$kode.'). '
            .($kurang ? 'Belum lengkap: lembar '.implode(', ', $kurang).'.' : "Lengkap {$jumlah} lembar.");

        return redirect()->route('unggah.lembar')->with('info', $pesan)->withInput($ingat);
    }

    public function berkas(int $id)
    {
        $u = $this->ambilBoleh($id);
        $nama = $u->nama_asli;
        if ($u->lembar) {
            $nama = preg_replace('/[^A-Za-z0-9-]+/', '_', $u->kode_responden).'_'.$u->jenis.'_lembar'.$u->lembar.'.'.pathinfo($u->path, PATHINFO_EXTENSION);
        }

        return Storage::disk('local')->download($u->path, $nama);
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

    public function hapus(int $id)
    {
        $u = $this->ambilBoleh($id);
        if ($u->status === 'diterima') {
            return back()->withErrors(['status' => 'Unggahan yang sudah diterima tidak dapat dihapus. Hubungi admin bila ada kesalahan.']);
        }

        $path = [$u->path];
        foreach (DB::select('SELECT path FROM survei.unggahan_foto WHERE unggahan_id = ?', [$id]) as $f) {
            $path[] = $f->path;
        }
        Audit::jalankan(fn () => DB::delete('DELETE FROM survei.unggahan WHERE id = ?', [$id])); // foto ikut terhapus (cascade)
        Storage::disk('local')->delete($path);

        return redirect()->route($u->lembar ? 'unggah.lembar' : 'unggah')->with('info', "Unggahan #{$id} dihapus.");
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

    private function ambilBoleh(int $id): object
    {
        $u = DB::selectOne('SELECT u.id, u.surveyor_kode, u.path, u.nama_asli, u.status, u.lembar, u.jenis, u.kode_responden, k.kode_kab
            FROM survei.unggahan u JOIN survei.klaster k ON k.id_klaster = u.id_klaster WHERE u.id = ?', [$id]);
        abort_if(! $u, 404);
        $this->pastikanBoleh($u->surveyor_kode, $u->kode_kab);

        return $u;
    }

    /** Kode yang unggahannya lengkap: berkas utuh, atau semua lembar instrumennya sudah ada. */
    private function sqlLengkap(): string
    {
        $perJenis = '';
        foreach (self::LEMBAR as $jenis => $n) {
            $perJenis .= " WHEN '{$jenis}' THEN {$n}";
        }

        return "SELECT id_klaster, jenis, kode_responden FROM survei.unggahan GROUP BY id_klaster, jenis, kode_responden
                HAVING bool_or(lembar IS NULL) OR count(DISTINCT lembar) >= CASE jenis{$perJenis} END";
    }

    /** Admin boleh semua; surveyor hanya unggahan miliknya. */
    private function pastikanBoleh(?string $surveyorKode, string $kodeKab): void
    {
        if (Auth::user()->peran !== 'admin' && ! $this->milikSaya($surveyorKode, $kodeKab)) {
            abort(403, 'Anda tidak memiliki hak untuk membuka berkas ini.');
        }
    }

    /** Akun kab/kota: seluruh isi kab/kotanya. Akun berkode surveyor: penugasannya sendiri. */
    private function milikSaya(?string $surveyorKode, string $kodeKab): bool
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
