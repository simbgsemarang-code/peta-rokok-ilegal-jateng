{{-- Tombol kamera di samping tiap kolom berkas yang menerima foto. Di ponsel langsung membuka kamera belakang;
     kolomnya sendiri tetap dipakai untuk memilih dari galeri atau berkas PDF. --}}
@push('skrip')
<script>
document.querySelectorAll('input[type=file][accept*="image/"]').forEach(function (input) {
  var jenisAsli = input.accept, dariKamera = false;

  var bungkus = document.createElement('div');
  bungkus.className = 'pilih-berkas';
  input.parentNode.insertBefore(bungkus, input);
  bungkus.appendChild(input);

  var tombol = document.createElement('button');
  tombol.type = 'button';
  tombol.className = 'btn alt tombol-kamera';
  tombol.title = 'Ambil foto dengan kamera';
  tombol.setAttribute('aria-label', 'Ambil foto dengan kamera');
  tombol.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>';
  // kolom berkas yang dinonaktifkan (lembar sudah diterima) tidak bisa difoto ulang
  if (input.matches('[disabled]') && !input.closest('.daftar-lembar')) tombol.disabled = true;
  bungkus.appendChild(tombol);

  tombol.addEventListener('click', function () {
    dariKamera = true;
    input.accept = 'image/*';
    input.setAttribute('capture', 'environment');
    input.click();
    dariKamera = false;
  });
  // saat kolomnya sendiri yang diklik, kembalikan pilihan galeri dan berkas
  input.addEventListener('click', function () {
    if (dariKamera) return;
    input.accept = jenisAsli;
    input.removeAttribute('capture');
  });
});
</script>
@endpush
