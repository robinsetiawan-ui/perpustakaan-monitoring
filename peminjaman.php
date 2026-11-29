<?php require 'config.php'; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $s=$pdo->prepare("SELECT jumlah-(SELECT COUNT(*) FROM peminjaman WHERE buku_id=? AND tgl_kembali IS NULL) FROM buku WHERE id=?");$s->execute([$_POST['buku_id'],$_POST['buku_id']]);
 if($s->fetchColumn()<1) $err='Stok buku habis.';
 else{$h=max(1,(int)$_POST['lama']);
  $pdo->prepare("INSERT INTO peminjaman(buku_id,anggota_id,tgl_pinjam,tgl_jatuh_tempo) VALUES(?,?,CURDATE(),DATE_ADD(CURDATE(),INTERVAL ? DAY))")->execute([$_POST['buku_id'],$_POST['anggota_id'],$h]);
  header('Location: peminjaman.php');exit;}}
$buku=$pdo->query(SQL_BUKU." HAVING tersedia>0 ORDER BY judul")->fetchAll();
$agt=$pdo->query("SELECT * FROM anggota ORDER BY nama")->fetchAll();
$rows=$pdo->query("SELECT p.*,b.judul,a.nama FROM peminjaman p JOIN buku b ON b.id=p.buku_id JOIN anggota a ON a.id=p.anggota_id WHERE p.tgl_kembali IS NULL ORDER BY p.tgl_pinjam DESC")->fetchAll();
include 'inc/header.php'; ?>
<?php if($err) echo '<p class="badge r">'.e($err).'</p>'; ?>
<div class="box" style="margin-bottom:20px"><form method="post" class="grid">
<div><label>Anggota</label><select name="anggota_id" required><?php foreach($agt as $a) echo '<option value="'.$a['id'].'">'.e($a['no_anggota'].' - '.$a['nama']).'</option>'; ?></select></div>
<div><label>Buku (tersedia)</label><select name="buku_id" required><?php foreach($buku as $b) echo '<option value="'.$b['id'].'">'.e($b['kode'].' - '.$b['judul']).' ('.$b['tersedia'].')</option>'; ?></select></div>
<div><label>Lama Pinjam (hari)</label><input type="number" name="lama" value="<?=LAMA_PINJAM?>" min="1"></div>
<div style="align-self:end"><button class="btn">Pinjamkan</button></div></form></div>
<table><tr><th>Peminjam</th><th>Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Status</th></tr>
<?php foreach($rows as $r): $t=$r['tgl_jatuh_tempo']<date('Y-m-d'); ?><tr><td><?=e($r['nama'])?></td><td><?=e($r['judul'])?></td><td><?=$r['tgl_pinjam']?></td><td><?=$r['tgl_jatuh_tempo']?></td>
<td><span class="badge <?=$t?'r':''?>"><?=$t?'Terlambat':'Dipinjam'?></span></td></tr><?php endforeach; ?></table>
<?php include 'inc/footer.php';
