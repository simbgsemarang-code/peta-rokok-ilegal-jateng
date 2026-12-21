@extends('layouts.publik')
@section('judul', 'Peta')
@section('deskripsi', 'Peta hasil penindakan rokok ilegal di Jawa Tengah per kabupaten/kota dan sebaran per kecamatan.')
@section('tanpa-footer', '1')
@push('kepala')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<style>
  body { overflow-x: hidden; }
  .peta-penuh { position: relative; width: 100%; background: #dbe7f0; }
  #petaFull { position: absolute; inset: 0; }
  .panel-peta { position: absolute; top: 12px; right: 12px; z-index: 500; width: 310px; max-height: calc(100% - 24px); overflow-y: auto; background: #fff; border-radius: 14px; box-shadow: 0 10px 34px rgba(20,39,74,.25); font-size: .92rem; }
  .panel-peta > summary { cursor: pointer; list-style: none; padding: 12px 16px; font-weight: 700; color: var(--navy); display: flex; justify-content: space-between; align-items: center; }
  .panel-peta > summary::after { content: "▾"; color: var(--teal); }
  .panel-peta:not([open]) > summary::after { content: "▸"; }
  .panel-peta .isi-panel { padding: 0 16px 14px; }
  .panel-peta label.f { display: block; font-size: .78rem; font-weight: 700; color: var(--navy); margin: 8px 0 3px; }
  .panel-peta select { width: 100%; padding: 8px 10px; border-radius: 9px; border: 1px solid #c9d0dc; font: inherit; background: #fff; }
  .seg { display: flex; flex-wrap: wrap; gap: 6px; }
  .seg button { flex: 1 1 auto; min-width: 54px; padding: 8px 10px; border-radius: 9px; border: 1px solid #c9d0dc; background: #fff; color: var(--navy); font: inherit; font-size: .88rem; font-weight: 600; cursor: pointer; transition: background .15s, color .15s, border-color .15s; }
  .seg button:hover { border-color: var(--navy); }
  .seg button[aria-pressed="true"] { background: var(--navy); border-color: var(--navy); color: #fff; }
  .seg button:focus-visible { outline: 2px solid var(--teal); outline-offset: 2px; }
  .seg.dua button { flex: 1 1 0; }
  .panel-peta .cek { display: flex; gap: 8px; align-items: flex-start; margin-top: 10px; font-size: .88rem; }
  .panel-peta .mini { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin: 12px 0 4px; }
  .panel-peta .mini div { background: var(--bg); border-radius: 10px; padding: 8px 10px; }
  .panel-peta .mini b { display: block; font-size: 1.1rem; color: var(--navy); font-variant-numeric: tabular-nums; }
  .panel-peta .mini span { font-size: .76rem; color: var(--muted); }
  .panel-peta .catatan-p { font-size: .8rem; color: var(--muted); line-height: 1.5; margin-top: 8px; }
  .ket-zona { margin-top: 10px; border-top: 1px solid var(--line); padding-top: 8px; }
  .ket-zona .hitung { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-bottom: 8px; }
  .ket-zona .hitung div { border-radius: 9px; padding: 6px 8px; font-size: .74rem; line-height: 1.3; }
  .ket-zona .hitung b { display: block; font-size: 1.05rem; }
  .ket-zona .daftar { font-size: .82rem; line-height: 1.5; margin: 0; }
  .cap-sv { background: #fdecec; border: 1px solid var(--merah); color: #7f1d1d; border-radius: 9px; padding: 7px 10px; font-size: .8rem; line-height: 1.45; margin-bottom: 2px; }
  .daftar-sv { margin: 10px 0 0; padding-left: 20px; font-size: .84rem; line-height: 1.6; }
  .pilih-mode { margin-bottom: 10px; }
  .aksi-titik { display: flex; gap: 6px; margin-top: 10px; }
  .leaflet-container .aksi-titik a { flex: 1; white-space: nowrap; text-align: center; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--navy); color: var(--navy); background: #fff; font-weight: 700; text-decoration: none; }
  .leaflet-container .aksi-titik a.utama { background: var(--navy); color: #fff; }
  @media (max-width: 700px) { .panel-peta { left: 62px; right: 10px; width: auto; top: 10px; max-height: calc(100% - 140px); } }
</style>
@endpush
@section('isi')
@use('App\Support\Format')
<div class="peta-penuh" id="penuh">
  <div id="petaFull" role="application" aria-label="Peta hasil penindakan rokok ilegal Jawa Tengah"></div>
  <details class="panel-peta" id="panelPeta" open>
    <summary><span id="judulPanel">Peta penindakan</span></summary>
    <div class="isi-panel">
      @if($survei)
      <div class="seg dua pilih-mode" id="mode" role="group" aria-label="Pilih jenis peta">
        <button type="button" data-mode="tindak" aria-pressed="true">Penindakan</button>
        <button type="button" data-mode="survei" aria-pressed="false">Hasil survei</button>
      </div>
      @php $jml = $survei['jumlah']; @endphp
      <div class="hanya-survei" hidden>
        @if($survei['simulasi'])
        <p class="cap-sv"><b>SIMULASI.</b> Angka survei dari data dummy, bukan hasil lapangan. Jangan dikutip.</p>
        @else
        <p class="catatan-p"><b>Survei {{ $survei['tahun'] }}</b>, dari {{ Format::angka($jml['formulir']) }} formulir di {{ Format::angka($jml['kab']) }} kabupaten/kota.</p>
        @endif
        <div class="mini">
          <div><b>{{ Format::angka($jml['outlet']) }}</b><span>outlet diobservasi</span></div>
          <div><b>{{ Format::angka($jml['menjual'] ? 100 * $jml['indikasi'] / $jml['menjual'] : 0, 1) }}%</b><span>terindikasi ({{ Format::angka($jml['indikasi']) }} outlet)</span></div>
        </div>
      </div>
      @endif
      <div class="hanya-tindak">
      <div class="mini">
        <div><b id="statPel">{{ $ringkas['pelanggar'] ? Format::angka($ringkas['pelanggar']) : '–' }}</b><span>pelaku ditemukan melanggar</span></div>
        <div><b id="statBtg">{{ $ringkas['batang'] ? Format::angka($ringkas['batang']) : '–' }}</b><span>batang disita</span></div>
      </div>
      @php $daftarTahun = collect($tahun)->map(fn ($t) => (int) $t)->unique()->sort()->values(); @endphp
      <span class="f" id="lblTahun" style="display:block;font-size:.78rem;font-weight:700;color:var(--navy);margin:8px 0 5px">Tahun</span>
      <div class="seg" id="tahun" role="group" aria-labelledby="lblTahun">
        <button type="button" data-tahun="" aria-pressed="true">Semua</button>
        @foreach($daftarTahun as $t)<button type="button" data-tahun="{{ $t }}" aria-pressed="false">{{ $t }}</button>@endforeach
      </div>
      </div>
      <span class="f" id="lblDasar" style="display:block;font-size:.78rem;font-weight:700;color:var(--navy);margin:12px 0 5px">Peta dasar</span>
      <div class="seg dua" id="dasar" role="group" aria-labelledby="lblDasar">
        <button type="button" data-dasar="osm" aria-pressed="true">OSM</button>
        <button type="button" data-dasar="satelit" aria-pressed="false">Satelit</button>
      </div>
      <label class="f" for="opak" style="display:flex;justify-content:space-between;margin-top:12px"><span>Kepekatan warna wilayah</span><b id="opakNilai">100%</b></label>
      <input type="range" id="opak" min="20" max="125" step="5" value="100" style="width:100%;accent-color:var(--navy,#14274a)" aria-describedby="opakBantu">
      <span id="opakBantu" class="catatan-p" style="display:flex;justify-content:space-between;margin:2px 0 0"><span>lebih tipis</span><span>lebih pekat</span></span>
      @if($survei)
      <div class="hanya-survei" hidden>
        <label class="f" for="ukurSv" style="margin-top:12px">Warna wilayah menurut</label>
        <select id="ukurSv"><option value="indikasi" selected>Persentase outlet terindikasi</option><option value="polos">Persentase outlet rokok polos</option><option value="bungkus">Jumlah bungkus terlihat</option></select>
        @if(! empty($survei['titik']))
        <label class="cek"><input type="checkbox" id="titikSv" checked> <span>Titik koordinat outlet ({{ Format::angka(count($survei['titik'])) }} titik)</span></label>
        <p class="catatan-p">Ketuk titik untuk melihat koordinatnya. Titiknya <b>acak (simulasi)</b> di dalam desa sampel, bukan lokasi outlet sungguhan.</p>
        @endif
        @if(! empty($survei['kec']))
        <label class="cek"><input type="checkbox" id="kecSv" checked> <span>Gelembung outlet terindikasi per kecamatan ({{ Format::angka(count($survei['kec'])) }} kecamatan)</span></label>
        <p class="catatan-p">Gelembung berada di <b>titik tengah kecamatan</b>, bukan lokasi outlet. Kecamatan dengan kurang dari 3 outlet terindikasi diberi label "1–2".</p>
        @endif
        <b style="display:block;margin-top:10px;font-size:.82rem;color:var(--navy)">Lima daerah tertinggi</b>
        <ol class="daftar-sv" id="daftarSv"></ol>
        <p class="catatan-p">Angka gabungan per kabupaten/kota. {{ $survei['simulasi'] ? 'Sampel tiap daerah hanya belasan outlet, jadi persentasenya indikatif.' : 'Daerah dengan sedikit outlet terisi, persentasenya hanya indikatif.' }} Nama dan alamat outlet tidak ditampilkan.</p>
        <p class="catatan-p"><a href="{{ route('survei.publik') }}"><b>Lihat hasil survei lengkap →</b></a></p>
      </div>
      @endif
      <div class="hanya-tindak">
      <label class="f" for="ukur" style="margin-top:12px">Warna wilayah menurut</label>
      <select id="ukur"><option value="zona">Klasifikasi zona rawan (usulan)</option><option value="batang" selected>Jumlah batang disita</option><option value="pelanggar">Jumlah pelaku</option><option value="operasi">Jumlah operasi</option></select>
      <div class="ket-zona" id="ketZona" hidden>
        <div class="hitung" id="hitungZona"></div>
        <p class="daftar" id="daftarZona"></p>
        <p class="catatan-p"><b>Usulan kriteria, belum disetujui Satpol PP.</b> Di antara daerah yang ada temuan, jumlah pelaku dan batang sitaan masing-masing diberi nilai 1–3 menurut sepertiga urutan. Jumlah nilai 5–6 = tinggi, 4 = sedang, 2–3 = rendah. Sifatnya relatif: daerah yang lebih sering dioperasi cenderung tampak lebih rawan.</p>
      </div>
      <label class="cek"><input type="checkbox" id="sebaran" checked> <span>Gelembung sebaran per kecamatan</span></label>
      <p class="catatan-p">
        Gelembung berada di <b>titik tengah kecamatan</b>, bukan lokasi usaha. Kecamatan dengan kurang dari 3 pelaku diberi label "1–2" dan jumlah batangnya tidak ditampilkan. Nama, alamat, dan titik lokasi usaha tidak ditampilkan kepada publik.
        @auth <br>Anda login sebagai petugas: <a href="{{ route('peta') }}"><b>buka peta petugas</b></a> untuk batas desa/kelurahan dan titik perkiraan lokasi.
        @else <br>Petugas dengan akses dapat <a href="{{ route('login') }}">masuk</a> untuk peta sampai desa/kelurahan.@endauth
      </p>
      <p class="catatan-p" id="infoPeta"></p>
      </div>
    </div>
  </details>
</div>
@endsection

@push('skrip')
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(function () {
  const nf = new Intl.NumberFormat('id-ID');
  const WARNA = ['#d9efec', '#8fd0c9', '#35a99f', '#0f766e', '#0a4b46'];
  const NAMA = { batang: 'batang', pelanggar: 'pelaku', operasi: 'operasi' };
  // klasifikasi zona rawan: satu jenis warna hangat, makin gelap makin rawan
  const ZONA = { 3: ['Rawan tinggi', '#a61b1b', '#fff'], 2: ['Rawan sedang', '#f08c3a', '#3b1d00'], 1: ['Rawan rendah', '#fde3a7', '#3b2a00'], 0: ['Belum ada temuan', '#eef1f6', '#374151'] };
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const $ = id => document.getElementById(id);
  // tampilan hasil survei: warna oranye agar tidak tertukar dengan data penindakan
  const WARNA_SURVEI = ['#fdecd2', '#fbcf8f', '#f0a04b', '#cc6f1d', '#8f4a0d'];
  const SURVEI = @json($survei ? collect($survei['kab'])->keyBy('kode') : null);
  const SIM = @json($survei['simulasi'] ?? false), CAP = SIM ? ' (simulasi)' : '';
  const TITIK = @json($survei['titik'] ?? []);   // [lintang, bujur, kode kab, status 2 = terindikasi, kode outlet] — data dummy
  const KEC = @json($survei['kec'] ?? []);   // gelembung per kecamatan: titik tengah kecamatan, bukan lokasi outlet
  let mode = 'tindak';
  // kepekatan warna wilayah: pengali atas kepekatan dasar tiap tampilan (100% = tampilan awal), paling pekat 1
  const opak = dasar => Math.min(1, dasar * $('opak').value / 100);

  // peta mengisi sisa tinggi layar di bawah navbar
  function ukurTinggi() { const nav = document.querySelector('.nav'); $('penuh').style.height = Math.max(480, innerHeight - nav.offsetHeight) + 'px'; if (peta) peta.invalidateSize(); }
  let peta = null;
  ukurTinggi();
  peta = L.map('petaFull', { zoomControl: true }).setView([-7.15, 110.2], 8);
  window.addEventListener('resize', ukurTinggi);
  if (innerWidth <= 700) $('panelPeta').removeAttribute('open');   // di ponsel panel dilipat agar peta terlihat

  // peta dasar: OSM atau citra satelit (Esri World Imagery + label tempat)
  const osm = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 16, attribution: '&copy; OpenStreetMap' }).addTo(peta);
  const satelit = L.layerGroup([
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 16, attribution: 'Citra &copy; Esri, Maxar, Earthstar Geographics' }),
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', { maxZoom: 16 })
  ]);
  const DASAR = { osm, satelit };
  let dasarAktif = 'osm';
  function pilihDasar(k) {
    if (k === dasarAktif) return;
    DASAR[dasarAktif].remove(); DASAR[k].addTo(peta); dasarAktif = k;
    document.querySelectorAll('#dasar button').forEach(b => b.setAttribute('aria-pressed', b.dataset.dasar === k ? 'true' : 'false'));
    if (lapisan) lapisan.bringToFront(); lapSebaran.eachLayer(l => l.bringToFront && l.bringToFront()); lapTitik.eachLayer(l => l.bringToFront()); lapKecSv.eachLayer(l => l.bringToFront());
  }
  const PER = @json($ringkas['per_tahun']);
  let tahunDipilih = '';
  function isiStat() {
    const baris = tahunDipilih ? PER.filter(p => String(p.tahun) === tahunDipilih) : PER;
    const p = baris.reduce((a, r) => a + r.pelanggar, 0), b = baris.reduce((a, r) => a + r.batang, 0);
    $('statPel').textContent = p ? nf.format(p) : '–'; $('statBtg').textContent = b ? nf.format(b) : '–';
  }
  const DARATAN = L.latLngBounds([-8.35, 108.5], [-6.4, 111.75]);
  let lapisan = null, lapSebaran = L.layerGroup().addTo(peta), data = null, sebaran = [], batas = [], sudahPas = false;
  const leg = L.control({ position: 'bottomleft' }); leg.onAdd = () => { const d = L.DomUtil.create('div', 'legenda-p'); d.id = 'legP'; return d; }; leg.addTo(peta);

  function hitungBatas(v) { v = v.filter(x => x > 0).sort((a, b) => a - b); if (!v.length) return []; const b = []; for (let i = 1; i <= 4; i++) b.push(v[Math.min(v.length - 1, Math.floor(i * v.length / 5))]); return [...new Set(b)]; }
  function warna(x) { if (!x) return '#eef1f6'; let k = 0; while (k < batas.length && x > batas[k]) k++; return WARNA[Math.min(k, 4)]; }

  function isiZona(zona) {
    $('ketZona').hidden = !zona;
    if (!zona) return;
    const daerah = z => data.features.filter(f => f.properties.zona === z).map(f => f.properties).sort((a, b) => b.pelanggar - a.pelanggar || b.batang - a.batang);
    $('hitungZona').innerHTML = [3, 2, 1].map(z => '<div style="background:' + ZONA[z][1] + ';color:' + ZONA[z][2] + '"><b>' + daerah(z).length + '</b>' + ZONA[z][0].replace('Rawan ', '') + '</div>').join('');
    const tinggi = daerah(3);
    $('daftarZona').innerHTML = tinggi.length ? '<b>Rawan tinggi:</b> ' + tinggi.map(p => esc(p.nama)).join(', ') + '.' : 'Tidak ada daerah rawan tinggi.';
  }

  const lapTitik = L.layerGroup().addTo(peta);
  const WARNA_TITIK = st => st === 2 ? '#b91c1c' : '#1d4ed8';
  const jari = () => (innerWidth <= 700 ? 4 : 3.5) + Math.max(0, Math.min(4, peta.getZoom() - 9));
  function gambarTitik() {
    lapTitik.clearLayers();
    if (mode !== 'survei' || !$('titikSv') || !$('titikSv').checked) return;
    const namaKab = {};
    data.features.forEach(f => { namaKab[f.properties.kode] = f.properties.nama; });
    // yang terindikasi digambar terakhir supaya tidak tertutup titik lain
    [...TITIK].sort((a, b) => a[3] - b[3]).forEach(([lat, lon, kode, st, outlet]) => {
      const koordinat = lat.toFixed(6) + ', ' + lon.toFixed(6), status = st === 2 ? 'terindikasi' : 'tidak terindikasi';
      const m = L.circleMarker([lat, lon], { radius: jari(), color: '#fff', weight: 1, fillColor: WARNA_TITIK(st), fillOpacity: .9 });
      m.bindTooltip(koordinat + ' · ' + status, { sticky: true });
      m.bindPopup('<b>' + esc(namaKab[kode] || kode) + '</b> (simulasi)<br>Outlet ' + status + '<br>Koordinat: <b>' + koordinat + '</b><br><small>Titik acak simulasi, bukan lokasi outlet sungguhan.</small>' +
        '<div class="aksi-titik"><a class="utama" href="{{ url('hasil-survei/titik') }}/' + encodeURIComponent(outlet) + '">Lihat detail</a>' +
        '<a href="https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=' + lat.toFixed(6) + ',' + lon.toFixed(6) + '" target="_blank" rel="noopener noreferrer">Street View</a></div>', { minWidth: 240 });
      m.on('popupopen', () => m.closeTooltip());
      m.addTo(lapTitik);
    });
  }
  peta.on('zoomend', () => lapTitik.eachLayer(m => m.setRadius(jari())));

  // gelembung outlet terindikasi per kecamatan (tampilan hasil survei); label "1–2" bila kurang dari 3
  const lapKecSv = L.layerGroup().addTo(peta);
  function gambarKecSv() {
    lapKecSv.clearLayers();
    if (mode !== 'survei' || !$('kecSv') || !$('kecSv').checked) return;
    const kecil = innerWidth <= 700;
    KEC.forEach(s => {
      const n = s.indikasi === null ? 1.5 : s.indikasi;
      const m = L.circleMarker([s.lat, s.lon], { radius: Math.min(kecil ? 16 : 24, (kecil ? 3.5 : 5) + (kecil ? 2.1 : 3) * Math.sqrt(n)), color: '#fff', weight: kecil ? 1.2 : 1.6, fillColor: '#8f2d0d', fillOpacity: .8 });
      m.bindTooltip('Kec. ' + esc(s.kecamatan) + ': ' + esc(s.label) + ' outlet terindikasi' + CAP, { sticky: true });
      m.bindPopup('<b>Kec. ' + esc(s.kecamatan) + '</b>' + CAP + '<br>' + esc(s.kab) + '<br>' + esc(s.label) + ' outlet terindikasi' +
        (s.outlet === null ? '' : ' dari ' + nf.format(s.outlet) + ' outlet diobservasi') +
        '<br><small>Gelembung di titik tengah kecamatan, bukan lokasi outlet.</small>');
      m.addTo(lapKecSv);
    });
  }

  function gambarSurvei() {
    const ukur = $('ukurSv').value, bungkus = ukur === 'bungkus';
    const sv = p => SURVEI[p.kode] && SURVEI[p.kode].menjual ? SURVEI[p.kode] : null;
    const nilai = k => bungkus ? k.bungkus : 100 * (k[ukur] || 0) / k.menjual;
    const teksNilai = x => nf.format(Math.round(x)) + (bungkus ? ' bungkus' : '%');
    const batasSv = bungkus ? hitungBatas(Object.values(SURVEI).map(k => k.bungkus)) : [];
    const warnaSv = x => {
      if (!x) return '#eef1f6';
      if (!bungkus) return WARNA_SURVEI[Math.min(4, Math.floor(x / 10))];
      let i = 0; while (i < batasSv.length && x > batasSv[i]) i++; return WARNA_SURVEI[Math.min(i, 4)];
    };
    const judul = { indikasi: 'outlet terindikasi', polos: 'outlet rokok polos', bungkus: 'bungkus terlihat' }[ukur];
    if (lapisan) lapisan.remove();
    lapisan = L.geoJSON({ type: 'FeatureCollection', features: data.features.filter(f => f.geometry) }, {
      style: f => { const k = sv(f.properties); return { fillColor: k ? warnaSv(nilai(k)) : '#eef1f6', fillOpacity: opak(.82), color: '#ffffff', weight: 1.2 }; },
      onEachFeature: (f, l) => {
        const p = f.properties, k = sv(p);
        l.bindTooltip(esc(p.nama) + ': ' + (k ? teksNilai(nilai(k)) + ' ' + judul + (SIM ? ' · simulasi' : '') : 'belum ada data survei'), { sticky: true });
        l.bindPopup('<b>' + esc(p.nama) + '</b>' + CAP + '<br>' + (k ? nf.format(k.indikasi) + ' dari ' + nf.format(k.menjual) + ' outlet terindikasi<br>' + nf.format(k.polos || 0) + ' outlet rokok polos<br>' + nf.format(k.bungkus) + ' bungkus terlihat' : 'Belum ada data survei'));
        l.on({ mouseover: e => e.target.setStyle({ weight: 2.6, color: '#14274a' }), mouseout: e => lapisan.resetStyle(e.target) });
      }
    }).addTo(peta);
    lapisan.bringToBack();
    let h = '<b>' + judul + CAP + '</b><br>';
    if (bungkus) {
      let awal = 1;
      h += '<i style="background:#eef1f6"></i>0<br>';
      batasSv.forEach((b, k) => { h += '<i style="background:' + WARNA_SURVEI[k] + '"></i>' + nf.format(awal) + '–' + nf.format(b) + '<br>'; awal = b + 1; });
      h += '<i style="background:' + WARNA_SURVEI[Math.min(batasSv.length, 4)] + '"></i>≥ ' + nf.format(awal);
    } else {
      h += [['#eef1f6', '0'], [WARNA_SURVEI[0], 'di bawah 10%'], [WARNA_SURVEI[1], '10–19%'], [WARNA_SURVEI[2], '20–29%'], [WARNA_SURVEI[3], '30–39%'], [WARNA_SURVEI[4], '40% ke atas']]
        .map(([w, t]) => '<i style="background:' + w + '"></i>' + t).join('<br>');
    }
    if ($('titikSv') && $('titikSv').checked) h += '<br>' + [2, 1].map(st => '<i style="background:' + WARNA_TITIK(st) + ';border-radius:50%"></i>titik ' + (st === 2 ? 'terindikasi' : 'tidak terindikasi')).join('<br>');
    if ($('kecSv') && $('kecSv').checked) h += '<br><i style="background:#8f2d0d;border-radius:50%"></i>outlet terindikasi per kecamatan';
    $('legP').innerHTML = h;
    gambarTitik();
    gambarKecSv();
    $('daftarSv').innerHTML = data.features.map(f => ({ nama: f.properties.nama, k: sv(f.properties) })).filter(x => x.k && nilai(x.k) > 0)
      .sort((a, b) => nilai(b.k) - nilai(a.k) || a.nama.localeCompare(b.nama)).slice(0, 5)
      .map(x => '<li>' + esc(x.nama) + ': <b>' + teksNilai(nilai(x.k)) + '</b></li>').join('');
  }

  // pindah antara peta penindakan dan peta hasil survei
  function pilihMode(m) {
    mode = m;
    const s = m === 'survei';
    document.querySelectorAll('#mode button').forEach(b => b.setAttribute('aria-pressed', b.dataset.mode === m ? 'true' : 'false'));
    document.querySelectorAll('.hanya-tindak').forEach(e => { e.hidden = s; });
    document.querySelectorAll('.hanya-survei').forEach(e => { e.hidden = !s; });
    $('judulPanel').textContent = s ? 'Peta hasil survei' + CAP : 'Peta penindakan';
    $('petaFull').setAttribute('aria-label', s ? 'Peta hasil survei' + CAP + ' Jawa Tengah' : 'Peta hasil penindakan rokok ilegal Jawa Tengah');
    peta.closePopup();
    if (!s) { lapTitik.clearLayers(); lapKecSv.clearLayers(); }
    if (data) { gambar(); gambarSebaran(); }
  }

  function gambar() {
    if (mode === 'survei') return gambarSurvei();
    const ukur = $('ukur').value, zona = ukur === 'zona';
    batas = zona ? [] : hitungBatas(data.features.map(f => f.properties[ukur]));
    if (lapisan) lapisan.remove();
    lapisan = L.geoJSON({ type: 'FeatureCollection', features: data.features.filter(f => f.geometry) }, {
      style: f => ({ fillColor: zona ? ZONA[f.properties.zona][1] : warna(f.properties[ukur]), fillOpacity: opak(zona ? .82 : .72), color: '#ffffff', weight: 1.2 }),
      onEachFeature: (f, l) => {
        const p = f.properties;
        l.bindTooltip(esc(p.nama) + ': ' + (zona ? ZONA[p.zona][0] + ' · ' + nf.format(p.pelanggar) + ' pelaku, ' + nf.format(p.batang) + ' batang' : nf.format(p[ukur]) + ' ' + NAMA[ukur]), { sticky: true });
        l.bindPopup('<b>' + esc(p.nama) + '</b><br>' + ZONA[p.zona][0] + ' (usulan)<br>' + nf.format(p.operasi) + ' operasi · ' + nf.format(p.pelanggar) + ' pelaku<br>' + nf.format(p.batang) + ' batang');
        l.on({ mouseover: e => e.target.setStyle({ weight: 2.6, color: '#14274a' }), mouseout: e => lapisan.resetStyle(e.target) });
      }
    }).addTo(peta);
    lapisan.bringToBack();
    if (!sudahPas) { peta.fitBounds(DARATAN, { padding: [10, 10] }); sudahPas = true; }
    let h;
    if (zona) {
      h = '<b>zona rawan (usulan)</b><br>' + [3, 2, 1, 0].map(z => '<i style="background:' + ZONA[z][1] + '"></i>' + ZONA[z][0]).join('<br>');
    } else {
      let awal = 1;
      h = '<b>' + NAMA[ukur] + ' per kab/kota</b><br><i style="background:#eef1f6"></i>0<br>';
      batas.forEach((b, k) => { h += '<i style="background:' + WARNA[k] + '"></i>' + nf.format(awal) + '–' + nf.format(b) + '<br>'; awal = b + 1; });
      h += '<i style="background:' + WARNA[Math.min(batas.length, 4)] + '"></i>≥ ' + nf.format(awal);
    }
    $('legP').innerHTML = h;
    isiZona(zona);
  }

  function gambarSebaran() {
    lapSebaran.clearLayers();
    if (mode === 'survei' || !$('sebaran').checked) return;
    sebaran.forEach(s => {
      const n = s.pelanggar === null ? 1.5 : s.pelanggar, kecil = innerWidth <= 700;   // gelembung lebih kecil di ponsel
      const m = L.circleMarker([s.lat, s.lon], { radius: Math.min(kecil ? 16 : 26, (kecil ? 3.5 : 5) + (kecil ? 2.1 : 3.2) * Math.sqrt(n)), ...($('ukur').value === 'zona' ? { color: '#14274a', weight: 1.4, fillColor: '#fff', fillOpacity: .3 } : { color: '#fff', weight: kecil ? 1.2 : 1.6, fillColor: '#b45309', fillOpacity: .82 }) });
      m.bindTooltip('Kec. ' + esc(s.kecamatan) + ': ' + esc(s.label) + ' pelaku', { sticky: true });
      m.bindPopup('<b>Kec. ' + esc(s.kecamatan) + '</b><br>' + esc(s.kab) + '<br>' + esc(s.label) + ' pelaku ditemukan melanggar' +
        (s.batang === null ? '' : '<br>' + nf.format(s.batang) + ' batang') +
        '<br><small>Gelembung di titik tengah kecamatan, bukan lokasi usaha.</small>');
      m.addTo(lapSebaran);
    });
    $('infoPeta').textContent = sebaran.length ? sebaran.length + ' kecamatan dengan temuan yang dapat dipetakan.' : 'Sebaran per kecamatan belum tersedia.';
  }

  async function muat() {
    const t = tahunDipilih, q = t ? '?tahun=' + encodeURIComponent(t) : '';
    try {
      const [a, b] = await Promise.all([
        fetch('{{ route('publik.kabkota') }}' + q, { headers: { Accept: 'application/json' } }).then(r => r.json()),
        fetch('{{ route('publik.sebaran') }}' + q, { headers: { Accept: 'application/json' } }).then(r => r.json())
      ]);
      data = a; sebaran = Array.isArray(b) ? b : [];
      if (!data.features || !data.features.length) throw new Error('kosong');
      gambar(); gambarSebaran();
    } catch (e) { $('infoPeta').textContent = 'Data peta belum tersedia.'; }
  }
  document.querySelectorAll('#tahun button').forEach(b => b.addEventListener('click', () => {
    tahunDipilih = b.dataset.tahun;
    document.querySelectorAll('#tahun button').forEach(x => x.setAttribute('aria-pressed', x === b ? 'true' : 'false'));
    isiStat(); muat();
  }));
  document.querySelectorAll('#dasar button').forEach(b => b.addEventListener('click', () => pilihDasar(b.dataset.dasar)));
  $('ukur').addEventListener('change', () => { if (data) { gambar(); gambarSebaran(); } });
  $('sebaran').addEventListener('change', gambarSebaran);
  $('opak').addEventListener('input', () => {
    $('opakNilai').textContent = $('opak').value + '%';
    if (lapisan) lapisan.setStyle(lapisan.options.style);   // gambar ulang warna tanpa memuat ulang data
  });
  document.querySelectorAll('#mode button').forEach(b => b.addEventListener('click', () => pilihMode(b.dataset.mode)));
  if ($('ukurSv')) $('ukurSv').addEventListener('change', () => { if (data) gambar(); });
  if ($('titikSv')) $('titikSv').addEventListener('change', () => { if (data) gambar(); });
  if ($('kecSv')) $('kecSv').addEventListener('change', () => { if (data) gambar(); });
  if (new URLSearchParams(location.search).get('mode') === 'survei' && SURVEI) { $('panelPeta').open = innerWidth > 700; pilihMode('survei'); }
  muat();
})();
</script>
@endpush
