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
    <p>Surveyor {{ $namaKab ?: $namaSurveyor?->kode }}@if(! $namaKab && $namaSurveyor?->nama) · {{ $namaSurveyor->nama }}@endif. {{ $mode === 'lembar' ? 'Foto atau pindai instrumen yang sudah diisi, lalu unggah semua lembarnya sekaligus.' : 'Unggah berkas instrumen yang sudah diisi, satu berkas untuk tiap instrumen.' }}</p>
  </div>
</div>

<div class="notif warn">
  <b>Aturan foto bukti.</b> Foto hanya bila aman dan diizinkan. Foto produk, etalase, papan nama, atau lokasi outlet. <b>Jangan memotret wajah</b>, kartu identitas, atau data pribadi responden maupun pemasok, dan jangan membeli, menyentuh, atau mengambil produk.
</div>

@include($mode === 'lembar' ? 'unggah.lembar' : 'unggah.daftar_file')
@endif
@endsection
