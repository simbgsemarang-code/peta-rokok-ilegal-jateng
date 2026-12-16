{{-- Foto diperkecil di peramban sebelum dikirim: sisi terpanjang 2200 px (tulisan di lembar tetap terbaca), JPEG mutu 80.
     PDF, berkas kecil, dan peramban yang tidak mendukung dikirim apa adanya. --}}
@include('unggah.kamera')
@push('skrip')
<script>
(function () {
  if (!window.createImageBitmap || !window.DataTransfer) return;
  var SISI = 2200, MUTU = 0.8, MB = 1048576, sedang = 0, selesaiDiolah = new WeakSet();

  function mb(n) { return (n / MB).toFixed(1).replace('.', ',') + ' MB'; }
  function jumlah(berkas) { return berkas.reduce(function (t, f) { return t + f.size; }, 0); }

  function kecilkan(file) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type) || file.size < MB / 2) return Promise.resolve(file);
    return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (gambar) {
      var skala = Math.min(1, SISI / Math.max(gambar.width, gambar.height));
      var kanvas = document.createElement('canvas');
      kanvas.width = Math.round(gambar.width * skala);
      kanvas.height = Math.round(gambar.height * skala);
      var k = kanvas.getContext('2d');
      k.fillStyle = '#fff';
      k.fillRect(0, 0, kanvas.width, kanvas.height);
      k.drawImage(gambar, 0, 0, kanvas.width, kanvas.height);
      gambar.close();
      return new Promise(function (ok) {
        kanvas.toBlob(function (blob) {
          ok(blob && blob.size < file.size ? new File([blob], file.name.replace(/\.[^.]*$/, '') + '.jpg', { type: 'image/jpeg' }) : file);
        }, 'image/jpeg', MUTU);
      });
    }).catch(function () { return file; });
  }

  function keterangan(input) {
    var acuan = input.closest('.pilih-berkas') || input;
    var el = acuan.parentNode.querySelector('.info-kecil');
    if (!el) {
      el = document.createElement('div');
      el.className = 'help info-kecil';
      acuan.insertAdjacentElement('afterend', el);
    }
    return el;
  }

  document.addEventListener('change', function (e) {
    var input = e.target;
    if (input.type !== 'file' || input.accept.indexOf('image/') < 0) return;
    var asli = Array.prototype.slice.call(input.files);
    if (asli.length && asli.every(function (f) { return selesaiDiolah.has(f); })) return;
    var info = keterangan(input);
    info.textContent = asli.length ? 'Memperkecil foto…' : '';
    if (!asli.length) return;
    sedang++;
    var baru = [];
    // satu per satu agar ponsel tidak kehabisan memori
    asli.reduce(function (antre, f) {
      return antre.then(function () { return kecilkan(f); }).then(function (h) { baru.push(h); });
    }, Promise.resolve()).then(function () {
      // abaikan bila pengguna sudah memilih berkas lain selagi diolah
      if (input.files.length !== asli.length || input.files[0] !== asli[0]) return;
      var wadah = new DataTransfer();
      baru.forEach(function (f) { selesaiDiolah.add(f); wadah.items.add(f); });
      input.files = wadah.files;
      info.textContent = jumlah(baru) < jumlah(asli) ? 'Diperkecil dari ' + mb(jumlah(asli)) + ' menjadi ' + mb(jumlah(baru)) + '.' : '';
      input.dispatchEvent(new Event('change', { bubbles: true }));
    }).finally(function () { sedang--; });
  });

  // ditangkap lebih dulu daripada pemeriksaan ukuran di tiap formulir
  document.addEventListener('submit', function (e) {
    if (!sedang) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    alert('Foto masih diperkecil. Tunggu sebentar, lalu tekan unggah lagi.');
  }, true);
})();
</script>
@endpush
