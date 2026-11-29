-- Jalankan HANYA jika sudah punya database versi sebelumnya (data tidak hilang)
USE perpustakaan;
ALTER TABLE anggota DROP COLUMN email,
 ADD status ENUM('Siswa','Guru','Mahasiswa','Dosen','Umum','ABRI') NOT NULL DEFAULT 'Umum' AFTER telepon,
 ADD sanksi_sampai DATE NULL AFTER status;
ALTER TABLE peminjaman CHANGE denda sanksi_hari INT DEFAULT 0;
ALTER TABLE buku ADD isbn VARCHAR(20) NULL AFTER kode, ADD deskripsi TEXT NULL;
