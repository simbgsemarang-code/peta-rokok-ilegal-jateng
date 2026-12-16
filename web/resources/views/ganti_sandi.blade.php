<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ganti kata sandi — {{ config('publik.nama') }}</title>
@include('partials.ikon')
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ substr(md5_file(public_path('css/app.css')), 0, 10) }}">
</head>
<body>
<div class="masuk">
  <div class="kotak">
    <h1>Ganti kata sandi</h1>
    <div style="font-weight:600;color:var(--navy);margin-top:2px">{{ auth()->user()->nama }}</div>
    <p>@if(auth()->user()->wajib_ganti_sandi) Anda masih memakai sandi awal. Ganti dulu sebelum melanjutkan. @else Isi sandi sekarang, lalu sandi baru dua kali. @endif Sandi baru minimal 10 karakter.</p>
    @if($errors->any())<div class="notif bad">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('sandi.simpan') }}">
      @csrf
      <div style="margin-bottom:12px">
        <label for="sandi_lama">Kata sandi sekarang</label>
        <input id="sandi_lama" type="password" name="sandi_lama" autocomplete="current-password" required autofocus>
      </div>
      <div style="margin-bottom:12px">
        <label for="sandi">Kata sandi baru</label>
        <input id="sandi" type="password" name="sandi" autocomplete="new-password" minlength="10" required>
      </div>
      <div style="margin-bottom:18px">
        <label for="sandi_confirmation">Ulangi kata sandi baru</label>
        <input id="sandi_confirmation" type="password" name="sandi_confirmation" autocomplete="new-password" minlength="10" required>
      </div>
      <button class="btn" type="submit" style="width:100%">Simpan kata sandi baru</button>
    </form>
    <div style="margin-top:14px;text-align:center;font-size:13px">
      @if(! auth()->user()->wajib_ganti_sandi)<p style="margin:0 0 8px"><a href="{{ auth()->user()->halamanAwal() }}">← Batal</a></p>@endif
      <form method="post" action="{{ route('keluar') }}">@csrf<button class="btn kecil abu" type="submit">Keluar</button></form>
    </div>
  </div>
</div>
</body>
</html>
