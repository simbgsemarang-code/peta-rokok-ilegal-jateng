{{-- Tombol mata untuk melihat/menyembunyikan kata sandi; dipasang otomatis pada semua isian kata sandi. --}}
<style>
  .sandi-bungkus { position: relative; display: block; }
  .sandi-bungkus > input { width: 100%; padding-right: 42px !important; }
  .sandi-mata { position: absolute; right: 4px; top: 50%; transform: translateY(-50%); width: 34px; height: 34px;
    display: flex; align-items: center; justify-content: center; padding: 0; border: 0; border-radius: 6px;
    background: none; color: #5b6b7a; cursor: pointer; }
  .sandi-mata:hover { color: #1f2a44; }
  .sandi-mata:focus-visible { outline: 2px solid #8fd0c9; }
  .sandi-mata svg { width: 19px; height: 19px; }
  /* Edge punya tombol mata bawaan; disembunyikan agar tidak dobel */
  input::-ms-reveal { display: none; }
</style>
<script>
(function () {
  var mata = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  var dicoret = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M4 20L20 4"/></svg>';

  document.querySelectorAll('input[type=password]').forEach(function (isian) {
    var bungkus = document.createElement('span');
    bungkus.className = 'sandi-bungkus';
    // lebar yang diatur pada isian dipindahkan ke pembungkus agar tombol tetap di dalam kotak
    bungkus.style.width = isian.style.width;
    bungkus.style.maxWidth = isian.style.maxWidth;
    isian.style.width = '';
    isian.style.maxWidth = '';
    isian.parentNode.insertBefore(bungkus, isian);
    bungkus.appendChild(isian);

    var tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.className = 'sandi-mata';
    function atur(terlihat) {
      isian.type = terlihat ? 'text' : 'password';
      tombol.innerHTML = terlihat ? dicoret : mata;
      var teks = terlihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
      tombol.setAttribute('aria-label', teks);
      tombol.title = teks;
    }
    atur(false);
    tombol.addEventListener('click', function () { atur(isian.type === 'password'); });
    bungkus.appendChild(tombol);

    // dikembalikan ke mode sandi saat dikirim, supaya peramban tetap memperlakukannya sebagai sandi
    if (isian.form) isian.form.addEventListener('submit', function () { atur(false); });
  });
})();
</script>
