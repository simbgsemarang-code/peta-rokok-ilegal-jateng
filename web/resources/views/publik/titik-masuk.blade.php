@extends('layouts.publik')
@section('judul', 'Masuk untuk melihat rincian outlet')
@section('deskripsi', 'Rincian titik observasi survei hanya dapat dilihat petugas yang sudah masuk.')
@push('kepala')
<style>
  .tm-wrap{max-width:560px;margin:48px auto;padding:0 18px}
  .tm-kartu{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:28px 24px;text-align:center}
  .tm-kartu h1{margin:0 0 8px;color:var(--navy);font-size:1.4rem}
  .tm-kartu p{margin:0 0 18px;color:var(--muted)}
  .tm-aksi{display:flex;flex-wrap:wrap;gap:10px;justify-content:center}
  .tm-aksi a{padding:10px 18px;border-radius:10px;border:1px solid var(--navy);color:var(--navy);background:#fff;font-weight:700;text-decoration:none}
  .tm-aksi a.utama{background:var(--navy);color:#fff}
</style>
@endpush

@section('isi')
<div class="tm-wrap">
  <div class="tm-kartu">
    <h1>Rincian outlet {{ $kode }}</h1>
    <p>Rincian titik observasi survei, yaitu letak, hasil observasi, dan foto, hanya dapat dilihat petugas yang sudah masuk.</p>
    <div class="tm-aksi">
      <a class="utama" href="{{ route('login') }}">Masuk petugas</a>
      <a href="{{ route('masuk.surveyor') }}">Masuk surveyor</a>
      <a href="{{ route('peta.publik', ['mode' => 'survei']) }}">← Kembali ke peta</a>
    </div>
  </div>
</div>
@endsection
