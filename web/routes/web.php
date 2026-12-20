<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FotoKegiatanController;
use App\Http\Controllers\ImporController;
use App\Http\Controllers\InputSurveiController;
use App\Http\Controllers\KerugianController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PetaController;
use App\Http\Controllers\PublikController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\RekomendasiController;
use App\Http\Controllers\UnggahSurveiController;
use Illuminate\Support\Facades\Route;

// ---- Situs publik (tanpa login): hanya informasi dan angka teragregat per kab/kota ----
Route::get('/', [PublikController::class, 'beranda'])->name('beranda');
Route::get('/tentang', [PublikController::class, 'tentang'])->name('tentang');
Route::get('/hasil-survei', [PublikController::class, 'survei'])->name('survei.publik');
Route::get('/hasil-survei/titik/{kode}', [PublikController::class, 'titikSurvei'])->where('kode', '[0-9]{4}-[0-9]{1,2}-[0-9]{2}')->name('survei.titik');
Route::get('/statistik', [PublikController::class, 'statistik'])->name('statistik');
Route::get('/kenali-rokok-ilegal', [PublikController::class, 'kenali'])->name('kenali');
Route::get('/data', [PublikController::class, 'data'])->name('data');
Route::get('/peta-publik', [PublikController::class, 'peta'])->name('peta.publik');
Route::get('/kontak', [PublikController::class, 'kontak'])->name('kontak');
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/data-publik/kabkota', [PublikController::class, 'kabkota'])->name('publik.kabkota');
    Route::get('/data-publik/sebaran', [PublikController::class, 'sebaran'])->name('publik.sebaran');
    Route::get('/data-publik/penindakan.csv', [PublikController::class, 'csv'])->name('publik.csv');
});

// ---- Masuk petugas ----
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'form'])->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk'])->name('masuk');
    Route::get('/masuk-surveyor', [AuthController::class, 'formSurveyor'])->name('masuk.surveyor');
    Route::post('/masuk-surveyor', [AuthController::class, 'masukSurveyor'])->name('masuk.surveyor.kirim');
});

