<?php

namespace App\Http\Controllers;

use App\Services\EksporRekap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    private const NAMA_BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    public function index(Request $request)
    {
        [$tab, $batasKab] = $this->pilihan($request);

        return view('rekap', $this->isi($tab, $batasKab) + [
            'tab' => $tab, 'batasKab' => $batasKab, 'namaBulan' => self::NAMA_BULAN, 'daftarTahun' => $this->daftarTahun($batasKab),
        ]);
    }

    /** Unduh tab yang sedang dibuka sebagai Excel, untuk satu tahun atau semua tahun. */
    public function ekspor(Request $request): StreamedResponse
    {
        [$tab, $batasKab] = $this->pilihan($request);
        $tahun = $request->integer('tahun') ?: null;
        abort_if($tahun && ! in_array($tahun, $this->daftarTahun($batasKab), true), 404);

        $data = $this->isi($tab, $batasKab, $tahun);
        $wilayah = $batasKab
            ? (DB::selectOne('SELECT nama FROM ref.kabkota WHERE kode = ?', [$batasKab])->nama ?? $batasKab)
            : 'Jawa Tengah';
        $keterangan = $wilayah.' · '.($tahun ? 'tahun '.$tahun : 'semua tahun').' · diunduh '.now()->translatedFormat('j M Y H:i').' WIB';
        if ($tab === 'bulanan') {
            $keterangan .= ' · operasi tanpa tanggal tidak ikut dihitung';
        }

        $buku = EksporRekap::buku($tab, $data['tahun'], $data['baris'], self::NAMA_BULAN, $keterangan);
        $jenis = ['kabkota' => 'per Kab-Kota', 'bulanan' => 'per Bulan', 'merek' => 'per Merek'][$tab];
        $nama = "Rekap Penindakan {$jenis} ".($tahun ?: 'Semua Tahun').'.xlsx';

        return response()->streamDownload(fn () => (new Xlsx($buku))->save('php://output'), $nama,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** @return array{0:string, 1:?string} tab yang diminta dan batas kab/kota pengguna */
    private function pilihan(Request $request): array
    {
        $tab = in_array($request->query('tab'), ['bulanan', 'merek'], true) ? $request->query('tab') : 'kabkota';
        $pengguna = $request->user();

        // Operator hanya melihat kab/kota sendiri
        return [$tab, $pengguna->peran === 'operator' ? $pengguna->kode_kab : null];
    }

    private function isi(string $tab, ?string $batasKab, ?int $tahun = null): array
    {
        return match ($tab) {
            'bulanan' => $this->bulanan($batasKab, $tahun),
            'merek' => $this->merek($batasKab, $tahun),
            default => $this->kabkota($batasKab, $tahun),
        };
    }

    private function daftarTahun(?string $batasKab): array
    {
        return array_map(fn ($r) => (int) $r->tahun, DB::select(
            'SELECT DISTINCT tahun FROM penindakan.v_rekap_kabkota'.($batasKab ? ' WHERE kode_kab = ?' : '').' ORDER BY tahun',
            $batasKab ? [$batasKab] : []));
    }

    /** Klausa WHERE dan nilai ikatnya dari batas kab/kota dan tahun (keduanya boleh kosong). */
    private function saring(array $syarat, ?string $batasKab, ?int $tahun, string $awalan = ''): array
    {
        $ikat = [];
        if ($batasKab) {
            $syarat[] = $awalan.'kode_kab = ?';
            $ikat[] = $batasKab;
        }
        if ($tahun) {
            $syarat[] = $awalan.'tahun = ?';
            $ikat[] = $tahun;
        }

        return [$syarat ? ' WHERE '.implode(' AND ', $syarat) : '', $ikat];
    }

    private function kabkota(?string $batasKab, ?int $tahunPilih = null): array
    {
        [$where, $ikat] = $this->saring([], $batasKab, $tahunPilih, 'r.');
        $rows = DB::select('
            SELECT k.kode, k.nama, r.tahun, r.operasi, r.pelanggar, r.jumlah_batang
            FROM penindakan.v_rekap_kabkota r JOIN ref.kabkota k ON k.kode = r.kode_kab'
            .$where.' ORDER BY k.kode, r.tahun', $ikat);

        $tahun = [];
        $baris = [];
        foreach ($rows as $r) {
            $tahun[$r->tahun] = true;
            $baris[$r->kode]['nama'] = $r->nama;
            $baris[$r->kode]['t'][$r->tahun] = ['operasi' => (int) $r->operasi, 'pelanggar' => (int) $r->pelanggar, 'batang' => (int) $r->jumlah_batang];
        }
        ksort($tahun);

        return ['tahun' => array_keys($tahun), 'baris' => $baris];
    }

    private function bulanan(?string $batasKab, ?int $tahunPilih = null): array
    {
        [$where, $ikat] = $this->saring(['bulan IS NOT NULL'], $batasKab, $tahunPilih);
        $rows = DB::select('
            SELECT tahun, bulan, count(*) AS pelanggar, COALESCE(sum(jumlah_batang), 0) AS batang
            FROM penindakan.v_pelanggar_anonim'.$where.' GROUP BY tahun, bulan', $ikat);

        $tahun = [];
        $baris = [];
        foreach ($rows as $r) {
            $tahun[$r->tahun] = true;
            $baris[(int) $r->bulan][$r->tahun] = ['pelanggar' => (int) $r->pelanggar, 'batang' => (int) $r->batang];
        }
        ksort($tahun);
        ksort($baris);

        return ['tahun' => array_keys($tahun), 'baris' => $baris];
    }

    private function merek(?string $batasKab, ?int $tahunPilih = null): array
    {
        [$where, $ikat] = $this->saring([], $batasKab, $tahunPilih, 'v.');
        $rows = DB::select('
            SELECT COALESCE(m.nama_baku, upper(trim(t.merek_asli))) AS merek, v.tahun,
                   sum(t.jumlah_batang) AS batang, count(DISTINCT v.id) AS pelanggar
            FROM penindakan.temuan_merek t
            JOIN penindakan.v_pelanggar v ON v.id = t.pelanggar_id
            LEFT JOIN ref.merek m ON m.id = t.merek_id'
            .$where.' GROUP BY 1, 2', $ikat);

        $tahun = [];
        $baris = [];
        foreach ($rows as $r) {
            $tahun[$r->tahun] = true;
            $baris[$r->merek]['t'][$r->tahun] = ['pelanggar' => (int) $r->pelanggar, 'batang' => (int) $r->batang];
            $baris[$r->merek]['total'] = ($baris[$r->merek]['total'] ?? 0) + (int) $r->batang;
        }
        ksort($tahun);
        uasort($baris, fn ($a, $b) => $b['total'] <=> $a['total']);

        return ['tahun' => array_keys($tahun), 'baris' => array_slice($baris, 0, 40, true)];
    }
}
