<?php

namespace App\Support;

/**
 * Daftar pertanyaan tiga instrumen lapangan, disalin dari berkas resmi di docx/instrumen (jangan diubah
 * redaksinya tanpa mengubah formulir cetaknya).
 *
 * Tiap butir: 'kode', 'tanya', 'opsi' (nomor => pilihan, sesuai nomor di formulir cetak).
 *   'banyak'  => true        boleh lebih dari satu
 *   'lain'    => n           pilihan nomor n punya isian keterangan
 *   'jika'    => [kode, [n]] hanya ditanyakan bila jawaban butir 'kode' salah satu dari [n]
 *   'isian'   => true        jawaban berupa teks bebas
 *   'merek'   => true        tabel merek/jenis produk (instrumen 1)
 */
class Instrumen
{
    public const NAMA = [
        1 => 'Observasi outlet',
        2 => 'Kuesioner pedagang',
        3 => 'Kuesioner konsumen',
    ];

    public const BARIS_MEREK = 10;

    /** Label isian "kode" pada identitas tiap instrumen. */
    public static function labelKode(int $i): string
    {
        return $i === 3 ? 'Kode responden' : 'Kode outlet';
    }

    public static function labelTanggal(int $i): string
    {
        return $i === 1 ? 'Tanggal observasi' : 'Tanggal wawancara';
    }

    /** @return array<int, array{judul: string, pengantar?: string, butir: array<int, array>}> */
    public static function bagian(int $i): array
    {
        return match ($i) {
            1 => self::observasi(),
            2 => self::pedagang(),
            3 => self::konsumen(),
        };
    }

    /** Semua butir sebagai satu daftar. */
    public static function butir(int $i): array
    {
        return array_merge(...array_column(self::bagian($i), 'butir'));
    }

    /** Butir "gerbang" tiap instrumen: wajib diisi agar formulir bisa disimpan. */
    public static function wajib(int $i): array
    {
        return match ($i) {
            1 => ['o2'],
            2 => ['p1'],
            3 => ['k1'],
        };
    }

    private static function q(string $kode, string $tanya, array $opsi, array $lain = []): array
    {
        // nomor pilihan dimulai dari 1, sama dengan formulir cetak
        return ['kode' => $kode, 'tanya' => $tanya, 'opsi' => array_combine(range(1, count($opsi)), $opsi)] + $lain;
    }

