<?php require 'config.php';
if(isset($_POST['id'])){
 $s=$pdo->prepare("SELECT GREATEST(0,DATEDIFF(CURDATE(),tgl_jatuh_tempo)) FROM peminjaman WHERE id=? AND tgl_kembali IS NULL");$s->execute([$_POST['id']]);
 if(($h=$s->fetchColumn())!==false) $pdo->prepare("UPDATE peminjaman SET tgl_kembali=CURDATE(),denda=? WHERE id=?")->execute([$h*DENDA_PER_HARI,$_POST['id']]);
 header('Location: pengembalian.php');exit;}
$rows=$pdo->query("SELECT p.*,b.judul,a.nama,GREATEST(0,DATEDIFF(CURDATE(),p.tgl_jatuh_tempo)) hari FROM peminjaman p JOIN buku b ON b.id=p.buku_id JOIN anggota a ON a.id=p.anggota_id WHERE p.tgl_kembali IS NULL ORDER BY p.tgl_jatuh_tempo")->fetchAll();
$riw=$pdo->query("SELECT p.*,b.judul,a.nama FROM peminjaman p JOIN buku b ON b.id=p.buku_id JOIN anggota a ON a.id=p.anggota_id WHERE p.tgl_kembali IS NOT NULL ORDER BY p.tgl_kembali DESC LIMIT 10")->fetchAll();
include 'inc/header.php'; ?>
<table><tr><th>Peminjam</th><th>Buku</th><th>Jatuh Tempo</th><th>Terlambat</th><th>Denda</th><th></th></tr>
<?php foreach($rows as $r): ?><tr><td><?=e($r['nama'])?></td><td><?=e($r['judul'])?></td><td><?=$r['tgl_jatuh_tempo']?></td>
<td><?=$r['hari']?'<span class="badge r">'.$r['hari'].' hari</span>':'-'?></td><td>Rp <?=number_format($r['hari']*DENDA_PER_HARI,0,',','.')?></td>
<td><form method="post"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn sm" onclick="return confirm('Proses pengembalian?')">Kembalikan</button></form></td></tr><?php endforeach; ?></table>
<h3 style="margin-top:28px">Riwayat Pengembalian Terakhir</h3>
<table><tr><th>Peminjam</th><th>Buku</th><th>Tgl Kembali</th><th>Denda</th></tr>
<?php foreach($riw as $r): ?><tr><td><?=e($r['nama'])?></td><td><?=e($r['judul'])?></td><td><?=$r['tgl_kembali']?></td><td>Rp <?=number_format($r['denda'],0,',','.')?></td></tr><?php endforeach; ?></table>
<?php include 'inc/footer.php';
