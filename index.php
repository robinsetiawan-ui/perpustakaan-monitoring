<?php require 'config.php';
$q=fn($s)=>$pdo->query($s)->fetch(PDO::FETCH_NUM);
[$judul,$eks]=$q("SELECT COUNT(*),COALESCE(SUM(jumlah),0) FROM buku");
[$agt]=$q("SELECT COUNT(*) FROM anggota");
[$pinjam]=$q("SELECT COUNT(*) FROM peminjaman WHERE tgl_kembali IS NULL");
[$telat]=$q("SELECT COUNT(*) FROM peminjaman WHERE tgl_kembali IS NULL AND tgl_jatuh_tempo<CURDATE()");
$late=$pdo->query("SELECT p.*,b.judul,a.nama,DATEDIFF(CURDATE(),p.tgl_jatuh_tempo) hari FROM peminjaman p JOIN buku b ON b.id=p.buku_id JOIN anggota a ON a.id=p.anggota_id WHERE p.tgl_kembali IS NULL AND p.tgl_jatuh_tempo<CURDATE() ORDER BY hari DESC")->fetchAll();
include 'inc/header.php'; ?>
<h3>📚 Koleksi & Anggota</h3><div class="cards">
<div class="card stat blue"><small>Total Buku</small><b><?=$judul?></b><small><?=$eks?> eksemplar</small></div>
<div class="card stat ok"><small>Total Anggota</small><b><?=$agt?></b></div>
<div class="card stat org"><small>Sedang Dipinjam</small><b><?=$pinjam?></b></div>
<div class="card stat warn"><small>Terlambat Dikembalikan</small><b><?=$telat?></b></div></div>
<?php $q1=fn($w)=>(int)$pdo->query("SELECT COUNT(*) FROM kunjungan WHERE $w")->fetchColumn(); ?>
<h3>🚪 Pengunjung</h3><div class="cards">
<div class="card stat blue"><small>Pengunjung Hari Ini</small><b><?=$q1("DATE(waktu_masuk)=CURDATE()")?></b></div>
<div class="card stat ok"><small>Sedang di Perpustakaan</small><b><?=$q1("DATE(waktu_masuk)=CURDATE() AND waktu_keluar IS NULL")?></b></div>
<div class="card stat org"><small>Kunjungan Bulan Ini</small><b><?=$q1("YEAR(waktu_masuk)=YEAR(CURDATE()) AND MONTH(waktu_masuk)=MONTH(CURDATE())")?></b><small><a href="monitoring.php">Lihat monitoring →</a></small></div></div>
<h3>⚠️ Daftar Keterlambatan</h3>
<table><tr><th>Peminjam</th><th>Buku</th><th>Jatuh Tempo</th><th>Terlambat</th><th>Sanksi Jika Dikembalikan Hari Ini</th></tr>
<?php foreach($late as $r): ?><tr><td><?=e($r['nama'])?></td><td><?=e($r['judul'])?></td><td><?=e($r['tgl_jatuh_tempo'])?></td><td><span class="badge r"><?=$r['hari']?> hari</span></td><td>Tidak boleh meminjam <?=sanksi_hari($r['hari'])?> hari</td></tr>
<?php endforeach; if(!$late) echo '<tr><td colspan=5>Tidak ada keterlambatan 🎉</td></tr>'; ?></table>
<?php include 'inc/footer.php';
