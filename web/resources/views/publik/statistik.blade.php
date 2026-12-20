@extends('layouts.publik')
@section('judul', 'Statistik')
@section('deskripsi', 'Statistik penindakan rokok ilegal di Jawa Tengah dan ringkasan hasil survei, per tahun, bulan, dan kabupaten/kota.')
@use('App\Support\Format')
@push('kepala')
<style>
  .st-daftar{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:30px}
  .st-daftar a{background:#fff;border:1px solid var(--line);border-radius:999px;padding:6px 14px;font-size:.9rem;text-decoration:none}
  .st-bagian{margin-bottom:54px;scroll-margin-top:90px}
  .st-bagian > h2{margin-bottom:4px}
  .st-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px;margin-top:20px;align-items:start}
  .st-grid.tiga{grid-template-columns:repeat(3,minmax(0,1fr))}
  .st-kartu{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:18px 20px;min-width:0}
  .st-kartu h3{margin:0 0 2px;font-size:1rem}
  .st-ket{color:var(--muted);font-size:.82rem;margin:0 0 14px}
  .st-cap{display:inline-block;vertical-align:middle;margin-left:8px;background:var(--merah);color:#fff;border-radius:6px;padding:1px 8px;font-size:.68rem;font-weight:700;letter-spacing:.04em}
  .st-batang{display:grid;gap:9px}
  .st-baris{display:grid;grid-template-columns:minmax(0,42%) minmax(0,1fr) auto;gap:10px;align-items:center;font-size:.86rem}
  .st-label{overflow-wrap:anywhere;line-height:1.3}
  .st-jalur{height:14px;background:#eef1f6;border-radius:0 4px 4px 0;overflow:hidden;display:block}
  .st-jalur i{display:block;height:100%;background:var(--teal);border-radius:0 4px 4px 0}
  .st-baris b{text-align:right;font-variant-numeric:tabular-nums;min-width:44px}
  .st-baris:hover .st-jalur i,.st-kolom:hover i{background:var(--navy-2)}
  .st-tiang{display:flex;align-items:flex-end;gap:14px;height:190px;border-bottom:1px solid #c9d0dc}
  .st-kolom{flex:1;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:6px;min-width:0}
  .st-kolom b{font-size:.82rem;font-variant-numeric:tabular-nums;white-space:nowrap}
  .st-kolom i{display:block;width:100%;max-width:46px;background:var(--teal);border-radius:4px 4px 0 0}
  .st-tahun{display:flex;gap:14px;margin-top:6px;font-size:.82rem;color:var(--muted)}
  .st-tahun span{flex:1;text-align:center}
  .st-panas{width:100%;border-collapse:separate;border-spacing:2px;font-size:.84rem;font-variant-numeric:tabular-nums}
  .st-panas th{font-size:.8rem;color:var(--navy);text-align:right;padding:4px 6px}
  .st-panas th:first-child{text-align:left}
  .st-panas td{text-align:right;padding:5px 6px;border-radius:4px}
  .st-panas td:first-child{text-align:left;color:var(--muted);padding-left:0}
  .st-n0{background:#f4f6f9;color:var(--muted)}
  .st-n1{background:#d9efec}.st-n2{background:#8fd0c9}.st-n3{background:#35a99f;color:#06231f}
  .st-n4{background:#0f766e;color:#fff}.st-n5{background:#0a4b46;color:#fff}
  .st-awas{background:var(--merah);color:#fff;border-radius:12px;padding:14px 18px;margin-top:14px;font-weight:600}
  @media (max-width:920px){.st-grid,.st-grid.tiga{grid-template-columns:minmax(0,1fr)}}
  @media (max-width:560px){
    .st-kartu{padding:14px 12px}
    .st-baris{grid-template-columns:minmax(0,40%) minmax(0,1fr) auto;gap:7px;font-size:.8rem}
    .st-panas{font-size:.74rem}
    .st-panas th,.st-panas td{padding-left:3px;padding-right:3px}
  }
</style>
@endpush

@section('isi')
<section class="judul-hal"><div class="wadah"><h1>Statistik</h1><p>Grafik penindakan rokok ilegal dan ringkasan hasil survei di Jawa Tengah.</p></div></section>
<div class="isi"><div class="wadah">
  <nav class="st-daftar" aria-label="Isi halaman">
    @if($tindak)<a href="#penindakan">Penindakan</a>@endif
    @if($r)<a href="#survei">Hasil survei{{ $r['simulasi'] ? ' (simulasi)' : ' '.$r['tahun'] }}</a>@endif
  </nav>

  @if($tindak)
    @php
      $perTahun = array_reverse($tindak['per_tahun']);
      $namaBulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
      $perBulan = collect($tindak['bulan'])->keyBy(fn ($b) => $b['tahun'].'-'.$b['bulan']);
      // Lima tingkat warna menurut peringkat (bukan selisih angka), supaya satu penyitaan besar tidak memucatkan bulan lain.
      $tingkat = function (string $kunci) use ($tindak) {
          $v = collect($tindak['bulan'])->pluck($kunci)->map(fn ($x) => (int) $x)->filter()->sort()->values();
          $batas = $v->isEmpty() ? [] : array_map(fn ($i) => $v[min($v->count() - 1, intdiv($i * $v->count(), 5))], [1, 2, 3, 4]);

          return function (int $x) use ($batas) {
              if ($x <= 0) return 0;
              $k = 0;
              while ($k < count($batas) && $x > $batas[$k]) $k++;

              return min($k + 1, 5);
          };
      };
      $teratas = fn (string $kunci) => collect($tindak['kab'])->sortByDesc(fn ($k) => (int) $k[$kunci])->take(10)
          ->map(fn ($k) => ['label' => $k['nama'], 'nilai' => (int) $k[$kunci], 'teks' => Format::angka($k[$kunci])])->values()->all();
      $namaHasil = ['TEMUAN' => 'Ada temuan', 'PEMBINAAN/SOSIALISASI' => 'Pembinaan/sosialisasi', 'NIHIL' => 'Nihil'];
      $jumlahHasil = max(1, array_sum(array_column($tindak['hasil'], 'n')));
    @endphp
    <section class="st-bagian" id="penindakan">
      <h2>Penindakan {{ $tindak['tahun_awal'] }}–{{ $tindak['tahun_akhir'] }}</h2>
      <p class="st-ket">Dari rekap operasi gabungan. @if($tindak['mutakhir'])Diperbarui {{ Format::tanggal($tindak['mutakhir']) }}.@endif Tahun terbaru dapat belum lengkap.</p>
      <div class="angka-grid">
        <div class="angka"><b>{{ Format::angka($tindak['operasi']) }}</b><span>operasi</span></div>
        <div class="angka"><b>{{ Format::angka($tindak['pelanggar']) }}</b><span>pelaku ditemukan melanggar</span></div>
        <div class="angka"><b>{{ Format::angka($tindak['batang']) }}</b><span>batang disita</span></div>
        <div class="angka"><b>{{ $tindak['kab_bertemuan'] }} <small style="font-size:1rem;color:var(--muted)">dari 35</small></b><span>kabupaten/kota dengan temuan</span></div>
      </div>

      <div class="st-grid tiga">
        @foreach(['operasi' => 'Operasi per tahun', 'pelanggar' => 'Pelaku per tahun', 'batang' => 'Batang disita per tahun'] as $kunci => $judul)
          @php $puncak = max(1, max(array_column($perTahun, $kunci))); @endphp
          <div class="st-kartu">
            <h3>{{ $judul }}</h3>
            <div class="st-tiang" role="list">
              @foreach($perTahun as $t)
                <div class="st-kolom" role="listitem" title="{{ $t['tahun'] }}: {{ Format::angka($t[$kunci]) }}">
                  <b>{{ Format::angka($t[$kunci]) }}</b>
                  <i style="height:{{ max(1, round(84 * $t[$kunci] / $puncak, 1)) }}%"></i>
                </div>
              @endforeach
            </div>
            <div class="st-tahun" aria-hidden="true">@foreach($perTahun as $t)<span>{{ $t['tahun'] }}</span>@endforeach</div>
          </div>
        @endforeach
      </div>

      @if($tindak['bulan'])
        <div class="st-grid">
          @foreach(['pelanggar' => 'Pelaku per bulan', 'batang' => 'Batang disita per bulan'] as $kunci => $judul)
            @php $warna = $tingkat($kunci); @endphp
            <div class="st-kartu">
              <h3>{{ $judul }}</h3>
              <p class="st-ket">Makin gelap, makin tinggi dibanding bulan lain.</p>
              <table class="st-panas">
                <thead><tr><th>Bulan</th>@foreach($perTahun as $t)<th>{{ $t['tahun'] }}</th>@endforeach</tr></thead>
                <tbody>
                  @foreach($namaBulan as $i => $bulan)
                    <tr><td>{{ mb_substr($bulan, 0, 3) }}</td>
                      @foreach($perTahun as $t)
                        @php $x = (int) ($perBulan[$t['tahun'].'-'.($i + 1)][$kunci] ?? 0); @endphp
                        <td class="st-n{{ $warna($x) }}" title="{{ $bulan }} {{ $t['tahun'] }}: {{ $x ? Format::angka($x) : 'tidak ada catatan' }}">{{ $x ? ($kunci === 'batang' && $x >= 1000 ? Format::angka(round($x / 1000)).' rb' : Format::angka($x)) : '–' }}</td>
                      @endforeach
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endforeach
        </div>
      @endif

      <div class="st-grid">
        @if($tindak['kab'])
          <div class="st-kartu"><h3>10 daerah dengan batang disita terbanyak</h3><p class="st-ket">Seluruh tahun.</p>@include('publik._batang', ['baris' => $teratas('batang')])</div>
          <div class="st-kartu"><h3>10 daerah dengan pelaku terbanyak</h3><p class="st-ket">Seluruh tahun.</p>@include('publik._batang', ['baris' => $teratas('pelanggar')])</div>
        @endif
        @if($tindak['hasil'])
          <div class="st-kartu"><h3>Hasil operasi</h3><p class="st-ket">Dari {{ Format::angka($jumlahHasil) }} operasi.</p>
            @include('publik._batang', ['baris' => array_map(fn ($h) => ['label' => $namaHasil[$h['hasil']] ?? $h['hasil'], 'nilai' => (int) $h['n'], 'teks' => Format::angka($h['n']), 'ket' => Format::angka($h['n']).' operasi ('.Format::angka(100 * $h['n'] / $jumlahHasil, 1).'%)'], $tindak['hasil'])])
          </div>
        @endif
      </div>
      <p class="muted kecil" style="margin-top:14px">Angka ini hasil penindakan yang tercatat, bukan seluruh peredaran. Daerah yang lebih sering dioperasi cenderung memiliki lebih banyak temuan. <a href="{{ route('data') }}">Lihat peta dan unduh data</a>.</p>
    </section>
  @endif

  @if($r)
    @php
      $j = $r['jumlah'];
      $persen = fn ($a, $b) => $b ? 100 * $a / $b : 0;
      $sim = $r['simulasi'];
      $cap = new \Illuminate\Support\HtmlString($sim ? '<span class="st-cap">SIMULASI</span>' : '');
      $ket = $sim ? ' (simulasi)' : '';
      $daerah = collect($r['kab'])->filter(fn ($k) => $sim || $k['menjual'] > 0)->sortBy([fn ($a, $b) => $persen($b['indikasi'], $b['menjual']) <=> $persen($a['indikasi'], $a['menjual']), ['bungkus', 'desc'], ['nama', 'asc']])
          ->take(10)->map(fn ($k) => ['label' => $k['nama'], 'nilai' => $persen($k['indikasi'], $k['menjual']), 'teks' => Format::angka($persen($k['indikasi'], $k['menjual'])).'%', 'ket' => $k['indikasi'].' dari '.$k['menjual'].' outlet terindikasi'])->values()->all();
      $cari = fn (string $bagian, string $kode) => collect($r[$bagian] ?? [])->firstWhere('kode', $kode);
      // Porsi terindikasi per kelompok: kolom pertama = outlet terindikasi, kolom kedua = seluruh outlet.
      $porsi = fn (array $s) => collect($s['baris'])->map(fn ($b) => ['label' => $b['pilihan'], 'nilai' => $persen($b['nilai'][0], $b['nilai'][1]), 'teks' => Format::angka($persen($b['nilai'][0], $b['nilai'][1])).'%', 'ket' => $b['nilai'][0].' dari '.$b['nilai'][1].' outlet'])->sortByDesc('nilai')->values()->all();
      $jawaban = fn (array $s) => collect($s['baris'])->map(fn ($b) => ['label' => $b['pilihan'], 'nilai' => $persen($b['nilai'][0], $s['kolom'][0]['n']), 'teks' => Format::angka($persen($b['nilai'][0], $s['kolom'][0]['n'])).'%', 'ket' => $b['nilai'][0].' dari '.$s['kolom'][0]['n'].' yang menjawab'])->sortByDesc('nilai')->values()->all();
    @endphp
    <section class="st-bagian" id="survei">
      <h2>Hasil survei{{ $cap }}</h2>
      @if($sim)
      <p class="st-awas">Seluruh angka pada bagian ini berasal dari data dummy, bukan hasil survei lapangan. Jangan dikutip atau diedarkan.</p>
      @else
      <p class="muted">Survei {{ $r['tahun'] }}: {{ Format::angka($r['jumlah']['formulir']) }} formulir dari {{ Format::angka($r['jumlah']['kab']) }} kabupaten/kota.</p>
      @endif
      <div class="angka-grid" style="margin-top:20px">
        <div class="angka"><b>{{ Format::angka($j['outlet']) }}</b><span>outlet diobservasi{{ $ket }}</span></div>
        <div class="angka"><b>{{ Format::angka($persen($j['indikasi'], $j['menjual']), 1) }}%</b><span>outlet terindikasi{{ $ket }}</span></div>
        <div class="angka"><b>{{ Format::angka($j['konsumen']) }}</b><span>konsumen diwawancarai{{ $ket }}</span></div>
        <div class="angka"><b>{{ Format::angka($persen($j['pernah'], $j['konsumen']), 1) }}%</b><span>konsumen pernah membeli{{ $ket }}</span></div>
      </div>

      <div class="st-grid">
        <div class="st-kartu"><h3>10 daerah dengan porsi outlet terindikasi tertinggi{{ $cap }}</h3><p class="st-ket">{{ $sim ? 'Sampel per daerah hanya belasan outlet, jadi angkanya indikatif.' : 'Daerah dengan sedikit outlet terisi, angkanya hanya indikatif.' }}</p>@include('publik._batang', ['baris' => $daerah])</div>
        @if($s = $cari('pola', 'O1'))
          <div class="st-kartu"><h3>Terindikasi menurut jenis tempat usaha{{ $cap }}</h3><p class="st-ket">Persentase outlet terindikasi di tiap jenis.</p>@include('publik._batang', ['baris' => $porsi($s)])</div>
        @endif
        @if($s = $cari('pola', 'O4'))
          <div class="st-kartu"><h3>Terindikasi menurut jenis kawasan{{ $cap }}</h3><p class="st-ket">Persentase outlet terindikasi di tiap kawasan.</p>@include('publik._batang', ['baris' => $porsi($s)])</div>
        @endif
        @foreach([['beli', 'K11', 'Alasan konsumen membeli'], ['saran', 'P17', 'Saran pedagang'], ['saran', 'K18', 'Saran konsumen']] as [$bagian, $kode, $judul])
          @if($s = $cari($bagian, $kode))
            <div class="st-kartu"><h3>{{ $judul }}{{ $cap }}</h3><p class="st-ket">{{ $s['tanya'] }} Jawaban bisa lebih dari satu.</p>@include('publik._batang', ['baris' => $jawaban($s), 'maks' => 100])</div>
          @endif
        @endforeach
      </div>
      <p class="muted kecil" style="margin-top:14px"><a href="{{ route('survei.publik') }}">Lihat hasil survei lengkap menurut butir Kerangka Acuan Kegiatan</a>.</p>
    </section>
  @endif
</div></div>
@endsection
