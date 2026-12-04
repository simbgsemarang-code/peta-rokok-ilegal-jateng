-- Migrasi untuk server yang sudah berjalan: analisis dilakukan per 35 kabupaten/kota,
-- sehingga kolom pengelompokan antarkabupaten (wilayah_eks) dihapus.
-- Idempotent: tidak melakukan apa pun bila kolom sudah tidak ada.
BEGIN;
DO $$
BEGIN
  IF EXISTS (SELECT 1 FROM information_schema.columns
             WHERE table_schema = 'ref' AND table_name = 'kabkota' AND column_name = 'wilayah_eks') THEN
    -- view peta memakai kolom itu, jadi dibuat ulang tanpa kolomnya
    DROP VIEW IF EXISTS publik.v_pelanggar_kabkota;
    ALTER TABLE ref.kabkota DROP COLUMN wilayah_eks;

    CREATE VIEW publik.v_pelanggar_kabkota AS
    SELECT k.kode, k.nama, k.koridor, k.geom,
           COALESCE(r.pelanggar, 0) AS pelanggar,
           COALESCE(r.jumlah_batang, 0) AS jumlah_batang
    FROM ref.kabkota k
    LEFT JOIN (SELECT kode_kab, sum(pelanggar) AS pelanggar, sum(jumlah_batang) AS jumlah_batang
               FROM penindakan.v_rekap_kabkota GROUP BY kode_kab) r ON r.kode_kab = k.kode;

    GRANT SELECT ON publik.v_pelanggar_kabkota TO peta_aplikasi, peta_analis, peta_geoserver;
  END IF;
END
$$;
COMMIT;
