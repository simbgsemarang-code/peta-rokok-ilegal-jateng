<?php

namespace App\Http\Controllers;

use App\Http\Middleware\JagaSandi;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PengaturanController extends Controller
{
    private const TAB = ['bobot', 'pendukung', 'pengguna', 'audit'];

    private const KOMPONEN = [
        'estimasi_kerugian' => 'Estimasi kerugian',
        'proporsi_berindikasi' => 'Proporsi outlet berindikasi',
        'hotspot' => 'Hotspot (belum tersedia)',
        'tren_penindakan' => 'Intensitas dan tren penindakan',
        'efek_pembinaan' => 'Efek pembinaan (belum tersedia)',
    ];

    public function index(Request $request)
    {
        if (in_array($request->query('tab'), ['tarif', 'merek'], true)) {   // dipindah ke menu Data Master
            return redirect()->route('master', ['tab' => $request->query('tab')]);
        }
        $tab = in_array($request->query('tab'), self::TAB, true) ? $request->query('tab') : 'bobot';
        $data = ['tab' => $tab];

        switch ($tab) {
            case 'bobot':
                $bobot = [];
                foreach (DB::select('SELECT DISTINCT ON (komponen) komponen, bobot_persen FROM analisis.bobot_skor ORDER BY komponen, berlaku_mulai DESC, id DESC') as $r) {
                    $bobot[$r->komponen] = (float) $r->bobot_persen;
                }
                $data['bobot'] = $bobot;
                $data['komponen'] = self::KOMPONEN;
                break;
            case 'pendukung':
                $tahun = $request->integer('tahun') ?: (int) date('Y');
                $nilai = [];
                foreach (DB::select("SELECT kode_wilayah, jumlah_outlet_rokok, jumlah_perokok_dewasa, sumber FROM ref.data_pendukung WHERE tingkat = 'kabkota' AND tahun = ?", [$tahun]) as $r) {
                    $nilai[$r->kode_wilayah] = $r;
                }
                $data += ['tahun' => $tahun, 'nilai' => $nilai, 'kabkota' => DB::select('SELECT kode, nama FROM ref.kabkota ORDER BY kode')];
                break;
            case 'pengguna':
                $data['pengguna'] = DB::select('SELECT p.id, p.nama, p.email, p.peran, p.kode_kab, p.surveyor_kode, p.aktif, p.wajib_ganti_sandi, k.nama AS kab FROM app.pengguna p LEFT JOIN ref.kabkota k ON k.kode = p.kode_kab ORDER BY p.id');
                $data['kabkota'] = DB::select('SELECT kode, nama FROM ref.kabkota ORDER BY kode');
                $data['surveyor'] = DB::select('SELECT kode, nama FROM survei.surveyor ORDER BY kode');
                break;
            case 'audit':
                $data['log'] = DB::select('
                    SELECT l.id, l.waktu, p.nama AS pelaku, l.aksi, l.tabel, l.id_baris
                    FROM app.log_audit l LEFT JOIN app.pengguna p ON p.id = l.pengguna_id ORDER BY l.id DESC LIMIT 150');
                break;
        }

        return view('pengaturan', $data);
    }

    public function simpanBobot(Request $request)
    {
        $rules = [];
        foreach (array_keys(self::KOMPONEN) as $k) {
            $rules[$k] = ['required', 'numeric', 'min:0', 'max:100'];
        }
        $d = $request->validate($rules);
        if (abs(array_sum($d) - 100) > 0.01) {
            return back()->withInput()->withErrors(['bobot' => 'Jumlah bobot harus tepat 100% (sekarang '.round(array_sum($d), 2).'%).']);
        }
        Audit::jalankan(function () use ($d) {
            foreach ($d as $komponen => $nilai) {
                DB::table('analisis.bobot_skor')->insert(['komponen' => $komponen, 'bobot_persen' => $nilai, 'diubah_oleh' => Auth::id()]);
            }
        });

        return redirect()->route('pengaturan', ['tab' => 'bobot'])->with('info', 'Bobot skor disimpan. Berlaku untuk perhitungan berikutnya.');
    }

    public function simpanPendukung(Request $request)
    {
        $d = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'sumber' => ['nullable', 'string', 'max:200'],
            'outlet' => ['array'],
            'outlet.*' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'perokok' => ['array'],
            'perokok.*' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ]);
        $kode = array_column(DB::select('SELECT kode FROM ref.kabkota'), 'kode');
        $n = 0;
        Audit::jalankan(function () use ($d, $kode, &$n) {
            foreach ($kode as $k) {
                $o = $d['outlet'][$k] ?? null;
                $p = $d['perokok'][$k] ?? null;
                if (($o === null || $o === '') && ($p === null || $p === '')) {
                    continue;
                }
                DB::statement("
                    INSERT INTO ref.data_pendukung (kode_wilayah, tingkat, tahun, jumlah_outlet_rokok, jumlah_perokok_dewasa, sumber)
                    VALUES (?, 'kabkota', ?, ?, ?, ?)
                    ON CONFLICT (kode_wilayah, tahun) DO UPDATE SET jumlah_outlet_rokok = EXCLUDED.jumlah_outlet_rokok,
                      jumlah_perokok_dewasa = EXCLUDED.jumlah_perokok_dewasa, sumber = EXCLUDED.sumber",
                    [$k, $d['tahun'], $o === '' ? null : $o, $p === '' ? null : $p, $d['sumber'] ?? null]);
                $n++;
            }
        });

        return redirect()->route('pengaturan', ['tab' => 'pendukung', 'tahun' => $d['tahun']])->with('info', "Data pendukung {$n} kab/kota disimpan untuk tahun {$d['tahun']}.");
    }

    public function simpanPengguna(Request $request)
    {
        $d = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('pgsql.app.pengguna', 'email')],
            'peran' => ['required', 'in:admin,operator,penampil,surveyor'],
            'kode_kab' => ['nullable', 'exists:pgsql.ref.kabkota,kode'],
            'surveyor_kode' => ['nullable', 'exists:pgsql.survei.surveyor,kode'],
            'sandi' => ['required', 'string', 'min:10', 'max:100'],
        ], [
            'email.unique' => 'Email itu sudah terdaftar.',
            'sandi.min' => 'Kata sandi minimal 10 karakter.',
            'surveyor_kode.exists' => 'Kode surveyor tidak ada di daftar surveyor.',
        ]);
        if ($d['peran'] === 'operator' && empty($d['kode_kab'])) {
            return back()->withInput()->withErrors(['kode_kab' => 'Operator wajib dikaitkan dengan satu kab/kota.']);
        }
        if ($d['peran'] === 'surveyor' && empty($d['kode_kab']) && empty($d['surveyor_kode'])) {
            return back()->withInput()->withErrors(['kode_kab' => 'Surveyor wajib dikaitkan dengan satu kab/kota atau satu kode surveyor.']);
        }
        if ($d['peran'] === 'surveyor' && ! empty($d['kode_kab']) && DB::selectOne("SELECT 1 AS ada FROM app.pengguna WHERE peran = 'surveyor' AND kode_kab = ?", [$d['kode_kab']])) {
            return back()->withInput()->withErrors(['kode_kab' => 'Kab/kota itu sudah punya akun surveyor. Ganti sandinya di daftar akun.']);
        }
        Audit::jalankan(fn () => DB::table('app.pengguna')->insert([
            'nama' => $d['nama'], 'email' => $d['email'], 'kata_sandi_hash' => Hash::make($d['sandi']),
            'peran' => $d['peran'], 'kode_kab' => in_array($d['peran'], ['operator', 'surveyor'], true) ? ($d['kode_kab'] ?? null) : null,
            'surveyor_kode' => $d['peran'] === 'surveyor' ? ($d['surveyor_kode'] ?? null) : null,
        ]));

        return redirect()->route('pengaturan', ['tab' => 'pengguna'])->with('info', 'Pengguna ditambahkan.');
    }

    /**
     * Buat akun surveyor untuk semua kab/kota yang belum punya akun (dan, bila diminta, setel ulang sandi akun
     * yang ada), lalu unduh daftarnya. Sandi disimpan hanya sebagai hash, jadi sandi awal hanya ada di berkas
     * unduhan ini dan tidak dapat ditampilkan lagi.
     * Pilihan "sama": admin mengisi satu sandi awal untuk semua, yang wajib diganti surveyor saat pertama masuk.
     */
    public function kredensialSurveyor(Request $request)
    {
        $d = $request->validate([
            'format' => ['required', 'in:csv,txt,sama'],
            'setel_ulang' => ['nullable', 'boolean'],
            'sandi_awal' => ['nullable', 'required_if:format,sama', 'string', 'min:10', 'max:100'],
        ], [
            'sandi_awal.required_if' => 'Isi sandi awal (minimal 10 karakter).',
            'sandi_awal.min' => 'Sandi awal minimal 10 karakter.',
        ]);
        $sama = $d['format'] === 'sama' ? $d['sandi_awal'] : null;
        $setelUlang = (bool) ($d['setel_ulang'] ?? false);
        $huruf = 'abcdefghjkmnpqrstuvwxyz23456789';   // huruf kecil tanpa karakter mirip, mudah diketik di ponsel

        $kabkota = DB::select('SELECT kode, nama FROM ref.kabkota ORDER BY kode');
        $klaster = [];
        foreach (DB::select('SELECT kode_kab, id_klaster FROM survei.klaster ORDER BY kode_kab, nomor') as $k) {
            $klaster[$k->kode_kab][] = $k->id_klaster;
        }

        $baris = [];
        Audit::jalankan(function () use ($kabkota, $klaster, $setelUlang, $huruf, $sama, &$baris) {
            foreach ($kabkota as $k) {
                $akun = DB::selectOne("SELECT id FROM app.pengguna WHERE peran = 'surveyor' AND kode_kab = ?", [$k->kode]);
                if ($akun && ! $setelUlang) {
                    continue;   // sandinya tidak dapat dibaca ulang; ikutkan hanya bila disetel ulang
                }
                $sandi = $sama ?? '';
                for ($i = 0; $sama === null && $i < 10; $i++) {
                    $sandi .= $huruf[random_int(0, strlen($huruf) - 1)];
                }
                $wajib = $sama !== null ? 'true' : 'false';
                if ($akun) {
                    DB::update('UPDATE app.pengguna SET kata_sandi_hash = ?, aktif = true, wajib_ganti_sandi = ? WHERE id = ?', [Hash::make($sandi), $wajib, $akun->id]);
                } else {
                    DB::table('app.pengguna')->insert([
                        'nama' => 'Surveyor '.$k->nama,
                        'email' => 'kab'.str_replace('.', '', $k->kode).'@surveyor.sipadi-jateng.my.id',   // hanya pengenal; masuk lewat nama kab/kota
                        'kata_sandi_hash' => Hash::make($sandi), 'peran' => 'surveyor', 'kode_kab' => $k->kode, 'wajib_ganti_sandi' => $wajib,
                    ]);
                }
                $baris[] = ['kab' => $k->nama, 'sandi' => $sandi, 'klaster' => implode(' ', $klaster[$k->kode] ?? [])];
            }
        });

        if (! $baris) {
            return back()->with('info', 'Semua kab/kota sudah punya akun. Centang "Setel ulang sandi" bila ingin membuat sandi baru dan mengunduhnya.');
        }

        if ($sama !== null) {
            return back()->with('info', count($baris).' akun surveyor kab/kota siap dengan sandi awal yang Anda isi. Tiap surveyor wajib menggantinya saat pertama masuk.');
        }

        $url = route('masuk.surveyor');
        $nama = 'akun-surveyor-kabkota-'.date('Ymd-His');
        if ($d['format'] === 'txt') {
            $isi = '';
            foreach ($baris as $b) {
                $isi .= "SIPATRI - Akun Surveyor {$b['kab']}\n"
                    ."Alamat   : {$url}\nPilih    : {$b['kab']}\nSandi    : {$b['sandi']}\n"
                    .($b['klaster'] !== '' ? "Klaster  : {$b['klaster']}\n" : '')
                    ."Rahasia, jangan dibagikan ke orang lain.\n\n----------------------------------------\n\n";
            }

            return response($isi, 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"{$nama}.txt\"", 'Cache-Control' => 'no-store, private']);
        }

        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
        fputcsv($f, ['Kabupaten/Kota', 'Sandi awal', 'Klaster', 'Alamat masuk']);
        foreach ($baris as $b) {
            fputcsv($f, [$b['kab'], $b['sandi'], $b['klaster'], $url]);
        }
        rewind($f);
        $isi = stream_get_contents($f);
        fclose($f);

        return response($isi, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"{$nama}.csv\"", 'Cache-Control' => 'no-store, private']);
    }

    public function ubahPengguna(Request $request, int $id)
    {
        $d = $request->validate([
            'aksi' => ['required', 'in:aktif,nonaktif,sandi'],
            'sandi' => ['nullable', 'string', 'min:10', 'max:100'],
        ], ['sandi.min' => 'Kata sandi minimal 10 karakter.']);
        $sasaran = DB::selectOne('SELECT peran FROM app.pengguna WHERE id = ?', [$id]);
        abort_if(! $sasaran, 404);

        if ($d['aksi'] === 'nonaktif' && $id === (int) Auth::id()) {
            return back()->withErrors(['aksi' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }
        if ($d['aksi'] === 'sandi') {
            if (empty($d['sandi'])) {
                return back()->withErrors(['sandi' => 'Isi kata sandi baru (minimal 10 karakter).']);
            }
            // Sandi surveyor yang disetel admin bersifat sementara: pemiliknya wajib menggantinya
            $sendiri = $id === (int) Auth::id();
            $wajib = ! $sendiri && $sasaran->peran === 'surveyor' ? 'true' : 'false';
            $hash = Hash::make($d['sandi']);
            Audit::jalankan(fn () => DB::update('UPDATE app.pengguna SET kata_sandi_hash = ?, wajib_ganti_sandi = ? WHERE id = ?', [$hash, $wajib, $id]));
            if ($sendiri) {
                Auth::user()->kata_sandi_hash = $hash;
                JagaSandi::catat($request, Auth::user());
            }
        } else {
            Audit::jalankan(fn () => DB::update('UPDATE app.pengguna SET aktif = ? WHERE id = ?', [$d['aksi'] === 'aktif' ? 'true' : 'false', $id]));
        }

        return redirect()->route('pengaturan', ['tab' => 'pengguna'])->with('info', 'Akun diperbarui.');
    }
}
