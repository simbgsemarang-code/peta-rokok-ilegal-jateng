@extends('layouts.app')
@section('judul', 'Unggah hasil survei')
@section('isi')
@use('App\Support\Format')
@php
  $badgeStatus = ['terunggah' => 'warn', 'diterima' => 'ok', 'perbaikan' => 'bad'];
  $labelStatus = ['terunggah' => 'menunggu pemeriksaan', 'diterima' => 'diterima', 'perbaikan' => 'perlu perbaikan'];
@endphp

@if($admin)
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
    <div class="baris" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr)) auto;align-items:end">
      <div><label for="f_kab">Kabupaten/Kota</label>
        <select id="f_kab" name="kab"><option value="">Semua</option>@foreach($kabkota as $k)<option value="{{ $k->kode }}" @selected($filter['kab'] === $k->kode)>{{ $k->nama }}</option>@endforeach</select></div>
      <div><label for="f_surveyor">Surveyor</label>
        <select id="f_surveyor" name="surveyor"><option value="">Semua</option>@foreach($surveyor as $s)<option value="{{ $s->kode }}" @selected($filter['surveyor'] === $s->kode)>{{ $s->kode }}{{ $s->nama ? ' · '.$s->nama : '' }}</option>@endforeach</select></div>
      <div><label for="f_jenis">Instrumen</label>
        <select id="f_jenis" name="jenis"><option value="">Semua</option>@foreach($jenis as $k => $v)<option value="{{ $k }}" @selected($filter['jenis'] === $k)>{{ $v }}</option>@endforeach</select></div>
      <div><label for="f_status">Status</label>
        <select id="f_status" name="status"><option value="">Semua</option>@foreach($labelStatus as $k => $v)<option value="{{ $k }}" @selected($filter['status'] === $k)>{{ ucfirst($v) }}</option>@endforeach</select></div>
      <button class="btn" type="submit">Terapkan</button>
    </div>
  </form>
</div>

<div class="card tabel">
  @if(empty($unggahan))
    <div class="kosong">Belum ada unggahan yang cocok.</div>
  @else
  <table>
    <thead><tr><th>#</th><th>Surveyor</th><th>Klaster</th><th>Instrumen</th><th>Kode</th><th>Tanggal survei</th><th>Berkas dan foto</th><th>Status</th><th>Pemeriksaan</th></tr></thead>
    <tbody>
      @foreach($unggahan as $u)
      <tr>
        <td>{{ $u->id }}</td>
        <td>{{ $u->pengunggah }}@if($u->surveyor_kode)<br><small>{{ $u->surveyor_kode }}{{ $u->nama_surveyor ? ' · '.$u->nama_surveyor : '' }}</small>@endif</td>
        <td>{{ $u->id_klaster ?? '–' }}<br><small>{{ $u->kab }}</small></td>
        <td>{{ $jenis[$u->jenis] }}@if($u->lembar)<br><small>lembar {{ $u->lembar }} dari {{ $jumlahLembar[$u->jenis] }}</small>@endif</td>
        <td>{{ $u->kode_responden ?? '–' }}</td>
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
  <p class="muted">Menampilkan paling banyak 300 unggahan terbaru; persempit dengan filter bila perlu.</p>
  @endif
</div>

@else
<div class="kepala">
  <div>
    <h1>{{ $mode === 'lembar' ? 'Unggah per lembar' : 'Unggah per file' }}</h1>
    <p>Surveyor {{ $namaKab ?: $namaSurveyor?->kode }}@if(! $namaKab && $namaSurveyor?->nama) · {{ $namaSurveyor->nama }}@endif. {{ $mode === 'lembar' ? 'Foto atau pindai instrumen yang sudah diisi, lalu unggah semua lembarnya sekaligus.' : 'Kirim berkas instrumen yang sudah diisi beserta foto bukti.' }}</p>
  </div>
</div>

<div class="notif warn">
  <b>Aturan foto bukti.</b> Foto hanya bila aman dan diizinkan. Foto produk, etalase, papan nama, atau lokasi outlet. <b>Jangan memotret wajah</b>, kartu identitas, atau data pribadi responden maupun pemasok, dan jangan membeli, menyentuh, atau mengambil produk.
