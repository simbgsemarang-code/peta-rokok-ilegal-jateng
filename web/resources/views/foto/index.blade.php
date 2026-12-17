@extends('layouts.app')
@section('judul', 'Foto kegiatan')

@section('isi')
@use('App\Support\Format')
<div class="kepala">
  <div>
    <h1>Foto kegiatan</h1>
    @if($admin)
      <p>Foto dokumentasi kegiatan survei dari para surveyor kabupaten/kota.</p>
    @else
      <p>Surveyor {{ $namaKab }}. Unggah foto dokumentasi kegiatan survei, misalnya tim bekerja atau suasana lokasi, dengan keterangan singkat.</p>
    @endif
  </div>
</div>

<div class="notif warn">
  <b>Aturan foto.</b> Foto kegiatan cukup menampilkan tim, lokasi umum, dan suasana kerja. <b>Jangan memotret wajah</b> atau kartu identitas responden maupun pemasok, data pribadi, dan jangan membeli, menyentuh, atau mengambil produk.
</div>

@if($admin)
<div class="card">
  <form method="get" action="{{ route('foto') }}">
    <div class="baris" style="grid-template-columns:minmax(200px,320px) auto;align-items:end">
      <div><label for="f_kab">Kabupaten/Kota</label>
        <select id="f_kab" name="kab"><option value="">Semua</option>@foreach($kabkota as $k)<option value="{{ $k->kode }}" @selected($filterKab === $k->kode)>{{ $k->nama }}</option>@endforeach</select></div>
      <button class="btn" type="submit">Terapkan</button>
    </div>
  </form>
</div>
@endif

<div class="card tabel">
  <h2>Foto Kegiatan</h2>
  @unless($admin)
    @if(! $punyaKab)
      <p class="muted">Akun ini belum terikat ke kabupaten/kota, sehingga belum dapat mengunggah foto. Hubungi admin.</p>
    @else
      <p style="margin:0 0 12px">
        @if($sisa > 0)<a class="btn" href="{{ route('foto.tambah') }}">Tambah Foto</a>@else<span class="badge warn">Batas {{ $maks }} foto tercapai; hapus foto lama untuk menambah.</span>@endif
        <span class="muted" style="margin-left:8px">{{ count($foto) }} dari {{ $maks }} foto</span>
      </p>
    @endif
  @endunless
  <table>
    <thead><tr><th style="width:56px">No</th><th style="width:96px">Foto</th><th>Keterangan</th><th style="width:{{ $admin ? 150 : 200 }}px">Aksi</th></tr></thead>
    <tbody>
      @forelse($foto as $f)
      <tr>
        <td>{{ $loop->iteration }}</td>
        <td>
          <a href="{{ route('foto.lihat', $f->id) }}" data-pratinjau="gambar" data-unduh="{{ route('foto.berkas', $f->id) }}" data-judul="{{ $f->keterangan ?: 'Foto kegiatan '.$f->kab }}" title="Lihat foto">
            <img src="{{ route('foto.lihat', $f->id) }}" alt="{{ $f->keterangan ?: 'Foto kegiatan' }}" loading="lazy" width="80" height="80" style="width:80px;height:80px;object-fit:cover;border-radius:6px;border:1px solid #d5dbe6;display:block">
          </a>
        </td>
        <td>
          {{ $f->keterangan ?: '–' }}
          <br><small class="muted">@if($admin){{ $f->kab }} · {{ $f->pengunggah }} · @endif{{ Format::tanggal($f->diunggah_pada) }} · {{ Format::ukuran($f->ukuran) }}</small>
        </td>
        <td style="white-space:nowrap">
          @if($admin)
            <a class="btn kecil alt" href="{{ route('foto.berkas', $f->id) }}">Unduh</a>
          @else
            <a class="btn kecil alt" href="{{ route('foto.edit', $f->id) }}">Edit</a>
            <form method="post" action="{{ route('foto.hapus', $f->id) }}" style="display:inline-block;margin-left:8px" onsubmit="return confirm('Hapus foto ini?')">@csrf<button class="btn kecil bahaya" type="submit">Hapus</button></form>
          @endif
        </td>
      </tr>
      @empty
      <tr><td colspan="4" class="kosong">Belum ada foto kegiatan.</td></tr>
      @endforelse
    </tbody>
  </table>
  @if($admin)<p class="muted">Menampilkan paling banyak 300 foto terbaru; persempit dengan filter bila perlu.</p>@endif
</div>

@include('unggah.pratinjau')
@endsection
