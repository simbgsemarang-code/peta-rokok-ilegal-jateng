<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('judul', 'Peta') — {{ config('publik.nama') }}</title>
@include('partials.ikon')
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ substr(md5_file(public_path('css/app.css')), 0, 10) }}">
@stack('kepala')
</head>
<body>
@php $p = auth()->user(); @endphp
<div class="app">
  <aside class="side">
    <div class="side-atas">
      <div class="brand"><b style="font-size:19px;letter-spacing:.04em">{{ config('publik.nama') }}</b><span>Peta Peredaran Rokok Ilegal<br>Jawa Tengah · Satpol PP</span></div>
      <button type="button" class="tombol-menu" aria-expanded="false" aria-controls="menu-samping">Menu <span aria-hidden="true">▾</span></button>
    </div>
    <div class="lipat" id="menu-samping">
    <nav class="nav">
      <a href="{{ route('beranda') }}">Beranda publik</a>
      @if($p->peran === 'admin')
      <a href="{{ route('master') }}" class="{{ request()->routeIs('master*') ? 'aktif' : '' }}">Penindakan</a>
      @endif
      @if($p->peran === 'surveyor')
        <div class="grup">Surveyor</div>
        <a href="{{ route('unggah') }}" class="{{ request()->routeIs('unggah', 'unggah.tambah', 'unggah.edit') ? 'aktif' : '' }}">Unggah per file</a>
        <a href="{{ route('unggah.lembar') }}" class="{{ request()->routeIs('unggah.lembar*') ? 'aktif' : '' }}">Unggah per lembar</a>
        <a href="{{ route('input') }}" class="{{ request()->routeIs('input*') ? 'aktif' : '' }}">Input survei</a>
        <a href="{{ route('foto') }}" class="{{ request()->routeIs('foto*') ? 'aktif' : '' }}">Foto kegiatan</a>
      @else
      <a href="{{ route('rekap') }}" class="{{ request()->routeIs('rekap') ? 'aktif' : '' }}">Rekap penindakan</a>
      <a href="{{ route('peta') }}" class="{{ request()->routeIs('peta') ? 'aktif' : '' }}">Peta penindakan</a>
      @if($p->peran === 'admin')
      <a href="{{ route('impor') }}" class="{{ request()->routeIs('impor*') ? 'aktif' : '' }}">Impor data operasi</a>
      <div class="grup">Survei</div>
      <a href="{{ route('input') }}" class="{{ request()->routeIs('input*') ? 'aktif' : '' }}">Input survei</a>
      <a href="{{ route('unggah') }}" class="{{ request()->routeIs('unggah*') ? 'aktif' : '' }}">Hasil survei (unggahan)</a>
      <a href="{{ route('foto') }}" class="{{ request()->routeIs('foto*') ? 'aktif' : '' }}">Foto kegiatan</a>
      @endif
      <div class="grup">Analisis</div>
      <a href="{{ route('kerugian') }}" class="{{ request()->routeIs('kerugian*') ? 'aktif' : '' }}">Estimasi kerugian</a>
      <a href="{{ route('rekomendasi') }}" class="{{ request()->routeIs('rekomendasi*') ? 'aktif' : '' }}">Rekomendasi penindakan</a>
      @endif
      <div class="grup">Akun</div>
      <a href="{{ route('sandi') }}">Ganti sandi</a>
      @if($p->peran === 'admin')
      <a href="{{ route('pengaturan') }}" class="{{ request()->routeIs('pengaturan*') ? 'aktif' : '' }}">Pengaturan</a>
      @endif
    </nav>
    <div class="user">
      <b>{{ $p->nama }}</b>
      {{ $p->labelPeran() }}@if($p->kode_kab && $p->peran !== 'surveyor') · {{ $p->kode_kab }}@endif
      @if($p->surveyor_kode) · {{ $p->surveyor_kode }}@endif
      <form method="post" action="{{ route('keluar') }}">@csrf<button class="btn kecil abu" type="submit">Keluar</button></form>
    </div>
    </div>
  </aside>
  <main class="main @yield('kelas')">
    @if(session('info'))<div class="notif info">{{ session('info') }}</div>@endif
    @if($errors->any())<div class="notif bad"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @yield('isi')
  </main>
</div>
<script>
// di layar sempit, menu samping dibuka-tutup lewat tombol Menu
document.querySelector('.tombol-menu').addEventListener('click', function () {
  var buka = this.closest('.side').classList.toggle('buka');
  this.setAttribute('aria-expanded', buka);
  this.lastElementChild.textContent = buka ? '▴' : '▾';
});
</script>
<noscript><style>.side .lipat { display: flex !important; }</style></noscript>
@stack('skrip')
@include('partials.mata_sandi')
</body>
</html>
