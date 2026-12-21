@extends('layouts.app')
@section('judul', 'Unggah hasil survei')
@section('isi')
@use('App\Support\Format')
@php
  $badgeStatus = ['terunggah' => 'warn', 'diterima' => 'ok', 'perbaikan' => 'bad'];
  $labelStatus = ['terunggah' => 'menunggu pemeriksaan', 'diterima' => 'diterima', 'perbaikan' => 'perlu perbaikan'];
@endphp

@if($admin)
@php
  // pengaturan tabel (jumlah baris, urutan) ikut terbawa; hal tidak ikut sehingga filter baru mulai dari halaman 1
  $susunan = array_filter(['per' => $perHalaman === 25 ? null : $perHalaman, 'urut' => $urut, 'arah' => $urut ? $arah : null]);
  $bawa = array_filter($filter, fn ($v) => $v !== '') + $susunan;
  $kepala = [['id', '#'], ['surveyor', 'Surveyor'], ['klaster', 'Klaster'], ['instrumen', 'Instrumen'], ['kode', 'Kode'], ['tanggal', 'Tanggal survei'], [null, 'Berkas dan foto'], ['status', 'Status'], [null, 'Pemeriksaan']];
@endphp
<div class="kepala">
  <div>
    <h1>Unggahan hasil survei</h1>
    <p>Berkas instrumen dan foto bukti dari para surveyor. Periksa, lalu terima atau minta perbaikan.</p>
  </div>
  <div class="aksi">
    <span class="badge">{{ Format::angka($ringkas->total) }} unggahan</span>
    <span class="badge warn">{{ Format::angka($ringkas->menunggu) }} menunggu</span>
    <span class="badge ok">{{ Format::angka($ringkas->diterima) }} diterima</span>
    <span class="badge bad">{{ Format::angka($ringkas->perbaikan) }} perbaikan</span>
  </div>
</div>

<div class="card">
  <form method="get" action="{{ route('unggah') }}">
    @foreach($susunan as $n => $isi)<input type="hidden" name="{{ $n }}" value="{{ $isi }}">@endforeach
    <div class="baris" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr)) auto;align-items:end">
      <div><label for="f_kab">Kabupaten/Kota</label>
        <select id="f_kab" name="kab"><option value="">Semua</option>@foreach($kabkota as $k)<option value="{{ $k->kode }}" @selected($filter['kab'] === $k->kode)>{{ $k->nama }}</option>@endforeach</select></div>
      <div><label for="f_surveyor">Surveyor</label>
        <select id="f_surveyor" name="surveyor"><option value="">Semua</option>@foreach($kabkota as $k)<option value="{{ $k->kode }}" @selected($filter['surveyor'] === $k->kode)>{{ $k->nama }}</option>@endforeach</select></div>
      <div><label for="f_jenis">Instrumen</label>
        <select id="f_jenis" name="jenis"><option value="">Semua</option>@foreach($jenis as $k => $v)<option value="{{ $k }}" @selected($filter['jenis'] === $k)>{{ $v }}</option>@endforeach</select></div>
      <div><label for="f_status">Status</label>
        <select id="f_status" name="status"><option value="">Semua</option>@foreach($labelStatus as $k => $v)<option value="{{ $k }}" @selected($filter['status'] === $k)>{{ ucfirst($v) }}</option>@endforeach</select></div>
      <button class="btn" type="submit">Terapkan</button>
    </div>
  </form>
</div>

@php($titikInput = $titikInput ?? [])
@if($titik || $titikInput)
<div class="card">
  <h2>Peta titik observasi <small class="muted">{{ Format::angka(count($titik) + count($titikInput)) }} titik</small></h2>
  @if($titikInput)
  @php($luarDesa = collect($titikInput)->where('di_desa', false)->count())
  <p class="muted" style="margin:.2rem 0 .6rem"><span style="color:#0f766e">&#9679;</span> {{ Format::angka(count($titikInput) - $luarDesa) }} titik dari Input survei di dalam batas desa &nbsp; <span style="color:#d9921e">&#9679;</span> {{ Format::angka($luarDesa) }} titik di luar batas desa tercatat (perlu diperiksa; bisa karena ketelitian GPS atau batas desa). Titik ini hanya tampil untuk admin.</p>
  @endif
  @if(collect($titik)->contains('simulasi', true))
  <div class="notif warn"><b>Koordinat simulasi.</b> Titik dari data dummy diambil acak di dalam desa klaster, bukan lokasi outlet sungguhan. Jangan diedarkan sebagai temuan lapangan.</div>
  @endif
  <div id="petaUnggahan" style="height:460px;border-radius:8px;isolation:isolate"></div>
