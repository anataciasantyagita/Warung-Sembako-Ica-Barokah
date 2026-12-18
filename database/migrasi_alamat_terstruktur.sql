-- Migrasi alamat pengiriman terstruktur pada halaman Akun Saya.
-- Aman dijalankan pada tabel users yang sudah ada; tidak menghapus data lama.
-- Kolom address tetap menyimpan alamat jalan/nomor rumah/RT-RW, sedangkan
-- kecamatan, kota, provinsi, dan kode pos disimpan pada kolom terpisah.

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS kecamatan VARCHAR(100) NULL AFTER phone,
    ADD COLUMN IF NOT EXISTS kota VARCHAR(100) NULL AFTER kecamatan,
    ADD COLUMN IF NOT EXISTS provinsi VARCHAR(100) NULL AFTER kota,
    ADD COLUMN IF NOT EXISTS kode_pos VARCHAR(10) NULL AFTER provinsi;
