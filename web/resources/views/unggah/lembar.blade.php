@php $maks = max($jumlahLembar); @endphp
<div class="card">
  <h2>Unggah lembar</h2>
  <form id="form-lembar" method="post" action="{{ route('unggah.lembar.simpan') }}" enctype="multipart/form-data">
    @csrf
    <div class="baris">
      <div><label for="id_klaster">Klaster</label>
        <select id="id_klaster" name="id_klaster" required>
          <option value="">Pilih klaster</option>
          @foreach($klaster as $k)<option value="{{ $k->id_klaster }}" @selected(old('id_klaster') === $k->id_klaster)>{{ $k->id_klaster }} · {{ $k->kab }}</option>@endforeach
        </select></div>
      <div><label for="jenis">Instrumen</label>
        <select id="jenis" name="jenis" required>
          <option value="">Pilih instrumen</option>
          @foreach($jenis as $kode => $label)<option value="{{ $kode }}" data-lembar="{{ $jumlahLembar[$kode] }}" @selected(old('jenis') === $kode)>{{ $label }} ({{ $jumlahLembar[$kode] }} lembar)</option>@endforeach
        </select></div>
      <div><label for="kode_responden">Kode outlet / nomor responden</label>
        <input id="kode_responden" type="text" name="kode_responden" value="{{ old('kode_responden') }}" maxlength="30" required placeholder="mis. {{ $contoh }}-01 atau {{ $contoh }}-K3">
        <div class="help">Observasi dan pedagang: kode outlet (mis. {{ $contoh }}-01). Konsumen: klaster-K-nomor (mis. {{ $contoh }}-K3).</div></div>
      <div><label for="tanggal_survei">Tanggal survei</label>
        <input id="tanggal_survei" type="date" name="tanggal_survei" value="{{ old('tanggal_survei', now()->toDateString()) }}" min="2026-01-01" max="{{ now()->toDateString() }}" required></div>
    </div>

    <p class="muted">Satu halaman dihitung satu lembar; kertas yang dicetak bolak-balik berarti dua lembar. Tiap lembar berupa foto (JPG/PNG/WebP; foto besar diperkecil otomatis) atau PDF maks. 5 MB. Nomor yang sudah pernah diunggah akan diganti.</p>
    <div class="baris" style="grid-template-columns:repeat(auto-fit,minmax(230px,1fr))">
      @for($n = 1; $n <= $maks; $n++)
        <div class="slot-lembar" data-n="{{ $n }}"><label for="lembar{{ $n }}">Lembar {{ $n }}</label>
          <input id="lembar{{ $n }}" type="file" name="lembar[{{ $n }}]" accept="image/jpeg,image/png,image/webp,application/pdf"></div>
      @endfor
    </div>

    <div class="baris" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
      <div><label for="foto">Foto bukti (maks. 5 foto)</label>
        <input id="foto" type="file" name="foto[]" accept="image/jpeg,image/png,image/webp" multiple>
        <div class="help">Wajib pada unggahan pertama untuk tiap kode.</div></div>
      <div><label for="catatan">Catatan (opsional)</label>
        <textarea id="catatan" name="catatan" maxlength="1000">{{ old('catatan') }}</textarea></div>
    </div>
    <button class="btn" type="submit" id="tombol-lembar">Unggah lembar</button>
    <span class="muted" id="status-lembar" style="margin-left:8px"></span>
  </form>
</div>

<div class="card tabel">
  <h2>Kelengkapan per lembar</h2>
  @if(empty($kelengkapan))
    <div class="kosong">Belum ada lembar yang diunggah.</div>
  @else
  <table>
    <thead><tr><th>Klaster</th><th>Instrumen</th><th>Kode</th><th>Lembar terunggah</th><th>Keterangan</th></tr></thead>
    <tbody>
      @foreach($kelengkapan as $r)
      @php
        $ada = array_map('intval', explode(',', $r->ada));
        $kurang = array_diff(range(1, $jumlahLembar[$r->jenis]), $ada);
      @endphp
      <tr>
        <td>{{ $r->id_klaster }}</td><td>{{ $jenis[$r->jenis] }}</td><td>{{ $r->kode_responden }}</td>
        <td>{{ count($ada) }} dari {{ $jumlahLembar[$r->jenis] }}</td>
        <td>
          @if($kurang)<span class="badge warn">kurang lembar {{ implode(', ', $kurang) }}</span>@else<span class="badge ok">lengkap</span>@endif
          @if($r->perbaikan)<span class="badge bad">{{ $r->perbaikan }} lembar perlu perbaikan</span>@endif
        </td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif
</div>

@push('skrip')
<script>
(function () {
  var form = document.getElementById('form-lembar');
  var jenis = document.getElementById('jenis');
  var MB = 1048576;
  function aturSlot() {
    var opsi = jenis.options[jenis.selectedIndex];
    var jumlah = Number(opsi.getAttribute('data-lembar') || {{ $maks }});
    document.querySelectorAll('.slot-lembar').forEach(function (slot) {
      var tampil = Number(slot.getAttribute('data-n')) <= jumlah;
      slot.style.display = tampil ? '' : 'none';
      slot.querySelector('input').disabled = !tampil;
    });
  }
  jenis.addEventListener('change', aturSlot);
  aturSlot();
  form.addEventListener('submit', function (e) {
    var galat = '', total = 0, banyak = 0;
    form.querySelectorAll('input[type=file]:not([disabled])').forEach(function (input) {
      for (var i = 0; i < input.files.length; i++) {
        if (input.files[i].size > 5 * MB) galat = 'Berkas "' + input.files[i].name + '" melebihi 5 MB.';
        total += input.files[i].size;
        if (input.name !== 'foto[]') banyak++;
      }
    });
    if (!galat && !banyak) galat = 'Pilih berkas untuk minimal satu lembar.';
    if (!galat && total > 36 * MB) galat = 'Total ukuran kiriman melebihi 36 MB; kirim lembarnya beberapa kali.';
    if (galat) { e.preventDefault(); alert(galat); return; }
    document.getElementById('tombol-lembar').disabled = true;
    document.getElementById('status-lembar').textContent = 'Mengunggah… jangan tutup halaman ini.';
  });
})();
</script>
@endpush
