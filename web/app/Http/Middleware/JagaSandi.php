<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bila sandi akun berubah (diganti pemiliknya atau admin), sesi lain yang masuk dengan sandi lama diakhiri.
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
        if ($pengguna && $request->session()->get(self::KUNCI) !== hash('sha256', $pengguna->kata_sandi_hash)) {
            $surveyor = $pengguna->peran === 'surveyor' && $pengguna->kode_kab;
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($surveyor ? 'masuk.surveyor' : 'login')
                ->withErrors([$surveyor ? 'kode_kab' : 'email' => 'Sesi berakhir. Silakan masuk lagi.']);
        }

        return $next($request);
    }
}
