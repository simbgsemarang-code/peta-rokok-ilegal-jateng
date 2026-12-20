{{-- Modal pilih tahun untuk export Excel. Dibuka oleh tombol #btnEkspor di halaman pemanggil.
     Variabel: $aksi (URL), $judulModal, $daftarTahun, $terpilih (tahun atau null), $keterangan, $tersembunyi (nama => nilai). --}}
<dialog id="dlgEkspor" class="dlg" aria-labelledby="judulEkspor">
  <form method="get" action="{{ $aksi }}">
    @foreach($tersembunyi ?? [] as $n => $v)<input type="hidden" name="{{ $n }}" value="{{ $v }}">@endforeach
    <h2 id="judulEkspor">{{ $judulModal }}</h2>
    <label for="ekTahun">Tahun</label>
    <select id="ekTahun" name="tahun">
      <option value="">Semua tahun</option>
      @foreach($daftarTahun as $t)<option value="{{ $t }}" @selected(($terpilih ?? null) === $t)>{{ $t }}</option>@endforeach
    </select>
    <p class="help">{{ $keterangan }}</p>
    <div class="aksi" style="justify-content:flex-end">
      <button type="button" class="btn abu" id="btnBatalEkspor">Batal</button>
      <button type="submit" class="btn">Export</button>
    </div>
  </form>
</dialog>

@push('kepala')
<style>
  .dlg { width: min(380px, calc(100vw - 32px)); padding: 20px; border: 0; border-radius: 12px; box-shadow: 0 18px 50px rgba(15, 30, 60, .3); }
  .dlg::backdrop { background: rgba(15, 30, 60, .45); }
  .dlg h2 { margin: 0 0 12px; }
  .dlg select { width: 100%; }
</style>
@endpush
@push('skrip')
<script>
(function () {
  var d = document.getElementById('dlgEkspor');
  document.getElementById('btnEkspor').addEventListener('click', function () { d.showModal(); });
  document.getElementById('btnBatalEkspor').addEventListener('click', function () { d.close(); });
  d.addEventListener('click', function (e) { if (e.target === d) d.close(); });   // klik di luar kotak
  d.querySelector('form').addEventListener('submit', function () { setTimeout(function () { d.close(); }, 100); });
})();
</script>
@endpush
