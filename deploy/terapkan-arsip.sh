#!/usr/bin/env bash
# Menerapkan rilis baru dari arsip (peta.tar.gz) ke server yang sedang berjalan. Jalankan sebagai root:
#   bash /var/www/peta/deploy/terapkan-arsip.sh [/root/peta.tar.gz]
# Langkah: ekstrak arsip, perbaiki izin, perbarui dependensi, bangun cache sebagai www-data, muat ulang PHP-FPM,
# lalu uji beberapa halaman. Berkas .env, vendor, storage, dan basis data tidak tertimpa.
set -euo pipefail
APP_DIR="${APP_DIR:-/var/www/peta}"
ARSIP="${1:-/root/peta.tar.gz}"
galat() { echo "GALAT: $*" >&2; exit 1; }
info()  { printf '\n\033[1m==> %s\033[0m\n' "$*"; }

[[ $EUID -eq 0 ]] || galat "jalankan sebagai root."
[[ -f "$ARSIP" ]] || galat "arsip $ARSIP tidak ditemukan (kirim dulu dengan scp)."
[[ -d "$APP_DIR/web" ]] || galat "$APP_DIR/web tidak ada; jalankan deploy/pasang.sh untuk pemasangan awal."
[[ -f "$APP_DIR/web/.env" ]] || galat "$APP_DIR/web/.env tidak ada."

info "1/5 Mengekstrak $(basename "$ARSIP") ($(du -h "$ARSIP" | cut -f1), dibuat $(date -r "$ARSIP" '+%F %T'))"
tar xzf "$ARSIP" -C "$APP_DIR"
cd "$APP_DIR/web"

info "1b/5 Basis data: audit data master (idempotent)"
if [[ -f "$APP_DIR/db/05_audit_master.sql" ]]; then
  if sudo -u postgres psql -d peta_rokok_ilegal -v ON_ERROR_STOP=1 -q -f "$APP_DIR/db/05_audit_master.sql" >/dev/null 2>&1; then
    echo "  trigger audit master terpasang"
  else
    echo "  PERINGATAN: db/05_audit_master.sql gagal dijalankan; menu Data Master tetap berfungsi tetapi perubahan master belum tercatat di log audit." >&2
  fi
fi

info "1c/5 Basis data: klaster survei, 98 klaster (sampel area 556 outlet, 8 perokok per klaster; idempotent)"
if [[ -f "$APP_DIR/db/06_klaster_survei.sql" ]]; then
  if sudo -u postgres psql -d peta_rokok_ilegal -v ON_ERROR_STOP=1 -q -f "$APP_DIR/db/06_klaster_survei.sql" >/dev/null 2>&1; then
    echo "  klaster survei diperbarui"
  else
    echo "  PERINGATAN: db/06_klaster_survei.sql gagal dijalankan; data klaster survei belum diperbarui." >&2
  fi
fi

info "1d/5 Basis data: analisis per kab/kota, kolom pengelompokan lama dihapus (idempotent)"
if [[ -f "$APP_DIR/db/07_hapus_wilayah_eks.sql" ]]; then
  if sudo -u postgres psql -d peta_rokok_ilegal -v ON_ERROR_STOP=1 -q -f "$APP_DIR/db/07_hapus_wilayah_eks.sql" >/dev/null 2>&1; then
    echo "  skema kab/kota diperbarui"
  else
    echo "  PERINGATAN: db/07_hapus_wilayah_eks.sql gagal dijalankan; kolom lama masih ada (aplikasi tetap berfungsi)." >&2
  fi
fi

info "1e/5 Basis data: peran surveyor dan unggahan hasil survei (idempotent)"
if [[ -f "$APP_DIR/db/08_unggahan_survei.sql" ]]; then
  if sudo -u postgres psql -d peta_rokok_ilegal -v ON_ERROR_STOP=1 -q -f "$APP_DIR/db/08_unggahan_survei.sql" >/dev/null 2>&1; then
    echo "  peran surveyor dan tabel unggahan terpasang"
  else
    echo "  PERINGATAN: db/08_unggahan_survei.sql gagal dijalankan; menu Unggah hasil survei belum dapat dipakai." >&2
  fi
fi

