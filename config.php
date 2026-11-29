<?php
const DB_HOST='localhost',DB_NAMA='perpustakaan',DB_PENGGUNA='root',DB_SANDI='';
const NAMA_PERPUSTAKAAN='Perpustakaan OKU Timur';
date_default_timezone_set('Asia/Jakarta');
try{$pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAMA.';charset=utf8mb4',DB_PENGGUNA,DB_SANDI,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);}
catch(PDOException $x){http_response_code(500);exit('<h3>Koneksi database gagal.</h3><p>Pastikan MySQL berjalan, database <code>'.DB_NAMA.'</code> sudah diimpor dari <code>database.sql</code>, dan pengaturan di <code>config.php</code> benar.</p>');}
function ambil_koneksi():PDO{global $pdo;return $pdo;}
const LAMA_PINJAM=7;
const STATUS_ANGGOTA=['Siswa','Guru','Mahasiswa','Dosen','Umum','ABRI'];
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
// Sanksi dilarang meminjam: telat 1-3 hari = 3 hari, 4-6 hari = 5 hari, >=7 hari = 7 hari
function sanksi_hari($telat){return $telat<=0?0:($telat<=3?3:($telat<=6?5:7));}
const SQL_BUKU="SELECT b.*,b.jumlah-(SELECT COUNT(*) FROM peminjaman p WHERE p.buku_id=b.id AND p.tgl_kembali IS NULL) AS tersedia FROM buku b";
function cover($r,$big=false){$t=mb_strtoupper(mb_substr(trim($r['judul']),0,1));return '<div class="cover'.($big?' big':'').'" style="--h:'.(abs(crc32($r['kategori']))%360).'"><span class="ini">'.e($t).'</span><small>'.e($r['kategori']).'</small></div>';}
function ini($n){$p=preg_split('/\s+/',trim($n));return mb_strtoupper(mb_substr($p[0],0,1).(isset($p[1])?mb_substr($p[1],0,1):''));}
require_once __DIR__.'/inc/ddc.php';
require_once __DIR__.'/inc/monitoring.php';
// Semua halaman wajib login, kecuali yang mendefinisikan HALAMAN_PUBLIK (login & buku tamu)
if(!defined('HALAMAN_PUBLIK'))wajib_login();