</div>

@php $contoh = $klaster[0]->id_klaster ?? '3317-1'; @endphp
@if(empty($klaster))
  <div class="notif bad">Belum ada klaster untuk akun Anda. Hubungi admin.</div>
@elseif($mode === 'lembar')
  @include('unggah.lembar')
@else
<div class="card tabel">
  <h2>Klaster penugasan Anda</h2>
  <table>
    <thead><tr><th>Klaster</th><th>Kabupaten/Kota</th><th>Desa/Kelurahan</th><th class="n">Observasi</th><th class="n">Pedagang</th><th class="n">Konsumen</th></tr></thead>
    <tbody>
      @foreach($klaster as $k)
      <tr>
        <td>{{ $k->id_klaster }}</td><td>{{ $k->kab }}</td><td>{{ $k->desa ?? '–' }}</td>
        <td class="n">{{ $k->n_observasi }} / {{ $k->outlet_target ?? '–' }}</td>
        <td class="n">{{ $k->n_pedagang }} / {{ $k->outlet_target ?? '–' }}</td>
        <td class="n">{{ $k->n_konsumen }} / {{ $k->konsumen_target ?? '–' }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>
  <p class="muted">Angka kiri adalah jumlah outlet atau responden yang sudah diunggah, angka kanan adalah target klaster.</p>
</div>

@include('unggah.kecilkan')
<div class="card">
  <h2>Unggah berkas baru</h2>
  <form id="form-unggah" method="post" action="{{ route('unggah.simpan') }}" enctype="multipart/form-data">
    @csrf
    <div class="baris">
      <div><label for="id_klaster">Klaster</label>
        <select id="id_klaster" name="id_klaster" required>
          <option value="">Pilih klaster</option>
          @foreach($klaster as $k)<option value="{{ $k->id_klaster }}" @selected(old('id_klaster') === $k->id_klaster)>{{ $k->id_klaster }} · {{ $k->kab }}</option>@endforeach
        </select></div>
      <div><label for="jenis">Instrumen</label>
        <select id="jenis" name="jenis" required>
          <option value="">Pilih instrumen</option>
          @foreach($jenis as $kode => $label)<option value="{{ $kode }}" @selected(old('jenis') === $kode)>{{ $label }}</option>@endforeach
        </select></div>
      <div><label for="kode_responden">Kode outlet / nomor responden</label>
        <input id="kode_responden" type="text" name="kode_responden" value="{{ old('kode_responden') }}" maxlength="30" required placeholder="mis. {{ $contoh }}-01 atau {{ $contoh }}-K3">
        <div class="help">Observasi dan pedagang: kode outlet (klaster-nomor, mis. {{ $contoh }}-01). Konsumen: klaster-K-nomor responden (mis. {{ $contoh }}-K3 = responden ke-3 di klaster {{ $contoh }}).</div></div>
      <div><label for="tanggal_survei">Tanggal survei</label>
        <input id="tanggal_survei" type="date" name="tanggal_survei" value="{{ old('tanggal_survei', now()->toDateString()) }}" min="2026-01-01" max="{{ now()->toDateString() }}" required></div>
    </div>
    <div class="baris" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
      <div><label for="berkas">Berkas instrumen yang sudah diisi (.docx, .doc, .pdf, .xlsx, .xls; maks. 8 MB)</label>
        <input id="berkas" type="file" name="berkas" accept=".docx,.doc,.pdf,.xlsx,.xls" required></div>
      <div><label for="foto">Foto bukti (1–5 foto JPG/PNG/WebP; foto besar diperkecil otomatis)</label>
        <input id="foto" type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple required>
        <div class="help" id="info-foto">Pilih beberapa foto sekaligus.</div></div>
    </div>
    <div style="margin-bottom:12px"><label for="catatan">Catatan (opsional)</label>
      <textarea id="catatan" name="catatan" maxlength="1000" placeholder="Kendala di lapangan, outlet tutup, dan sebagainya">{{ old('catatan') }}</textarea></div>
    <button class="btn" type="submit" id="tombol-unggah">Unggah</button>
    <span class="muted" id="status-unggah" style="margin-left:8px"></span>
  </form>
</div>
@endif

@if($mode === 'file')
<div class="card tabel">
  <h2>Riwayat unggahan Anda</h2>
  @if(empty($unggahan))
    <div class="kosong">Belum ada unggahan.</div>
  @else
  <table>
    <thead><tr><th>#</th><th>Klaster</th><th>Instrumen</th><th>Kode</th><th>Tanggal survei</th><th>Berkas dan foto</th><th>Status</th><th></th></tr></thead>
    <tbody>
      @foreach($unggahan as $u)
      <tr>
        <td>{{ $u->id }}</td>
        <td>{{ $u->id_klaster }}<br><small>{{ $u->kab }}</small></td>
        <td>{{ $jenis[$u->jenis] }}@if($u->lembar)<br><small>lembar {{ $u->lembar }} dari {{ $jumlahLembar[$u->jenis] }}</small>@endif</td>
        <td>{{ $u->kode_responden }}</td>
        <td>{{ Format::hari($u->tanggal_survei) }}<br><small>diunggah {{ Format::tanggal($u->diunggah_pada) }}</small></td>
        <td>
          <a href="{{ route('unggah.berkas', $u->id) }}">{{ $u->nama_asli }}</a> <small>({{ Format::ukuran($u->ukuran) }})</small><br>
          @foreach($foto[$u->id] ?? [] as $i => $f)<a href="{{ route('unggah.foto', $f->id) }}" target="_blank" rel="noopener">Foto {{ $i + 1 }}</a>@if(! $loop->last) · @endif @endforeach
        </td>
        <td>
          <span class="badge {{ $badgeStatus[$u->status] }}">{{ $labelStatus[$u->status] }}</span>
          @if($u->catatan_pemeriksa)<br><small><b>Catatan pemeriksa:</b> {{ $u->catatan_pemeriksa }}</small>@endif
        </td>
        <td class="aksi">
          @if($u->status !== 'diterima')
          <form method="post" action="{{ route('unggah.hapus', $u->id) }}" onsubmit="return confirm('Hapus unggahan #{{ $u->id }} beserta fotonya?')">@csrf<button class="btn kecil bahaya" type="submit">Hapus</button></form>
          @endif
        </td>
      </tr>
      @endforeach
    </tbody>
  </table>
  <p class="muted">Bila status "perlu perbaikan", perbaiki berkasnya lalu unggah ulang, kemudian hapus unggahan lama.</p>
  @endif
</div>
@endif
@endif
@endsection

@if(! $admin && $mode === 'file')
@push('skrip')
<script>
(function () {
  var form = document.getElementById('form-unggah');
  if (!form) return;
  var MB = 1048576;
  form.addEventListener('submit', function (e) {
    var berkas = document.getElementById('berkas').files;
    var foto = document.getElementById('foto').files;
    var galat = '';
    if (berkas.length && berkas[0].size > 8 * MB) galat = 'Berkas instrumen melebihi 8 MB.';
    if (!galat && foto.length > 5) galat = 'Foto bukti maksimal 5 berkas.';
    var total = berkas.length ? berkas[0].size : 0;
    for (var i = 0; i < foto.length && !galat; i++) {
      if (foto[i].size > 5 * MB) galat = 'Foto "' + foto[i].name + '" melebihi 5 MB.';
      total += foto[i].size;
    }
    if (!galat && total > 36 * MB) galat = 'Total ukuran kiriman melebihi 36 MB; kurangi jumlah atau ukuran foto.';
    if (galat) { e.preventDefault(); alert(galat); return; }
    document.getElementById('tombol-unggah').disabled = true;
    document.getElementById('status-unggah').textContent = 'Mengunggah… jangan tutup halaman ini.';
  });
  document.getElementById('foto').addEventListener('change', function () {
    var n = this.files.length, jumlah = 0;
    for (var i = 0; i < n; i++) jumlah += this.files[i].size;
    document.getElementById('info-foto').textContent = n ? n + ' foto dipilih (' + (jumlah / MB).toFixed(1).replace('.', ',') + ' MB)' : 'Pilih beberapa foto sekaligus.';
  });
})();
</script>
@endpush
@endif