info "1f/5 Basis data: akun surveyor per kab/kota (idempotent)"
if [[ -f "$APP_DIR/db/09_akun_kabkota.sql" ]]; then
  if sudo -u postgres psql -d peta_rokok_ilegal -v ON_ERROR_STOP=1 -q -f "$APP_DIR/db/09_akun_kabkota.sql" >/dev/null 2>&1; then
    echo "  akun surveyor per kab/kota siap dipakai"
  else
    echo "  PERINGATAN: db/09_akun_kabkota.sql gagal dijalankan; akun surveyor per kab/kota belum dapat dibuat." >&2
  fi
fi

info "1g/5 Basis data: penanda sandi awal wajib diganti (idempotent)"
if [[ -f "$APP_DIR/db/10_wajib_ganti_sandi.sql" ]]; then
  if sudo -u postgres psql -d peta_rokok_ilegal -v ON_ERROR_STOP=1 -q -f "$APP_DIR/db/10_wajib_ganti_sandi.sql" >/dev/null 2>&1; then
    echo "  kolom wajib_ganti_sandi siap"
  else
    echo "  PERINGATAN: db/10_wajib_ganti_sandi.sql gagal dijalankan; menu Pengaturan > Pengguna belum dapat dibuka." >&2
  fi
fi

info "1h/5 Basis data: unggah per lembar (idempotent)"
if [[ -f "$APP_DIR/db/11_unggahan_lembar.sql" ]]; then
  if sudo -u postgres psql -d peta_rokok_ilegal -v ON_ERROR_STOP=1 -q -f "$APP_DIR/db/11_unggahan_lembar.sql" >/dev/null 2>&1; then
    echo "  unggah per lembar siap"
  else
    echo "  PERINGATAN: db/11_unggahan_lembar.sql gagal dijalankan; menu Unggah hasil survei belum dapat dipakai." >&2
  fi
fi

info "1i/5 Basis data: instrumen per lembar (idempotent)"
if [[ -f "$APP_DIR/db/12_instrumen_per_lembar.sql" ]]; then
  if sudo -u postgres psql -d peta_rokok_ilegal -v ON_ERROR_STOP=1 -q -f "$APP_DIR/db/12_instrumen_per_lembar.sql" >/dev/null 2>&1; then
    echo "  instrumen per lembar siap"
  else
    echo "  PERINGATAN: db/12_instrumen_per_lembar.sql gagal dijalankan; menu Unggah per lembar belum dapat dipakai." >&2
  fi
fi

info "1i2/5 Basis data: foto kegiatan (idempotent)"
if [[ -f "$APP_DIR/db/13_foto_kegiatan.sql" ]]; then
  if sudo -u postgres psql -d peta_rokok_ilegal -v ON_ERROR_STOP=1 -q -f "$APP_DIR/db/13_foto_kegiatan.sql" >/dev/null 2>&1; then
    echo "  foto kegiatan siap"
  else
    echo "  PERINGATAN: db/13_foto_kegiatan.sql gagal dijalankan; menu Foto kegiatan belum dapat dipakai." >&2
  fi
fi

info "1i3/5 Basis data: koordinat unggahan (idempotent)"
if [[ -f "$APP_DIR/db/14_koordinat_unggahan.sql" ]]; then
  if sudo -u postgres psql -d peta_rokok_ilegal -v ON_ERROR_STOP=1 -q -f "$APP_DIR/db/14_koordinat_unggahan.sql" >/dev/null 2>&1; then
    echo "  koordinat unggahan siap"
  else
    echo "  PERINGATAN: db/14_koordinat_unggahan.sql gagal dijalankan; halaman Hasil survei (unggahan) belum dapat dibuka admin." >&2
  fi
fi

if [[ -f "$APP_DIR/db/15_isian_survei.sql" ]]; then
  if sudo -u postgres psql -d peta_rokok_ilegal -v ON_ERROR_STOP=1 -q -f "$APP_DIR/db/15_isian_survei.sql" >/dev/null 2>&1; then
    echo "  tabel input survei siap"
  else
    echo "  PERINGATAN: db/15_isian_survei.sql gagal dijalankan; menu Input survei belum dapat dipakai." >&2
  fi
fi

