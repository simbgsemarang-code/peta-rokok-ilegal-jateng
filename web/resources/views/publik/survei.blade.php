@extends('layouts.publik')
@section('judul', $r['simulasi'] ? 'Hasil Survei (Simulasi)' : 'Hasil Survei '.$r['tahun'])
@section('deskripsi', 'Hasil survei pemetaan peredaran rokok ilegal per kabupaten/kota menurut butir Kerangka Acuan Kegiatan.'.($r['simulasi'] ? ' Angka simulasi.' : ''))
@use('App\Support\Format')
@php
  $sim = $r['simulasi'];
  $cap = new \Illuminate\Support\HtmlString($sim ? '<span class="sv-cap">SIMULASI</span>' : '');
  $j = $r['jumlah'];
  $p = $j['menjual'] ? $j['indikasi'] / $j['menjual'] : 0;
  $bbar = $j['indikasi'] ? $j['bungkus'] / $j['indikasi'] : 0;
  $urut = collect($r['kab'])
      // pada data isian, daerah yang belum ada observasinya tidak ditampilkan sebagai 0%
      ->filter(fn ($k) => $sim || $k['outlet'] > 0)
      ->map(fn ($k) => $k + ['persen' => $k['menjual'] ? 100 * $k['indikasi'] / $k['menjual'] : 0])
      ->sortBy([['persen', 'desc'], ['bungkus', 'desc'], ['nama', 'asc']])->values();
