<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Pengaturan tabel berhalaman dari alamat: jumlah baris (per), urutan (urut, arah), dan nomor halaman (hal). */
class Tabel
{
    public const PILIHAN_BARIS = [10, 25, 50, 100];
    public const BARIS_BAWAAN = 25;

    /**
     * @param  array<string,string>  $kolom   nama di alamat => ekspresi SQL; hanya ekspresi dari daftar ini yang masuk ke ORDER BY
     * @param  string  $bawaan  ORDER BY bila pengguna tidak memilih kolom
     * @param  string  $pemutus  kolom unik agar isi tiap halaman tetap bila nilainya sama
     */
    public static function pengaturan(Request $request, array $kolom, string $bawaan, string $pemutus): array
    {
        $per = in_array($request->integer('per'), self::PILIHAN_BARIS, true) ? $request->integer('per') : self::BARIS_BAWAAN;
        $urut = is_string($request->query('urut')) && isset($kolom[$request->query('urut')]) ? $request->query('urut') : null;
        $arah = $request->query('arah') === 'asc' ? 'asc' : 'desc';

        return [
            'perHalaman' => $per, 'urut' => $urut, 'arah' => $arah,
            'orderBy' => $urut ? "{$kolom[$urut]} {$arah} NULLS LAST, {$pemutus} {$arah}" : $bawaan,
        ];
    }

    /** Nomor di luar jangkauan (diketik atau sisa filter lama) dibawa ke halaman yang ada. */
    public static function halaman(Request $request, int $total, int $perHalaman): int
    {
        return min(max(1, $request->integer('hal', 1)), max(1, (int) ceil($total / $perHalaman)));
    }
}
