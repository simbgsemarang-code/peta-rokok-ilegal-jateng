{{-- Pilihan jumlah baris di atas tabel berhalaman.
     Variabel: $aksi (URL), $bawa (parameter alamat yang dipertahankan, tanpa hal), $perHalaman. --}}
<form method="get" action="{{ $aksi }}#daftar" class="aksi" style="margin-bottom:10px">
  @foreach($bawa as $n => $isi)@if($n !== 'per')<input type="hidden" name="{{ $n }}" value="{{ $isi }}">@endif @endforeach
  <label for="fper" style="margin:0">Tampilkan</label>
  <select id="fper" name="per" class="pilih-baris" onchange="this.form.submit()">@foreach(\App\Support\Tabel::PILIHAN_BARIS as $n)<option value="{{ $n }}" @selected($perHalaman === $n)>{{ $n }}</option>@endforeach</select>
  <span class="muted">baris per halaman</span>
  <noscript><button class="btn kecil" type="submit">Terapkan</button></noscript>
</form>

@push('kepala')
<style>
  .halaman { display: flex; flex-wrap: wrap; gap: 4px; }
  .halaman a, .halaman span { min-width: 34px; padding: 5px 10px; text-align: center; border-radius: 8px; border: 1px solid #c9d0dc; background: #fff; color: var(--ink); font-size: 13px; font-weight: 600; text-decoration: none; }
  .halaman a:hover { border-color: var(--teal); color: var(--teal); }
  .halaman .kini { background: var(--teal); border-color: var(--teal); color: #fff; }
  .halaman .lompat { border-color: transparent; background: none; min-width: 20px; padding: 5px 2px; }
  #daftar .pilih-baris { width: auto; }
  #daftar .isi-hal { width: 76px; }
  th a.urut { color: inherit; text-decoration: none; }
  th a.urut span { color: #9aa5b8; font-size: 10px; }
  th[aria-sort] a.urut span { color: var(--teal); }
</style>
@endpush
