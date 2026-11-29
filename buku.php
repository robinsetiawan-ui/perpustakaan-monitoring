<?php require 'config.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $nk=trim($_POST['no_klasifikasi']??'');if($nk==='')$nk=$_POST['ddc']??'';
 $balik='buku.php?'.(!empty($_POST['id'])?'edit='.(int)$_POST['id']:'tambah');
 if(!preg_match('/^\d{3}(\.\d{1,10})?$/',$nk)){atur_pesan('galat','Nomor klasifikasi belum valid. Pilih kelas DDC lalu lengkapi bila perlu, contoh: 899.221');header('Location: '.$balik);exit;}
 $d=[trim($_POST['kode']),$_POST['isbn'],$_POST['judul'],$_POST['pengarang'],trim($_POST['entri_pengarang'])?:null,$_POST['penerbit'],(int)$_POST['tahun'],$nk,DDC_KELAS[(int)$nk[0]],max(1,(int)$_POST['jumlah']),$_POST['lokasi'],$_POST['deskripsi']];
 try{
  if(!empty($_POST['id'])){$d[]=(int)$_POST['id'];$pdo->prepare("UPDATE buku SET kode=?,isbn=?,judul=?,pengarang=?,entri_pengarang=?,penerbit=?,tahun=?,no_klasifikasi=?,kategori=?,jumlah=?,lokasi=?,deskripsi=? WHERE id=?")->execute($d);}
  else $pdo->prepare("INSERT INTO buku(kode,isbn,judul,pengarang,entri_pengarang,penerbit,tahun,no_klasifikasi,kategori,jumlah,lokasi,deskripsi) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)")->execute($d);
  atur_pesan('sukses','Data buku berhasil disimpan.');
 }catch(PDOException $x){atur_pesan('galat','Gagal menyimpan: kode buku sudah dipakai.');header('Location: '.$balik);exit;}
 header('Location: buku.php');exit;}
if(isset($_GET['hapus'])){try{$pdo->prepare("DELETE FROM buku WHERE id=?")->execute([(int)$_GET['hapus']]);atur_pesan('sukses','Buku dihapus.');}catch(Exception $x){atur_pesan('galat','Buku masih punya riwayat peminjaman, tidak bisa dihapus.');}header('Location: buku.php');exit;}
$edit=null;$form=isset($_GET['tambah'])||isset($_GET['edit']);
if(isset($_GET['edit'])){$s=$pdo->prepare("SELECT * FROM buku WHERE id=?");$s->execute([(int)$_GET['edit']]);$edit=$s->fetch();}
$q=trim($_GET['q']??'');$kl=$_GET['kelas']??'';$w=['(judul LIKE ? OR pengarang LIKE ? OR kode LIKE ? OR no_klasifikasi LIKE ?)'];$p=array_fill(0,4,"%$q%");
if($kl!==''&&isset(DDC_KELAS[(int)$kl])){$w[]='no_klasifikasi LIKE ?';$p[]=(int)$kl.'%';}
$s=$pdo->prepare(SQL_BUKU." WHERE ".implode(' AND ',$w)." ORDER BY no_klasifikasi IS NULL, no_klasifikasi, judul");$s->execute($p);$rows=$s->fetchAll();
include 'inc/header.php'; $v=fn($k)=>e($edit[$k]??''); $pre=ddc_pilihan($edit['no_klasifikasi']??''); ?>
<?php if($form): ?><div class="card" style="margin-bottom:20px"><h3><?=$edit?'Ubah Buku':'Tambah Buku'?></h3><form method="post" class="grid" id="fbuku">
<input type="hidden" name="id" value="<?=$v('id')?>">
<div><label>NO</label><input name="kode" value="<?=$v('kode')?>" required></div>
<div><label>ISBN</label><input name="isbn" value="<?=$v('isbn')?>"></div>
<div><label>Judul</label><input name="judul" value="<?=$v('judul')?>" required></div>
<div><label>Pengarang</label><input name="pengarang" value="<?=$v('pengarang')?>" required></div>
<div><label>Entri pengarang untuk label (opsional)</label><input name="entri_pengarang" value="<?=$v('entri_pengarang')?>" placeholder="kosong = nama belakang"></div>
<div><label>Penerbit</label><input name="penerbit" value="<?=$v('penerbit')?>"></div>
<div><label>Tahun</label><input type="number" name="tahun" value="<?=$v('tahun')?>"></div>
<div><label>Kelas DDC</label><select name="ddc"><option value="">— pilih kelas DDC —</option>
<?php foreach(DDC_KELAS as $i=>$n): ?><optgroup label="<?=$i?>00 · <?=e($n)?>"><?php foreach(DDC as [$c,$t]) if($c[0]==(string)$i) echo '<option value="'.$c.'"'.($c===$pre?' selected':'').'>'.$c.' — '.e($t).'</option>'; ?></optgroup><?php endforeach; ?></select></div>
<div><label>Nomor Klasifikasi lengkap</label><input name="no_klasifikasi" value="<?=$v('no_klasifikasi')?>" placeholder="mis. 899.221" pattern="\d{3}(\.\d{1,10})?"></div>
<div><label>Jumlah Eksemplar</label><input type="number" min="1" name="jumlah" value="<?=$v('jumlah')?:1?>"></div>
<div><label>Lokasi Rak</label><input name="lokasi" value="<?=$v('lokasi')?>"></div>
<div style="grid-column:1/-1"><label>Sinopsis / Deskripsi</label><textarea name="deskripsi" rows="3"><?=$v('deskripsi')?></textarea></div>
<div style="grid-column:1/-1;display:flex;gap:16px;align-items:center"><div class="lbl" style="flex:none"><div class="l-no" id="pv1">-</div><div class="l-pg" id="pv2">-</div><div class="l-jd" id="pv3">-</div><div class="l-nm"><?=e(NAMA_PERPUSTAKAAN)?></div></div>
<small style="color:var(--m)">Pratinjau label buku (otomatis).<br>Pilih Kelas DDC lalu tambahkan angka rinci pada Nomor Klasifikasi, mis. 899 → 899.221.</small></div>
<div><button class="btn">Simpan</button> <a href="buku.php" class="btn gray">Batal</a></div></form></div>
<script>
const f=document.getElementById('fbuku');
function pv(){const g=n=>f.elements[n].value.trim();let a=g('entri_pengarang');
 if(!a)a=(g('pengarang').split(/\s*(?:,|;|&|\bdan\b)\s*/i)[0].split(/\s+/).pop()||'');
 a=a.replace(/[^\p{L}\p{N}]/gu,'').slice(0,3).toUpperCase();const m=g('judul').match(/[\p{L}\p{N}]/u);
 pv1.textContent=g('no_klasifikasi')||g('ddc')||'-';pv2.textContent=a||'-';pv3.textContent=m?m[0].toLowerCase():'-';}
