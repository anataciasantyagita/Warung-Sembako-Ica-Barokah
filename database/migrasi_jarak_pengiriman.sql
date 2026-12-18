-- Migrasi perhitungan jarak pengiriman.
-- Jalankan sekali pada database toko_sembako.

-- Cache hasil geocoding alamat pelanggan agar tidak diulang setiap halaman.
CREATE TABLE IF NOT EXISTS alamat_koordinat (
    alamat_hash VARCHAR(64) NOT NULL,
    alamat TEXT NOT NULL,
    latitude DECIMAL(10,7) NULL DEFAULT NULL,
    longitude DECIMAL(10,7) NULL DEFAULT NULL,
    diambil_at DATETIME NOT NULL,
    PRIMARY KEY (alamat_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Koordinat toko (bisa diubah di menu Pengaturan Toko).
-- Nilai bawaan sesuai lokasi yang tampil di halaman Lokasi Kami.
INSERT INTO store_settings (setting_key, setting_value) VALUES
    ('latitude_toko', '-6.30119459498147'),
    ('longitude_toko', '106.83597745752597')
ON DUPLICATE KEY UPDATE setting_key = setting_key;

-- Jarak 0.00 valid bila alamat pelanggan berada di lokasi toko.
-- Hanya nilai negatif (mustahil) yang dianggap belum tersedia.
UPDATE deliveries
SET distance_km = NULL
WHERE distance_km IS NULL OR distance_km < 0;