    private static function observasi(): array
    {
        return [
            ['judul' => 'Karakteristik outlet', 'butir' => [
                self::q('o1', 'Jenis tempat usaha', ['Warung/toko kelontong', 'Kios khusus rokok', 'Minimarket/toko modern', 'Pedagang kaki lima/gerobak', 'Warung makan/kedai', 'Lainnya'], ['lain' => 6]),
                self::q('o2', 'Apakah outlet menjual rokok pada saat dikunjungi?', ['Ya', 'Tidak', 'Tidak dapat dipastikan']),
                self::q('o3', 'Bagaimana tingkat aktivitas perdagangan saat observasi?', ['Rendah (sedikit transaksi/pelanggan)', 'Sedang', 'Tinggi (ramai transaksi/pelanggan)', 'Tidak dapat diamati'], ['catatan' => 'Gunakan pengamatan singkat; jangan menanyakan omzet pada bagian observasi.']),
                self::q('o4', 'Jenis kawasan tempat outlet berada', ['Pasar/pusat perdagangan', 'Kawasan permukiman', 'Jalan utama/kawasan transportasi', 'Kawasan industri/tempat kerja', 'Kawasan wisata/aktivitas publik', 'Lainnya'], ['lain' => 6]),
            ]],
            ['judul' => 'Produk rokok yang terlihat', 'butir' => [
                self::q('o5', 'Apakah terlihat produk rokok yang dipajang atau disimpan untuk dijual?', ['Ya', 'Tidak']),
                ['kode' => 'merek', 'tanya' => 'Merek/jenis produk yang terlihat', 'merek' => true, 'jika' => ['o5', [1]]],
                self::q('o6', 'Apakah terlihat produk dengan kondisi pita cukai/kemasan yang perlu diverifikasi?', ['Tidak terlihat', 'Terlihat tanpa pita cukai', 'Pita cukai tampak rusak/tidak wajar', 'Kondisi pita/kemasan tidak dapat dipastikan'], ['catatan' => 'Pilih berdasarkan tampilan yang dapat diamati. Jangan menyentuh atau mengambil produk.']),
                self::q('o7', 'Jika ada produk yang perlu diverifikasi, berapa perkiraan jumlah yang terlihat?', ['1–5 bungkus', '6–10 bungkus', '11–20 bungkus', 'Lebih dari 20 bungkus', 'Tidak dapat dihitung', 'Tidak ada'], ['catatan' => "Jika O6 = 'Tidak terlihat', pilih 'Tidak ada'."]),
                self::q('o8', 'Apakah terlihat penawaran/pemesanan rokok melalui media digital?', ['Ada', 'Tidak ada', 'Tidak diamati/tidak dapat dipastikan']),
                self::q('o8_media', 'Media yang terlihat (jika diketahui)', ['WhatsApp', 'Media sosial', 'Marketplace/aplikasi', 'Lainnya'], ['banyak' => true, 'lain' => 4, 'jika' => ['o8', [1]]]),
            ]],
            ['judul' => 'Dokumentasi', 'butir' => [
                self::q('o9', 'Apakah dilakukan dokumentasi foto produk/lokasi?', ['Ada', 'Tidak ada', 'Tidak aman/tidak diizinkan'], ['catatan' => 'Foto hanya jika aman dan diizinkan. Hindari wajah dan identitas pribadi.']),
            ]],
        ];
    }

