<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        return redirect()->route('unggah');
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

        // Surveyor selalu ke menu unggahan: alamat tujuan semula (mis. /peta) bisa terlarang baginya
        $awal = Auth::user()->halamanAwal();

        return Auth::user()->peran === 'surveyor' ? redirect($awal) : redirect()->intended($awal);
    }

    public function keluar(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }
}
