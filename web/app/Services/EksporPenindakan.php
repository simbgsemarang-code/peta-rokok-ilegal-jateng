<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Menulis data operasi ke Excel dengan susunan kolom yang sama dengan sheet DATA "Data Gabungan Operasi Cukai",
 * sehingga berkasnya bisa dibaca lagi oleh ImporPenindakan. Hanya operasi aktif dari batch yang disimpan.
 */
class EksporPenindakan
{
    private const KOLOM = [   // judul => lebar
        'Tahun' => 8, 'Kab/Kota' => 26, 'Tim' => 8, 'Tanggal (asli)' => 26, 'Tgl Mulai' => 12, 'Bulan' => 7,
        'Nama Pemilik' => 24, 'Nama Toko / Kendaraan' => 26, 'Alamat' => 48, 'Merk' => 22, 'Jumlah (Batang)' => 15, 'Jenis' => 26,
        'Operasi (1 = baris pertama)' => 14, 'Pelanggar (1 = baris pertama)' => 14, 'Sumber' => 34, 'Kecamatan' => 18,
        'Estimasi Koordinat (lat, lon)' => 24, 'Ketelitian Estimasi' => 18,
    ];

    private const KETELITIAN = ['titik' => 'titik alamat', 'desa' => 'desa/dusun', 'kecamatan' => 'kecamatan', 'kabkota' => 'kabupaten/kota'];

    /** Satu baris per temuan merek; pelanggar tanpa temuan dan operasi tanpa pelanggar tetap ditulis satu baris. */
    public static function data(?int $tahun): array
    {
        return DB::select("
            SELECT o.id AS operasi_id, o.tahun, k.nama AS kab, o.tim, o.tanggal_asli, o.tanggal_mulai, o.bulan, o.hasil, o.sumber,
                   p.id AS pelanggar_id, p.nama_pemilik, p.nama_toko_kendaraan, p.alamat, p.ketelitian_lokasi,
                   COALESCE(p.kecamatan_teks, upper(c.nama)) AS kecamatan, ST_Y(p.geom) AS lat, ST_X(p.geom) AS lon,
                   t.merek_asli, t.jumlah_batang
            FROM penindakan.operasi o
            JOIN app.batch_impor b ON b.id = o.batch_id AND b.status = 'disimpan'
            JOIN ref.kabkota k ON k.kode = o.kode_kab
            LEFT JOIN penindakan.pelanggar p ON p.operasi_id = o.id
            LEFT JOIN ref.kecamatan c ON c.kode = p.kode_kec
            LEFT JOIN penindakan.temuan_merek t ON t.pelanggar_id = p.id
            WHERE o.aktif".($tahun ? ' AND o.tahun = ?' : '').'
            ORDER BY o.tahun, o.tanggal_mulai NULLS LAST, o.id, p.id, t.id', $tahun ? [$tahun] : []);
    }

    public static function buku(array $data): Spreadsheet
    {
        $buku = new Spreadsheet();
        $ws = $buku->getActiveSheet();
        $ws->setTitle('DATA');

        $k = 0;
        foreach (self::KOLOM as $judul => $lebar) {
            $huruf = Coordinate::stringFromColumnIndex(++$k);
            $ws->setCellValue($huruf.'1', $judul);
            $ws->getColumnDimension($huruf)->setWidth($lebar);
        }
        $akhir = Coordinate::stringFromColumnIndex($k);
        $ws->getStyle("A1:{$akhir}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '16264A']],
            'alignment' => ['wrapText' => true, 'vertical' => 'center'],
        ]);
        $ws->freezePane('A2');

        $n = 1;
        $tulis = function (array $isi) use ($ws, &$n) {
            $n++;
            foreach ($isi as $i => $v) {
                if ($v === null || $v === '') {
                    continue;
                }
                $sel = Coordinate::stringFromColumnIndex($i + 1).$n;
                // teks ditulis sebagai teks: isian yang diawali "=" tidak boleh berubah menjadi rumus
                is_string($v) ? $ws->setCellValueExplicit($sel, $v, DataType::TYPE_STRING) : $ws->setCellValue($sel, $v);
            }
        };

        $opLalu = $plLalu = null;
        foreach ($data as $r) {
            $xy = $r->lat !== null && $r->lon !== null;
            $operasi = [
                (int) $r->tahun,
                mb_strtoupper($r->kab),
                $r->tim,
                $r->tanggal_asli,
                $r->tanggal_mulai ? XlDate::PHPToExcel(substr($r->tanggal_mulai, 0, 10)) : null,
                $r->bulan === null ? null : (int) $r->bulan,
            ];
            $baru = $r->operasi_id !== $opLalu;
            // Operasi pembinaan/nihil yang juga mencatat temuan: baris pembuka tersendiri memegang jenis operasinya,
            // baris temuannya berjenis TEMUAN (sama dengan berkas asli), supaya jumlah batang tidak hilang saat dibaca ulang.
            $campuran = $r->merek_asli !== null && $r->hasil !== 'TEMUAN';
            if ($baru && $campuran) {
                $tulis([...$operasi, null, null, null, null, 0, $r->hasil, 1, 0, $r->sumber]);
                $baru = false;
            }
            $tulis([
                ...$operasi,
                $r->nama_pemilik,
                $r->nama_toko_kendaraan,
                $r->alamat,
                $r->merek_asli,
                (int) $r->jumlah_batang,
                $campuran ? 'TEMUAN' : $r->hasil,
                $baru ? 1 : 0,
                $r->pelanggar_id !== null && $r->pelanggar_id !== $plLalu ? 1 : 0,
                $r->sumber,
                $r->kecamatan,
                $xy ? sprintf('%.6F, %.6F', $r->lat, $r->lon) : null,
                $xy ? (self::KETELITIAN[$r->ketelitian_lokasi] ?? $r->ketelitian_lokasi) : null,
            ]);
            $opLalu = $r->operasi_id;
            $plLalu = $r->pelanggar_id;
        }

        if ($n > 1) {
            $ws->getStyle("E2:E{$n}")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            $ws->getStyle("K2:K{$n}")->getNumberFormat()->setFormatCode('#,##0');
        }
        $ws->setAutoFilter("A1:{$akhir}{$n}");

        return $buku;
    }
}