    private static function pedagang(): array
    {
        $ya = ['jika' => ['p1', [1]]];

        return [
            ['judul' => 'Persetujuan responden', 'pengantar' => 'Selamat pagi/siang. Kami sedang melakukan kajian mengenai pola penjualan dan peredaran rokok di wilayah ini. Wawancara ini untuk kepentingan kajian, bukan pemeriksaan atau penindakan. Bapak/Ibu tidak perlu menyebutkan nama pribadi atau informasi rahasia. Bapak/Ibu boleh tidak menjawab pertanyaan tertentu atau menghentikan wawancara kapan saja. Apakah Bapak/Ibu bersedia?', 'butir' => [
                self::q('p1', 'Apakah Bapak/Ibu bersedia diwawancarai?', ['Ya, bersedia', 'Tidak bersedia']),
            ]],
            ['judul' => 'Karakteristik responden dan usaha', 'butir' => [
                self::q('p2', 'Apa posisi Bapak/Ibu di tempat usaha ini?', ['Pemilik usaha', 'Pengelola/penanggung jawab', 'Pegawai/penjaga', 'Anggota keluarga', 'Lainnya'], ['lain' => 5] + $ya),
                self::q('p3', 'Sudah berapa lama tempat usaha ini berjualan?', ['Kurang dari 1 tahun', '1–3 tahun', '4–6 tahun', 'Lebih dari 6 tahun', 'Tidak tahu/tidak ingat'], $ya),
                self::q('p4', 'Jenis rokok apa yang paling banyak dibeli pelanggan?', ['Rokok kretek mesin', 'Rokok kretek tangan', 'Rokok putih', 'Lebih dari satu jenis sama banyak', 'Tidak tahu'], ['catatan' => 'Jika responden menyebut merek, catat maksimal tiga merek pada catatan.'] + $ya),
            ]],
            ['judul' => 'Sumber dan pola pasokan', 'butir' => [
                self::q('p5', 'Dari mana biasanya tempat usaha memperoleh pasokan rokok?', ['Sales/distributor', 'Grosir/pemasok', 'Pedagang/perantara', 'Pasar/pusat perdagangan', 'Pesanan melalui telepon/aplikasi', 'Mengambil sendiri', 'Sumber lain', 'Tidak tahu/tidak bersedia menjawab'], ['banyak' => true, 'lain' => 7, 'catatan' => 'Jangan meminta nama pribadi atau nomor telepon pemasok.'] + $ya),
                self::q('p6', 'Bagaimana biasanya rokok dikirim atau diterima di tempat usaha?', ['Diantar langsung oleh pemasok/sales', 'Dikirim melalui kurir/angkutan', 'Diambil sendiri oleh pihak usaha', 'Melalui pedagang/perantara', 'Cara lain', 'Tidak tahu'], ['lain' => 5] + $ya),
                self::q('p7', 'Seberapa sering pasokan rokok datang?', ['Setiap hari', 'Beberapa kali dalam seminggu', 'Sekitar satu kali seminggu', 'Beberapa kali dalam sebulan', 'Tidak tentu', 'Tidak tahu'], $ya),
                self::q('p8', 'Dalam satu kali pengadaan, kira-kira berapa jumlah rokok yang biasanya dibeli?', ['1–5 bungkus', '6–10 bungkus', '11–20 bungkus', '1–5 slop', 'Lebih dari 5 slop', 'Jumlahnya tidak tentu', 'Tidak tahu/tidak bersedia menjawab'], $ya),
            ]],
            ['judul' => 'Penjualan dan harga', 'butir' => [
                self::q('p9', 'Berapa kisaran harga jual rokok yang paling banyak dibeli pelanggan?', ['Di bawah Rp10.000/bungkus', 'Rp10.000–Rp15.000/bungkus', 'Rp15.001–Rp20.000/bungkus', 'Di atas Rp20.000/bungkus', 'Harga berbeda-beda', 'Tidak tahu/tidak bersedia menjawab'], $ya),
                self::q('p10', 'Apakah pelanggan biasanya mencari rokok dengan harga murah?', ['Sering', 'Kadang-kadang', 'Jarang', 'Tidak pernah', 'Tidak tahu'], $ya),
                self::q('p11', 'Apakah pelanggan pernah memesan rokok melalui telepon atau media online?', ['Sering', 'Kadang-kadang', 'Tidak pernah', 'Tidak tahu'], $ya),
                self::q('p12', 'Jika ada pesanan melalui media online, media apa yang biasanya digunakan?', ['WhatsApp', 'Facebook/Instagram/TikTok', 'Marketplace/aplikasi belanja', 'Aplikasi pesan/antar', 'Media lain', 'Tidak tahu'], ['banyak' => true, 'lain' => 5, 'jika' => ['p11', [1, 2]]]),
            ]],
            ['judul' => 'Pengetahuan dan pengalaman terkait pita cukai', 'butir' => [
                self::q('p13', 'Apakah Bapak/Ibu pernah menerima informasi atau sosialisasi tentang ketentuan pita cukai atau rokok ilegal?', ['Pernah', 'Tidak pernah', 'Tidak ingat'], $ya),
                self::q('p14', 'Dari mana Bapak/Ibu memperoleh informasi tersebut?', ['Petugas pemerintah/Bea Cukai/Satpol PP', 'Media sosial/internet', 'Televisi/radio/koran', 'Asosiasi/komunitas/pemasok', 'Keluarga/teman', 'Sumber lain', 'Tidak ingat'], ['banyak' => true, 'lain' => 6, 'jika' => ['p13', [1]]]),
                self::q('p15', 'Apakah Bapak/Ibu pernah melihat atau mengetahui adanya rokok yang diduga tidak menggunakan pita cukai sebagaimana mestinya di lingkungan sekitar?', ['Pernah', 'Tidak pernah', 'Tidak yakin/tidak memperhatikan'], $ya),
                self::q('p16', 'Jika pernah, di mana biasanya produk tersebut dijumpai?', ['Di warung/toko', 'Di pasar/pusat perdagangan', 'Pedagang keliling', 'Ditawarkan melalui media online', 'Lokasi lain', 'Tidak ingat'], ['lain' => 5, 'jika' => ['p15', [1]]]),
            ]],
            ['judul' => 'Pendapat dan saran', 'butir' => [
                self::q('p17', 'Menurut Bapak/Ibu, apa yang perlu dilakukan agar peredaran rokok ilegal berkurang?', ['Sosialisasi kepada pedagang dan masyarakat', 'Pengawasan terhadap penjualan/distribusi', 'Penindakan terhadap pelanggaran', 'Kemudahan menyampaikan laporan', 'Kerja sama pemerintah dan masyarakat', 'Tidak tahu', 'Saran lainnya'], ['banyak' => true, 'lain' => 7] + $ya),
            ]],
        ];
    }

