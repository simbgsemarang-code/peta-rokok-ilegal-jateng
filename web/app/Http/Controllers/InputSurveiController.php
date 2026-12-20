<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Instrumen;
use App\Support\Tabel;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Input survei: jawaban instrumen lapangan diketik ke aplikasi, satu formulir satu baris (survei.isian).
 * Admin mengisi dan melihat semua kab/kota; surveyor hanya kab/kotanya sendiri.
 */
class InputSurveiController extends Controller
{
    private const URUT = [
        'tanggal' => 'i.tanggal', 'kab' => 'kb.nama', 'klaster' => 'i.id_klaster',
        'kode' => 'upper(i.kode)', 'surveyor' => 'i.surveyor',
    ];

    /** Kolom ringkasan di daftar: satu butir yang paling menentukan per instrumen. */
    private const SOROT = [1 => ['o6', 'Pita/kemasan (O6)'], 2 => ['p15', 'Pernah melihat (P15)'], 3 => ['k9', 'Pernah membeli (K9)']];

    public function index(Request $request)
    {
        $saya = $this->kabSaya();
        $i = in_array($request->integer('instrumen'), [1, 2, 3], true) ? $request->integer('instrumen') : 1;
        $filter = [
            'tahun' => ctype_digit((string) $request->query('tahun')) ? (string) $request->query('tahun') : '',
            'kab' => $saya ?? (is_string($request->query('kab')) ? $request->query('kab') : ''),
            'cari' => is_string($request->query('cari')) ? trim($request->query('cari')) : '',
        ];

        $kondisi = [];
        $nilai = [];
        if ($filter['tahun'] !== '') {
            $kondisi[] = 'EXTRACT(YEAR FROM i.tanggal) = ?';
            $nilai[] = (int) $filter['tahun'];
        }
        if ($filter['kab'] !== '') {
            $kondisi[] = 'i.kode_kab = ?';
            $nilai[] = $filter['kab'];
        }
        if ($filter['cari'] !== '') {
            $kondisi[] = '(i.kode ILIKE ? OR i.id_klaster ILIKE ?)';
            $pola = '%'.addcslashes($filter['cari'], '%_\\').'%';
            array_push($nilai, $pola, $pola);
        }
        $di = fn (array $k) => $k ? 'WHERE '.implode(' AND ', $k) : '';

        $jumlah = [1 => 0, 2 => 0, 3 => 0];
        foreach (DB::select("SELECT i.instrumen, count(*) AS n FROM survei.isian i {$di($kondisi)} GROUP BY i.instrumen", $nilai) as $r) {
            $jumlah[$r->instrumen] = (int) $r->n;
        }

        $tabel = Tabel::pengaturan($request, self::URUT, 'i.tanggal DESC, i.id DESC', 'i.id');
        $halaman = Tabel::halaman($request, $jumlah[$i], $tabel['perHalaman']);
        $kondisi[] = 'i.instrumen = ?';
        $nilai[] = $i;

        $baris = DB::select("
            SELECT i.id, i.instrumen, i.kode_kab, i.id_klaster, i.kode, i.tanggal, i.surveyor, i.jawaban, i.diisi_pada, i.diubah_pada,
                   kb.nama AS kab
            FROM survei.isian i JOIN ref.kabkota kb ON kb.kode = i.kode_kab
            {$di($kondisi)}
            ORDER BY {$tabel['orderBy']}
            LIMIT ? OFFSET ?", [...$nilai, $tabel['perHalaman'], ($halaman - 1) * $tabel['perHalaman']]);

        [$sorot, $judulSorot] = self::SOROT[$i];
        $opsi = collect(Instrumen::butir($i))->firstWhere('kode', $sorot)['opsi'];
        foreach ($baris as $b) {
            $jawaban = json_decode($b->jawaban, true) ?: [];
            $b->sorot = $opsi[$jawaban[$sorot] ?? 0] ?? null;
            $b->belum = Instrumen::belumDijawab($i, $jawaban);
        }

        return view('input.index', [
            'instrumen' => $i, 'jumlah' => $jumlah, 'baris' => $baris, 'filter' => $filter, 'admin' => $saya === null,
            'judulSorot' => $judulSorot, 'halaman' => $halaman, 'total' => $jumlah[$i],
            'perHalaman' => $tabel['perHalaman'], 'urut' => $tabel['urut'], 'arah' => $tabel['arah'],
            'kabkota' => $saya === null ? DB::select('SELECT kode, nama FROM ref.kabkota ORDER BY kode') : [],
            'tahun' => array_column(DB::select('SELECT DISTINCT EXTRACT(YEAR FROM tanggal)::int AS t FROM survei.isian ORDER BY t DESC'), 't'),
        ]);
    }

    public function baru(Request $request, int $instrumen)
    {
        // "Simpan dan isi lagi" membawa identitas tempat agar tidak diketik ulang
        $awal = [];
        foreach (['kode_kab', 'kode_kec', 'kode_desa', 'id_klaster', 'tanggal', 'surveyor'] as $n) {
            if (is_string($request->query($n))) {
                $awal[$n] = $request->query($n);
            }
        }
        $awal['tanggal'] ??= now()->toDateString();
        $awal['surveyor'] ??= Auth::user()->nama;

        return $this->formulir($instrumen, null, $awal);
    }

    public function simpan(Request $request, int $instrumen)
    {
        $data = $this->periksa($request, $instrumen, null);

        $this->tulis(fn () => DB::table('survei.isian')->insert($data + ['instrumen' => $instrumen, 'diisi_oleh' => Auth::id()]), $instrumen);

        $pesan = Instrumen::NAMA[$instrumen].' '.$data['kode'].' tersimpan.';
        if ($request->input('lanjut') === 'lagi') {
            return redirect()->route('input.baru', ['instrumen' => $instrumen] + array_filter(array_intersect_key($data, array_flip(['kode_kab', 'kode_kec', 'kode_desa', 'id_klaster', 'tanggal', 'surveyor']))))
                ->with('info', $pesan.' Silakan isi formulir berikutnya.');
        }

        return redirect()->route('input', ['instrumen' => $instrumen])->with('info', $pesan);
    }

    public function ubah(int $id)
    {
        $b = $this->baris($id);
        $awal = (array) $b;
        $awal['waktu'] = $b->waktu ? substr($b->waktu, 0, 5) : null;

        return $this->formulir($b->instrumen, $b, $awal);
    }

    public function perbarui(Request $request, int $id)
    {
        $b = $this->baris($id);
        $data = $this->periksa($request, $b->instrumen, $b->id);

        $this->tulis(fn () => DB::table('survei.isian')->where('id', $b->id)
            ->update($data + ['diubah_oleh' => Auth::id(), 'diubah_pada' => DB::raw('now()')]), $b->instrumen);

        return redirect()->route('input', ['instrumen' => $b->instrumen])->with('info', 'Perubahan '.$data['kode'].' tersimpan.');
    }

    public function hapus(int $id)
    {
        $b = $this->baris($id);
        Audit::jalankan(fn () => DB::table('survei.isian')->where('id', $b->id)->delete());

        return redirect()->route('input', ['instrumen' => $b->instrumen])->with('info', 'Formulir '.$b->kode.' dihapus.');
    }

    /** Daftar desa satu kecamatan untuk isian bertingkat. */
    public function desa(Request $request)
    {
        return response()->json(DB::select('SELECT kode, nama FROM ref.desa WHERE kode_kec = ? ORDER BY nama', [(string) $request->query('kec')]));
    }

    /** null = admin (semua kab/kota); selain itu kode kab/kota milik surveyor. */
    private function kabSaya(): ?string
    {
        $p = Auth::user();
        if ($p->peran === 'admin') {
            return null;
        }
        abort_if($p->kode_kab === null, 403, 'Akun ini belum ditautkan ke kabupaten/kota.');

        return $p->kode_kab;
    }

    private function baris(int $id): object
    {
        $saya = $this->kabSaya();
        $b = DB::selectOne('SELECT * FROM survei.isian WHERE id = ?', [$id]);
        abort_unless($b && ($saya === null || $b->kode_kab === $saya), 404);

        return $b;
    }

    private function formulir(int $i, ?object $baris, array $awal)
    {
        $saya = $this->kabSaya();
        if ($saya !== null) {
            $awal['kode_kab'] = $saya;
        }
        $kec = old('kode_kec', $awal['kode_kec'] ?? null);

        return view('input.isi', [
            'instrumen' => $i,
            'baris' => $baris,
            'awal' => $awal,
            'jawaban' => $baris ? (json_decode($baris->jawaban, true) ?: []) : [],
            'admin' => $saya === null,
            'bagian' => Instrumen::bagian($i),
            'kabkota' => DB::select('SELECT kode, nama FROM ref.kabkota ORDER BY kode'),
            'kecamatan' => DB::select('SELECT kode, kode_kab, nama FROM ref.kecamatan ORDER BY nama'),
            'desa' => $kec ? DB::select('SELECT kode, nama FROM ref.desa WHERE kode_kec = ? ORDER BY nama', [$kec]) : [],
            'klaster' => $saya === null
                ? DB::select('SELECT id_klaster FROM survei.klaster ORDER BY id_klaster')
                : DB::select('SELECT id_klaster FROM survei.klaster WHERE kode_kab = ? ORDER BY id_klaster', [$saya]),
        ]);
    }

    private function periksa(Request $request, int $i, ?int $id): array
    {
        $saya = $this->kabSaya();
        // koordinat sering diketik dengan koma desimal
        foreach (['lintang', 'bujur', 'akurasi_m'] as $n) {
            if (is_string($request->input($n))) {
                $request->merge([$n => str_replace(',', '.', trim($request->input($n)))]);
            }
        }
        if ($saya !== null) {
            $request->merge(['kode_kab' => $saya]);
        }

        $v = $request->validate([
            'kode_kab' => ['required', 'string', Rule::in(array_column(DB::select('SELECT kode FROM ref.kabkota'), 'kode'))],
            'id_klaster' => ['required', 'string', 'max:10', 'regex:/^[0-9A-Za-z\-]+$/'],
            'kode' => ['required', 'string', 'max:30'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before_or_equal:today'],
            'waktu' => ['nullable', 'date_format:H:i'],
            'kode_kec' => ['nullable', 'string', 'max:8'],
            'kode_desa' => ['nullable', 'string', 'max:13'],
            'alamat' => ['nullable', 'string', 'max:300'],
            'surveyor' => ['nullable', 'string', 'max:100'],
            'lintang' => ['nullable', 'required_with:bujur', 'numeric', 'between:-9,-5'],
            'bujur' => ['nullable', 'required_with:lintang', 'numeric', 'between:108,112'],
            'akurasi_m' => ['nullable', 'numeric', 'between:0,100000'],
            'nama_foto' => ['nullable', 'string', 'max:200'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'jawaban' => ['nullable', 'array'],
            'jawaban.merek.*.merek' => ['nullable', 'string', 'max:120'],
            'jawaban.merek.*.jumlah' => ['nullable', 'string', 'max:120'],
            'jawaban.merek.*.catatan' => ['nullable', 'string', 'max:120'],
            'lain' => ['nullable', 'array'],
            'lain.*' => ['nullable', 'string', 'max:200'],
        ], [
            'required' => ':attribute wajib diisi.',
            'kode.required' => Instrumen::labelKode($i).' wajib diisi.',
            'kode_kab.in' => 'Kabupaten/Kota tidak dikenal.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melewati hari ini.',
            'id_klaster.regex' => 'Kode klaster hanya berisi angka, huruf, dan tanda hubung.',
            'lintang.between' => 'Lintang di Jawa Tengah bernilai antara -9 dan -5.',
            'bujur.between' => 'Bujur di Jawa Tengah bernilai antara 108 dan 112.',
            'required_with' => 'Lintang dan bujur harus diisi berpasangan.',
        ], ['kode_kab' => 'Kabupaten/Kota', 'id_klaster' => 'Kode klaster', 'tanggal' => Instrumen::labelTanggal($i)]);

        $gagal = [];
        if (! empty($v['kode_kec']) && ! DB::selectOne('SELECT 1 FROM ref.kecamatan WHERE kode = ? AND kode_kab = ?', [$v['kode_kec'], $v['kode_kab']])) {
            $gagal['kode_kec'] = 'Kecamatan tidak berada di kabupaten/kota yang dipilih.';
        }
        if (! empty($v['kode_desa']) && ! DB::selectOne('SELECT 1 FROM ref.desa WHERE kode = ? AND kode_kec = ?', [$v['kode_desa'], $v['kode_kec'] ?? ''])) {
            $gagal['kode_desa'] = 'Desa/kelurahan tidak berada di kecamatan yang dipilih.';
        }

        // validate() hanya mengembalikan kunci bersarang yang punya aturan, jadi jawaban diambil dari kiriman asli
        $jawaban = Instrumen::rapikan($i, (array) $request->input('jawaban'), $v['lain'] ?? []);
        foreach (Instrumen::wajib($i) as $kode) {
            if (! isset($jawaban[$kode])) {
                $gagal['jawaban.'.$kode] = 'Pertanyaan '.strtoupper($kode).' wajib dijawab.';
            }
        }

        $kode = strtoupper(trim($v['kode']));
        if (DB::selectOne('SELECT 1 FROM survei.isian WHERE instrumen = ? AND kode_kab = ? AND EXTRACT(YEAR FROM tanggal) = ? AND upper(kode) = ? AND id <> ?',
            [$i, $v['kode_kab'], (int) substr($v['tanggal'], 0, 4), $kode, $id ?? 0])) {
            $gagal['kode'] = $this->pesanKembar($i);
        }
        if ($gagal) {
            throw ValidationException::withMessages($gagal);
        }

        $data = ['kode_kab' => $v['kode_kab'], 'id_klaster' => strtoupper($v['id_klaster']), 'kode' => $kode, 'tanggal' => $v['tanggal']];
        // alamat, koordinat, dan foto hanya ada di formulir observasi outlet
        $pilihan = ['waktu', 'kode_kec', 'kode_desa', 'surveyor', 'catatan'];
        if ($i === 1) {
            $pilihan = array_merge($pilihan, ['alamat', 'lintang', 'bujur', 'akurasi_m', 'nama_foto']);
        }
        foreach ($pilihan as $n) {
            $data[$n] = $v[$n] ?? null;
        }
        $data['jawaban'] = json_encode((object) $jawaban, JSON_UNESCAPED_UNICODE);

        return $data;
    }

    private function tulis(callable $kerja, int $i): void
    {
        try {
            Audit::jalankan($kerja);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['kode' => $this->pesanKembar($i)]);
        }
    }

    private function pesanKembar(int $i): string
    {
        return Instrumen::labelKode($i).' ini sudah diisi untuk kabupaten/kota dan tahun tersebut.';
    }
}
