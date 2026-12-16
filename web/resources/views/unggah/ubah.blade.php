@extends('layouts.app')
@section('judul', 'Edit instrumen')

@section('isi')
<div class="kepala">
  <div>
    <h1>Edit Instrumen</h1>
    <p><a href="{{ route('unggah.lembar') }}">← Kembali ke Upload Instrumen per Lembar</a></p>
  </div>
</div>

<div class="card">
  <h2>Instrumen {{ $nomor }} – {{ $label }}</h2>
  <p class="muted">Pilih berkas hanya pada lembar yang mau diganti; lembar lain tetap seperti semula.</p>
  <form id="form-ubah" method="post" action="{{ route('unggah.lembar.ubah', $paket) }}" enctype="multipart/form-data">
    @csrf
    <div class="baris" style="grid-template-columns:repeat(auto-fit,minmax(230px,1fr))">
      @foreach($baris as $r)
        <div><label for="lembar{{ $r->lembar }}">Lembar {{ $r->lembar }}</label>
          <input id="lembar{{ $r->lembar }}" type="file" name="lembar[{{ $r->lembar }}]" accept="image/jpeg,image/png,image/webp,application/pdf" @disabled($r->status === 'diterima')>
          <div class="help">
            <a href="{{ route('unggah.berkas', $r->id) }}">Unduh berkas sekarang</a>
            @if($r->status === 'diterima') · <span class="badge ok">diterima, tidak dapat diganti</span>@elseif($r->status === 'perbaikan') · <span class="badge bad">perlu perbaikan</span>@endif
          </div></div>
      @endforeach
    </div>
    <button type="submit" class="btn" id="tombol-simpan">Simpan</button> <a class="btn abu" href="{{ route('unggah.lembar') }}">Batal</a>
    <span class="muted" id="status-simpan" style="margin-left:8px"></span>
  </form>
</div>
@endsection

@include('unggah.kecilkan')
@push('skrip')
<script>
document.getElementById('form-ubah').addEventListener('submit', function (e) {
  var galat = '', total = 0, banyak = 0;
  this.querySelectorAll('input[type=file]:not([disabled])').forEach(function (input) {
    var f = input.files[0];
    if (!f) return;
    banyak++;
    if (f.size > 5 * 1048576) galat = 'Berkas "' + f.name + '" melebihi 5 MB.';
    total += f.size;
  });
  if (!galat && !banyak) galat = 'Pilih berkas pengganti untuk minimal satu lembar.';
  if (!galat && total > 36 * 1048576) galat = 'Total ukuran melebihi 36 MB; perkecil berkas PDF-nya.';
  if (galat) { e.preventDefault(); alert(galat); return; }
  document.getElementById('tombol-simpan').disabled = true;
  document.getElementById('status-simpan').textContent = 'Menyimpan… jangan tutup halaman ini.';
});
</script>
@endpush
