<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dua penjagaan untuk sesi yang sudah masuk:
 * 1. Bila sandi akun berubah (diganti pemiliknya atau admin), sesi lain yang masuk dengan sandi lama diakhiri.
 * 2. Akun dengan sandi awal hanya boleh membuka halaman ganti sandi sampai sandinya diganti.
 */
class JagaSandi
{
    public const KUNCI = 'sidik_sandi';

    public static function catat(Request $request, Pengguna $pengguna): void
    {
        $request->session()->put(self::KUNCI, hash('sha256', $pengguna->kata_sandi_hash));
    }

    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();
        if ($pengguna) {
            if ($request->session()->get(self::KUNCI) !== hash('sha256', $pengguna->kata_sandi_hash)) {
                $surveyor = $pengguna->peran === 'surveyor' && $pengguna->kode_kab;
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route($surveyor ? 'masuk.surveyor' : 'login')
                    ->withErrors([$surveyor ? 'kode_kab' : 'email' => 'Sesi berakhir. Silakan masuk lagi.']);
            }
            if ($pengguna->wajib_ganti_sandi && ! $request->routeIs('sandi', 'sandi.simpan', 'keluar')) {
                return redirect()->route('sandi');
            }
        }

        return $next($request);
    }
}
