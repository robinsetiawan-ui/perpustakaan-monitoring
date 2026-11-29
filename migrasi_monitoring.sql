-- Untuk database 'perpustakaan' yang SUDAH ada (data lama tetap aman). Jalankan sekali.
USE perpustakaan;
ALTER TABLE anggota ADD jenis_kelamin ENUM('L','P') NULL AFTER status, ADD fakultas_jurusan VARCHAR(100) NULL AFTER jenis_kelamin, ADD aktif TINYINT(1) NOT NULL DEFAULT 1 AFTER fakultas_jurusan;
CREATE TABLE IF NOT EXISTS pengguna_admin(id INT AUTO_INCREMENT PRIMARY KEY,nama_lengkap VARCHAR(100) NOT NULL,nama_pengguna VARCHAR(50) NOT NULL UNIQUE,kata_sandi VARCHAR(255) NOT NULL,dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS kunjungan(id INT AUTO_INCREMENT PRIMARY KEY,anggota_id INT NULL,nama_pengunjung VARCHAR(100) NOT NULL,jenis_pengunjung VARCHAR(20) NOT NULL DEFAULT 'Umum',asal_instansi VARCHAR(100) NULL,tujuan VARCHAR(50) NOT NULL DEFAULT 'Membaca',waktu_masuk DATETIME NOT NULL,waktu_keluar DATETIME NULL,KEY idx_waktu_masuk(waktu_masuk),KEY idx_anggota(anggota_id),
CONSTRAINT fk_kunjungan_anggota FOREIGN KEY(anggota_id) REFERENCES anggota(id) ON DELETE SET NULL ON UPDATE CASCADE);
INSERT INTO pengguna_admin(nama_lengkap,nama_pengguna,kata_sandi) SELECT 'Administrator Perpustakaan','admin','$2y$10$gUXYvpM6pGR2Y7tjycoRAOoaUPY25TZ6vLz8xw3TLtFMgVbNNyz6O' WHERE NOT EXISTS(SELECT 1 FROM pengguna_admin WHERE nama_pengguna='admin');
