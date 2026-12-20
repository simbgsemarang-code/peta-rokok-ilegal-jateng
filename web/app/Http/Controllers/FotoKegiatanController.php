<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Foto kegiatan survei: surveyor kab/kota mengunggah foto dokumentasi (tim, suasana kerja, lokasi umum) dengan
 * keterangan singkat. Terpisah dari unggahan instrumen. Admin melihat semua kab/kota dan boleh menyaring.
 * Berkas disimpan di disk privat (storage/app/private/survei/kegiatan) dan hanya dapat dibuka lewat rute terautentikasi.
 */
class FotoKegiatanController extends Controller
{
    /** Batas jumlah foto per kab/kota agar penyimpanan server tidak membengkak. */
    public const MAKS_FOTO = 30;

    /** Jumlah isian foto di halaman tambah (tombol "Tambah foto lain" membukanya satu per satu). */
    public const ISIAN = 10;

    private const EKSTENSI = ['jpg', 'jpeg', 'png', 'webp'];

    public function index(Request $request)
    {
        $p = Auth::user();
        $admin = $p->peran === 'admin';
        $kab = $admin ? (string) $request->query('kab', '') : (string) $p->kode_kab;

        $kondisi = $kab !== '' ? 'WHERE f.kode_kab = ?' : '';
        $foto = DB::select("
            SELECT f.id, f.kode_kab, f.keterangan, f.nama_asli, f.ukuran, f.diunggah_pada, kb.nama AS kab, pu.nama AS pengunggah
            FROM survei.foto_kegiatan f
            JOIN ref.kabkota kb ON kb.kode = f.kode_kab
            LEFT JOIN app.pengguna pu ON pu.id = f.diunggah_oleh
            {$kondisi}
            ORDER BY f.id DESC
            LIMIT 300", $kab !== '' ? [$kab] : []);

        return view('foto.index', [
            'admin' => $admin,
            'foto' => $foto,
            'filterKab' => $kab,
            'kabkota' => $admin ? DB::select('SELECT kode, nama FROM ref.kabkota ORDER BY kode') : [],
            'namaKab' => ! $admin && $p->kode_kab ? DB::selectOne('SELECT nama FROM ref.kabkota WHERE kode = ?', [$p->kode_kab])?->nama : null,
            'punyaKab' => $admin || $p->kode_kab !== null,
            'maks' => self::MAKS_FOTO,
            'sisa' => $admin ? null : max(0, self::MAKS_FOTO - count($foto)),
        ]);
    }

    public function tambah()
    {
        $kab = $this->kabSurveyor();

        return view('foto.isi', ['foto' => null, 'isian' => self::ISIAN, 'sisa' => max(0, self::MAKS_FOTO - $this->jumlah($kab))]);
    }

    public function edit(int $id)
    {
        return view('foto.isi', ['foto' => $this->milik($id), 'isian' => 0, 'sisa' => 0]);
    }

    /** Simpan beberapa foto sekaligus; tiap foto boleh diberi keterangan. */
    public function simpan(Request $request)
    {
        $p = Auth::user();
        $kab = $this->kabSurveyor();

        $request->validate([
            'foto' => ['required', 'array:'.implode(',', range(1, self::ISIAN))],
            'foto.*' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'ket' => ['nullable', 'array:'.implode(',', range(1, self::ISIAN))],
            'ket.*' => ['nullable', 'string', 'max:200'],
        ], [
            'foto.required' => 'Pilih minimal satu foto.',
            'foto.array' => 'Isian foto tidak dikenal.',
            'ket.array' => 'Isian keterangan tidak dikenal.',
            'foto.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.*.max' => 'Ukuran tiap foto maksimal 5 MB.',
            'foto.*.uploaded' => 'Salah satu foto gagal diunggah. Ukuran total kiriman mungkin melebihi batas server.',
            'ket.*.max' => 'Keterangan foto maksimal 200 karakter.',
        ]);

        $kiriman = array_filter((array) $request->file('foto'));
        if (! $kiriman) {
            return back()->withErrors(['foto' => 'Pilih minimal satu foto.'])->withInput();
        }
        $sisa = self::MAKS_FOTO - $this->jumlah($kab);
        if (count($kiriman) > $sisa) {
            return back()->withErrors(['foto' => 'Batas foto kegiatan per kabupaten/kota adalah '.self::MAKS_FOTO.'; sisa tempat '.max(0, $sisa).'. Hapus foto lama atau kurangi foto yang dikirim.'])->withInput();
        }

        $disk = Storage::disk('local');
        $dir = 'survei/kegiatan/'.$kab;
        $tersimpan = [];
        try {
            $baris = [];
            foreach ($kiriman as $n => $f) {
                $path = $disk->putFileAs($dir, $f, $this->namaAman($f));
                $tersimpan[] = $path;
                $baris[] = [
                    'kode_kab' => $kab, 'surveyor_kode' => $p->surveyor_kode, 'diunggah_oleh' => $p->id,
                    'keterangan' => $this->rapikan($request->input("ket.$n")),
                    'nama_asli' => Str::limit(basename(str_replace('\\', '/', $f->getClientOriginalName())), 150, ''),
                    'path' => $path, 'ukuran' => $f->getSize(),
                ];
            }
            Audit::jalankan(fn () => DB::table('survei.foto_kegiatan')->insert($baris));
        } catch (\Throwable $e) {
            report($e);
            if ($tersimpan) {
                $disk->delete($tersimpan);
            }

            return back()->withErrors(['foto' => 'Foto gagal disimpan. Coba lagi; bila berulang, hubungi admin.'])->withInput();
        }

        return redirect()->route('foto')->with('info', count($kiriman).' foto kegiatan tersimpan.');
    }

    /** Ubah keterangan dan, bila dipilih, ganti fotonya. */
    public function ubah(Request $request, int $id)
    {
        $lama = $this->milik($id);

        $request->validate([
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ], [
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Ukurannya mungkin melebihi batas server.',
            'keterangan.max' => 'Keterangan foto maksimal 200 karakter.',
        ]);

        $disk = Storage::disk('local');
        $perubahan = ['keterangan' => $this->rapikan($request->input('keterangan'))];
        $baru = null;
        try {
            if ($f = $request->file('foto')) {
                $baru = $disk->putFileAs('survei/kegiatan/'.$lama->kode_kab, $f, $this->namaAman($f));
                $perubahan += [
                    'nama_asli' => Str::limit(basename(str_replace('\\', '/', $f->getClientOriginalName())), 150, ''),
                    'path' => $baru, 'ukuran' => $f->getSize(), 'diunggah_oleh' => Auth::id(), 'diunggah_pada' => DB::raw('now()'),
                ];
            }
            Audit::jalankan(fn () => DB::table('survei.foto_kegiatan')->where('id', $id)->update($perubahan));
        } catch (\Throwable $e) {
            report($e);
            if ($baru) {
                $disk->delete($baru);
            }

            return back()->withErrors(['foto' => 'Perubahan gagal disimpan. Coba lagi; bila berulang, hubungi admin.'])->withInput();
        }
        if ($baru) {
            $disk->delete($lama->path);
        }

        return redirect()->route('foto')->with('info', 'Perubahan tersimpan.');
    }

    public function hapus(int $id)
    {
        $f = $this->milik($id);
        Audit::jalankan(fn () => DB::table('survei.foto_kegiatan')->where('id', $id)->delete());
        Storage::disk('local')->delete($f->path);

        return redirect()->route('foto')->with('info', 'Foto dihapus.');
    }

    /** Tampilkan foto di peramban (untuk gambar kecil dan pratinjau). */
    public function lihat(int $id)
    {
        $f = $this->milik($id);
        abort_if(! Storage::disk('local')->exists($f->path), 404);

        return Storage::disk('local')->response($f->path, basename($f->path), ['Content-Disposition' => 'inline', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function berkas(int $id)
    {
        $f = $this->milik($id);
        abort_if(! Storage::disk('local')->exists($f->path), 404);

        return Storage::disk('local')->download($f->path, $f->kode_kab.'_kegiatan_'.$f->id.'.'.pathinfo($f->path, PATHINFO_EXTENSION));
    }

    /** Kab/kota akun surveyor; akun yang belum terikat ke kab/kota tidak dapat mengunggah. */
    private function kabSurveyor(): string
    {
        $kab = Auth::user()->kode_kab;
        abort_if(! $kab, 403, 'Akun ini belum terikat ke kabupaten/kota. Hubungi admin.');

        return $kab;
    }

    private function jumlah(string $kab): int
    {
        return (int) DB::selectOne('SELECT count(*) AS n FROM survei.foto_kegiatan WHERE kode_kab = ?', [$kab])->n;
    }

    /** Foto milik kab/kota akun ini; admin boleh semua. */
    private function milik(int $id): object
    {
        $f = DB::selectOne('SELECT id, kode_kab, keterangan, nama_asli, path, ukuran FROM survei.foto_kegiatan WHERE id = ?', [$id]);
        abort_if(! $f, 404);
        $p = Auth::user();
        if ($p->peran !== 'admin' && $f->kode_kab !== $p->kode_kab) {
            abort(403, 'Anda tidak memiliki hak untuk membuka foto ini.');
        }

        return $f;
    }

    private function rapikan(?string $teks): ?string
    {
        $teks = trim((string) preg_replace('/\s+/u', ' ', (string) $teks));

        return $teks === '' ? null : $teks;
    }

    /** Nama berkas di disk: acak, dengan ekstensi dari daftar putih. */
    private function namaAman(UploadedFile $f): string
    {
        $ext = strtolower($f->getClientOriginalExtension());
        if (! in_array($ext, self::EKSTENSI, true)) {
            $ext = strtolower((string) $f->guessExtension());
        }
        if (! in_array($ext, self::EKSTENSI, true)) {
            $ext = 'jpg';
        }

        return Str::uuid()->toString().'.'.$ext;
    }
}