f.addEventListener('input',pv);
f.elements.ddc.addEventListener('change',e=>{const n=f.elements.no_klasifikasi;if(e.target.value&&!n.value.startsWith(e.target.value))n.value=e.target.value;pv();});pv();
</script><?php endif; ?>
<form class="bar"><input name="q" placeholder="Cari judul / pengarang / kode / no. klasifikasi" value="<?=e($q)?>"><select name="kelas"><option value="">Semua kelas DDC</option><?php foreach(DDC_KELAS as $i=>$n) echo '<option value="'.$i.'" '.($kl!==''&&(int)$kl===$i?'selected':'').'>'.$i.'00 · '.e($n).'</option>'; ?></select><button class="btn">Cari</button><a href="?tambah" class="btn" style="margin-left:auto">+ Tambah Buku</a></form>
<div class="tw"><table><tr><th>NO</th><th>No. Klasifikasi</th><th>Judul</th><th>Pengarang</th><th>Kategori</th><th>Rak</th><th>Tersedia</th><th></th></tr>
<?php foreach($rows as $r): ?><tr><td><?=e($r['kode'])?></td><td><?=$r['no_klasifikasi']?'<span class="badge b">'.e($r['no_klasifikasi']).'</span>':'<span class="badge y">belum ada</span>'?></td><td><b><?=e($r['judul'])?></b></td><td><?=e($r['pengarang'])?></td><td><?=e($r['kategori'])?></td><td><?=e($r['lokasi'])?></td><td><?=$r['tersedia']?>/<?=$r['jumlah']?></td>
<td style="white-space:nowrap"><a class="btn sm" href="?edit=<?=$r['id']?>">Edit</a> <a class="btn sm gray" href="label.php?id=<?=$r['id']?>" title="Cetak label">🏷️</a> <a class="btn sm red" href="?hapus=<?=$r['id']?>" onclick="return confirm('Hapus buku ini?')">Hapus</a></td></tr><?php endforeach; ?></table></div>
<?php include 'inc/footer.php';
