@extends('layouts.app')
@section('judul', 'Input survei')
@section('isi')
@use('App\Support\Format')
@use('App\Support\Instrumen')
@php
  $susunan = array_filter(['per' => $perHalaman === 25 ? null : $perHalaman, 'urut' => $urut, 'arah' => $urut ? $arah : null]);
  $saring = array_filter(['tahun' => $filter['tahun'], 'kab' => $admin ? $filter['kab'] : '', 'cari' => $filter['cari']], fn ($v) => $v !== '');
  $bawa = ['instrumen' => $instrumen] + $saring + $susunan;
  $kepala = array_merge([['tanggal', 'Tanggal']], $admin ? [['kab', 'Kab/Kota']] : [],
      [['klaster', 'Klaster'], ['kode', 'Kode'], ['surveyor', 'Surveyor'], [null, $judulSorot], [null, 'Isian'], [null, 'Aksi']]);
@endphp
<div class="kepala">
  <div>
    <h1>Input survei</h1>
    <p>Ketik jawaban formulir lapangan menurut instrumennya. Satu formulir kertas menjadi satu baris.</p>
  </div>
  <a class="btn" href="{{ route('input.baru', $instrumen) }}">+ Isi formulir {{ strtolower(Instrumen::NAMA[$instrumen]) }}</a>
</div>

<nav class="tabs" aria-label="Instrumen">
  @foreach(Instrumen::NAMA as $n => $nama)
    <a href="{{ route('input', ['instrumen' => $n] + $saring) }}" class="{{ $n === $instrumen ? 'aktif' : '' }}" @if($n === $instrumen) aria-current="page" @endif>{{ $n }}. {{ $nama }} <span class="badge">{{ Format::angka($jumlah[$n]) }}</span></a>
  @endforeach
</nav>

<div class="card">
  <form method="get" action="{{ route('input') }}">
    <input type="hidden" name="instrumen" value="{{ $instrumen }}">
    @foreach($susunan as $n => $isi)<input type="hidden" name="{{ $n }}" value="{{ $isi }}">@endforeach
    <div class="saring">
      <div><label for="f_tahun">Tahun survei</label>
        <select id="f_tahun" name="tahun"><option value="">Semua</option>@foreach($tahun as $t)<option value="{{ $t }}" @selected($filter['tahun'] === (string) $t)>{{ $t }}</option>@endforeach</select></div>
      @if($admin)
      <div><label for="f_kab">Kabupaten/Kota</label>
        <select id="f_kab" name="kab"><option value="">Semua</option>@foreach($kabkota as $k)<option value="{{ $k->kode }}" @selected($filter['kab'] === $k->kode)>{{ $k->nama }}</option>@endforeach</select></div>
      @endif
      <div><label for="f_cari">Cari kode</label><input id="f_cari" type="search" name="cari" value="{{ $filter['cari'] }}" placeholder="Kode atau klaster"></div>
      <button class="btn" type="submit">Terapkan</button>
    </div>
  </form>
</div>

<div class="card tabel" id="daftar">
  @if(empty($baris))
    <div class="kosong">{{ $saring ? 'Tidak ada formulir yang cocok dengan saringan.' : 'Belum ada formulir '.strtolower(Instrumen::NAMA[$instrumen]).' yang diisi.' }}</div>
  @else
  @include('partials.tabel-baris', ['aksi' => route('input'), 'bawa' => $bawa, 'perHalaman' => $perHalaman])
  <table>
    <thead><tr>
      @foreach($kepala as [$kol, $judul])
        @include('partials.tabel-kolom', ['aksi' => route('input'), 'kol' => $kol, 'judul' => $judul, 'angka' => false, 'naikDulu' => $kol !== 'tanggal'])
      @endforeach
    </tr></thead>
    <tbody>
      @foreach($baris as $b)
      <tr>
        <td style="white-space:nowrap">{{ Format::hari($b->tanggal) }}</td>
        @if($admin)<td>{{ str_replace('Kabupaten ', 'Kab. ', $b->kab) }}</td>@endif
        <td>{{ $b->id_klaster }}</td>
        <td style="white-space:nowrap"><a href="{{ route('input.ubah', $b->id) }}">{{ $b->kode }}</a></td>
        <td>{{ $b->surveyor ?? '–' }}</td>
        <td>{{ $b->sorot ?? '–' }}</td>
        <td>
          @if($b->belum)<span class="badge warn" title="Belum dijawab: {{ implode(', ', $b->belum) }}">{{ count($b->belum) }} kosong</span>
          @else<span class="badge ok">lengkap</span>@endif
        </td>
        <td>
          <div class="aksi" style="flex-wrap:nowrap">
            <a class="btn kecil alt" href="{{ route('input.ubah', $b->id) }}">Ubah</a>
            <form method="post" action="{{ route('input.hapus', $b->id) }}" onsubmit="return confirm({{ Js::from('Hapus formulir '.$b->kode.'? Tindakan ini tidak dapat dibatalkan.') }})">
              @csrf
              <button class="btn kecil abu" type="submit">Hapus</button>
            </form>
          </div>
        </td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @include('partials.tabel-halaman', ['aksi' => route('input'), 'bawa' => $bawa, 'jumlah' => count($baris), 'satuan' => 'formulir'])
  @endif
</div>
@endsection

@push('kepala')
<style>
  .saring { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; }
  .saring > div { flex: 1 1 170px; }
  #daftar th, #daftar td { padding-left: 7px; padding-right: 7px; }
</style>
@endpush
