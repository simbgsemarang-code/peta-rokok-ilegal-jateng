-- Menu Foto kegiatan: foto dokumentasi kegiatan survei dari surveyor kab/kota, terpisah dari unggahan instrumen.
-- Idempotent: aman dijalankan berulang (dipanggil otomatis oleh deploy/terapkan-arsip.sh), sesudah 08..12.
-- Berkas fotonya disimpan di disk privat aplikasi (storage/app/private/survei/kegiatan/<kode_kab>/...).

CREATE TABLE IF NOT EXISTS survei.foto_kegiatan (
  id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
  kode_kab      varchar(5)  NOT NULL REFERENCES ref.kabkota (kode),
  surveyor_kode varchar(3)  REFERENCES survei.surveyor (kode),
  keterangan    text,
  nama_asli     text        NOT NULL,
  path          text        NOT NULL,
  ukuran        bigint      NOT NULL,
  diunggah_oleh bigint      REFERENCES app.pengguna (id),
  diunggah_pada timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS ix_foto_kegiatan_kab ON survei.foto_kegiatan (kode_kab, diunggah_pada DESC);

COMMENT ON TABLE survei.foto_kegiatan IS 'Foto kegiatan survei dari surveyor kab/kota (isi disk privat); jangan memuat wajah atau identitas responden';

DROP TRIGGER IF EXISTS trg_audit ON survei.foto_kegiatan;
CREATE TRIGGER trg_audit AFTER INSERT OR UPDATE OR DELETE ON survei.foto_kegiatan
  FOR EACH ROW EXECUTE FUNCTION app.fn_audit();

DO $$
BEGIN
  IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'peta_aplikasi') THEN
    GRANT SELECT, INSERT, UPDATE, DELETE ON survei.foto_kegiatan TO peta_aplikasi;
    GRANT USAGE ON ALL SEQUENCES IN SCHEMA survei TO peta_aplikasi;
  END IF;
  IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'peta_analis') THEN
    GRANT SELECT ON survei.foto_kegiatan TO peta_analis;
  END IF;
END
$$;
