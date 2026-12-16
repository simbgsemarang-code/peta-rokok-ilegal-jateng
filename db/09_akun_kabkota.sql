-- Akun surveyor per kabupaten/kota (masuk dengan memilih nama kab/kota dan kata sandi).
-- Idempotent: aman dijalankan berulang (dipanggil otomatis oleh deploy/terapkan-arsip.sh).
-- Dijalankan sebagai pemilik basis data (postgres), sesudah 08.
--
-- Isi:
--   1. app.pengguna: akun surveyor boleh terikat ke kab/kota (kode_kab), tidak harus ke kode surveyor.
--      Satu kab/kota paling banyak satu akun surveyor.
--   2. survei.unggahan.surveyor_kode boleh kosong (klaster yang belum ditugaskan ke surveyor mana pun).

ALTER TABLE app.pengguna DROP CONSTRAINT IF EXISTS pengguna_surveyor_cek;
ALTER TABLE app.pengguna ADD CONSTRAINT pengguna_surveyor_cek
  CHECK (peran <> 'surveyor' OR surveyor_kode IS NOT NULL OR kode_kab IS NOT NULL);

CREATE UNIQUE INDEX IF NOT EXISTS uq_pengguna_surveyor_kab
  ON app.pengguna (kode_kab) WHERE peran = 'surveyor' AND kode_kab IS NOT NULL;

ALTER TABLE survei.unggahan ALTER COLUMN surveyor_kode DROP NOT NULL;
