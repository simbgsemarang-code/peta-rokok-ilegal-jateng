-- Unggah per lembar: satu baris survei.unggahan per lembar instrumen yang difoto/dipindai.
-- Idempotent: aman dijalankan berulang (dipanggil otomatis oleh deploy/terapkan-arsip.sh).
--
-- lembar kosong = berkas utuh (unggah per file); 1..n = nomor lembar. Satu nomor lembar hanya satu baris
-- per klaster, instrumen, dan kode outlet/responden; mengunggah ulang mengganti berkasnya.

ALTER TABLE survei.unggahan ADD COLUMN IF NOT EXISTS lembar smallint CHECK (lembar BETWEEN 1 AND 20);

CREATE UNIQUE INDEX IF NOT EXISTS uq_unggahan_lembar
  ON survei.unggahan (id_klaster, jenis, kode_responden, lembar) WHERE lembar IS NOT NULL;
