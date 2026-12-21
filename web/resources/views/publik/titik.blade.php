@extends('layouts.publik')
@section('judul', 'Outlet '.$kode.($simulasi ? ' (Simulasi)' : ''))
@section('deskripsi', $simulasi ? 'Rincian satu titik observasi pada survei simulasi pemetaan peredaran rokok ilegal.' : 'Rincian satu titik observasi survei pemetaan peredaran rokok ilegal di Jawa Tengah.')
@php
  $lintang = number_format($t['lintang'], 6, '.', '');
  $bujur = number_format($t['bujur'], 6, '.', '');
@endphp
@push('kepala')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
<style>
  .tt-simulasi{background:var(--merah);color:#fff;font-weight:700;text-align:center;padding:10px 16px}
  .tt-catatan{background:#fff4d6;color:#5b3a00;font-weight:600;text-align:center;padding:10px 16px;border-bottom:1px solid #ecd9a4}
  .tt-belah{display:grid;grid-template-columns:1fr 1fr;height:calc(100vh - var(--atas,114px));min-height:480px}
  .tt-peta{position:relative;min-width:0;background:#dbe7f0;isolation:isolate}
  #petaTitik{position:absolute;inset:0}
  .tt-isi{min-width:0;overflow-y:auto;padding:24px 28px 40px}
  .tt-isi h1{margin:0 0 4px;color:var(--navy);font-size:clamp(1.5rem,3vw,2rem)}
  .tt-letak{margin:0 0 14px;color:var(--muted)}
  .tt-aksi{display:flex;flex-wrap:wrap;gap:10px;margin:14px 0 20px}
  .tt-aksi a{padding:10px 18px;border-radius:10px;border:1px solid var(--navy);color:var(--navy);background:#fff;font-weight:700;text-decoration:none}
  .tt-aksi a.utama{background:var(--navy);color:#fff}
  .tt-kartu{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:18px 20px;margin-bottom:18px}
  .tt-kartu h2{margin:0 0 12px;font-size:1.05rem}
  .tt-kartu dl{display:grid;grid-template-columns:minmax(120px,40%) 1fr;margin:0;font-size:.92rem}
  .tt-kartu dt,.tt-kartu dd{margin:0;padding:8px 0;border-bottom:1px solid var(--line);overflow-wrap:anywhere}
  .tt-kartu dt{color:var(--muted);padding-right:10px}
  .tt-status{display:inline-block;border-radius:999px;padding:3px 12px;font-size:.82rem;font-weight:700;color:#fff;background:#1d4ed8}
  .tt-status.ya{background:#b91c1c}
  .tt-foto{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px}
  .tt-foto a{display:block;text-decoration:none;color:var(--muted);font-size:.8rem}
  .tt-foto img{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:10px;border:1px solid var(--line);display:block;margin-bottom:4px}
  .tt-kosong{border:2px dashed #c9d0dc;border-radius:12px;padding:28px 18px;text-align:center;color:var(--muted)}
  @media (max-width:860px){
    .tt-belah{grid-template-columns:1fr;height:auto;min-height:0}
    .tt-peta{height:46vh;min-height:300px}
    .tt-isi{overflow:visible;padding:18px 16px 32px}
    .tt-kartu{padding:14px 12px}
  }
</style>
@endpush

@section('isi')
@if($simulasi)
<div class="tt-simulasi" id="ttBar">SIMULASI: data dummy, bukan hasil survei lapangan. Titiknya acak, bukan lokasi outlet sungguhan.</div>
@else
<div class="tt-catatan" id="ttBar">Hasil observasi survei, belum diverifikasi. "Terindikasi" berarti perlu verifikasi lapangan, bukan bukti pelanggaran. Letak GPS dapat meleset dari lokasi sebenarnya.</div>
@endif
<div class="tt-belah">
  <div class="tt-peta"><div id="petaTitik" role="application" aria-label="Peta lokasi titik outlet {{ $kode }}{{ $simulasi ? ' (simulasi)' : '' }}"></div></div>
  <div class="tt-isi">
    <h1>Outlet {{ $kode }}</h1>
    <p class="tt-letak">Desa/Kelurahan {{ $t['desa'] }}, Kecamatan {{ $t['kecamatan'] }}, {{ $t['kab'] }}</p>
    <span class="tt-status {{ $t['status'] === 2 ? 'ya' : '' }}">{{ $t['status'] === 2 ? 'Terindikasi, perlu verifikasi' : 'Tidak terindikasi' }}</span>
    <div class="tt-aksi">
      <a href="{{ route('peta.publik', ['mode' => 'survei']) }}">← Kembali ke peta</a>
      <a class="utama" href="https://www.google.com/maps/@?api=1&map_action=pano&viewpoint={{ $lintang }},{{ $bujur }}" target="_blank" rel="noopener noreferrer">Buka Google Street View</a>
    </div>

    <div class="tt-kartu">
      <h2>Foto kegiatan survei, {{ $t['kab'] }}</h2>
      @if(! $bolehFoto)
        <div class="tt-kosong">Foto survei hanya dapat dilihat petugas yang berwenang.
          @guest <br><a href="{{ route('login') }}"><b>Masuk petugas</b></a>@endguest</div>
      @elseif(! $foto)
        <div class="tt-kosong">Belum ada foto yang diunggah surveyor untuk kabupaten/kota ini.</div>
      @else
        <div class="tt-foto">
          @foreach($foto as $f)
          <a href="{{ route('foto.lihat', $f->id) }}" target="_blank" rel="noopener"><img src="{{ route('foto.lihat', $f->id) }}" alt="{{ $f->keterangan ?: 'Foto kegiatan survei' }}" loading="lazy">{{ $f->keterangan }}</a>
          @endforeach
        </div>
      @endif
      <p class="muted kecil" style="margin:12px 0 0">Foto diunggah per kabupaten/kota lewat menu Foto kegiatan, jadi belum terkait ke outlet tertentu.</p>
    </div>

    <div class="tt-kartu">
      <h2>Hasil observasi</h2>
      <dl>
        <dt>Tanggal dan waktu</dt><dd>{{ $t['tanggal'] }}, {{ $t['waktu'] }}</dd>
        <dt>Koordinat</dt><dd>{{ $lintang }}, {{ $bujur }}</dd>
        @foreach($t['jawaban'] as [$tanya, $jawab])
        <dt>{{ $tanya }}</dt><dd>{{ $jawab }}</dd>
        @endforeach
      </dl>
    </div>
  </div>
</div>
@endsection

@push('skrip')
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(function () {
  // peta dan keterangan mengisi sisa layar di bawah navbar dan pita simulasi
  const tinggi = () => document.documentElement.style.setProperty('--atas', (document.querySelector('.nav').offsetHeight + document.getElementById('ttBar').offsetHeight) + 'px');
  tinggi();
  const titik = [{{ $lintang }}, {{ $bujur }}];
  const peta = L.map('petaTitik').setView(titik, 16);
  const osm = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(peta);
  const satelit = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 18, attribution: 'Citra &copy; Esri, Maxar, Earthstar Geographics' });
  L.control.layers({ OSM: osm, Satelit: satelit }, null, { collapsed: false }).addTo(peta);
  L.circleMarker(titik, { radius: 11, color: '#fff', weight: 3, fillColor: '{{ $t['status'] === 2 ? '#b91c1c' : '#1d4ed8' }}', fillOpacity: .95 })
    .addTo(peta).bindTooltip('{{ $lintang }}, {{ $bujur }}{{ $simulasi ? ' (simulasi)' : '' }}', { permanent: true, direction: 'top', offset: [0, -12] });
  window.addEventListener('resize', () => { tinggi(); peta.invalidateSize(); });
})();
</script>
@endpush
