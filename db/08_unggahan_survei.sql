-- Peran surveyor dan unggahan hasil survei (berkas instrumen + foto bukti).
-- Idempotent: aman dijalankan berulang (dipanggil otomatis oleh deploy/terapkan-arsip.sh).
-- Dijalankan sebagai pemilik basis data (postgres), sesudah 01..07.
--
-- Isi:
--   1. app.pengguna: peran baru 'surveyor' dan kolom surveyor_kode (mengacu ke survei.surveyor).
--   2. survei.unggahan: satu baris per berkas instrumen (observasi outlet, kuesioner pedagang, kuesioner konsumen).
--   3. survei.unggahan_foto: foto bukti per unggahan. Berkasnya sendiri disimpan di disk privat aplikasi
--      (storage/app/private/survei/...), bukan di basis data dan bukan di folder publik.

-- ---------------------------------------------------------------------
-- 1. Pengguna surveyor
-- ---------------------------------------------------------------------
ALTER TABLE app.pengguna ADD COLUMN IF NOT EXISTS surveyor_kode varchar(3) REFERENCES survei.surveyor (kode);

DO $$
DECLARE
  c record;
BEGIN
  -- buang batasan peran lama (nama otomatis dari 01_skema.sql) lalu pasang yang baru
  FOR c IN SELECT conname FROM pg_constraint
           WHERE conrelid = 'app.pengguna'::regclass AND contype = 'c'
             AND pg_get_constraintdef(oid) LIKE '%penampil%' AND conname <> 'pengguna_peran_cek' LOOP
    EXECUTE format('ALTER TABLE app.pengguna DROP CONSTRAINT %I', c.conname);
  END LOOP;

  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid = 'app.pengguna'::regclass AND conname = 'pengguna_peran_cek') THEN
    ALTER TABLE app.pengguna ADD CONSTRAINT pengguna_peran_cek
      CHECK (peran IN ('admin', 'operator', 'penampil', 'surveyor'));
  END IF;

  IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conrelid = 'app.pengguna'::regclass AND conname = 'pengguna_surveyor_cek') THEN
    ALTER TABLE app.pengguna ADD CONSTRAINT pengguna_surveyor_cek
      CHECK (peran <> 'surveyor' OR surveyor_kode IS NOT NULL);
  END IF;
END
$$;

-- ---------------------------------------------------------------------
-- 2. Unggahan berkas instrumen
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS survei.unggahan (
  id                bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  id_klaster        varchar(10) NOT NULL REFERENCES survei.klaster (id_klaster),
  surveyor_kode     varchar(3)  NOT NULL REFERENCES survei.surveyor (kode),
  jenis             text        NOT NULL CHECK (jenis IN ('observasi', 'pedagang', 'konsumen')),
  kode_responden    varchar(30) NOT NULL,       -- kode outlet ('3317-1-01') atau nomor perokok ('K3')
  tanggal_survei    date        NOT NULL,
  nama_asli         text        NOT NULL,       -- nama berkas saat diunggah
  path              text        NOT NULL,       -- relatif terhadap disk privat aplikasi
  ukuran            bigint      NOT NULL,       -- byte
  catatan           text,
  status            text        NOT NULL DEFAULT 'terunggah' CHECK (status IN ('terunggah', 'diterima', 'perbaikan')),
  catatan_pemeriksa text,
  diunggah_oleh     bigint      REFERENCES app.pengguna (id),
  diunggah_pada     timestamptz NOT NULL DEFAULT now(),
  diperiksa_oleh    bigint      REFERENCES app.pengguna (id),
  diperiksa_pada    timestamptz
);
CREATE INDEX IF NOT EXISTS ix_unggahan_surveyor ON survei.unggahan (surveyor_kode, diunggah_pada DESC);
CREATE INDEX IF NOT EXISTS ix_unggahan_klaster  ON survei.unggahan (id_klaster);
CREATE INDEX IF NOT EXISTS ix_unggahan_status   ON survei.unggahan (status);

CREATE TABLE IF NOT EXISTS survei.unggahan_foto (
  id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  unggahan_id bigint NOT NULL REFERENCES survei.unggahan (id) ON DELETE CASCADE,
  nama_asli   text   NOT NULL,
  path        text   NOT NULL,
  ukuran      bigint NOT NULL
);
CREATE INDEX IF NOT EXISTS ix_unggahan_foto ON survei.unggahan_foto (unggahan_id);

COMMENT ON TABLE survei.unggahan      IS 'Berkas instrumen survei yang diunggah surveyor (isi disk privat), dengan status pemeriksaan';
COMMENT ON TABLE survei.unggahan_foto IS 'Foto bukti pendamping unggahan; jangan memuat wajah atau identitas responden';

-- Log audit: perubahan status dan unggahan tercatat (foto tidak, karena hanya turunan unggahan)
DROP TRIGGER IF EXISTS trg_audit ON survei.unggahan;
CREATE TRIGGER trg_audit AFTER INSERT OR UPDATE OR DELETE ON survei.unggahan
  FOR EACH ROW EXECUTE FUNCTION app.fn_audit();

-- ---------------------------------------------------------------------
-- 3. Hak akses (tabel baru tidak ikut GRANT ... ON ALL TABLES di 01_skema.sql)
-- ---------------------------------------------------------------------
DO $$
BEGIN
  IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'peta_aplikasi') THEN
    GRANT SELECT, INSERT, UPDATE, DELETE ON survei.unggahan, survei.unggahan_foto TO peta_aplikasi;
    GRANT USAGE ON ALL SEQUENCES IN SCHEMA survei TO peta_aplikasi;
  END IF;
  IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'peta_analis') THEN
    GRANT SELECT ON survei.unggahan, survei.unggahan_foto TO peta_analis;
  END IF;
END
$$;