    private static function konsumen(): array
    {
        $lolos = ['jika' => [['k1', [1]], ['k2', [1]], ['k3', [1]]]];
        $pernah = ['jika' => [['k1', [1]], ['k2', [1]], ['k3', [1]], ['k9', [1]]]];
        $tempat = ['Warung/toko kelontong', 'Kios khusus rokok', 'Minimarket/toko modern', 'Pasar', 'Pedagang keliling', 'Teman/kenalan', 'Online', 'Lainnya'];

        return [
            ['judul' => 'Persetujuan dan penyaringan responden', 'pengantar' => 'Selamat pagi/siang. Kami sedang melakukan survei mengenai kebiasaan membeli dan mengonsumsi rokok di wilayah ini. Wawancara ini untuk kepentingan kajian, bukan pemeriksaan. Tidak ada jawaban benar atau salah. Jawaban Bapak/Ibu dirahasiakan dan Bapak/Ibu boleh tidak menjawab pertanyaan tertentu atau menghentikan wawancara kapan saja. Apakah Bapak/Ibu bersedia?', 'butir' => [
                self::q('k1', 'Apakah Bapak/Ibu bersedia diwawancarai?', ['Ya, bersedia', 'Tidak bersedia']),
                self::q('k2', 'Apakah usia Bapak/Ibu 18 tahun atau lebih?', ['Ya', 'Tidak'], ['jika' => ['k1', [1]]]),
                self::q('k3', 'Apakah Bapak/Ibu saat ini merokok?', ['Ya', 'Tidak'], ['jika' => ['k1', [1]]]),
            ]],
            ['judul' => 'Kebiasaan merokok dan pembelian', 'butir' => [
                self::q('k4', 'Dalam sehari, rata-rata berapa batang rokok yang Bapak/Ibu konsumsi?', ['1–5 batang', '6–10 batang', '11–20 batang', 'Lebih dari 20 batang', 'Tidak tentu/tidak ingat'], $lolos),
                self::q('k5', 'Jenis atau merek rokok apa yang paling sering Bapak/Ibu konsumsi?', ['Rokok kretek mesin', 'Rokok kretek tangan', 'Rokok putih', 'Lebih dari satu jenis sama sering', 'Tidak tahu/tidak ingin menjawab'], $lolos),
                self::q('k6', 'Biasanya Bapak/Ibu membeli rokok di mana?', $tempat, ['lain' => 8] + $lolos),
                self::q('k7', 'Seberapa sering Bapak/Ibu membeli rokok?', ['Setiap hari', 'Beberapa kali dalam seminggu', 'Sekitar satu kali seminggu', 'Beberapa kali dalam sebulan', 'Tidak tentu'], $lolos),
                self::q('k8', 'Berapa kisaran harga yang biasa Bapak/Ibu bayar untuk satu bungkus rokok?', ['Di bawah Rp10.000', 'Rp10.000–Rp15.000', 'Rp15.001–Rp20.000', 'Di atas Rp20.000', 'Harga berbeda-beda', 'Tidak ingat/tidak ingin menjawab'], $lolos),
            ]],
            ['judul' => 'Pengalaman membeli rokok yang diduga tanpa pita cukai', 'butir' => [
                self::q('k9', 'Apakah Bapak/Ibu pernah membeli atau mengonsumsi rokok yang menurut Bapak/Ibu tidak menggunakan pita cukai sebagaimana mestinya?', ['Pernah', 'Tidak pernah', 'Tidak yakin/tidak tahu'], $lolos),
                self::q('k10', 'Jika pernah, apa yang membuat Bapak/Ibu menduga demikian?', ['Tidak terlihat pita cukai pada bungkus', 'Pita cukai terlihat rusak/tidak wajar', 'Harga jauh lebih murah dibanding rokok lain', 'Informasi dari penjual/orang lain', 'Ciri kemasan/produk', 'Tidak tahu', 'Alasan lain'], ['banyak' => true, 'lain' => 7] + $pernah),
                self::q('k11', 'Jika pernah, apa alasan Bapak/Ibu membeli rokok tersebut?', ['Harganya lebih murah', 'Mudah diperoleh', 'Merek/jenis disukai', 'Ditawarkan oleh penjual/teman', 'Sudah terbiasa membeli', 'Alasan lain', 'Tidak bersedia menjawab'], ['banyak' => true, 'lain' => 6] + $pernah),
                self::q('k12', 'Jika pernah, di mana terakhir kali Bapak/Ibu membeli atau memperoleh rokok tersebut?', array_merge($tempat, ['Tidak ingat']), ['lain' => 8] + $pernah),
                self::q('k13', 'Jika pembelian terakhir dilakukan secara online, melalui media apa?', ['WhatsApp', 'Facebook/Instagram/TikTok', 'Marketplace/aplikasi belanja', 'Aplikasi pesan/antar', 'Media lain', 'Tidak ingat'], ['banyak' => true, 'lain' => 5, 'jika' => array_merge($pernah['jika'], [['k12', [7]]])]),
                ['kode' => 'k14', 'tanya' => 'Di wilayah atau area mana pembelian terakhir tersebut dilakukan? (jika masih ingat)', 'isian' => true, 'catatan' => 'Catat nama area/petunjuk umum saja; jangan meminta alamat rumah atau identitas penjual.'] + $pernah,
            ]],
            ['judul' => 'Pengetahuan dan informasi', 'butir' => [
                self::q('k15', 'Apakah Bapak/Ibu mengetahui bahwa rokok yang dijual secara legal harus dilengkapi pita cukai sesuai ketentuan?', ['Mengetahui', 'Pernah mendengar, tetapi belum memahami', 'Tidak mengetahui'], $lolos),
                self::q('k16', 'Apakah Bapak/Ibu pernah menerima informasi atau sosialisasi mengenai rokok ilegal?', ['Pernah', 'Tidak pernah', 'Tidak ingat'], $lolos),
                self::q('k17', 'Jika pernah, dari mana memperoleh informasi tersebut?', ['Petugas pemerintah/Bea Cukai/Satpol PP', 'Televisi/radio/koran', 'Media sosial/internet', 'Keluarga/teman', 'Sekolah/komunitas/tempat kerja', 'Sumber lain', 'Tidak ingat'], ['banyak' => true, 'lain' => 6, 'jika' => array_merge($lolos['jika'], [['k16', [1]]])]),
            ]],
            ['judul' => 'Pendapat, saran, dan status wawancara', 'butir' => [
                self::q('k18', 'Menurut Bapak/Ibu, upaya apa yang perlu dilakukan untuk mengurangi peredaran rokok ilegal?', ['Sosialisasi kepada masyarakat', 'Pengawasan terhadap penjual/distributor', 'Penindakan terhadap pelanggaran', 'Kemudahan menyampaikan laporan', 'Kerja sama pemerintah dan masyarakat', 'Tidak tahu', 'Saran lainnya'], ['banyak' => true, 'lain' => 7] + $lolos),
                self::q('k19', 'Bagaimana status akhir wawancara?', ['Selesai seluruhnya', 'Selesai sebagian', 'Responden menghentikan wawancara', 'Wawancara tidak dapat dilanjutkan']),
            ]],
        ];
    }

