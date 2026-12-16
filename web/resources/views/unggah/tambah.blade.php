@extends('layouts.app')
@section('judul', 'Tambah instrumen')

@section('isi')
<div class="kepala">
  <div>
    <h1>Tambah Instrumen</h1>
    <p><a href="{{ route('unggah.lembar') }}">← Kembali ke Upload Instrumen per Lembar</a></p>
  </div>
</div>

<div class="card">
  <form id="form-tambah" method="post" action="{{ route('unggah.lembar.simpan') }}" enctype="multipart/form-data">
  @csrf
  <div style="max-width:420px;margin-bottom:12px">
    <label for="pilih-instrumen">Instrumen</label>
    <select id="pilih-instrumen" name="jenis" required>
      <option value="">Pilih instrumen</option>
      @foreach($jenis as $kode => $label)<option value="{{ $kode }}" @selected(old('jenis') === $kode)>Instrumen {{ $loop->iteration }} – {{ $label }} ({{ $jumlahLembar[$kode] }} lembar)</option>@endforeach
    </select>
  </div>

  @foreach($jenis as $kode => $label)
  <div class="baris daftar-lembar" data-jenis="{{ $kode }}" style="grid-template-columns:repeat(auto-fit,minmax(230px,1fr));display:none">
    @for($n = 1; $n <= $jumlahLembar[$kode]; $n++)
      <div><label for="{{ $kode }}-{{ $n }}">Lembar {{ $n }}</label>
        <input id="{{ $kode }}-{{ $n }}" type="file" name="lembar[{{ $n }}]" accept="image/jpeg,image/png,image/webp,application/pdf" required disabled></div>
    @endfor
  </div>
  @endforeach

  <button type="submit" class="btn" id="tombol-simpan" style="display:none">Simpan</button> <a class="btn abu" href="{{ route('unggah.lembar') }}">Batal</a>
  <span class="muted" id="status-simpan" style="margin-left:8px"></span>
  </form>
</div>
@endsection

@include('unggah.kecilkan')
@push('skrip')
<script>
(function () {
  var pilih = document.getElementById('pilih-instrumen');
  // hanya lembar instrumen terpilih yang tampil dan aktif; pilihan berkas instrumen lain tetap tersimpan
  function tampilkan() {
    document.getElementById('tombol-simpan').style.display = pilih.value ? '' : 'none';
    document.querySelectorAll('.daftar-lembar').forEach(function (daftar) {
      var aktif = daftar.getAttribute('data-jenis') === pilih.value;
      daftar.style.display = aktif ? '' : 'none';
      daftar.querySelectorAll('input').forEach(function (input) { input.disabled = !aktif; });
    });
  }
  pilih.addEventListener('change', tampilkan);
  tampilkan();
  document.getElementById('form-tambah').addEventListener('submit', function (e) {
    var galat = '', total = 0;
    this.querySelectorAll('input[type=file]:not([disabled])').forEach(function (input) {
      var f = input.files[0];
      if (!f) return;
      if (f.size > 5 * 1048576) galat = 'Berkas "' + f.name + '" melebihi 5 MB.';
      total += f.size;
    });
    if (!galat && total > 36 * 1048576) galat = 'Total ukuran melebihi 36 MB; perkecil berkas PDF-nya.';
    if (galat) { e.preventDefault(); alert(galat); return; }
    document.getElementById('tombol-simpan').disabled = true;
    document.getElementById('status-simpan').textContent = 'Menyimpan… jangan tutup halaman ini.';
  });
})();
</script>
@endpush
