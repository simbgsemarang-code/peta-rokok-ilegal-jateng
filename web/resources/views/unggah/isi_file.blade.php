@extends('layouts.app')
@section('judul', $paket ? 'Edit instrumen' : 'Tambah instrumen')
@section('isi')
<div class="kepala">
  <div>
    <h1>{{ $paket ? 'Edit Instrumen' : 'Tambah Instrumen' }}</h1>
    <p><a href="{{ route('unggah') }}">← Kembali ke Upload Instrumen per File</a></p>
  </div>
</div>

<div class="card">
  <form id="form-file" method="post" action="{{ $paket ? route('unggah.ubah', $paket) : route('unggah.simpan') }}" enctype="multipart/form-data">
    @csrf
    <p class="muted" style="margin-top:0">Berkas .docx, .doc, .pdf, .xlsx, atau .xls, maksimal 20 MB per berkas. {{ $paket ? 'Pilih hanya pada instrumen yang mau diganti atau diisi; yang lain tetap.' : 'Isi satu, dua, atau ketiganya.' }}</p>
    @foreach($jenis as $kode => $label)
    @php $r = $lama[$kode] ?? null; @endphp
    <div style="margin-bottom:12px">
      <label for="berkas-{{ $kode }}">Instrumen {{ $loop->iteration }} – {{ $label }}</label>
      <input id="berkas-{{ $kode }}" type="file" name="berkas[{{ $kode }}]" accept=".docx,.doc,.pdf,.xlsx,.xls" @disabled($r && $r->status === 'diterima')>
      @if($r)
      <div class="help">
        Sekarang: <a href="{{ route('unggah.berkas', $r->id) }}">{{ $r->nama_asli }}</a>
        @if($r->status === 'diterima') · <span class="badge ok">diterima, tidak dapat diganti</span>@elseif($r->status === 'perbaikan') · <span class="badge bad">perlu perbaikan</span>@endif
      </div>
      @endif
    </div>
    @endforeach
    <button type="submit" class="btn" id="tombol-simpan" @unless($paket) style="display:none" @endunless>Simpan</button> <a class="btn abu" href="{{ route('unggah') }}">Batal</a>
    <span class="muted" id="status-simpan" style="margin-left:8px"></span>
  </form>
</div>
@endsection

@push('skrip')
<script>
(function () {
  var form = document.getElementById('form-file');
  var tombol = document.getElementById('tombol-simpan');
  var isian = form.querySelectorAll('input[type=file]');
  var tambah = {{ $paket ? 'false' : 'true' }};
  function terpilih() {
    return Array.prototype.filter.call(isian, function (i) { return i.files.length; }).map(function (i) { return i.files[0]; });
  }
  form.addEventListener('change', function () { if (tambah) tombol.style.display = terpilih().length ? '' : 'none'; });
  form.addEventListener('submit', function (e) {
    var berkas = terpilih(), galat = '';
    if (!berkas.length) galat = 'Pilih berkas untuk minimal satu instrumen.';
    berkas.forEach(function (f) { if (!galat && f.size > 20 * 1048576) galat = 'Berkas "' + f.name + '" melebihi 20 MB.'; });
    if (galat) { e.preventDefault(); alert(galat); return; }
    tombol.disabled = true;
    document.getElementById('status-simpan').textContent = 'Mengunggah… jangan tutup halaman ini.';
  });
})();
</script>
@endpush
