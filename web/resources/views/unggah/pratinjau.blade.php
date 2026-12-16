{{-- Jendela pratinjau: tautan ber-atribut data-pratinjau ditampilkan dulu di sini, unduh lewat tombol.
     Tanpa JavaScript tautan tetap membuka berkas di halaman peramban. --}}
<dialog id="pratinjau" aria-labelledby="pratinjau-judul" style="width:min(920px,94vw);max-height:94vh;padding:0;border:1px solid #c9d0dc;border-radius:12px">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 16px;border-bottom:1px solid #e3e8f0">
    <b id="pratinjau-judul">Pratinjau</b>
    <button type="button" class="btn kecil abu" id="pratinjau-tutup">Tutup</button>
  </div>
  <div id="pratinjau-isi" style="padding:12px 16px;text-align:center;background:#f4f6fa;overflow:auto;max-height:68vh"></div>
  <div style="display:flex;justify-content:flex-end;align-items:center;gap:12px;padding:12px 16px;border-top:1px solid #e3e8f0">
    <a id="pratinjau-tab" href="#" target="_blank" rel="noopener">Buka di tab baru</a>
    <a class="btn" id="pratinjau-unduh" href="#">Unduh</a>
  </div>
</dialog>

@push('skrip')
<script>
(function () {
  var jendela = document.getElementById('pratinjau');
  if (!jendela || !jendela.showModal) return;
  var isi = document.getElementById('pratinjau-isi');
  document.addEventListener('click', function (e) {
    var tautan = e.target.closest('a[data-pratinjau]');
    if (!tautan || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    var judul = tautan.getAttribute('data-judul');
    var tipe = tautan.getAttribute('data-pratinjau');
    var el = document.createElement(tipe === 'pdf' ? 'iframe' : tipe === 'gambar' ? 'img' : 'p');
    if (tipe === 'lain') {
      el.textContent = 'Pratinjau tidak tersedia untuk berkas Word atau Excel. Tekan Unduh untuk membukanya.';
    } else if (tipe === 'pdf') {
      el.title = judul;
      el.style.cssText = 'width:100%;height:64vh;border:0;background:#fff';
    } else {
      el.alt = judul;
      el.style.cssText = 'max-width:100%;max-height:64vh';
      el.onerror = function () { isi.textContent = 'Pratinjau tidak dapat ditampilkan. Silakan unduh berkasnya.'; };
    }
    if (tipe !== 'lain') el.src = tautan.href;
    isi.replaceChildren(el);
    document.getElementById('pratinjau-tab').hidden = tipe === 'lain';
    document.getElementById('pratinjau-judul').textContent = judul;
    document.getElementById('pratinjau-tab').href = tautan.href;
    document.getElementById('pratinjau-unduh').href = tautan.getAttribute('data-unduh');
    jendela.showModal();
  });
  document.getElementById('pratinjau-tutup').addEventListener('click', function () { jendela.close(); });
  // klik di luar kotak menutup jendela
  jendela.addEventListener('click', function (e) { if (e.target === jendela) jendela.close(); });
  // peristiwa close datang belakangan; jangan hapus isi bila jendela sudah dibuka lagi
  jendela.addEventListener('close', function () { if (!jendela.open) isi.replaceChildren(); });
})();
</script>
@endpush
