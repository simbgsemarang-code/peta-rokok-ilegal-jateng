-- Penanda akun yang masih memakai sandi awal dari admin (hanya untuk ditampilkan di daftar pengguna;
-- tidak memaksa ganti sandi). Nama kolom dipertahankan agar basis data yang sudah berjalan tidak berubah.
-- Idempotent: aman dijalankan berulang (dipanggil otomatis oleh deploy/terapkan-arsip.sh).

ALTER TABLE app.pengguna ADD COLUMN IF NOT EXISTS wajib_ganti_sandi boolean NOT NULL DEFAULT false;
