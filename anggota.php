<?php require 'config.php';
$st=fn($v)=>in_array($v,STATUS_ANGGOTA)?$v:'Umum';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $jk=in_array($_POST['jenis_kelamin']??'',['L','P'])?$_POST['jenis_kelamin']:null;
 $d=[trim($_POST['no_anggota']),trim($_POST['nama']),$_POST['alamat'],$_POST['telepon'],$st($_POST['status']),$jk,trim($_POST['fakultas_jurusan'])?:null,(int)($_POST['aktif']??1)];
 try{
  if(!empty($_POST['id'])){$d[]=(int)$_POST['id'];$pdo->prepare("UPDATE anggota SET no_anggota=?,nama=?,alamat=?,telepon=?,status=?,jenis_kelamin=?,fakultas_jurusan=?,aktif=? WHERE id=?")->execute($d);}
  else $pdo->prepare("INSERT INTO anggota(no_anggota,nama,alamat,telepon,status,jenis_kelamin,fakultas_jurusan,aktif) VALUES(?,?,?,?,?,?,?,?)")->execute($d);
  atur_pesan('sukses','Data anggota berhasil disimpan.');
 }catch(PDOException $x){atur_pesan('galat','Gagal menyimpan: nomor anggota sudah dipakai.');}
 header('Location: anggota.php');exit;}
if(isset($_GET['toggle'])){$pdo->prepare("UPDATE anggota SET aktif=1-aktif WHERE id=?")->execute([(int)$_GET['toggle']]);header('Location: anggota.php');exit;}
if(isset($_GET['hapus'])){try{$pdo->prepare("DELETE FROM anggota WHERE id=?")->execute([(int)$_GET['hapus']]);atur_pesan('sukses','Anggota dihapus.');}catch(Exception $x){atur_pesan('galat','Anggota masih punya riwayat peminjaman, tidak bisa dihapus. Nonaktifkan saja.');}header('Location: anggota.php');exit;}
$edit=null;$form=isset($_GET['tambah'])||isset($_GET['edit']);
if(isset($_GET['edit'])){$s=$pdo->prepare("SELECT * FROM anggota WHERE id=?");$s->execute([(int)$_GET['edit']]);$edit=$s->fetch();}
$q=trim($_GET['q']??'');$fs=$_GET['status']??'';$w=['(nama LIKE ? OR no_anggota LIKE ?)'];$p=["%$q%","%$q%"];
if(in_array($fs,STATUS_ANGGOTA)){$w[]='status=?';$p[]=$fs;}
$s=$pdo->prepare("SELECT a.*,(SELECT COUNT(*) FROM kunjungan k WHERE k.anggota_id=a.id) kunjungan FROM anggota a WHERE ".implode(' AND ',$w)." ORDER BY nama");$s->execute($p);$rows=$s->fetchAll();
include 'inc/header.php'; $v=fn($k)=>e($edit[$k]??''); ?>
<?php if($form): ?><div class="card" style="margin-bottom:20px"><h3><?=$edit?'Ubah Anggota':'Tambah Anggota'?></h3><form method="post" class="grid">
<input type="hidden" name="id" value="<?=$v('id')?>">
<div><label>No. Anggota (NIM/NIP/ID)</label><input name="no_anggota" value="<?=$v('no_anggota')?>" required></div>
<div><label>Nama</label><input name="nama" value="<?=$v('nama')?>" required></div>
<div><label>Status</label><select name="status"><?php foreach(STATUS_ANGGOTA as $x) echo '<option '.(($edit['status']??'Umum')==$x?'selected':'').'>'.$x.'</option>'; ?></select></div>
<div><label>Jenis Kelamin</label><select name="jenis_kelamin"><option value="">-</option><option value="L" <?=($edit['jenis_kelamin']??'')=='L'?'selected':''?>>Laki-laki</option><option value="P" <?=($edit['jenis_kelamin']??'')=='P'?'selected':''?>>Perempuan</option></select></div>
<div><label>Kelas / Jurusan / Instansi</label><input name="fakultas_jurusan" value="<?=$v('fakultas_jurusan')?>"></div>
<div><label>Telepon</label><input name="telepon" value="<?=$v('telepon')?>"></div>
<div><label>Keanggotaan</label><select name="aktif"><option value="1">Aktif</option><option value="0" <?=isset($edit['aktif'])&&!$edit['aktif']?'selected':''?>>Nonaktif</option></select></div>
<div style="grid-column:1/-1"><label>Alamat</label><textarea name="alamat" rows="2"><?=$v('alamat')?></textarea></div>
<div><button class="btn">Simpan</button> <a href="anggota.php" class="btn gray">Batal</a></div></form></div><?php endif; ?>
<form class="bar"><input name="q" placeholder="Cari nama / no. anggota" value="<?=e($q)?>"><select name="status"><option value="">Semua status</option><?php foreach(STATUS_ANGGOTA as $x) echo '<option '.($fs==$x?'selected':'').'>'.$x.'</option>'; ?></select><button class="btn">Cari</button><a href="?tambah" class="btn" style="margin-left:auto">+ Tambah Anggota</a></form>
<div class="tw"><table><tr><th>No.</th><th>Nama</th><th>Status</th><th>Kelas / Instansi</th><th>Telepon</th><th>Kunjungan</th><th>Keanggotaan</th><th>Sanksi</th><th></th></tr>
<?php foreach($rows as $r): $sk=$r['sanksi_sampai']&&$r['sanksi_sampai']>=date('Y-m-d'); ?><tr><td><?=e($r['no_anggota'])?></td><td><b><?=e($r['nama'])?></b></td><td><span class="badge b"><?=e($r['status'])?></span></td><td><?=e($r['fakultas_jurusan'])?:'-'?></td><td><?=e($r['telepon'])?></td><td><?=$r['kunjungan']?>×</td>
<td><span class="pill <?=$r['aktif']?'ok':'no'?>"><?=$r['aktif']?'Aktif':'Nonaktif'?></span></td><td><?=$sk?'<span class="badge r">s.d. '.e($r['sanksi_sampai']).'</span>':'-'?></td>
<td style="white-space:nowrap"><a class="btn sm" href="?edit=<?=$r['id']?>">Edit</a> <a class="btn sm gray" href="?toggle=<?=$r['id']?>"><?=$r['aktif']?'Nonaktifkan':'Aktifkan'?></a> <a class="btn sm red" href="?hapus=<?=$r['id']?>" onclick="return confirm('Hapus anggota ini?')">Hapus</a></td></tr><?php endforeach;
if(!$rows) echo '<tr><td colspan=9 style="text-align:center;padding:30px;color:var(--m)">Belum ada anggota.</td></tr>'; ?></table></div>
<?php include 'inc/footer.php';
