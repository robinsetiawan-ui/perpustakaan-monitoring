<?php require 'config.php';
$tab=($_GET['tab']??'pinjam')==='kembali'?'kembali':'pinjam';$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(isset($_POST['kembali'])){
  $s=$pdo->prepare("SELECT anggota_id,GREATEST(0,DATEDIFF(CURDATE(),tgl_jatuh_tempo)) h FROM peminjaman WHERE id=? AND tgl_kembali IS NULL");$s->execute([$_POST['kembali']]);
  if($r=$s->fetch()){$sh=sanksi_hari($r['h']);
   $pdo->prepare("UPDATE peminjaman SET tgl_kembali=CURDATE(),sanksi_hari=? WHERE id=?")->execute([$sh,$_POST['kembali']]);
   if($sh)$pdo->prepare("UPDATE anggota SET sanksi_sampai=GREATEST(COALESCE(sanksi_sampai,CURDATE()),DATE_ADD(CURDATE(),INTERVAL ? DAY)) WHERE id=?")->execute([$sh,$r['anggota_id']]);}
  header('Location: sirkulasi.php?tab=kembali');exit;}
 $a=$pdo->prepare("SELECT sanksi_sampai,aktif FROM anggota WHERE id=?");$a->execute([$_POST['anggota_id']]);$ag=$a->fetch();$sk=$ag['sanksi_sampai']??null;
 $s=$pdo->prepare("SELECT jumlah-(SELECT COUNT(*) FROM peminjaman WHERE buku_id=? AND tgl_kembali IS NULL) FROM buku WHERE id=?");$s->execute([$_POST['buku_id'],$_POST['buku_id']]);
 if(!$ag||!$ag['aktif']) $err='Keanggotaan anggota ini tidak aktif.'; elseif($sk&&$sk>=date('Y-m-d')) $err='Anggota sedang dikenai sanksi dan tidak boleh meminjam sampai '.$sk.'.';
 elseif($s->fetchColumn()<1) $err='Stok buku habis.';
 else{$pdo->prepare("INSERT INTO peminjaman(buku_id,anggota_id,tgl_pinjam,tgl_jatuh_tempo) VALUES(?,?,CURDATE(),DATE_ADD(CURDATE(),INTERVAL ? DAY))")->execute([$_POST['buku_id'],$_POST['anggota_id'],max(1,(int)$_POST['lama'])]);header('Location: sirkulasi.php');exit;}}