// ---- Aplikasi (perlu login) ----
Route::middleware(['auth', 'aktif', 'sandi'])->group(function () {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');
    Route::get('/ganti-sandi', [AuthController::class, 'formSandi'])->name('sandi');
    Route::post('/ganti-sandi', [AuthController::class, 'simpanSandi'])->middleware('throttle:10,1')->name('sandi.simpan');

    // Data penindakan: tidak untuk peran surveyor (surveyor hanya membuka menu Unggah hasil survei)
    Route::middleware('peran:admin,operator,penampil')->group(function () {
        Route::get('/peta', [PetaController::class, 'index'])->name('peta');
        Route::get('/api/kabkota', [PetaController::class, 'kabkota'])->name('api.kabkota');
        Route::get('/api/titik', [PetaController::class, 'titik'])->name('api.titik');
        Route::get('/api/wilayah', [PetaController::class, 'wilayah'])->name('api.wilayah');
        Route::get('/rekap', [RekapController::class, 'index'])->name('rekap');
        Route::get('/rekap/ekspor', [RekapController::class, 'ekspor'])->name('rekap.ekspor');
        Route::get('/kerugian', [KerugianController::class, 'index'])->name('kerugian');
        Route::get('/rekomendasi', [RekomendasiController::class, 'index'])->name('rekomendasi');
        Route::get('/rekomendasi/unduh', [RekomendasiController::class, 'unduh'])->name('rekomendasi.unduh');
    });

    // Unggah hasil survei: surveyor mengirim berkas instrumen dan foto bukti; admin memeriksa
    Route::middleware('peran:surveyor,admin')->group(function () {
        Route::get('/unggah', [UnggahSurveiController::class, 'index'])->name('unggah');
        Route::get('/unggah/{id}/berkas', [UnggahSurveiController::class, 'berkas'])->whereNumber('id')->name('unggah.berkas');
        Route::get('/unggah/{id}/lihat', [UnggahSurveiController::class, 'lihat'])->whereNumber('id')->name('unggah.lihat');
        Route::get('/unggah/foto/{id}', [UnggahSurveiController::class, 'foto'])->whereNumber('id')->name('unggah.foto');
    });
    // Input survei: jawaban instrumen diketik; surveyor terbatas pada kab/kotanya
    Route::middleware('peran:surveyor,admin')->group(function () {
        Route::get('/input-survei', [InputSurveiController::class, 'index'])->name('input');
        Route::get('/input-survei/desa', [InputSurveiController::class, 'desa'])->name('input.desa');
        Route::get('/input-survei/baru/{instrumen}', [InputSurveiController::class, 'baru'])->where('instrumen', '[123]')->name('input.baru');
        Route::post('/input-survei/baru/{instrumen}', [InputSurveiController::class, 'simpan'])->where('instrumen', '[123]')->name('input.simpan');
        Route::get('/input-survei/{id}', [InputSurveiController::class, 'ubah'])->whereNumber('id')->name('input.ubah');
        Route::post('/input-survei/{id}', [InputSurveiController::class, 'perbarui'])->whereNumber('id')->name('input.perbarui');
        Route::post('/input-survei/{id}/hapus', [InputSurveiController::class, 'hapus'])->whereNumber('id')->name('input.hapus');
    });
    // Foto kegiatan: surveyor mengunggah dokumentasi kab/kota-nya; admin melihat semuanya
    Route::middleware('peran:surveyor,admin')->group(function () {
        Route::get('/foto-kegiatan', [FotoKegiatanController::class, 'index'])->name('foto');
        Route::get('/foto-kegiatan/{id}/lihat', [FotoKegiatanController::class, 'lihat'])->whereNumber('id')->name('foto.lihat');
        Route::get('/foto-kegiatan/{id}/berkas', [FotoKegiatanController::class, 'berkas'])->whereNumber('id')->name('foto.berkas');
    });
    Route::middleware('peran:surveyor')->group(function () {
        Route::get('/foto-kegiatan/tambah', [FotoKegiatanController::class, 'tambah'])->name('foto.tambah');
        Route::post('/foto-kegiatan', [FotoKegiatanController::class, 'simpan'])->name('foto.simpan');
        Route::get('/foto-kegiatan/{id}/edit', [FotoKegiatanController::class, 'edit'])->whereNumber('id')->name('foto.edit');
        Route::post('/foto-kegiatan/{id}', [FotoKegiatanController::class, 'ubah'])->whereNumber('id')->name('foto.ubah');
        Route::post('/foto-kegiatan/{id}/hapus', [FotoKegiatanController::class, 'hapus'])->whereNumber('id')->name('foto.hapus');
    });
    Route::middleware('peran:surveyor')->group(function () {
        Route::post('/unggah',[UnggahSurveiController::class, 'simpan'])->name('unggah.simpan');
        Route::get('/unggah/tambah', [UnggahSurveiController::class, 'tambah'])->name('unggah.tambah');
        Route::get('/unggah/{paket}/edit', [UnggahSurveiController::class, 'edit'])->whereUuid('paket')->name('unggah.edit');
        Route::post('/unggah/{paket}', [UnggahSurveiController::class, 'ubah'])->whereUuid('paket')->name('unggah.ubah');
        Route::get('/unggah-lembar', [UnggahSurveiController::class, 'index'])->name('unggah.lembar');
        Route::get('/unggah-lembar/tambah', [UnggahSurveiController::class, 'tambahLembar'])->name('unggah.lembar.tambah');
        Route::post('/unggah-lembar', [UnggahSurveiController::class, 'simpanLembar'])->name('unggah.lembar.simpan');
        Route::get('/unggah-lembar/{paket}/edit', [UnggahSurveiController::class, 'editPaket'])->whereUuid('paket')->name('unggah.lembar.edit');
        Route::post('/unggah-lembar/{paket}', [UnggahSurveiController::class, 'ubahPaket'])->whereUuid('paket')->name('unggah.lembar.ubah');
        Route::post('/unggah-lembar/{paket}/hapus', [UnggahSurveiController::class, 'hapusPaket'])->whereUuid('paket')->name('unggah.lembar.hapus');
        Route::post('/unggah/{paket}/hapus', [UnggahSurveiController::class, 'hapus'])->whereUuid('paket')->name('unggah.hapus');
    });

    Route::middleware('peran:admin')->group(function () {
        Route::post('/unggah/{id}/periksa', [UnggahSurveiController::class, 'periksa'])->whereNumber('id')->name('unggah.periksa');

        Route::get('/impor', [ImporController::class, 'index'])->name('impor');
        Route::post('/impor', [ImporController::class, 'unggah'])->name('impor.unggah');
        Route::get('/impor/{id}', [ImporController::class, 'tampil'])->whereNumber('id')->name('impor.tampil');
        Route::post('/impor/{id}/simpan', [ImporController::class, 'simpan'])->whereNumber('id')->name('impor.simpan');
        Route::post('/impor/{id}/batal', [ImporController::class, 'batal'])->whereNumber('id')->name('impor.batal');

        Route::post('/kerugian/hitung', [KerugianController::class, 'hitung'])->name('kerugian.hitung');
        Route::post('/kerugian/{versi}/final', [KerugianController::class, 'final'])->whereNumber('versi')->name('kerugian.final');

        Route::post('/rekomendasi/{id}', [RekomendasiController::class, 'sunting'])->whereNumber('id')->name('rekomendasi.sunting');
        Route::post('/rekomendasi/{id}/status', [RekomendasiController::class, 'status'])->whereNumber('id')->name('rekomendasi.status');

        // Data Master: data operasi (sheet DATA gabungan) dan master dinamis (merek, tarif, surveyor, titik acuan)
        Route::get('/master', [MasterController::class, 'index'])->name('master');
        Route::get('/master/operasi/ekspor', [MasterController::class, 'operasiEkspor'])->name('master.operasi.ekspor');
        Route::get('/master/operasi/baru', [MasterController::class, 'operasiBaru'])->name('master.operasi.baru');
        Route::post('/master/operasi', [MasterController::class, 'operasiSimpan'])->name('master.operasi.simpan');
        Route::get('/master/operasi/{id}', [MasterController::class, 'operasiTampil'])->whereNumber('id')->name('master.operasi.tampil');
        Route::post('/master/operasi/{id}', [MasterController::class, 'operasiUbah'])->whereNumber('id')->name('master.operasi.ubah');
        Route::post('/master/operasi/{id}/aktif', [MasterController::class, 'operasiAktif'])->whereNumber('id')->name('master.operasi.aktif');
        Route::post('/master/operasi/{id}/hapus', [MasterController::class, 'operasiHapus'])->whereNumber('id')->name('master.operasi.hapus');
        Route::post('/master/operasi/{id}/pelanggar', [MasterController::class, 'pelanggarTambah'])->whereNumber('id')->name('master.pelanggar.tambah');
        Route::post('/master/pelanggar/{pid}', [MasterController::class, 'pelanggarUbah'])->whereNumber('pid')->name('master.pelanggar.ubah');
        Route::post('/master/pelanggar/{pid}/hapus', [MasterController::class, 'pelanggarHapus'])->whereNumber('pid')->name('master.pelanggar.hapus');
        Route::post('/master/penugasan', [MasterController::class, 'penugasan'])->name('master.penugasan');
        Route::post('/master/{entitas}', [MasterController::class, 'simpan'])->where('entitas', 'merek|tarif|surveyor|poi')->name('master.simpan');
        Route::post('/master/{entitas}/{id}/hapus', [MasterController::class, 'hapus'])->where('entitas', 'merek|tarif|surveyor|poi')->name('master.hapus');

        Route::get('/pengaturan', [PengaturanController::class, 'index'])->name('pengaturan');
        Route::post('/pengaturan/bobot', [PengaturanController::class, 'simpanBobot'])->name('pengaturan.bobot');
        Route::post('/pengaturan/pendukung', [PengaturanController::class, 'simpanPendukung'])->name('pengaturan.pendukung');
        Route::post('/pengaturan/pengguna', [PengaturanController::class, 'simpanPengguna'])->name('pengaturan.pengguna');
        Route::post('/pengaturan/surveyor/kredensial', [PengaturanController::class, 'kredensialSurveyor'])->name('pengaturan.surveyor.kredensial');
        Route::post('/pengaturan/pengguna/{id}', [PengaturanController::class, 'ubahPengguna'])->whereNumber('id')->name('pengaturan.pengguna.ubah');
    });
});
