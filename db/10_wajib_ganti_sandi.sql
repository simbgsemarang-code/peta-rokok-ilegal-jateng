-- Penanda sandi awal yang wajib diganti pemiliknya saat pertama masuk.
-- Idempotent: aman dijalankan berulang (dipanggil otomatis oleh deploy/terapkan-arsip.sh).

ALTER TABLE app.pengguna ADD COLUMN IF NOT EXISTS wajib_ganti_sandi boolean NOT NULL DEFAULT false;