info "1j/5 Batas unggah 70 MB: tiga berkas instrumen @20 MB (idempotent)"
for f in /etc/php/*/fpm/conf.d/90-peta.ini; do
  if [[ -f "$f" ]]; then sed -i -E 's/^post_max_size = .*/post_max_size = 70M/' "$f"; fi
done
NGX=/etc/nginx/sites-available/peta-rokok
if [[ -f "$NGX" ]]; then
  cp -p "$NGX" /root/peta-rokok.nginx.sebelum
  sed -i -E 's/client_max_body_size [0-9]+M;/client_max_body_size 70M;/' "$NGX"
  if nginx -t >/dev/null 2>&1; then
    systemctl reload nginx
    echo "  batas unggah: $(grep -ho 'client_max_body_size [0-9]*M' "$NGX" | head -1), $(grep -h '^post_max_size' /etc/php/*/fpm/conf.d/90-peta.ini | head -1)"
  else
    cp -p /root/peta-rokok.nginx.sebelum "$NGX"
    echo "  PERINGATAN: konfigurasi nginx tidak lolos uji; dikembalikan seperti semula." >&2
  fi
else
  echo "  PERINGATAN: $NGX tidak ada; atur client_max_body_size 70M secara manual." >&2
fi

info "2/5 Izin berkas"
chown -R www-data:www-data storage bootstrap/cache
chown root:www-data .env
chmod 640 .env
chmod -R ug+rwX storage bootstrap/cache

info "3/5 Dependensi (cepat bila tidak ada perubahan)"
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction 2>&1 | tail -n 3

info "4/5 Cache aplikasi (dibangun sebagai www-data agar berkas milik www-data)"
sudo -u www-data php artisan optimize:clear >/dev/null
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan view:cache
sudo -u www-data php artisan route:cache || echo "(route:cache dilewati; situs tetap berjalan tanpa cache rute)"
PHPV="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
systemctl reload "php$PHPV-fpm"

info "5/5 Uji halaman (dari server sendiri)"
DOMAIN="$(grep -E '^APP_URL=' .env | head -1 | sed -E 's#"##g; s#^APP_URL=https?://##; s#/.*$##')"
gagal=0
for jalur in / /tentang /kenali-rokok-ilegal /data /peta-publik /kontak /masuk /masuk-surveyor /data-publik/kabkota /data-publik/sebaran; do   # /master butuh login, diuji lewat peramban
  kode="$(curl -sk -o /dev/null -w '%{http_code}' --max-time 20 -H "Host: $DOMAIN" "https://127.0.0.1$jalur" || true)"
  printf '  %-26s %s\n' "$jalur" "$kode"
  [[ "$kode" == "200" ]] || gagal=1
done
kode="$(curl -sk -o /dev/null -w '%{http_code}' --max-time 20 -H "Host: $DOMAIN" "https://127.0.0.1/.env" || true)"
printf '  %-26s %s (harus 403/404)\n' "/.env" "$kode"
[[ "$kode" == "403" || "$kode" == "404" ]] || gagal=1

echo
echo "Versi terpasang: $(grep -c 'publik.nama' resources/views/layouts/publik.blade.php) penanda nama, rute peta-publik: $(grep -c 'peta-publik' routes/web.php)"
# Petunjuk data (tidak mengubah apa pun)
KEC="$(sudo -u postgres psql -d peta_rokok_ilegal -tAc 'SELECT count(geom) FROM ref.kecamatan' 2>/dev/null || echo '?')"
OPS="$(sudo -u postgres psql -d peta_rokok_ilegal -tAc "SELECT count(*) FROM app.batch_impor WHERE jenis='penindakan' AND status='disimpan'" 2>/dev/null || echo '?')"
echo "Batas kecamatan di basis data: $KEC (harus 576; bila 0 jalankan: bash $APP_DIR/deploy/muat-batas-desa.sh)"
echo "Batch operasi yang sudah disimpan: $OPS (bila 0, impor dan SIMPAN Excel lewat menu Impor)"
if [[ $gagal -ne 0 ]]; then
  echo; echo "ADA HALAMAN YANG GAGAL. Galat terakhir di log:"; tail -n 15 storage/logs/laravel.log 2>/dev/null || true
  exit 1
fi
echo; echo "Selesai: rilis diterapkan dan semua halaman menjawab 200."