$buku=$pdo->query(SQL_BUKU." HAVING tersedia>0 ORDER BY judul")->fetchAll();
$agt=$pdo->query("SELECT * FROM anggota ORDER BY nama")->fetchAll();
$rows=$pdo->query("SELECT p.*,b.judul,b.kode,a.nama,GREATEST(0,DATEDIFF(CURDATE(),p.tgl_jatuh_tempo)) hari FROM peminjaman p JOIN buku b ON b.id=p.buku_id JOIN anggota a ON a.id=p.anggota_id WHERE p.tgl_kembali IS NULL ORDER BY p.tgl_jatuh_tempo")->fetchAll();
$riw=$pdo->query("SELECT p.*,b.judul,b.kode,a.nama FROM peminjaman p JOIN buku b ON b.id=p.buku_id JOIN anggota a ON a.id=p.anggota_id WHERE p.tgl_kembali IS NOT NULL ORDER BY p.tgl_kembali DESC,p.id DESC LIMIT 10")->fetchAll();
include 'inc/header.php'; ?>
<?php
$today=strtotime(date('Y-m-d'));$fmt=fn($d)=>date('d/m/Y',strtotime($d));
$nlate=count(array_filter($rows,fn($r)=>$r['hari']>0));
$nsank=count(array_filter($agt,fn($a)=>$a['sanksi_sampai']&&$a['sanksi_sampai']>=date('Y-m-d')));
$due=function($r) use($today){if($r['hari']>0)return '<span class="pill no">Terlambat '.$r['hari'].' hari</span>';$s=(int)round((strtotime($r['tgl_jatuh_tempo'])-$today)/86400);return $s==0?'<span class="pill warn">Jatuh tempo hari ini</span>':'<span class="pill ok">Sisa '.$s.' hari</span>';};
$who=fn($r)=>'<div class="who"><span class="av">'.e(ini($r['nama'])).'</span><b>'.e($r['nama']).'</b></div>';
$bk=fn($r)=>'<b>'.e($r['judul']).'</b><span class="sub">'.e($r['kode']).'</span>';
?>
<div class="mini">
<div class="m"><span>📚</span><div><b><?=count($rows)?></b><small>Sedang dipinjam</small></div></div>
<div class="m red"><span>⏰</span><div><b><?=$nlate?></b><small>Terlambat</small></div></div>
<div class="m amb"><span>🚫</span><div><b><?=$nsank?></b><small>Anggota bersanksi</small></div></div></div>
<div class="tabs"><a href="?tab=pinjam" class="<?=$tab=='pinjam'?'on':''?>">📤 Peminjaman</a><a href="?tab=kembali" class="<?=$tab=='kembali'?'on':''?>">📥 Pengembalian</a></div>
<?php if($err) echo '<div class="alert err">⚠️ '.e($err).'</div>'; ?>
<?php if($tab=='pinjam'): ?>
<div class="split">
<div class="card"><h3>Peminjaman Baru</h3><form method="post" class="stack">
<div><label>Anggota</label><select name="anggota_id" required><?php foreach($agt as $a){$sk=$a['sanksi_sampai']&&$a['sanksi_sampai']>=date('Y-m-d');echo '<option value="'.$a['id'].'"'.(($sk||!$a['aktif'])?' disabled':'').'>'.e($a['no_anggota'].' · '.$a['nama'].' ('.$a['status'].')').($sk?' — SANKSI s.d. '.$fmt($a['sanksi_sampai']):'').(!$a['aktif']?' — NONAKTIF':'').'</option>';} ?></select></div>
<div><label>Buku (yang tersedia)</label><select name="buku_id" required><?php foreach($buku as $b) echo '<option value="'.$b['id'].'">'.e($b['kode'].' · '.$b['judul']).' ('.$b['tersedia'].')</option>'; ?></select></div>
<div><label>Lama pinjam (hari)</label><input type="number" name="lama" value="<?=LAMA_PINJAM?>" min="1"></div>
<button class="btn block">📤 Pinjamkan Buku</button></form>
<div class="alert info">ℹ️ Anggota yang sedang bersanksi tidak dapat dipilih. Telat 1-3 hari = sanksi 3 hari, 4-6 hari = 5 hari, 7 hari atau lebih = 7 hari.</div></div>
<div class="card"><h3>Sedang Dipinjam</h3><div class="tw"><table><tr><th>Peminjam</th><th>Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Status</th></tr>
<?php foreach($rows as $r): ?><tr class="<?=$r['hari']?'late':''?>"><td><?=$who($r)?></td><td><?=$bk($r)?></td><td><?=$fmt($r['tgl_pinjam'])?></td><td><?=$fmt($r['tgl_jatuh_tempo'])?></td><td><?=$due($r)?></td></tr><?php endforeach;
if(!$rows) echo '<tr><td colspan=5 style="text-align:center;padding:30px;color:var(--m)">Belum ada buku yang dipinjam.</td></tr>'; ?></table></div></div>
</div>
<?php else: ?>
<div class="card" style="margin-bottom:20px"><div class="head"><h3>Buku Belum Dikembalikan</h3><input placeholder="🔎 Cari peminjam / buku..." oninput="let v=this.value.toLowerCase();document.querySelectorAll('#tk tr.r').forEach(t=>t.style.display=t.innerText.toLowerCase().includes(v)?'':'none')"></div>
<div class="tw"><table id="tk"><tr><th>Peminjam</th><th>Buku</th><th>Jatuh Tempo</th><th>Status</th><th>Sanksi Jika Kembali Hari Ini</th><th></th></tr>
<?php foreach($rows as $r): ?><tr class="r <?=$r['hari']?'late':''?>"><td><?=$who($r)?></td><td><?=$bk($r)?></td><td><?=$fmt($r['tgl_jatuh_tempo'])?></td><td><?=$due($r)?></td>
<td><?=$r['hari']?'<span class="pill warn">Dilarang meminjam '.sanksi_hari($r['hari']).' hari</span>':'<span class="sub">Tidak ada</span>'?></td>
<td><form method="post"><input type="hidden" name="kembali" value="<?=$r['id']?>"><button class="btn green sm" onclick="return confirm('Proses pengembalian buku ini?')">✔ Kembalikan</button></form></td></tr><?php endforeach;
if(!$rows) echo '<tr><td colspan=6 style="text-align:center;padding:30px;color:var(--m)">Semua buku sudah dikembalikan 🎉</td></tr>'; ?></table></div></div>
<div class="card"><h3>Riwayat Pengembalian Terakhir</h3><div class="tw"><table><tr><th>Peminjam</th><th>Buku</th><th>Tgl Kembali</th><th>Keterangan</th></tr>
<?php foreach($riw as $r): ?><tr><td><?=$who($r)?></td><td><?=$bk($r)?></td><td><?=$fmt($r['tgl_kembali'])?></td><td><?=$r['sanksi_hari']?'<span class="pill warn">Sanksi '.$r['sanksi_hari'].' hari</span>':'<span class="pill ok">Tepat waktu</span>'?></td></tr><?php endforeach; ?></table></div></div>
<?php endif; include 'inc/footer.php';
