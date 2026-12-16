<?php

use App\Http\Middleware\JagaSandi;
use App\Http\Middleware\PastikanAktif;
use App\Http\Middleware\PeranMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['peran' => PeranMiddleware::class, 'aktif' => PastikanAktif::class, 'sandi' => JagaSandi::class]);
        // Yang sudah masuk lalu membuka halaman masuk diarahkan ke aplikasi, bukan ke beranda publik
        $middleware->redirectUsersTo(fn (\Illuminate\Http\Request $request) => $request->user()->halamanAwal());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['sandi', 'sandi_lama', 'sandi_confirmation', 'sandi_awal']);
    })->create();
