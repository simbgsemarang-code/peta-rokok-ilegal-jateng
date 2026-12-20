-- Menu Input survei: jawaban tiga instrumen lapangan diketik ke aplikasi, satu baris per formulir.
-- Idempotent: aman dijalankan berulang (dipanggil otomatis oleh deploy/terapkan-arsip.sh), sesudah 08..14.
-- Jawaban disimpan sebagai JSON berkunci kode pertanyaan (o1..o9, p1..p17, k1..k19) sehingga perubahan
-- instrumen di tahun berikutnya tidak perlu mengubah tabel. Daftar pertanyaan ada di app/Support/Instrumen.php.
-- Tahun survei diambil dari kolom tanggal.

CREATE TABLE IF NOT EXISTS survei.isian (
  id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  instrumen      smallint     NOT NULL CHECK (instrumen IN (1, 2, 3)),
  kode_kab       varchar(5)   NOT NULL REFERENCES ref.kabkota (kode),
  id_klaster     varchar(10)  NOT NULL,
  kode           varchar(30)  NOT NULL,           -- kode outlet (instrumen 1, 2) atau kode responden (3)
  tanggal        date         NOT NULL,
  waktu          time,
  kode_kec       varchar(8)   REFERENCES ref.kecamatan (kode),
  kode_desa      varchar(13)  REFERENCES ref.desa (kode),
  alamat         text,
  surveyor       text,
  lintang        numeric(9,6),
  bujur          numeric(9,6),
  akurasi_m      numeric(8,1),
  nama_foto      text,
  jawaban        jsonb        NOT NULL DEFAULT '{}'::jsonb,
  catatan        text,
  diisi_oleh     bigint       REFERENCES app.pengguna (id),
  diisi_pada     timestamptz  NOT NULL DEFAULT now(),
  diubah_oleh    bigint       REFERENCES app.pengguna (id),
  diubah_pada    timestamptz
);

-- satu kode hanya sekali per instrumen, kab/kota, dan tahun
CREATE UNIQUE INDEX IF NOT EXISTS ux_isian_kode
  ON survei.isian (instrumen, kode_kab, (EXTRACT(YEAR FROM tanggal)), upper(kode));
CREATE INDEX IF NOT EXISTS ix_isian_daftar ON survei.isian (instrumen, tanggal DESC, id DESC);

COMMENT ON TABLE survei.isian IS 'Jawaban instrumen survei yang diketik lewat aplikasi; jangan memuat nama atau nomor telepon responden';

DROP TRIGGER IF EXISTS trg_audit ON survei.isian;
CREATE TRIGGER trg_audit AFTER INSERT OR UPDATE OR DELETE ON survei.isian
  FOR EACH ROW EXECUTE FUNCTION app.fn_audit();

DO $$
BEGIN
  IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'peta_aplikasi') THEN
    GRANT SELECT, INSERT, UPDATE, DELETE ON survei.isian TO peta_aplikasi;
    GRANT USAGE ON ALL SEQUENCES IN SCHEMA survei TO peta_aplikasi;
  END IF;
  IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'peta_analis') THEN
    GRANT SELECT ON survei.isian TO peta_analis;
  END IF;
END
$$;
