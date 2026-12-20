@extends('layouts.app')
@section('judul', 'Input survei')
@section('isi')
@use('App\Support\Instrumen')
@php
  $nilai = fn (string $n) => old($n, $awal[$n] ?? null);
  // sesudah kiriman gagal pakai isian lama (termasuk yang sengaja dikosongkan), selain itu jawaban tersimpan
  $gagalKirim = old('_token') !== null;
  $jwb = fn (string $kode) => $gagalKirim ? old('jawaban.'.$kode) : ($jawaban[$kode] ?? null);
  $ket = fn (string $kode) => $gagalKirim ? old('lain.'.$kode) : ($jawaban[$kode.'_lain'] ?? null);
@endphp
<div class="kepala">
  <div>
    <h1>Instrumen {{ $instrumen }} · {{ Instrumen::NAMA[$instrumen] }}</h1>
    <p>{{ $baris ? 'Mengubah formulir '.$baris->kode.'.' : 'Formulir baru. Isi sesuai tanda centang di formulir kertas.' }}</p>
  </div>
  <a class="btn abu" href="{{ route('input', ['instrumen' => $instrumen]) }}">← Kembali ke daftar</a>
</div>

<form method="post" action="{{ $baris ? route('input.perbarui', $baris->id) : route('input.simpan', $instrumen) }}" id="formSurvei" class="survei">
  @csrf

  <div class="card">
    <h2>{{ $instrumen === 1 ? 'Identitas dan lokasi outlet' : 'Identitas wawancara' }}</h2>
    <div class="baris">
      <div><label for="kode_kab">Kabupaten/Kota *</label>
        <select id="kode_kab" name="kode_kab" required @disabled(! $admin)>
          <option value="">Pilih…</option>
          @foreach($kabkota as $k)<option value="{{ $k->kode }}" @selected($nilai('kode_kab') === $k->kode)>{{ $k->nama }}</option>@endforeach
        </select></div>
      <div><label for="kode_kec">Kecamatan</label><select id="kode_kec" name="kode_kec" data-awal="{{ $nilai('kode_kec') }}"><option value="">Pilih…</option></select></div>
      <div><label for="kode_desa">Desa/Kelurahan</label>
        <select id="kode_desa" name="kode_desa"><option value="">Pilih…</option>@foreach($desa as $d)<option value="{{ $d->kode }}" @selected($nilai('kode_desa') === $d->kode)>{{ $d->nama }}</option>@endforeach</select></div>
    </div>
    <div class="baris">
      <div><label for="id_klaster">Kode klaster *</label><input id="id_klaster" type="text" name="id_klaster" value="{{ $nilai('id_klaster') }}" maxlength="10" list="daftarKlaster" required autocomplete="off" placeholder="mis. 3317-1">
        <datalist id="daftarKlaster">@foreach($klaster as $k)<option value="{{ $k->id_klaster }}"></option>@endforeach</datalist></div>
      <div><label for="kode">{{ Instrumen::labelKode($instrumen) }} *</label><input id="kode" type="text" name="kode" value="{{ $nilai('kode') }}" maxlength="30" required autocomplete="off" placeholder="{{ $instrumen === 3 ? 'mis. 3317-1-K1' : 'mis. 3317-1-01' }}"></div>
      <div><label for="tanggal">{{ Instrumen::labelTanggal($instrumen) }} *</label><input id="tanggal" type="date" name="tanggal" value="{{ $nilai('tanggal') }}" max="{{ now()->toDateString() }}" required></div>
      <div><label for="waktu">{{ $instrumen === 1 ? 'Waktu observasi' : 'Waktu mulai' }}</label><input id="waktu" type="time" name="waktu" value="{{ $nilai('waktu') }}"></div>
      <div><label for="surveyor">Nama/kode surveyor</label><input id="surveyor" type="text" name="surveyor" value="{{ $nilai('surveyor') }}" maxlength="100"></div>
    </div>
    @if($instrumen === 1)
    <div><label for="alamat">Alamat/petunjuk lokasi outlet</label><input id="alamat" type="text" name="alamat" value="{{ $nilai('alamat') }}" maxlength="300"></div>
    @endif
  </div>

  @foreach($bagian as $bg)
  <div class="card">
    <h2>{{ $bg['judul'] }}</h2>
    @isset($bg['pengantar'])<div class="notif info"><b>Pengantar yang dibacakan:</b> “{{ $bg['pengantar'] }}”</div>@endisset
    @foreach($bg['butir'] as $b)
      @php $kode = $b['kode']; $label = strtoupper(str_replace('_media', '', $kode)); @endphp
      <fieldset class="butir" data-kode="{{ $kode }}" data-jika='@json(Instrumen::syarat($b))'>
        @if(! empty($b['merek']))
          <legend>{{ $b['tanya'] }}</legend>
          @php $merek = (array) ($jwb('merek') ?? []); $tampil = max(3, count($merek)); @endphp
          <div class="tabel"><table class="merek">
            <thead><tr><th style="width:36px">No.</th><th>Merek/jenis produk yang terlihat</th><th>Jumlah terlihat (perkiraan)</th><th>Catatan singkat</th></tr></thead>
            <tbody>
              @for($n = 0; $n < Instrumen::BARIS_MEREK; $n++)
              <tr @if($n >= $tampil) hidden @endif>
                <td>{{ $n + 1 }}</td>
                @foreach(['merek' => 'Merek', 'jumlah' => 'Jumlah', 'catatan' => 'Catatan'] as $k => $t)
                <td><input type="text" name="jawaban[merek][{{ $n }}][{{ $k }}]" value="{{ $merek[$n][$k] ?? '' }}" maxlength="120" aria-label="{{ $t }} produk baris {{ $n + 1 }}"></td>
                @endforeach
              </tr>
              @endfor
            </tbody>
          </table></div>
          <button type="button" class="btn kecil abu" id="tambahMerek">+ Tambah baris</button>
        @elseif(! empty($b['isian']))
          <legend><span class="nomor">{{ $label }}.</span> {{ $b['tanya'] }}</legend>
          <input type="text" name="jawaban[{{ $kode }}]" value="{{ $jwb($kode) }}" maxlength="300" aria-label="{{ $b['tanya'] }}">
        @else
          @php $banyak = ! empty($b['banyak']); $terpilih = array_map('strval', (array) ($jwb($kode) ?? [])); @endphp
          <legend><span class="nomor">{{ $label }}.</span> {{ $b['tanya'] }}
            @if(in_array($kode, Instrumen::wajib($instrumen), true))<span class="salah">*</span>@endif
            @if($banyak)<small>(boleh lebih dari satu)</small>@endif</legend>
          <div class="pilihan">
            @foreach($b['opsi'] as $n => $teks)
              <label><input type="{{ $banyak ? 'checkbox' : 'radio' }}" name="jawaban[{{ $kode }}]{{ $banyak ? '[]' : '' }}" value="{{ $n }}" @checked(in_array((string) $n, $terpilih, true))> <span>{{ $n }}. {{ $teks }}</span></label>
            @endforeach
          </div>
          @isset($b['lain'])
            <input type="text" class="lain" name="lain[{{ $kode }}]" value="{{ $ket($kode) }}" maxlength="200" data-nomor="{{ $b['lain'] }}" placeholder="Tuliskan: {{ $b['opsi'][$b['lain']] }}" aria-label="Keterangan {{ $label }}">
          @endisset
          @unless($banyak)<button type="button" class="kosongkan" hidden>Kosongkan pilihan</button>@endunless
        @endif
        @isset($b['catatan'])<div class="help">{{ $b['catatan'] }}</div>@endisset
        @error('jawaban.'.$kode)<div class="salah">{{ $message }}</div>@enderror
      </fieldset>
    @endforeach
  </div>
  @endforeach

  @if($instrumen === 1)
  <div class="card">
    <h2>Foto dan koordinat</h2>
    <div class="baris">
      <div><label for="nama_foto">Nama/kode file foto (jika ada)</label><input id="nama_foto" type="text" name="nama_foto" value="{{ $nilai('nama_foto') }}" maxlength="200"></div>
      <div><label for="lintang">Lintang (latitude)</label><input id="lintang" type="text" inputmode="decimal" name="lintang" value="{{ $nilai('lintang') }}" placeholder="-7.000000"></div>
      <div><label for="bujur">Bujur (longitude)</label><input id="bujur" type="text" inputmode="decimal" name="bujur" value="{{ $nilai('bujur') }}" placeholder="110.400000"></div>
      <div><label for="akurasi_m">Akurasi GPS (meter)</label><input id="akurasi_m" type="text" inputmode="decimal" name="akurasi_m" value="{{ $nilai('akurasi_m') }}"></div>
    </div>
    <div class="aksi"><button type="button" class="btn kecil alt" id="ambilGps">Ambil lokasi perangkat ini</button> <span class="muted" id="pesanGps">Pakai hanya bila Anda sedang berada di outlet.</span></div>
  </div>
  @endif

  <div class="card">
    <label for="catatan">Catatan surveyor / note kendala</label>
    <textarea id="catatan" name="catatan" maxlength="2000">{{ $nilai('catatan') }}</textarea>
    <div class="help">Jangan menulis nama, nomor telepon, atau identitas pribadi responden dan pemasok.</div>
    <div class="aksi" style="margin-top:12px">
      <button class="btn" type="submit">{{ $baris ? 'Simpan perubahan' : 'Simpan' }}</button>
      @unless($baris)<button class="btn alt" type="submit" name="lanjut" value="lagi">Simpan dan isi lagi</button>@endunless
      <a class="btn abu" href="{{ route('input', ['instrumen' => $instrumen]) }}">Batal</a>
    </div>
  </div>
