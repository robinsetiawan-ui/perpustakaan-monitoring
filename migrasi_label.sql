-- Untuk database yang sudah ada: tambah kolom klasifikasi DDC & entri pengarang pada tabel buku.
USE perpustakaan;
ALTER TABLE buku ADD entri_pengarang VARCHAR(50) NULL AFTER pengarang, ADD no_klasifikasi VARCHAR(20) NULL AFTER kategori;
