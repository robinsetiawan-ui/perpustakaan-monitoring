<?php require 'config.php';
$pilih=array_map('intval',$_POST['ids']??(isset($_GET['id'])?[(int)$_GET['id']]:[]));
$perEks=($_POST['per']??'1')==='eks';$hasil=[];
if($pilih){$s=$pdo->prepare("SELECT * FROM buku WHERE no_klasifikasi IS NOT NULL AND id IN(".implode(',',array_fill(0,count($pilih),'?')).") ORDER BY no_klasifikasi,judul");$s->execute($pilih);$hasil=$s->fetchAll();}
$rows=$pdo->query("SELECT * FROM buku ORDER BY no_klasifikasi IS NULL,no_klasifikasi,judul")->fetchAll();
$jml=0;foreach($hasil as $r)$jml+=$perEks?$r['jumlah']:1;
include 'inc/header.php'; ?>
<form method="post" class="noprint"><div class="card" style="margin-bottom:16px">
<p style="margin:0 0 10px">Label berisi (dari atas): <b>nomor klasifikasi</b> · <b>3 huruf pengarang</b> · <b>huruf awal judul</b> · <b>nama perpustakaan</b>.</p>
<label style="display:inline;margin-right:16px"><input type="radio" name="per" value="1" style="width:auto" <?=$perEks?'':'checked'?>> Satu label per judul</label>
<label style="display:inline"><input type="radio" name="per" value="eks" style="width:auto" <?=$perEks?'checked':''?>> Sesuai jumlah eksemplar</label></div>
<div class="tw"><table><tr><th><input type="checkbox" onclick="document.querySelectorAll('.c:not(:disabled)').forEach(c=>c.checked=this.checked)" style="width:auto"></th><th>Kode</th><th>Judul</th><th>Pengarang</th><th>No. Klasifikasi</th><th>Isi label</th></tr>
<?php foreach($rows as $r): $ok=(bool)$r['no_klasifikasi']; ?><tr><td><input class="c" type="checkbox" name="ids[]" value="<?=$r['id']?>" style="width:auto" <?=$ok?'':'disabled'?> <?=in_array($r['id'],$pilih)?'checked':''?>></td><td><?=e($r['kode'])?></td><td><b><?=e($r['judul'])?></b></td><td><?=e($r['pengarang'])?></td>
<td><?=$ok?'<span class="badge b">'.e($r['no_klasifikasi']).'</span>':'<a class="badge y" href="buku.php?edit='.$r['id'].'">⚠ lengkapi klasifikasi</a>'?></td>
<td><?=$ok?e($r['no_klasifikasi']).' · '.e(label_pengarang($r)).' · '.e(label_judul($r)):'-'?></td></tr><?php endforeach; ?></table></div>
<p><button class="btn">Buat Label</button> <?php if($hasil): ?><button type="button" class="btn green" onclick="window.print()">🖨️ Cetak <?=$jml?> label</button><?php endif; ?></p></form>
<?php if($hasil): ?><div class="labels"><?php foreach($hasil as $r) for($i=0,$n=$perEks?$r['jumlah']:1;$i<$n;$i++) echo html_label($r); ?></div><?php endif; ?>
<?php include 'inc/footer.php';
