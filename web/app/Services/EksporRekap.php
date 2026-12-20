<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Menulis satu tab halaman Rekap penindakan ke Excel dengan susunan kolom yang sama seperti di layar. */
class EksporRekap
{
    private const BARIS_JUDUL = 4;   // baris pertama judul kolom (dua tingkat: 4 dan 5)

    /**
     * @param  string  $tab   'kabkota' | 'bulanan' | 'merek'
     * @param  array  $tahun  tahun yang tampil sebagai kolom
     * @param  array  $baris  bentuk yang sama dengan yang dipakai view rekap
     */
    public static function buku(string $tab, array $tahun, array $baris, array $namaBulan, string $keterangan): Spreadsheet
    {
        $buku = new Spreadsheet();
        $buku->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $ws = $buku->getActiveSheet();
        $n = count($tahun);

        // susunan kolom: [judul atas, judul bawah (tahun) atau null]
        if ($tab === 'merek') {
            $ws->setTitle('Per merek');
            $judul = 'Rekap penindakan per merek (40 teratas)';
            $kolom = [['Merek', null]];
            foreach ($tahun as $t) {
                $kolom[] = ['Jumlah batang', $t];
            }
            $kolom[] = ['Total batang', null];
            $kolom[] = ['Pelanggar', null];
        } else {
            $ws->setTitle($tab === 'bulanan' ? 'Per bulan' : 'Per kab-kota');
            $judul = $tab === 'bulanan' ? 'Rekap penindakan per bulan' : 'Rekap penindakan per kab/kota';
            $kolom = [[$tab === 'bulanan' ? 'Bulan' : 'Kab/Kota', null]];
            foreach (['Pelanggar', 'Jumlah batang'] as $kelompok) {
                foreach ($tahun as $t) {
                    $kolom[] = [$kelompok, $t];
                }
            }
            if ($tab === 'kabkota') {
                $kolom[] = ['Operasi', null];
            }
        }

        self::teks($ws, 1, 1, $judul);
        self::teks($ws, 1, 2, $keterangan);
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        self::judulKolom($ws, $kolom);

        $mulai = self::BARIS_JUDUL + 2;
        $r = $mulai;
        foreach ($baris as $kunci => $b) {
            if ($tab === 'merek') {
                self::teks($ws, 1, $r, (string) $kunci);
                foreach ($tahun as $i => $t) {
                    self::angka($ws, 2 + $i, $r, $b['t'][$t]['batang'] ?? null);
                }
                $ws->setCellValue([2 + $n, $r], '=SUM('.self::huruf(2).$r.':'.self::huruf(1 + $n).$r.')');
                self::angka($ws, 3 + $n, $r, array_sum(array_column($b['t'], 'pelanggar')));
            } else {
                $perTahun = $tab === 'bulanan' ? $b : $b['t'];
                self::teks($ws, 1, $r, $tab === 'bulanan' ? ($namaBulan[$kunci] ?? (string) $kunci) : $b['nama']);
                foreach ($tahun as $i => $t) {
                    self::angka($ws, 2 + $i, $r, $perTahun[$t]['pelanggar'] ?? null);
                    self::angka($ws, 2 + $n + $i, $r, $perTahun[$t]['batang'] ?? null);
                }
                if ($tab === 'kabkota') {
                    self::angka($ws, 2 + 2 * $n, $r, array_sum(array_column($b['t'], 'operasi')));
                }
            }
            $r++;
        }

        $terakhir = count($kolom);
        if ($r > $mulai) {   // baris jumlah
            self::teks($ws, 1, $r, $tab === 'kabkota' ? 'Jawa Tengah' : 'Jumlah');
            // jumlah pelanggar per merek tidak dijumlahkan: satu pelanggar bisa membawa beberapa merek
            $sampai = $tab === 'merek' ? $terakhir - 1 : $terakhir;
            for ($k = 2; $k <= $sampai; $k++) {
                $h = self::huruf($k);
                $ws->setCellValue($h.$r, "=SUM({$h}{$mulai}:{$h}".($r - 1).')');
            }
            $ws->getStyle('A'.$r.':'.self::huruf($terakhir).$r)->getFont()->setBold(true);
        } else {
            $r--;
        }

        $akhir = self::huruf($terakhir);
        $ws->getStyle('A'.self::BARIS_JUDUL.":{$akhir}{$r}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('C9D0DC');
        if ($r >= $mulai) {
            $ws->getStyle("B{$mulai}:{$akhir}{$r}")->getNumberFormat()->setFormatCode('#,##0');
        }
        $ws->getColumnDimension('A')->setWidth(28);
        for ($k = 2; $k <= $terakhir; $k++) {
            $ws->getColumnDimension(self::huruf($k))->setWidth(14);
        }
        $ws->freezePane('B'.$mulai);
        $ws->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);

        return $buku;
    }

    private static function judulKolom(Worksheet $ws, array $kolom): void
    {
        $atas = self::BARIS_JUDUL;
        $bawah = $atas + 1;
        $awalKelompok = null;
        foreach ($kolom as $i => [$nama, $tahun]) {
            $k = $i + 1;
            $h = self::huruf($k);
            if ($tahun === null) {
                self::teks($ws, $k, $atas, $nama);
                $ws->mergeCells("{$h}{$atas}:{$h}{$bawah}");

                continue;
            }
            $ws->setCellValue([$k, $bawah], (int) $tahun);
            if (($kolom[$i - 1][0] ?? null) !== $nama) {
                self::teks($ws, $k, $atas, $nama);
                $awalKelompok = $h;
            }
            if (($kolom[$i + 1][0] ?? null) !== $nama && $awalKelompok !== $h) {
                $ws->mergeCells("{$awalKelompok}{$atas}:{$h}{$atas}");
            }
        }
        $ws->getStyle("A{$atas}:".self::huruf(count($kolom)).$bawah)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '16264A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
    }

    private static function huruf(int $k): string
    {
        return Coordinate::stringFromColumnIndex($k);
    }

    /** Teks ditulis sebagai teks, sehingga nama merek yang diawali "=" tidak berubah menjadi rumus. */
    private static function teks(Worksheet $ws, int $k, int $r, string $v): void
    {
        $ws->setCellValueExplicit([$k, $r], $v, DataType::TYPE_STRING);
    }

    /** Sel tanpa data dibiarkan kosong (di layar tampil "–"). */
    private static function angka(Worksheet $ws, int $k, int $r, ?int $v): void
    {
        if ($v !== null) {
            $ws->setCellValue([$k, $r], $v);
        }
    }
}
