<?php require 'config.php';
$s=$pdo->prepare(SQL_BUKU." WHERE b.id=?");$s->execute([(int)($_GET['id']??0)]);$b=$s->fetch();
if($b){
 $s=$pdo->prepare("SELECT MIN(tgl_jatuh_tempo) FROM peminjaman WHERE buku_id=? AND tgl_kembali IS NULL");$s->execute([$b['id']]);$est=$s->fetchColumn();
 $s=$pdo->prepare(SQL_BUKU." WHERE b.id<>? AND (b.kategori=? OR b.pengarang=?) LIMIT 4");$s->execute([$b['id'],$b['kategori'],$b['pengarang']]);$rel=$s->fetchAll();}
include 'inc/header.php';
if(!$b){echo '<div class="card">Buku tidak ditemukan. <a href="katalog.php">← Kembali ke katalog</a></div>';include 'inc/footer.php';exit;} ?>
<div class="crumb"><a href="katalog.php">Katalog</a> › <a href="katalog.php?kategori=<?=urlencode($b['kategori'])?>"><?=e($b['kategori'])?></a> › <?=e($b['judul'])?></div>
<div class="card det"><?=cover($b,true)?>
<div><h3 style="margin:0"><?=e($b['judul'])?></h3><p style="color:var(--m)">oleh <a href="katalog.php?f=pengarang&q=<?=urlencode($b['pengarang'])?>"><?=e($b['pengarang'])?></a></p>
<span class="pill <?=$b['tersedia']?'ok':'no'?>"><?=$b['tersedia']?'Tersedia '.$b['tersedia'].' dari '.$b['jumlah'].' eksemplar':'Sedang dipinjam semua'?></span>
<?php if(!$b['tersedia']&&$est) echo '<p><small>Perkiraan tersedia kembali: <b>'.e($est).'</b></small></p>'; ?>
<table class="meta" style="margin-top:12px;background:none"><tr><td>Kode Buku</td><td><?=e($b['kode'])?></td></tr><tr><td>ISBN</td><td><?=e($b['isbn'])?:'-'?></td></tr>
<tr><td>Penerbit</td><td><?=e($b['penerbit'])?></td></tr><tr><td>Tahun Terbit</td><td><?=e($b['tahun'])?></td></tr>
<tr><td>No. Klasifikasi (DDC)</td><td><b><?=e($b['no_klasifikasi'])?:'-'?></b></td></tr><tr><td>Kategori</td><td><?=e($b['kategori'])?></td></tr><tr><td>Lokasi Rak</td><td><b><?=e($b['lokasi'])?></b></td></tr></table>
<?php if($b['deskripsi']) echo '<h4>Sinopsis</h4><p>'.nl2br(e($b['deskripsi'])).'</p>'; ?>
<p><small>💡 Untuk meminjam, datang ke meja sirkulasi dengan kartu anggota.</small></p>
<a href="katalog.php" class="btn gray">← Kembali</a></div></div>
<?php if($rel): ?><h3 style="margin-top:24px">Buku Terkait</h3><div class="res grid"><?php foreach($rel as $r): ?>
<a class="item" href="katalog_detail.php?id=<?=$r['id']?>"><?=cover($r)?><div class="info"><h4><?=e($r['judul'])?></h4><p class="au"><?=e($r['pengarang'])?></p></div></a>
<?php endforeach; ?></div><?php endif; include 'inc/footer.php';
