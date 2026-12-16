<?php

namespace App\Http\Controllers;

use App\Http\Middleware\JagaSandi;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function form()
    {
        return view('masuk');
    }

    public function formSurveyor()
    {
        return view('masuk_surveyor', ['kabkota' => DB::select('SELECT kode, nama FROM ref.kabkota ORDER BY kode')]);
    }

    /** Masuk surveyor: pilih kab/kota lalu kata sandi (satu akun per kab/kota). */
    public function masukSurveyor(Request $request)
    {
        $data = $request->validate([
            'kode_kab' => ['required', 'string', 'max:5'],
            'sandi' => ['required', 'string'],
        ], [
            'kode_kab.required' => 'Pilih kabupaten/kota.',
            'sandi.required' => 'Kata sandi wajib diisi.',
        ]);

        $kunci = 'kab|'.$data['kode_kab'].'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);

            return back()->withErrors(['kode_kab' => "Terlalu banyak percobaan. Coba lagi dalam {$detik} detik."])->onlyInput('kode_kab');
        }

        $akun = DB::selectOne("SELECT email FROM app.pengguna WHERE peran = 'surveyor' AND kode_kab = ?", [$data['kode_kab']]);
        $berhasil = $akun && Auth::attempt(['email' => $akun->email, 'password' => $data['sandi'], 'aktif' => true]);

        if (! $berhasil) {
            RateLimiter::hit($kunci, 60);

            return back()->withErrors(['kode_kab' => 'Kata sandi salah, atau akun kabupaten/kota ini belum aktif.'])->onlyInput('kode_kab');
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();
        JagaSandi::catat($request, Auth::user());

        return redirect(Auth::user()->halamanAwal());
    }

    public function masuk(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'sandi' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak benar.',
            'sandi.required' => 'Kata sandi wajib diisi.',
        ]);

        $kunci = Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);

            return back()->withErrors(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$detik} detik."])->onlyInput('email');
        }

        $berhasil = Auth::attempt([
            'email' => $data['email'],
            'password' => $data['sandi'],
            'aktif' => true,
        ]);

        if (! $berhasil) {
            RateLimiter::hit($kunci, 60);

            return back()->withErrors(['email' => 'Email atau kata sandi salah, atau akun tidak aktif.'])->onlyInput('email');
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();

        JagaSandi::catat($request, Auth::user());

        // Surveyor selalu ke menu unggahan: alamat tujuan semula (mis. /peta) bisa terlarang baginya
        $awal = Auth::user()->halamanAwal();

        return Auth::user()->peran === 'surveyor' ? redirect($awal) : redirect()->intended($awal);
    }

    public function formSandi()
    {
        return view('ganti_sandi');
    }

    /** Ganti sandi sendiri (menu Ganti sandi). Menghapus tanda "masih sandi awal". */
    public function simpanSandi(Request $request)
    {
        $data = $request->validate([
            'sandi_lama' => ['required', 'string'],
            'sandi' => ['required', 'string', 'min:10', 'max:100', 'confirmed', 'different:sandi_lama', 'not_in:1234567890,0123456789,9876543210'],
        ], [
            'sandi_lama.required' => 'Isi kata sandi sekarang.',
            'sandi.required' => 'Isi kata sandi baru.',
            'sandi.min' => 'Kata sandi baru minimal 10 karakter.',
            'sandi.max' => 'Kata sandi baru maksimal 100 karakter.',
            'sandi.confirmed' => 'Ulangan kata sandi baru tidak sama.',
            'sandi.different' => 'Kata sandi baru harus berbeda dari yang sekarang.',
            'sandi.not_in' => 'Kata sandi itu terlalu mudah ditebak.',
        ]);
        $pengguna = Auth::user();
        if (! Hash::check($data['sandi_lama'], $pengguna->kata_sandi_hash)) {
            return back()->withErrors(['sandi_lama' => 'Kata sandi sekarang salah.']);
        }

        $hash = Hash::make($data['sandi']);
        Audit::jalankan(fn () => DB::update('UPDATE app.pengguna SET kata_sandi_hash = ?, wajib_ganti_sandi = false WHERE id = ?', [$hash, $pengguna->id]));
        $pengguna->kata_sandi_hash = $hash;
        $request->session()->regenerate();
        JagaSandi::catat($request, $pengguna);

        return redirect($pengguna->halamanAwal())->with('info', 'Kata sandi sudah diganti.');
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }
}