@endphp
@push('kepala')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<style>
  .sv-simulasi{background:var(--merah);color:#fff;font-weight:700;text-align:center;padding:10px 16px}
  .sv-daftar{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:30px}
  .sv-daftar a{background:#fff;border:1px solid var(--line);border-radius:999px;padding:6px 14px;font-size:.9rem;text-decoration:none}
  .sv-bagian{margin-bottom:46px;scroll-margin-top:90px}
  .sv-bagian h2{margin:0 0 4px}
  .sv-kak{color:var(--teal);font-weight:700;font-size:.85rem;margin:0 0 14px}
  .sv-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,430px),1fr));gap:20px;align-items:start}
  .sv-kartu{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:18px 20px;min-width:0}
  .sv-kartu h3{margin:0 0 12px;font-size:1rem}
  .sv-kartu .tabel,#rawan .tabel{min-width:0}
  .sv-kartu .tabel th{white-space:normal}
  .sv-kartu .tabel th,.sv-kartu .tabel td{padding:8px 10px}
  .sv-cap{display:inline-block;vertical-align:middle;margin-left:10px;background:var(--merah);color:#fff;border-radius:6px;padding:2px 9px;font-size:.75rem;font-weight:700;letter-spacing:.04em}
  .sv-kartu h3 small{color:var(--muted);font-weight:400}
  .sv-bt{display:grid;grid-template-columns:minmax(110px,1fr) 1fr 48px;gap:10px;align-items:center;font-size:.9rem;margin-bottom:8px}
  .sv-bt .bar{height:14px;background:var(--bg);border-radius:6px;overflow:hidden}
  .sv-bt .bar i{display:block;height:100%;background:var(--teal)}
  .sv-bt b{text-align:right;font-variant-numeric:tabular-nums}
  #petaSurvei{height:520px;border-radius:var(--r);border:1px solid var(--line);background:#dbe7f0;isolation:isolate}
  .sv-rumus{margin:0 0 18px;padding:0;list-style:none;counter-reset:rumus;display:grid;gap:10px}
  .sv-rumus li{counter-increment:rumus;background:var(--bg);border-left:4px solid var(--teal);border-radius:9px;padding:12px 16px}
  .sv-rumus span{display:block;font-size:.82rem;color:var(--muted)}
  .sv-rumus span::before{content:counter(rumus) ". "}
  .sv-rumus b{display:block;color:var(--navy);font-size:1.02rem;margin:3px 0;overflow-wrap:anywhere}
  .sv-rumus small{display:block;color:var(--muted)}
  .sv-isian{display:flex;flex-wrap:wrap;gap:16px;margin:14px 0}
  .sv-isian label{display:block;font-size:.82rem;font-weight:700;color:var(--navy);margin-bottom:3px}
  .sv-isian input{padding:9px 12px;border-radius:9px;border:1px solid #c9d0dc;font:inherit;width:260px;max-width:100%}
  @media (max-width:560px){
    .sv-kartu{padding:14px 10px}
    .sv-kartu .tabel,#rawan .tabel{font-size:.8rem}
    .sv-kartu .tabel th,.sv-kartu .tabel td,#rawan .tabel th,#rawan .tabel td{padding:7px 5px;white-space:normal}
    #petaSurvei{height:380px}
    #tindak .tabel{min-width:0;display:block}
    #tindak .tabel thead{display:none}
    #tindak .tabel tbody,#tindak .tabel td{display:block}
    #tindak .tabel tr{display:grid;grid-template-columns:24px 1fr auto;gap:3px 8px;padding:11px 10px;border-bottom:1px solid var(--line)}
    #tindak .tabel td{border:0;padding:0;text-align:left}
    #tindak .tabel td:nth-child(2){font-weight:700}
    #tindak .tabel td:nth-child(3){grid-column:2 / -1;grid-row:2;color:var(--muted)}
    #tindak .tabel td:nth-child(3)::before{content:"Penindakan: "}
    #tindak .tabel td:nth-child(3) br{display:none}
    #tindak .tabel td:nth-child(3) small::before{content:" · "}
    #tindak .tabel td:nth-child(4){grid-column:3;grid-row:1}
    #tindak .tabel td:nth-child(4)::before{content:"survei "}
    #tindak .tabel td:nth-child(5){grid-column:2 / -1}
  }
</style>
@endpush

@section('isi')
@if($sim)<div class="sv-simulasi">SIMULASI: semua angka berasal dari data dummy, bukan hasil survei lapangan. Jangan dikutip atau diedarkan.</div>@endif
<section class="judul-hal"><div class="wadah">
  @if($sim)
  <h1>Hasil survei</h1><p>Contoh tampilan hasil yang diharapkan Kerangka Acuan Kegiatan, per kabupaten/kota di Jawa Tengah.</p>
  @else
  <h1>Hasil survei {{ $r['tahun'] }}</h1><p>Dihitung dari {{ Format::angka($j['formulir']) }} formulir lapangan di {{ Format::angka($j['kab']) }} kabupaten/kota, isian terakhir {{ Format::tanggal($r['dibuat']) }}.</p>
  @endif
</div></section>
<div class="isi"><div class="wadah">
  @if(count($r['tahun_tersedia'] ?? []) > 1)
    <nav class="sv-daftar" aria-label="Tahun survei">
      @foreach($r['tahun_tersedia'] as $t)<a href="{{ route('survei.publik', ['tahun' => $t]) }}" @if($t === $r['tahun']) aria-current="true" style="background:var(--navy);color:#fff" @endif>Survei {{ $t }}</a>@endforeach
    </nav>
  @endif
  @unless($r['publik'])
    <div class="kotak emas"><p>Halaman ini <b>hanya terlihat oleh petugas yang sudah masuk</b>. Pengunjung umum belum dapat membukanya.</p></div>
  @endunless

  <nav class="sv-daftar" aria-label="Isi halaman">
    <a href="#data">Data terkumpul</a><a href="#rawan">Zona rawan</a>@isset($r['polos'])<a href="#polos">Rokok polos</a>@endisset<a href="#pola">Pola penjualan</a><a href="#pasok">Rantai pasok</a>
    <a href="#rugi">Potensi kerugian</a><a href="#kebijakan">Pengaruh sosialisasi</a><a href="#tindak">Rekomendasi</a>
  </nav>

  <section class="sv-bagian" id="data">
    <h2>Data terkumpul{{ $cap }}</h2>
    <p class="sv-kak">KAK Bab III butir 1: data peredaran rokok ilegal di 35 kabupaten/kota terinventarisasi</p>
    <div class="angka-grid">
      <div class="angka"><b>{{ Format::angka($j['outlet']) }}</b><span>outlet diobservasi</span></div>
      <div class="angka"><b>{{ Format::angka($j['indikasi']) }}</b><span>outlet terindikasi ({{ Format::angka(100 * $p, 1) }}%)</span></div>
      <div class="angka"><b>{{ Format::angka($j['bersedia']) }}</b><span>pedagang bersedia diwawancarai dari {{ Format::angka($j['pedagang']) }}</span></div>
      <div class="angka"><b>{{ Format::angka($j['konsumen']) }}</b><span>konsumen diwawancarai</span></div>
    </div>
    @unless($sim)<p style="margin-top:12px">Observasi sudah ada di <b>{{ count($urut) }} dari {{ count($r['kab']) }}</b> kabupaten/kota.</p>@endunless
    <p class="muted kecil" style="margin-top:12px">"Terindikasi" berarti terlihat produk tanpa pita cukai atau dengan pita tidak wajar (O6). Itu indikasi awal yang perlu diverifikasi, bukan penetapan pelanggaran.</p>
  </section>

  <section class="sv-bagian" id="rawan">
    <h2>Zona rawan menurut survei{{ $cap }}</h2>
    <p class="sv-kak">KAK Bab II butir 2: memetakan zona rawan (hotspot) dan titik potensi</p>
    <div class="kontrol">
      <div style="min-width:220px"><label for="opak" style="display:flex;justify-content:space-between"><span>Kepekatan warna wilayah</span><b id="opakNilai">100%</b></label><input type="range" id="opak" min="20" max="125" step="5" value="100" style="width:100%;accent-color:var(--navy,#14274a);margin:6px 0 0"></div>
    </div>
    <div class="data-peta">
      <div id="petaSurvei" role="application" aria-label="Peta persentase outlet terindikasi per kabupaten/kota{{ $sim ? ' (simulasi)' : '' }}"></div>
      <div class="tabel-wrap" style="max-height:520px;overflow:auto">
        <table class="tabel">
          <thead><tr><th>Kabupaten/Kota</th><th class="n">Outlet</th><th class="n">Terindikasi</th><th class="n">%</th></tr></thead>
          <tbody>@foreach($urut as $k)<tr><td>{{ $k['nama'] }}</td><td class="n">{{ $k['menjual'] }}</td><td class="n">{{ $k['indikasi'] }}</td><td class="n">{{ Format::angka($k['persen']) }}%</td></tr>@endforeach</tbody>
        </table>
      </div>
    </div>
    <p class="muted kecil">{{ $sim ? 'Sampel per kabupaten/kota hanya belasan outlet, jadi persentasenya indikatif.' : 'Bila outlet yang diisi di suatu daerah masih sedikit, persentasenya hanya indikatif.' }} Titik lokasi tidak ditampilkan di situs publik; hanya petugas yang dapat melihatnya di aplikasi. Klasifikasi zona rawan menurut data penindakan ada di halaman <a href="{{ route('peta.publik') }}">Peta</a>.</p>
  </section>

  @isset($r['polos'])
    @php
      $pl = $r['polos'];
      $bagi = fn ($a, $b) => $b ? 100 * $a / $b : 0;
      $daerah = collect($r['kab'])->filter(fn ($k) => $k['polos'] > 0)
          ->sortBy([fn ($a, $b) => $bagi($b['polos'], $b['menjual']) <=> $bagi($a['polos'], $a['menjual']), ['nama', 'asc']])->take(10);
    @endphp
    <section class="sv-bagian" id="polos">
      <h2>Rokok polos{{ $cap }}</h2>
      <p class="sv-kak">KAK Bab II butir 1: pola, rantai pasok, dan model penjualan, terutama rokok polos</p>
      <div class="angka-grid">
        <div class="angka"><b>{{ Format::angka($pl['outlet']) }}</b><span>outlet memperlihatkan rokok tanpa pita cukai</span></div>
        <div class="angka"><b>{{ Format::angka($bagi($pl['outlet'], $j['menjual']), 1) }}%</b><span>dari outlet penjual rokok</span></div>
        <div class="angka"><b>{{ Format::angka($bagi($pl['outlet'], $j['indikasi']), 1) }}%</b><span>dari outlet terindikasi; sisanya {{ Format::angka($pl['pita']) }} outlet hanya pita rusak/tidak wajar</span></div>
        <div class="angka"><b>{{ Format::angka($pl['outlet'] ? $pl['bungkus'] / $pl['outlet'] : 0, 1) }}</b><span>bungkus terlihat per outlet dengan rokok polos</span></div>
      </div>
      <div class="sv-grid" style="margin-top:20px">
        <div class="sv-kartu">
          <h3>10 daerah dengan porsi outlet rokok polos tertinggi</h3>
          @foreach($daerah as $k)
            <div class="sv-bt" title="{{ $k['nama'] }}: {{ $k['polos'] }} dari {{ $k['menjual'] }} outlet"><span>{{ $k['nama'] }}</span><div class="bar"><i style="width:{{ round($bagi($k['polos'], $k['menjual'])) }}%"></i></div><b>{{ Format::angka($bagi($k['polos'], $k['menjual'])) }}%</b></div>
          @endforeach
        </div>
        @foreach($pl['pola'] as $s)
          <div class="sv-kartu">
            <h3>Porsi rokok polos menurut {{ $s['kode'] === 'O1' ? 'jenis tempat usaha' : 'jenis kawasan' }} <small>{{ $s['kode'] }}</small></h3>
            @foreach(collect($s['baris'])->sortByDesc(fn ($b) => $bagi($b['nilai'][0], $b['nilai'][1])) as $b)
              <div class="sv-bt" title="{{ $b['pilihan'] }}: {{ $b['nilai'][0] }} dari {{ $b['nilai'][1] }} outlet"><span>{{ $b['pilihan'] }}</span><div class="bar"><i style="width:{{ round($bagi($b['nilai'][0], $b['nilai'][1])) }}%"></i></div><b>{{ Format::angka($bagi($b['nilai'][0], $b['nilai'][1])) }}%</b></div>
            @endforeach
          </div>
        @endforeach
      </div>
      <h3 style="margin:26px 0 6px">Pasokan dan penjualan di outlet yang kedapatan rokok polos</h3>
      <p class="muted kecil">Pertanyaan pedagang di bawah ini menanyakan rokok secara umum, bukan khusus rokok polos. Jadi ini gambaran pola di outlet yang kedapatan rokok polos, bukan jalur masuk rokok polosnya.</p>
      <div class="sv-grid">@foreach($pl['pasok'] as $s) @include('publik._sebaran', ['s' => $s]) @endforeach</div>
    </section>
  @endisset

  <section class="sv-bagian" id="pola">
    <h2>Pola dan model penjualan{{ $cap }}</h2>
    <p class="sv-kak">KAK Bab II butir 1: menganalisis pola dan model penjualan rokok ilegal</p>
    <div class="sv-grid">
      @foreach($r['pola'] as $s) @include('publik._sebaran', ['s' => $s]) @endforeach
      @foreach($r['jual'] as $s) @include('publik._sebaran', ['s' => $s]) @endforeach
      @foreach($r['beli'] as $s) @include('publik._sebaran', ['s' => $s]) @endforeach
    </div>
  </section>

  <section class="sv-bagian" id="pasok">
    <h2>Rantai pasok{{ $cap }}</h2>
    <p class="sv-kak">KAK Bab II butir 1: menganalisis rantai pasok</p>
    <div class="sv-grid">@foreach($r['pasok'] as $s) @include('publik._sebaran', ['s' => $s]) @endforeach</div>
    <p class="muted kecil" style="margin-top:12px">Asal daerah pemasok dan jalur distribusi belum ditanyakan di instrumen, sehingga belum dapat dipetakan.</p>
  </section>

  <section class="sv-bagian" id="rugi">
    <h2>Potensi kerugian penerimaan negara{{ $cap }}</h2>
    <p class="sv-kak">KAK Bab II butir 3: menghitung dan mengestimasi potensi kerugian</p>
    <div class="angka-grid">
      <div class="angka"><b>{{ Format::angka(100 * $p, 1) }}%</b><span>outlet penjual yang terindikasi</span></div>
      <div class="angka"><b>{{ Format::angka($bbar, 1) }}</b><span>bungkus terlihat per outlet terindikasi</span></div>
      <div class="angka"><b>{{ Format::angka($j['bungkus'] * 16 * 52) }}</b><span>batang per tahun pada outlet sampel saja</span></div>
    </div>
    <div class="sv-kartu" style="margin-top:20px">
      <h3>Rumus estimasi <small>usulan, belum disetujui Satpol PP</small></h3>
      <ol class="sv-rumus">
        <li><span>Batang rokok ilegal per tahun (V)</span><b>V = jumlah outlet penjual rokok × porsi outlet terindikasi × batang per outlet terindikasi per tahun</b><small>Batang per outlet per tahun = bungkus terlihat per outlet × 16 batang × 52 minggu, dengan anggapan jumlah yang terlihat terjual dalam seminggu.</small></li>
        <li><span>Penerimaan yang hilang per batang (K)</span><b>K = cukai + (10% × cukai) + (tarif PPN × harga jual eceran)</b><small>Tiga bagiannya: cukai, pajak rokok (10% dari cukai, Pasal 36 UU 1/2022), dan PPN hasil tembakau.</small></li>
        <li><span>Potensi kerugian penerimaan negara per tahun</span><b>Kerugian = V × K</b></li>
        <li><span>Bagian DBHCHT yang hilang per tahun</span><b>DBHCHT = V × cukai × 3%</b><small>Angka 3% perlu dikonfirmasi.</small></li>
      </ol>
      <div class="tabel-wrap"><table class="tabel">
        <thead><tr><th>Isian rumus</th><th>Nilai saat ini</th></tr></thead>
        <tbody>
          <tr><td>Porsi outlet terindikasi</td><td>{{ Format::angka(100 * $p, 1) }}%{{ $sim ? ' (simulasi)' : ' (dari isian survei)' }}</td></tr>
          <tr><td>Batang per outlet terindikasi per tahun</td><td>{{ Format::angka($bbar * 16 * 52) }} batang{{ $sim ? ' (simulasi)' : ' (dari isian survei)' }}</td></tr>
          <tr><td>Jumlah outlet penjual rokok</td><td>belum tersedia</td></tr>
          <tr><td>Tarif cukai dan harga jual eceran per batang</td><td>belum tersedia</td></tr>
          <tr><td>Tarif PPN hasil tembakau</td><td>belum tersedia</td></tr>
        </tbody>
      </table></div>
    </div>
    <div class="sv-kartu" style="margin-top:20px">
      <h3>Hitung perkiraan se-Jawa Tengah</h3>
      <p>Angka rupiah belum dapat ditampilkan karena jumlah outlet penjual rokok dan tarif belum tersedia. Isi keduanya untuk mencoba hitungannya.</p>
      <div class="sv-isian">
        <div><label for="sv_outlet">Jumlah outlet penjual rokok se-Jawa Tengah</label><input id="sv_outlet" type="number" min="0" inputmode="numeric"></div>
        <div><label for="sv_tarif">K, hilang per batang (Rp)</label><input id="sv_tarif" type="number" min="0" inputmode="decimal"></div>
      </div>
      <p><b id="sv_hasil">Isi kedua kotak di atas.</b></p>
      <p class="muted kecil">Hitungannya V × K menurut rumus di atas. Hasilnya hanya untuk mencoba, bukan angka resmi.</p>
    </div>
  </section>

  <section class="sv-bagian" id="kebijakan">
    <h2>Pengaruh sosialisasi{{ $cap }}</h2>
    <p class="sv-kak">KAK Bab II butir 5: pengaruh kebijakan pemerintah daerah terhadap peredaran rokok ilegal</p>
    <div class="tabel-wrap"><table class="tabel">
      <thead><tr><th>Kelompok</th><th class="n">Pedagang</th><th class="n">Outletnya terindikasi</th><th class="n">Konsumen</th><th class="n">Pernah membeli</th></tr></thead>
      <tbody>@foreach($r['kebijakan'] as $k)<tr><td>{{ $k['kelompok'] }}</td><td class="n">{{ Format::angka($k['pedagang_n']) }}</td><td class="n">{{ $k['pedagang_n'] ? Format::angka(100 * $k['pedagang_indikasi'] / $k['pedagang_n'], 1).'%' : '–' }}</td><td class="n">{{ Format::angka($k['konsumen_n']) }}</td><td class="n">{{ $k['konsumen_n'] ? Format::angka(100 * $k['konsumen_pernah'] / $k['konsumen_n'], 1).'%' : '–' }}</td></tr>@endforeach</tbody>
    </table></div>
    <p class="muted kecil" style="margin-top:12px">Satu kali survei hanya menunjukkan hubungan, bukan sebab-akibat, dan belum menunjukkan penurunan dari waktu ke waktu.</p>
  </section>

  <section class="sv-bagian" id="tindak">
    <h2>Rekomendasi penindakan: daerah prioritas{{ $cap }}</h2>
    <p class="sv-kak">KAK Bab IX butir 1e: menyusun rekomendasi kebijakan penindakan</p>
    @if($prioritas)
      @php($zonaNama = [3 => 'Tinggi', 2 => 'Sedang', 1 => 'Rendah', 0 => 'Belum ada temuan'])
      <p><b>Daerah prioritas adalah daerah rawan tinggi menurut data penindakan 2023–2026</b>, sama dengan halaman Peta. Hasil survei{{ $sim ? ' (masih simulasi)' : ' '.$r['tahun'] }} menentukan urutan dan jenis tindakannya. Usulan, belum disetujui Satpol PP.</p>
      @foreach([['utama', count($prioritas['utama']).' daerah prioritas'], ['cek', 'Perlu diperiksa: menonjol di survei, belum rawan tinggi di data penindakan']] as [$kunci, $judul])
        @continue(! $prioritas[$kunci])
        <h3 style="margin:18px 0 8px;font-size:1rem">{{ $judul }}</h3>
        <div class="tabel-wrap"><table class="tabel">
          <thead><tr><th class="n">No</th><th>Kabupaten/Kota</th><th>Data penindakan</th><th class="n">Survei</th><th>Tindakan</th></tr></thead>
          <tbody>@foreach($prioritas[$kunci] as $k)
            <tr><td class="n">{{ $loop->iteration }}</td><td>{{ $k['nama'] }}</td>
              <td>{{ $zonaNama[$k['zona']] }}<br><small class="muted">{{ Format::angka($k['pelaku']) }} pelaku</small></td>
              <td class="n">{{ $k['menjual'] ? Format::angka($k['persen']).'%' : '–' }}</td>
              <td>{{ $kunci === 'cek' ? 'Kumpulkan informasi lebih dulu, lalu operasi di tempat yang terindikasi' : (! $k['menjual'] ? 'Tinggi di data penindakan, belum ada data survei: lanjutkan operasi dan lengkapi surveinya' : ($k['atas'] ? 'Dua data sama-sama tinggi: penindakan terarah dan berkala, disertai pembinaan pedagang' : 'Tinggi di data penindakan saja: lanjutkan operasi pada pelaku dan jalur pasoknya, cek ulang di lapangan')) }}</td></tr>
          @endforeach</tbody>
        </table></div>
      @endforeach
      <p class="muted kecil" style="margin-top:12px">@if($prioritas['sedang'])Daerah rawan sedang lainnya ({{ implode(', ', $prioritas['sedang']) }}): gabungan sosialisasi dan operasi terjadwal. @endif Selebihnya: sosialisasi dan pembinaan; pantau lewat laporan masyarakat.</p>
    @else
      <p class="muted">Daftar prioritas belum tersedia.</p>
    @endif
  </section>
</div></div>
@endsection

@push('skrip')
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(function () {
  const nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
  const P = @json($p), BBAR = @json($bbar), SIM = @json($sim);
  const hitung = () => {
    const o = Number(document.getElementById('sv_outlet').value), t = Number(document.getElementById('sv_tarif').value);
    const batang = o * P * BBAR * 52 * 16;
    document.getElementById('sv_hasil').textContent = o > 0 && t > 0
      ? (SIM ? 'SIMULASI: sekitar ' : 'Sekitar ') + nf.format(batang) + ' batang per tahun, potensi kerugian Rp' + nf.format(batang * t) + ' per tahun.'
      : 'Isi kedua kotak di atas.';
  };
  ['sv_outlet', 'sv_tarif'].forEach(id => document.getElementById(id).addEventListener('input', hitung));

  if (!window.L) return;
  const DATA = @json($urut->keyBy('kode'));
  const WARNA = ['#d9efec', '#8fd0c9', '#35a99f', '#0f766e', '#0a4b46'];
  const warna = x => x <= 0 ? '#eef1f6' : WARNA[Math.min(4, Math.floor(x / 10))];
  const peta = L.map('petaSurvei', { scrollWheelZoom: false }).fitBounds([[-8.35, 108.5], [-6.4, 111.75]]);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 14, attribution: '&copy; OpenStreetMap' }).addTo(peta);
  const leg = L.control({ position: 'bottomleft' });
  leg.onAdd = () => {
    const d = L.DomUtil.create('div', 'legenda-p');
    d.innerHTML = '<b>% terindikasi' + (SIM ? ' (simulasi)' : '') + '</b><br>' + [['#eef1f6', SIM ? '0' : '0 atau belum ada isian'], [WARNA[0], 'di bawah 10'], [WARNA[1], '10–19'], [WARNA[2], '20–29'], [WARNA[3], '30–39'], [WARNA[4], '40 ke atas']]
      .map(([w, t]) => '<i style="background:' + w + '"></i>' + t).join('<br>');
    return d;
  };
  leg.addTo(peta);
  let lapisan = null;
  document.getElementById('opak').addEventListener('input', () => {
    document.getElementById('opakNilai').textContent = document.getElementById('opak').value + '%';
    if (lapisan) lapisan.setStyle(lapisan.options.style);   // kepekatan baru tanpa memuat ulang data
  });
  fetch(@json(route('publik.kabkota')), { headers: { Accept: 'application/json' } }).then(x => x.json()).then(g => {
    lapisan = L.geoJSON({ type: 'FeatureCollection', features: g.features.filter(f => f.geometry) }, {
      style: f => ({ fillColor: warna((DATA[f.properties.kode] || {}).persen || 0), fillOpacity: Math.min(1, .8 * document.getElementById('opak').value / 100), color: '#fff', weight: 1 }),
      onEachFeature: (f, l) => {
        const k = DATA[f.properties.kode];
        if (k) l.bindTooltip(k.nama + ': ' + k.indikasi + ' dari ' + k.menjual + ' outlet terindikasi (' + nf.format(k.persen) + '%)' + (SIM ? ' · simulasi' : ''), { sticky: true });
      }
    }).addTo(peta);
  });
})();
</script>
@endpush