</form>
@endsection

@push('kepala')
<style>
  .survei fieldset { border: 0; border-top: 1px solid var(--line); margin: 0; padding: 12px 0; min-width: 0; }
  .survei .card > h2 + fieldset { border-top: 0; padding-top: 0; }
  .survei legend { float: left; width: 100%; font-weight: 600; margin-bottom: 8px; padding: 0; }
  .survei legend + * { clear: both; }
  .survei legend small { font-weight: 400; }
  .pilihan { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 6px; }
  .pilihan label { display: flex; gap: 8px; align-items: flex-start; margin: 0; padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; font-weight: 400; font-size: 13.5px; cursor: pointer; }
  .pilihan label:hover { border-color: var(--teal); }
  .pilihan label:has(input:checked) { border-color: var(--teal); background: var(--teal-soft); }
  .pilihan input { margin: 3px 0 0; flex: none; accent-color: var(--teal); }
  .survei .lain { margin-top: 6px; max-width: 420px; }
  .kosongkan { border: 0; background: none; color: var(--muted); font: inherit; font-size: 12px; text-decoration: underline; cursor: pointer; padding: 4px 0 0; }
  table.merek input { min-width: 140px; }
  .survei input[type=time] { width: 100%; padding: 7px 10px; border: 1px solid #c9d0dc; border-radius: 7px; font: inherit; background: #fff; color: var(--ink); }
</style>
@endpush

@push('skrip')
<script>
(function () {
  const form = document.getElementById('formSurvei');
  const butir = [...form.querySelectorAll('fieldset.butir')];
  const terpilih = kode => [...form.querySelectorAll('[name="jawaban[' + kode + ']"]:checked, [name="jawaban[' + kode + '][]"]:checked')].map(e => Number(e.value));

  // pertanyaan lanjutan hanya tampil bila syaratnya terpenuhi; yang tersembunyi tidak ikut terkirim
  function segarkan() {
    butir.forEach(f => {
      const tampil = JSON.parse(f.dataset.jika).every(([induk, nilai]) => {
        const i = form.querySelector('fieldset[data-kode="' + induk + '"]');
        return i && !i.hidden && terpilih(induk).some(n => nilai.includes(n));
      });
      f.hidden = !tampil;
      f.disabled = !tampil;
      const lain = f.querySelector('.lain');
      if (lain) {
        const perlu = terpilih(f.dataset.kode).includes(Number(lain.dataset.nomor));
        lain.hidden = !perlu;
        lain.disabled = !perlu;
      }
      const kosongkan = f.querySelector('.kosongkan');
      if (kosongkan) kosongkan.hidden = !f.querySelector('input[type=radio]:checked');
    });
  }

  form.addEventListener('change', function (e) {
    // O6 "Tidak terlihat" berarti O7 "Tidak ada"
    if (e.target.name === 'jawaban[o6]' && e.target.value === '1') {
      const tidakAda = form.querySelector('[name="jawaban[o7]"][value="6"]');
      if (tidakAda) tidakAda.checked = true;
    }
    segarkan();
  });
  form.querySelectorAll('.kosongkan').forEach(b => b.addEventListener('click', function () {
    this.closest('fieldset').querySelectorAll('input[type=radio]').forEach(r => { r.checked = false; });
    segarkan();
  }));
  // Enter pada isian teks tidak langsung menyimpan formulir yang belum selesai
  form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });

  const tambah = document.getElementById('tambahMerek');
  if (tambah) tambah.addEventListener('click', function () {
    const sisa = form.querySelectorAll('table.merek tbody tr[hidden]');
    if (sisa.length) sisa[0].hidden = false;
    if (sisa.length <= 1) tambah.hidden = true;
  });

  // kecamatan mengikuti kab/kota, desa mengikuti kecamatan
  const kecamatan = @json($kecamatan);
  const kab = document.getElementById('kode_kab'), kec = document.getElementById('kode_kec'), desa = document.getElementById('kode_desa');
  const isi = (sel, daftar) => {
    sel.length = 1;
    daftar.forEach(d => sel.add(new Option(d.nama, d.kode)));
  };
  isi(kec, kecamatan.filter(k => k.kode_kab === kab.value));
  kec.value = kec.dataset.awal;
  if (kec.selectedIndex < 0) kec.value = '';
  kab.addEventListener('change', () => { isi(kec, kecamatan.filter(k => k.kode_kab === kab.value)); isi(desa, []); });
  kec.addEventListener('change', async () => {
    isi(desa, []);
    const kode = kec.value;
    if (!kode) return;
    const r = await fetch(@json(route('input.desa')) + '?kec=' + encodeURIComponent(kode), { headers: { Accept: 'application/json' } });
    if (r.ok && kec.value === kode) isi(desa, await r.json());
  });

  const gps = document.getElementById('ambilGps');
  if (gps) gps.addEventListener('click', function () {
    const pesan = document.getElementById('pesanGps');
    if (!navigator.geolocation) { pesan.textContent = 'Perangkat ini tidak mendukung GPS.'; return; }
    pesan.textContent = 'Mengambil lokasi…';
    navigator.geolocation.getCurrentPosition(p => {
      document.getElementById('lintang').value = p.coords.latitude.toFixed(6);
      document.getElementById('bujur').value = p.coords.longitude.toFixed(6);
      document.getElementById('akurasi_m').value = p.coords.accuracy.toFixed(0);
      pesan.textContent = 'Lokasi terisi.';
    }, () => { pesan.textContent = 'Lokasi tidak dapat diambil. Izinkan akses lokasi atau ketik manual.'; }, { enableHighAccuracy: true, timeout: 15000 });
  });

  segarkan();
})();
</script>
@endpush