</div>
@push('kepala')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
@endpush
@push('skrip')
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
(function () {
  if (!window.L) return;
  const titik = @json($titik);
  const dasar = @json(url('/unggah'));
  const peta = L.map('petaUnggahan', { preferCanvas: true, scrollWheelZoom: false }).setView([-7.15, 110.2], 8);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }).addTo(peta);
  const batas = titik.map(t => {
    const ll = [Number(t.lintang), Number(t.bujur)];
    const isi = document.createElement('div');
    [t.kode_responden || ('#' + t.id), t.kab, ll[0] + ', ' + ll[1], t.simulasi ? 'SIMULASI' : null].filter(Boolean).forEach(teks => {
      isi.appendChild(document.createElement('div')).textContent = teks;
    });
    const tautan = isi.appendChild(document.createElement('a'));
    tautan.href = dasar + '/' + t.id + '/berkas';
    tautan.textContent = 'Unduh formulir';
    L.circleMarker(ll, { radius: 5, color: '#0f766e', fillOpacity: .7 }).bindPopup(isi).addTo(peta);
    return ll;
  });
  const dasarInput = @json(url('/input-survei'));
  @json($titikInput).forEach(t => {
    const ll = [Number(t.lintang), Number(t.bujur)];
    const isi = document.createElement('div');
    [t.kode, t.kab, ll[0] + ', ' + ll[1], t.di_desa ? null : 'Di luar batas desa tercatat'].filter(Boolean).forEach(teks => {
      isi.appendChild(document.createElement('div')).textContent = teks;
    });
    const tautan = isi.appendChild(document.createElement('a'));
    tautan.href = dasarInput + '/' + t.id;
    tautan.textContent = 'Buka isian';
    L.circleMarker(ll, { radius: 5, color: t.di_desa ? '#0f766e' : '#d9921e', fillOpacity: .7 }).bindPopup(isi).addTo(peta);
    batas.push(ll);
  });
  if (batas.length) peta.fitBounds(batas, { padding: [20, 20], maxZoom: 14 });
})();
</script>
@endpush
@endif

<div class="card tabel" id="daftar">
  @if(empty($unggahan))
    <div class="kosong">Belum ada unggahan yang cocok.</div>
  @else
  @include('partials.tabel-baris', ['aksi' => route('unggah'), 'bawa' => $bawa, 'perHalaman' => $perHalaman])
  <table>
    <thead><tr>
      @foreach($kepala as [$kol, $judul])
        @include('partials.tabel-kolom', ['aksi' => route('unggah'), 'kol' => $kol, 'judul' => $judul, 'angka' => false, 'naikDulu' => in_array($kol, ['surveyor', 'klaster', 'instrumen', 'kode', 'status'], true)])
      @endforeach
    </tr></thead>
    <tbody>
      @foreach($unggahan as $u)
      <tr>
        <td>{{ $u->id }}</td>
        <td>{{ $u->kab ?? $u->pengunggah }}</td>
        <td>{{ $u->id_klaster ?? '–' }}<br><small>{{ $u->kab }}</small></td>
        <td>{{ $jenis[$u->jenis] }}@if($u->lembar)<br><small>lembar {{ $u->lembar }} dari {{ $jumlahLembar[$u->jenis] }}</small>@endif</td>
        <td>{{ $u->kode_responden ?? '–' }}@if($u->lintang !== null)<br><small>{{ $u->lintang }}, {{ $u->bujur }}</small>@endif</td>
        <td>{{ Format::hari($u->tanggal_survei) }}<br><small>diunggah {{ Format::tanggal($u->diunggah_pada) }}</small></td>
        <td>
          <a href="{{ route('unggah.berkas', $u->id) }}">{{ $u->nama_asli }}</a> <small>({{ Format::ukuran($u->ukuran) }})</small><br>
          @foreach($foto[$u->id] ?? [] as $i => $f)<a href="{{ route('unggah.foto', $f->id) }}" target="_blank" rel="noopener">Foto {{ $i + 1 }}</a>@if(! $loop->last) · @endif @endforeach
          @if($u->catatan)<br><small class="muted">Catatan surveyor: {{ $u->catatan }}</small>@endif
        </td>
        <td><span class="badge {{ $badgeStatus[$u->status] }}">{{ $labelStatus[$u->status] }}</span>@if($u->diperiksa_pada)<br><small>{{ Format::tanggal($u->diperiksa_pada) }}</small>@endif</td>
        <td>
          <form method="post" action="{{ route('unggah.periksa', $u->id) }}">
            @csrf
            <select name="status" aria-label="Hasil pemeriksaan #{{ $u->id }}" style="width:150px">
              <option value="diterima" @selected($u->status === 'diterima')>Terima</option>
              <option value="perbaikan" @selected($u->status === 'perbaikan')>Minta perbaikan</option>
            </select>
            <input type="text" name="catatan_pemeriksa" value="{{ $u->catatan_pemeriksa }}" maxlength="500" placeholder="Catatan (wajib bila perbaikan)" aria-label="Catatan pemeriksa #{{ $u->id }}" style="width:220px;margin-top:4px">
            <button class="btn kecil" type="submit" style="margin-top:4px">Simpan</button>
          </form>
        </td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @include('partials.tabel-halaman', ['aksi' => route('unggah'), 'bawa' => $bawa, 'jumlah' => count($unggahan), 'satuan' => 'unggahan'])
  @endif
</div>

@else
<div class="kepala">
  <div>
    <h1>{{ $mode === 'lembar' ? 'Unggah per lembar' : 'Unggah per file' }}</h1>
    <p>Surveyor {{ $namaKab ?: $namaSurveyor?->kode }}@if(! $namaKab && $namaSurveyor?->nama) · {{ $namaSurveyor->nama }}@endif. {{ $mode === 'lembar' ? 'Foto atau pindai instrumen yang sudah diisi, lalu unggah semua lembarnya sekaligus.' : 'Unggah berkas instrumen yang sudah diisi, satu berkas untuk tiap instrumen.' }}</p>
  </div>
</div>

<div class="notif warn">
  <b>Aturan foto bukti.</b> Foto hanya bila aman dan diizinkan. Foto produk, etalase, papan nama, atau lokasi outlet. <b>Jangan memotret wajah</b>, kartu identitas, atau data pribadi responden maupun pemasok, dan jangan membeli, menyentuh, atau mengambil produk.
</div>

@include($mode === 'lembar' ? 'unggah.lembar' : 'unggah.daftar_file')
@endif
@endsection
