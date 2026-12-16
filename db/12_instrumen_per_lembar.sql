-- Menu Upload Instrumen per Lembar: surveyor hanya memilih instrumen lalu mengunggah semua lembarnya.
-- Idempotent: aman dijalankan berulang (dipanggil otomatis oleh deploy/terapkan-arsip.sh), sesudah 11.
--
-- Satu kiriman = satu "paket" (beberapa baris survei.unggahan, satu per lembar) tanpa klaster, kode
-- outlet/responden, maupun tanggal survei. Unggahan lain tetap wajib punya ketiganya.

ALTER TABLE survei.unggahan ADD COLUMN IF NOT EXISTS paket uuid;
ALTER TABLE survei.unggahan ADD COLUMN IF NOT EXISTS kode_kab varchar(5) REFERENCES ref.kabkota (kode);

ALTER TABLE survei.unggahan ALTER COLUMN id_klaster DROP NOT NULL;
ALTER TABLE survei.unggahan ALTER COLUMN kode_responden DROP NOT NULL;
ALTER TABLE survei.unggahan ALTER COLUMN tanggal_survei DROP NOT NULL;

ALTER TABLE survei.unggahan DROP CONSTRAINT IF EXISTS unggahan_isian_cek;
ALTER TABLE survei.unggahan ADD CONSTRAINT unggahan_isian_cek
  CHECK (paket IS NOT NULL OR (id_klaster IS NOT NULL AND kode_responden IS NOT NULL AND tanggal_survei IS NOT NULL));

CREATE INDEX IF NOT EXISTS ix_unggahan_paket ON survei.unggahan (paket) WHERE paket IS NOT NULL;
