<?php require 'config.php';
$q=trim($_GET['q']??'');$f=$_GET['f']??'semua';$kat=$_GET['kategori']??'';$ada=isset($_GET['ada']);$urut=$_GET['urut']??'judul';
$tampil=($_GET['tampil']??'grid')==='list'?'list':'grid';$hal=max(1,(int)($_GET['hal']??1));$per=12;
$w=['1=1'];$p=[];
if($q!==''){ if(in_array($f,['judul','pengarang','penerbit','kategori','isbn','no_klasifikasi'])){$w[]="$f LIKE ?";$p[]="%$q%";}
 else{$w[]="(judul LIKE ? OR pengarang LIKE ? OR penerbit LIKE ? OR kategori LIKE ? OR isbn LIKE ?)";for($i=0;$i<5;$i++)$p[]="%$q%";}}
if($kat!==''){$w[]="kategori=?";$p[]=$kat;}
if($ada)$w[]="tersedia>0";
$order=['judul'=>'judul','terbaru'=>'tahun DESC,judul','populer'=>'pop DESC,judul'][$urut]??'judul';
$base="SELECT b.*,b.jumlah-(SELECT COUNT(*) FROM peminjaman x WHERE x.buku_id=b.id AND x.tgl_kembali IS NULL) tersedia,(SELECT COUNT(*) FROM peminjaman x WHERE x.buku_id=b.id) pop FROM buku b";
$c=$pdo->prepare("SELECT COUNT(*) FROM ($base) t WHERE ".implode(' AND ',$w));$c->execute($p);$total=(int)$c->fetchColumn();
$s=$pdo->prepare("SELECT * FROM ($base) t WHERE ".implode(' AND ',$w)." ORDER BY $order LIMIT ".(($hal-1)*$per).",$per");$s->execute($p);$rows=$s->fetchAll();
$kats=$pdo->query("SELECT kategori,COUNT(*) n FROM buku WHERE kategori<>'' GROUP BY kategori ORDER BY 1")->fetchAll();
$halmax=max(1,ceil($total/$per));
function u($o){return '?'.http_build_query(array_merge($_GET,$o,['hal'=>$o['hal']??1]));}
include 'inc/header.php'; ?>
<?php
$aktif=[];
if($q!=='')$aktif[]=['Kata kunci: '.$q,u(['q'=>null])];
if($kat!=='')$aktif[]=['Kategori: '.$kat,u(['kategori'=>null])];
if($ada)$aktif[]=['Hanya yang tersedia',u(['ada'=>null])];
$reset='katalog.php?tampil='.$tampil;
?>
<form class="hero" method="get">
<h3>🔍 Cari koleksi perpustakaan</h3><p>Temukan buku berdasarkan judul, pengarang, penerbit, kategori, atau ISBN</p>
<div class="herobar"><select name="f"><?php foreach(['semua'=>'Semua Kolom','judul'=>'Judul','pengarang'=>'Pengarang','penerbit'=>'Penerbit','kategori'=>'Kategori','isbn'=>'ISBN','no_klasifikasi'=>'No. Klasifikasi'] as $k=>$l) echo '<option value="'.$k.'" '.($f==$k?'selected':'').'>'.$l.'</option>'; ?></select>
<input name="q" placeholder="Ketik judul, pengarang, atau ISBN..." value="<?=e($q)?>"><button class="btn">Cari</button></div>
<?php foreach(['kategori'=>$kat,'urut'=>$urut,'tampil'=>$tampil] as $k=>$vv) echo '<input type="hidden" name="'.$k.'" value="'.e($vv).'">'; if($ada) echo '<input type="hidden" name="ada" value="1">'; ?>
</form>
<div class="kwrap"><aside class="card filt">
<div class="fh"><b>Filter</b><?php if($aktif) echo '<a href="'.$reset.'">Reset</a>'; ?></div>
<h4>Kategori</h4><a href="<?=u(['kategori'=>null])?>" class="<?=$kat===''?'on':''?>">Semua kategori</a>
<?php foreach($kats as $k): ?><a href="<?=u(['kategori'=>$k['kategori']])?>" class="<?=$kat===$k['kategori']?'on':''?>"><?=e($k['kategori'])?><span><?=$k['n']?></span></a><?php endforeach; ?>
<h4>Ketersediaan</h4><a href="<?=$ada?u(['ada'=>null]):u(['ada'=>1])?>" class="<?=$ada?'on':''?>"><?=$ada?'✔ ':''?>Hanya yang tersedia</a>
<h4>Urutkan</h4><?php foreach(['judul'=>'Judul A-Z','terbaru'=>'Terbaru','populer'=>'Terpopuler'] as $k=>$l) echo '<a href="'.u(['urut'=>$k]).'" class="'.($urut==$k?'on':'').'">'.$l.'</a>'; ?>
</aside>
<section>
<div class="toolbar"><div><b><?=$total?></b> buku ditemukan</div>
<div class="seg"><a class="<?=$tampil=='grid'?'on':''?>" href="<?=u(['tampil'=>'grid'])?>">▦ Grid</a><a class="<?=$tampil=='list'?'on':''?>" href="<?=u(['tampil'=>'list'])?>">☰ List</a></div></div>
<?php if($aktif): ?><div class="fchips"><?php foreach($aktif as $a) echo '<a href="'.$a[1].'" title="Hapus filter">'.e($a[0]).' ✕</a>'; ?></div><?php endif; ?>
<div class="res <?=$tampil?>">
<?php foreach($rows as $r): ?>
<a class="item" href="katalog_detail.php?id=<?=$r['id']?>"><?=cover($r)?>
<div class="info"><span class="cat"><?=e($r['kategori'])?></span><h4><?=e($r['judul'])?></h4>
<div class="rows"><div>✍️ <?=e($r['pengarang'])?></div><div>🏢 <?=e($r['penerbit'])?> · <?=e($r['tahun'])?></div><div>📍 Rak <?=e($r['lokasi'])?></div></div>
<div class="foot"><span class="pill <?=$r['tersedia']?'ok':'no'?>"><?=$r['tersedia']?'Tersedia '.$r['tersedia'].'/'.$r['jumlah']:'Sedang dipinjam'?></span><span class="more">Lihat detail →</span></div></div></a>
<?php endforeach; ?></div>
<?php if(!$rows) echo '<div class="card" style="text-align:center;padding:40px">😕 Buku tidak ditemukan.<br><a href="'.$reset.'">Reset pencarian</a></div>'; ?>
<?php if($halmax>1): ?><div class="pg"><?php if($hal>1) echo '<a href="'.u(['hal'=>$hal-1]).'">‹</a>'; for($i=1;$i<=$halmax;$i++) echo '<a class="'.($i==$hal?'on':'').'" href="'.u(['hal'=>$i]).'">'.$i.'</a>'; if($hal<$halmax) echo '<a href="'.u(['hal'=>$hal+1]).'">›</a>'; ?></div><?php endif; ?>
</section></div>
<?php include 'inc/footer.php';
