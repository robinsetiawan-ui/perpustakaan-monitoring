CREATE DATABASE IF NOT EXISTS perpustakaan CHARACTER SET utf8mb4;
USE perpustakaan;
CREATE TABLE buku(id INT AUTO_INCREMENT PRIMARY KEY,kode VARCHAR(20) UNIQUE NOT NULL,isbn VARCHAR(20),judul VARCHAR(200) NOT NULL,pengarang VARCHAR(100),entri_pengarang VARCHAR(50) NULL,penerbit VARCHAR(100),tahun YEAR,kategori VARCHAR(50),no_klasifikasi VARCHAR(20) NULL,jumlah INT DEFAULT 1,lokasi VARCHAR(30),deskripsi TEXT);
CREATE TABLE anggota(id INT AUTO_INCREMENT PRIMARY KEY,no_anggota VARCHAR(20) UNIQUE NOT NULL,nama VARCHAR(100) NOT NULL,alamat TEXT,telepon VARCHAR(20),status ENUM('Siswa','Guru','Mahasiswa','Dosen','Umum','ABRI') NOT NULL DEFAULT 'Umum',jenis_kelamin ENUM('L','P') NULL,fakultas_jurusan VARCHAR(100) NULL,aktif TINYINT(1) NOT NULL DEFAULT 1,sanksi_sampai DATE NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE peminjaman(id INT AUTO_INCREMENT PRIMARY KEY,buku_id INT NOT NULL,anggota_id INT NOT NULL,tgl_pinjam DATE NOT NULL,tgl_jatuh_tempo DATE NOT NULL,tgl_kembali DATE NULL,sanksi_hari INT DEFAULT 0,
FOREIGN KEY(buku_id) REFERENCES buku(id),FOREIGN KEY(anggota_id) REFERENCES anggota(id));
CREATE TABLE IF NOT EXISTS pengguna_admin(id INT AUTO_INCREMENT PRIMARY KEY,nama_lengkap VARCHAR(100) NOT NULL,nama_pengguna VARCHAR(50) NOT NULL UNIQUE,kata_sandi VARCHAR(255) NOT NULL,dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS kunjungan(id INT AUTO_INCREMENT PRIMARY KEY,anggota_id INT NULL,nama_pengunjung VARCHAR(100) NOT NULL,jenis_pengunjung VARCHAR(20) NOT NULL DEFAULT 'Umum',asal_instansi VARCHAR(100) NULL,tujuan VARCHAR(50) NOT NULL DEFAULT 'Membaca',waktu_masuk DATETIME NOT NULL,waktu_keluar DATETIME NULL,KEY idx_waktu_masuk(waktu_masuk),KEY idx_anggota(anggota_id),
CONSTRAINT fk_kunjungan_anggota FOREIGN KEY(anggota_id) REFERENCES anggota(id) ON DELETE SET NULL ON UPDATE CASCADE);
INSERT INTO pengguna_admin(nama_lengkap,nama_pengguna,kata_sandi) SELECT 'Administrator Perpustakaan','admin','$2y$10$gUXYvpM6pGR2Y7tjycoRAOoaUPY25TZ6vLz8xw3TLtFMgVbNNyz6O' WHERE NOT EXISTS(SELECT 1 FROM pengguna_admin WHERE nama_pengguna='admin');
INSERT INTO buku(kode,isbn,judul,pengarang,penerbit,tahun,kategori,no_klasifikasi,jumlah,lokasi,deskripsi) VALUES
('BK001','9789793062792','Laskar Pelangi','Andrea Hirata','Bentang',2005,'Kesusastraan','899.221',3,'A-01','Kisah sepuluh anak Belitung yang berjuang menempuh pendidikan di sekolah sederhana.'),
('BK002','9789799731234','Bumi Manusia','Pramoedya A. Toer','Hasta Mitra',1980,'Kesusastraan','899.221',2,'A-02','Roman sejarah tentang Minke di masa kolonial Hindia Belanda.'),
('BK003','9786026231000','Algoritma dan Pemrograman','Rinaldi Munir','Informatika',2016,'Karya Umum & Ilmu Komputer','005.1',4,'B-01','Dasar-dasar algoritma dan pemrograman untuk pemula.'),
('BK004','9786024812188','Sapiens','Yuval Noah Harari','KPG',2017,'Geografi & Sejarah','909',2,'C-01','Sejarah singkat umat manusia dari zaman purba hingga modern.');
INSERT INTO anggota(no_anggota,nama,alamat,telepon,status,jenis_kelamin,fakultas_jurusan) VALUES
('AG001','Budi Santoso','Palembang','081234567890','Siswa','L','Kelas XI IPA'),
('AG002','Siti Aminah','Palembang','082345678901','Guru','P','Matematika');
INSERT INTO peminjaman(buku_id,anggota_id,tgl_pinjam,tgl_jatuh_tempo) VALUES
(1,1,DATE_SUB(CURDATE(),INTERVAL 14 DAY),DATE_SUB(CURDATE(),INTERVAL 7 DAY)),
(3,2,CURDATE(),DATE_ADD(CURDATE(),INTERVAL 7 DAY));
