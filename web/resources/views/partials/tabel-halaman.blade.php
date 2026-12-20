{{-- Di bawah tabel berhalaman: rentang baris, nomor halaman, dan isian "Ke halaman".
     Variabel: $aksi, $bawa, $halaman, $perHalaman, $total, $jumlah (baris di halaman ini), $satuan. --}}
@php
  $jumlahHal = max(1, (int) ceil($total / $perHalaman));
  $ke = fn (int $n) => $aksi.'?'.http_build_query(array_merge($bawa, ['hal' => $n])).'#daftar';
  // halaman pertama, terakhir, dan dua di kiri-kanan halaman aktif; 0 = titik-titik
  $nomor = [];
  foreach (range(1, $jumlahHal) as $n) {
      if ($n === 1 || $n === $jumlahHal || abs($n - $halaman) <= 2) {
          if ($nomor && $n - end($nomor) > 1) {
              $nomor[] = $n - end($nomor) === 2 ? $n - 1 : 0;
          }
          $nomor[] = $n;
      }
  }
  $awal = ($halaman - 1) * $perHalaman;
@endphp
<div class="aksi" style="margin-top:12px;justify-content:space-between">
  <span class="muted">Menampilkan {{ \App\Support\Format::angka($awal + 1) }}–{{ \App\Support\Format::angka($awal + $jumlah) }} dari {{ \App\Support\Format::angka($total) }} {{ $satuan }}</span>
  @if($jumlahHal > 1)
  <nav class="halaman" aria-label="Halaman">
    @if($halaman > 1)<a href="{{ $ke($halaman - 1) }}">← Sebelumnya</a>@endif
    @foreach($nomor as $n)
      @if($n === 0)<span class="lompat">…</span>
      @elseif($n === $halaman)<span class="kini" aria-current="page">{{ $n }}</span>
      @else<a href="{{ $ke($n) }}">{{ $n }}</a>@endif
    @endforeach
    @if($halaman < $jumlahHal)<a href="{{ $ke($halaman + 1) }}">Berikutnya →</a>@endif
  </nav>
  <form method="get" action="{{ $aksi }}#daftar" class="aksi">
    @foreach($bawa as $n => $isi)<input type="hidden" name="{{ $n }}" value="{{ $isi }}">@endforeach
    <label for="fhal" style="margin:0">Ke halaman</label>
    <input id="fhal" type="number" name="hal" min="1" max="{{ $jumlahHal }}" value="{{ $halaman }}" required class="isi-hal">
    <button class="btn kecil" type="submit">Buka</button>
  </form>
  @endif
</div>
