@extends('layouts.app')
@section('judul', $foto ? 'Edit foto kegiatan' : 'Tambah foto kegiatan')

@section('isi')
<div class="kepala">
  <div>
    <h1>{{ $foto ? 'Edit Foto' : 'Tambah Foto' }}</h1>
    <p><a href="{{ route('foto') }}">← Kembali ke Foto kegiatan</a></p>
  </div>
</div>

<div class="card">
  <form id="form-foto" method="post" action="{{ $foto ? route('foto.ubah', $foto->id) : route('foto.simpan') }}" enctype="multipart/form-data">
    @csrf
    @if($foto)
      <p class="muted" style="margin-top:0">Ubah keterangan, atau pilih foto pengganti. Bila tidak memilih foto, fotonya tetap. Foto JPG, PNG, atau WebP, maksimal 5 MB.</p>
      <div style="margin-bottom:12px">
        <a href="{{ route('foto.lihat', $foto->id) }}" data-pratinjau="gambar" data-unduh="{{ route('foto.berkas', $foto->id) }}" data-judul="{{ $foto->keterangan ?: 'Foto kegiatan' }}">
          <img src="{{ route('foto.lihat', $foto->id) }}" alt="Foto sekarang" style="max-width:220px;max-height:220px;border-radius:8px;border:1px solid #d5dbe6">
        </a>
      </div>
      <div style="margin-bottom:12px">
        <label for="foto">Foto pengganti (opsional)</label>
        <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp">
      </div>
      <div style="margin-bottom:12px;max-width:520px">
        <label for="keterangan">Keterangan</label>
        <input id="keterangan" type="text" name="keterangan" maxlength="200" value="{{ old('keterangan', $foto->keterangan) }}" placeholder="Contoh: Briefing tim di kantor kecamatan">
      </div>
      <button type="submit" class="btn" id="tombol-simpan">Simpan</button> <a class="btn abu" href="{{ route('foto') }}">Batal</a>
    @else
      <p class="muted" style="margin-top:0">Foto JPG, PNG, atau WebP, maksimal 5 MB per foto (foto dari kamera diperkecil otomatis). Sisa tempat: {{ $sisa }} foto. Keterangan boleh dikosongkan.</p>
      @for($n = 1; $n <= $isian; $n++)
      <div class="baris-foto" data-no="{{ $n }}" @if($n > 1 && ! old("ket.$n")) hidden @endif style="margin-bottom:14px;max-width:560px">
        <label for="foto-{{ $n }}">Foto {{ $n }}</label>
        <input id="foto-{{ $n }}" type="file" name="foto[{{ $n }}]" accept="image/jpeg,image/png,image/webp" @disabled($n > 1 && ! old("ket.$n"))>
        <input type="text" name="ket[{{ $n }}]" maxlength="200" value="{{ old("ket.$n") }}" placeholder="Keterangan foto {{ $n }} (opsional)" aria-label="Keterangan foto {{ $n }}" style="margin-top:6px" @disabled($n > 1 && ! old("ket.$n"))>
      </div>
      @endfor
      <p style="margin:0 0 14px"><button type="button" class="btn alt" id="tombol-lagi">Tambah foto lain</button></p>
      <button type="submit" class="btn" id="tombol-simpan" style="display:none">Simpan</button> <a class="btn abu" href="{{ route('foto') }}">Batal</a>
    @endif
    <span class="muted" id="status-simpan" style="margin-left:8px"></span>
  </form>
</div>

@include('unggah.pratinjau')
@endsection

@include('unggah.kecilkan')
@push('skrip')
<script>
(function () {
  var form = document.getElementById('form-foto');
  var simpan = document.getElementById('tombol-simpan');
  var tambahBaru = {{ $foto ? 'false' : 'true' }};
  var lagi = document.getElementById('tombol-lagi');

  function berkas() {
    return Array.prototype.filter.call(form.querySelectorAll('input[type=file]:not([disabled])'), function (i) { return i.files.length; })
      .map(function (i) { return i.files[0]; });
  }
  function atur() {
    if (tambahBaru) simpan.style.display = berkas().length ? '' : 'none';
    if (lagi) lagi.style.display = form.querySelector('.baris-foto[hidden]') ? '' : 'none';
  }
  form.addEventListener('change', atur);
  atur();

  if (lagi) lagi.addEventListener('click', function () {
    var baris = form.querySelector('.baris-foto[hidden]');
    if (!baris) return;
    baris.hidden = false;
    baris.querySelectorAll('input').forEach(function (i) { i.disabled = false; });
    atur();
  });

  form.addEventListener('submit', function (e) {
    var galat = '', total = 0;
    berkas().forEach(function (f) {
      if (f.size > 5 * 1048576) galat = galat || 'Foto "' + f.name + '" melebihi 5 MB.';
      total += f.size;
    });
    if (tambahBaru && !berkas().length) galat = 'Pilih minimal satu foto.';
    if (!galat && total > 60 * 1048576) galat = 'Total ukuran foto melebihi 60 MB; kirim lebih sedikit foto sekali simpan.';
    if (galat) { e.preventDefault(); alert(galat); return; }
    simpan.disabled = true;
    document.getElementById('status-simpan').textContent = 'Menyimpan… jangan tutup halaman ini.';
  });
})();
</script>
@endpush