    /** Syarat tampil sebuah butir dalam bentuk seragam: daftar [kode, [nomor yang diterima]] yang semuanya harus terpenuhi. */
    public static function syarat(array $butir): array
    {
        $j = $butir['jika'] ?? null;
        if (! $j) {
            return [];
        }

        return is_array($j[0]) ? $j : [$j];
    }

    /**
     * Merapikan jawaban kiriman formulir: hanya butir yang dikenal dan ditanyakan yang disimpan.
     * Nomor disimpan sebagai angka; butir boleh lebih dari satu disimpan sebagai daftar angka.
     */
    public static function rapikan(int $i, array $kiriman, array $lain): array
    {
        $hasil = [];
        foreach (self::butir($i) as $b) {
            $kode = $b['kode'];
            foreach (self::syarat($b) as [$induk, $nilai]) {
                if (! in_array($hasil[$induk] ?? null, $nilai, true)) {
                    continue 2;
                }
            }
            $isi = $kiriman[$kode] ?? null;

            if (! empty($b['merek'])) {
                $baris = [];
                foreach (is_array($isi) ? $isi : [] as $r) {
                    $r = array_map(fn ($x) => mb_substr(trim((string) $x), 0, 120), array_intersect_key((array) $r, ['merek' => 1, 'jumlah' => 1, 'catatan' => 1]));
                    if (array_filter($r, fn ($x) => $x !== '')) {
                        $baris[] = $r;
                    }
                }
                if ($baris) {
                    $hasil[$kode] = array_slice($baris, 0, self::BARIS_MEREK);
                }

                continue;
            }

            if (! empty($b['isian'])) {
                $teks = mb_substr(trim((string) (is_string($isi) ? $isi : '')), 0, 300);
                if ($teks !== '') {
                    $hasil[$kode] = $teks;
                }

                continue;
            }

            $pilih = [];
            foreach ((array) $isi as $n) {
                if (is_string($n) && ctype_digit($n) && isset($b['opsi'][(int) $n])) {
                    $pilih[] = (int) $n;
                }
            }
            if (! $pilih) {
                continue;
            }
            sort($pilih);
            $hasil[$kode] = empty($b['banyak']) ? $pilih[0] : array_values(array_unique($pilih));

            if (isset($b['lain']) && in_array($b['lain'], $pilih, true)) {
                $ket = mb_substr(trim((string) ($lain[$kode] ?? '')), 0, 200);
                if ($ket !== '') {
                    $hasil[$kode.'_lain'] = $ket;
                }
            }
        }

        // petunjuk formulir: O6 "Tidak terlihat" berarti O7 "Tidak ada"
        if ($i === 1 && ($hasil['o6'] ?? null) === 1) {
            $hasil['o7'] = 6;
        }

        return $hasil;
    }

    /** Kode butir yang seharusnya dijawab tetapi masih kosong. */
    public static function belumDijawab(int $i, array $jawaban): array
    {
        $kosong = [];
        foreach (self::butir($i) as $b) {
            foreach (self::syarat($b) as [$induk, $nilai]) {
                if (! in_array($jawaban[$induk] ?? null, $nilai, true)) {
                    continue 2;
                }
            }
            // tabel merek dan area pembelian boleh kosong
            if (empty($b['merek']) && empty($b['isian']) && $b['kode'] !== 'o8_media' && ! isset($jawaban[$b['kode']])) {
                $kosong[] = strtoupper($b['kode']);
            }
        }

        return $kosong;
    }
}
