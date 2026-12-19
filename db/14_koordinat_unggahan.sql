-- Koordinat titik observasi pada unggahan hasil survei, untuk ditampilkan di peta halaman unggahan admin.
-- Aman dijalankan berulang.
ALTER TABLE survei.unggahan ADD COLUMN IF NOT EXISTS lintang numeric(9,6) CHECK (lintang BETWEEN -90 AND 90);
ALTER TABLE survei.unggahan ADD COLUMN IF NOT EXISTS bujur   numeric(9,6) CHECK (bujur BETWEEN -180 AND 180);
