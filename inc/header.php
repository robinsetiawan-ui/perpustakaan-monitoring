<?php
$grup=['Utama'=>['index'=>['Dashboard','🏠']],
'Koleksi & Layanan'=>['buku'=>['Data Buku','📚'],'anggota'=>['Data Anggota','👥'],'sirkulasi'=>['Sirkulasi','🔄'],'label'=>['Cetak Label','🏷️'],'katalog'=>['Katalog','🔍']],
'Monitoring Pengunjung'=>['monitoring'=>['Ringkasan','📊'],'buku_tamu'=>['Buku Tamu','📝'],'kunjungan'=>['Data Kunjungan','🚪'],'statistik'=>['Statistik','📈'],'laporan'=>['Laporan','🖨️']],
'Akun'=>['akun'=>['Akun Saya','⚙️'],'logout'=>['Keluar','↩️']]];
$cur=basename($_SERVER['SCRIPT_NAME'],'.php');$act=['katalog_detail'=>'katalog','data_contoh'=>'monitoring'][$cur]??$cur;
$judul=$judul_halaman??null;if(!$judul)foreach($grup as $g)if(isset($g[$act]))$judul=$g[$act][0];$judul=$judul??'Perpustakaan';
$mon=in_array($cur,['monitoring','kunjungan','statistik','laporan','akun','data_contoh']);$admin=admin_saat_ini();
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($judul)?> - Perpustakaan</title><style>:root{--p:#4f46e5;--p2:#7c3aed;--bg:#f4f5fa;--t:#1e2235;--m:#6b7280;--b:#e7e9f2;--ok:#059669;--no:#dc2626;--warn:#d97706}
*{box-sizing:border-box}
body{margin:0;font:14px/1.55 "Segoe UI",Inter,system-ui,sans-serif;background:var(--bg);color:var(--t);display:flex;min-height:100vh}
a{color:var(--p)}h2{margin:0 0 20px;font-size:24px}h3{margin:0 0 14px;font-size:16px}h4{margin:0}
/* sidebar */
.side{width:240px;flex:none;background:linear-gradient(180deg,#1e1b4b,#312e81);color:#fff;padding:22px 14px;position:sticky;top:0;height:100vh}
.side h1{font-size:18px;margin:0 10px 24px}.side a{display:flex;gap:12px;align-items:center;padding:11px 14px;color:#c7d2fe;text-decoration:none;border-radius:10px;margin-bottom:4px;transition:.15s}
.side a:hover{background:#ffffff1a;color:#fff}.side a.on{background:#fff;color:var(--p);font-weight:600;box-shadow:0 4px 12px #0003}
main{flex:1;padding:28px 34px;min-width:0;max-width:1280px}
/* komponen umum */
.card,.box{background:#fff;border-radius:16px;padding:20px;box-shadow:0 1px 2px #1e223514,0 4px 14px #1e22350a;border:1px solid var(--b)}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;margin-bottom:26px}
.stat{border-left:5px solid var(--p)}.stat small{color:var(--m)}.stat b{display:block;font-size:32px;line-height:1.2}
.stat.ok{border-color:var(--ok)}.stat.ok b{color:var(--ok)}.stat.org{border-color:var(--warn)}.stat.org b{color:var(--warn)}.stat.warn{border-color:var(--no)}.stat.warn b{color:var(--no)}.stat.blue b{color:var(--p)}
.tw{overflow-x:auto}
table{width:100%;border-collapse:separate;border-spacing:0;background:#fff;border-radius:14px;overflow:hidden;border:1px solid var(--b)}
.card table{border:0;border-radius:0}
th,td{padding:12px 14px;text-align:left;border-bottom:1px solid var(--b);vertical-align:middle}
th{background:#f8f9fd;font-size:11px;text-transform:uppercase;letter-spacing:.05em;color:var(--m);white-space:nowrap}
tbody tr:hover td,table tr:hover td{background:#fafbff}tr:last-child td{border-bottom:0}
tr.late td{background:#fff5f5}
.btn{display:inline-flex;align-items:center;gap:6px;background:var(--p);color:#fff;border:0;padding:9px 16px;border-radius:10px;cursor:pointer;text-decoration:none;font:600 13px inherit;transition:.15s}
.btn:hover{filter:brightness(1.1);transform:translateY(-1px)}.btn.red{background:var(--no)}.btn.gray{background:#8b90a3}.btn.green{background:var(--ok)}.btn.sm{padding:5px 11px;font-size:12px}.btn.block{width:100%;justify-content:center;padding:12px}
input,select,textarea{width:100%;padding:10px 12px;border:1px solid #d7daea;border-radius:10px;font:inherit;background:#fff;color:var(--t)}
input:focus,select:focus,textarea:focus{outline:0;border-color:var(--p);box-shadow:0 0 0 3px #4f46e522}
form.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}label{display:block;font-size:12px;font-weight:600;color:var(--m);margin-bottom:4px}
.stack{display:grid;gap:14px}
.bar{display:flex;gap:8px;margin-bottom:16px;align-items:center;flex-wrap:wrap}.bar input,.bar select{max-width:280px}
.badge,.pill{display:inline-block;padding:3px 10px;border-radius:99px;font-size:12px;font-weight:600;background:#d1fae5;color:#065f46;white-space:nowrap}
.badge.r,.pill.no{background:#fee2e2;color:#991b1b}.badge.y,.pill.warn{background:#fef3c7;color:#92400e}.badge.b{background:#e0e7ff;color:#3730a3}.pill.ok{background:#d1fae5;color:#065f46}
.alert{padding:12px 16px;border-radius:12px;margin-bottom:16px;font-weight:500}.alert.err{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}.alert.info{background:#eef2ff;color:#3730a3;font-size:13px;margin:16px 0 0}
.sub{display:block;color:var(--m);font-size:12px}
/* tabs & sirkulasi */
.tabs{display:inline-flex;gap:4px;background:#e9ebf5;padding:5px;border-radius:12px;margin-bottom:20px}
.tabs a{padding:9px 20px;text-decoration:none;color:var(--m);border-radius:9px;font-weight:600}.tabs a.on{background:#fff;color:var(--p);box-shadow:0 2px 6px #0001}
.mini{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:20px}
.mini .m{display:flex;gap:14px;align-items:center;background:#fff;border:1px solid var(--b);border-radius:14px;padding:14px 18px}.mini .m>span{font-size:26px;width:46px;height:46px;border-radius:12px;background:#eef2ff;display:grid;place-items:center}
.mini .m b{display:block;font-size:22px;line-height:1.1}.mini .m small{color:var(--m)}.mini .m.red>span{background:#fee2e2}.mini .m.amb>span{background:#fef3c7}
.split{display:grid;grid-template-columns:340px 1fr;gap:20px;align-items:start}@media(max-width:1000px){.split{grid-template-columns:1fr}}
.who{display:flex;align-items:center;gap:10px}.av{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--p),var(--p2));color:#fff;display:grid;place-items:center;font-size:12px;font-weight:700;flex:none}
.head{display:flex;align-items:center;gap:12px;margin-bottom:14px;flex-wrap:wrap}.head h3{margin:0}.head input{max-width:260px;margin-left:auto}
/* katalog */
.hero{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;border-radius:18px;padding:26px 28px;margin-bottom:22px}
.hero h3{font-size:20px;margin:0 0 4px}.hero p{margin:0 0 16px;opacity:.85}
.herobar{display:flex;gap:8px;background:#fff;padding:6px;border-radius:14px;box-shadow:0 8px 24px #0003}.herobar input,.herobar select{border:0;box-shadow:none!important}.herobar select{width:150px;flex:none;background:#f4f5fa}.herobar .btn{flex:none}
.kwrap{display:grid;grid-template-columns:240px 1fr;gap:22px;align-items:start}@media(max-width:900px){.kwrap{grid-template-columns:1fr}}
.filt{position:sticky;top:20px;padding:16px}.filt h4{margin:16px 0 6px;font-size:11px;text-transform:uppercase;letter-spacing:.06em;color:var(--m)}.filt h4:first-child{margin-top:0}
.filt a{display:flex;justify-content:space-between;gap:8px;padding:7px 10px;color:var(--t);text-decoration:none;border-radius:8px}.filt a:hover{background:#f4f5fa}.filt a.on{background:#eef2ff;color:var(--p);font-weight:600}.filt a span{color:var(--m);font-size:12px}
.toolbar{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;flex-wrap:wrap}
.seg{display:flex;background:#e9ebf5;border-radius:10px;padding:3px}.seg a{padding:5px 12px;border-radius:8px;text-decoration:none;color:var(--m);font-weight:600}.seg a.on{background:#fff;color:var(--p)}
.res.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:18px}
.res.list{display:flex;flex-direction:column;gap:12px}
.item{display:flex;flex-direction:column;gap:12px;background:#fff;border:1px solid var(--b);border-radius:16px;padding:14px;text-decoration:none;color:var(--t);transition:.18s}
.item:hover{transform:translateY(-4px);box-shadow:0 12px 28px #1e223524;border-color:#c7cbe8}
.info{display:flex;flex-direction:column;gap:6px;flex:1;min-width:0}
.info h4{font-size:14.5px;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;word-break:break-word}
.info .au{margin:0;color:var(--m);font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.chips{display:flex;gap:6px;flex-wrap:wrap}.chips span{background:#f1f2f9;color:#4b5068;font-size:11.5px;padding:2px 9px;border-radius:6px}
.info .pill{align-self:flex-start;margin-top:auto}
.res.list .item{flex-direction:row;align-items:center}.res.list .cover{width:84px;flex:none}
.cover{--h:230;position:relative;aspect-ratio:2/3;border-radius:5px 12px 12px 5px;background:linear-gradient(150deg,hsl(var(--h) 62% 46%),hsl(calc(var(--h) + 45) 66% 28%));color:#fff;overflow:hidden;display:flex;flex-direction:column;justify-content:flex-end;padding:10px 10px 10px 16px;box-shadow:inset 7px 0 0 #00000030,0 6px 14px #0003}
.cover .ini{position:absolute;top:50%;left:55%;transform:translate(-50%,-55%);font:700 64px/1 Georgia,serif;opacity:.28}
.cover small{position:relative;font-size:9.5px;letter-spacing:.1em;text-transform:uppercase;opacity:.9;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cover.big .ini{font-size:110px}.cover.big small{font-size:12px}
.res.list .cover .ini{font-size:36px}
.pg{display:flex;gap:6px;margin-top:22px;flex-wrap:wrap;justify-content:center}.pg a{min-width:36px;text-align:center;padding:7px 12px;background:#fff;border:1px solid var(--b);border-radius:9px;text-decoration:none;color:var(--t)}.pg a.on{background:var(--p);color:#fff;border-color:var(--p)}
.det{display:grid;grid-template-columns:240px 1fr;gap:28px}.det .cover{width:100%}@media(max-width:700px){.det{grid-template-columns:1fr}.det .cover{max-width:220px}}
.meta{border:0!important;background:none!important}.meta td{border:0;padding:6px 8px;background:none!important}.meta td:first-child{color:var(--m);width:140px}
.crumb{font-size:13px;color:var(--m);margin-bottom:14px}.crumb a{text-decoration:none}
/* label */
.labels{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.lbl{border:1px dashed #333;padding:8px;text-align:center;background:#fff;font-size:12px}.lbl b{display:block;font-size:20px;letter-spacing:2px}
@media print{.side,.noprint,h2{display:none}body{background:#fff}main{padding:0}}
@media(max-width:800px){body{flex-direction:column}.side{width:100%;height:auto;position:static}main{padding:18px}}
.info .pill{margin-top:0}
.cat{font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--p)}
.rows{display:grid;gap:3px;font-size:13px;color:#4b5068}.rows div{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.foot{margin-top:auto;padding-top:8px;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}.more{font-size:12px;color:var(--p);font-weight:600}
.fh{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;font-size:15px}.fh a{display:inline;padding:0;font-size:12px;color:var(--no)}.fh a:hover{background:none;text-decoration:underline}
.fchips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}.fchips a{background:#eef2ff;color:var(--p);padding:4px 12px;border-radius:99px;text-decoration:none;font-size:12.5px;font-weight:600}.fchips a:hover{background:#e0e7ff}
.grp{font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:#9aa0e8;margin:18px 12px 6px}.me{margin:-14px 10px 6px;font-size:12px;color:#a5b4fc}.side{overflow-y:auto}
.pesan{padding:12px 16px;border-radius:12px;margin-bottom:16px;font-weight:500}.pesan-sukses{background:#d1fae5;color:#065f46}.pesan-galat{background:#fee2e2;color:#991b1b}.pesan-info{background:#eef2ff;color:#3730a3}
.mon{max-width:100%}
:root{
    --kertas:       #f6f4ef;
    --putih:        #ffffff;
    --tinta:        #1d2733;
    --tinta-redup:  #5d6b7a;
    --garis:        #e2ddd2;
    --sisi:         #1b2a41;
    --sisi-teks:    #c9d3e0;
    --aksen: #4f46e5;
    --aksen-gelap: #4338ca;
    --aksen-muda: #eef2ff;
    --kuning:       #c98a1b;
    --merah:        #b83b3b;
    --merah-muda:   #fbeaea;
    --hijau-muda:   #e6f4ea;
    --kuning-muda:  #fdf3dc;
    --bayangan:     0 1px 2px rgba(27, 42, 65, .06), 0 4px 14px rgba(27, 42, 65, .06);
    --jari:         10px;
}
.mon h1,.mon h2,.mon h3{  font-weight: 700; margin: 0; }
.mon h1{ font-size: 1.6rem; }
.mon h2{ font-size: 1.15rem; margin-bottom: 14px; }
.mon h3{ font-size: 1rem; margin-bottom: 10px; }
.mon a{ color: var(--aksen-gelap); }
.mon small{ color: var(--tinta-redup); }
.mon .kartu{
    background: var(--putih);
    border: 1px solid var(--garis);
    border-radius: var(--jari);
    padding: 20px;
    box-shadow: var(--bayangan);
    margin-bottom: 20px;
}
.mon .kartu > h2:first-child{ margin-top: 0; }
.mon .grid{ display: grid; gap: 20px; }
.mon .grid-2{ grid-template-columns: repeat(2, minmax(0, 1fr)); }
.mon .grid-3{ grid-template-columns: repeat(3, minmax(0, 1fr)); }
.mon .grid-4{ grid-template-columns: repeat(4, minmax(0, 1fr)); }
.mon .grid-2-1{ grid-template-columns: 2fr 1fr; }
.mon .grid .kartu{ margin-bottom: 0; }
.mon .grid{ margin-bottom: 20px; }
.mon .kartu-angka{ position: relative; overflow: hidden; }
.mon .kartu-angka::before{
    content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: var(--aksen);
}
.mon .kartu-angka.kuning::before{ background: var(--kuning); }
.mon .kartu-angka.biru::before{ background: #2f5d9e; }
.mon .kartu-angka.merah::before{ background: var(--merah); }
.mon .kartu-angka .judul{ color: var(--tinta-redup); font-size: .85rem; text-transform: uppercase; letter-spacing: .04em; }
.mon .kartu-angka .angka{  font-size: 2.1rem; font-weight: 700; line-height: 1.15; margin-top: 4px; }
.mon .kartu-angka .ket{ color: var(--tinta-redup); font-size: .85rem; }
.mon .tombol{
    display: inline-block; cursor: pointer;
    padding: 9px 16px; border-radius: 8px; border: 1px solid var(--aksen);
    background: var(--aksen); color: #fff; font: inherit; font-weight: 600;
    text-decoration: none; line-height: 1.2;
}
.mon .tombol:hover{ background: var(--aksen-gelap); border-color: var(--aksen-gelap); }
.mon .tombol-garis{ background: transparent; color: inherit; border-color: currentColor; }
.mon .tombol-garis:hover{ background: rgba(255, 255, 255, .12); border-color: currentColor; }
.mon .tombol-bahaya{ background: var(--merah); border-color: var(--merah); }
.mon .tombol-bahaya:hover{ background: #962e2e; border-color: #962e2e; }
.mon .tombol-kecil{ padding: 5px 10px; font-size: .85rem; }
.mon .tombol-abu{ background: #eceae3; color: var(--tinta); border-color: var(--garis); }
.mon .tombol-abu:hover{ background: #e1ded4; border-color: var(--garis); }
.mon .tombol-lebar{ width: 100%; padding: 12px; font-size: 1rem; }
.mon .form-grup{ margin-bottom: 14px; }
.mon .form-grup label{ display: block; font-weight: 600; margin-bottom: 5px; font-size: .9rem; }
.mon .form-grup .bantuan{ font-size: .8rem; color: var(--tinta-redup); margin-top: 4px; }
.mon input[type=text],.mon input[type=password],.mon input[type=date],.mon input[type=search],.mon input[type=tel],.mon select,.mon textarea{
    width: 100%; padding: 9px 11px; font: inherit; color: var(--tinta);
    background: #fff; border: 1px solid #cfc9bb; border-radius: 8px;
}
.mon input:focus,.mon select:focus,.mon textarea:focus{
    outline: 2px solid var(--aksen-muda); border-color: var(--aksen);
}
.mon .form-baris{ display: grid; gap: 14px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
.mon .filter{
    display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;
}
.mon .filter .form-grup{ margin-bottom: 0; flex: 1 1 160px; }
.mon .filter .form-grup.sempit{ flex: 0 0 auto; }
.mon .gulung{ overflow-x: auto; }
.mon table.tabel{ width: 100%; border-collapse: collapse; font-size: .92rem; }
.mon .tabel th,.mon .tabel td{ padding: 10px 12px; text-align: left; border-bottom: 1px solid var(--garis); vertical-align: middle; }
.mon .tabel th{
    background: #faf8f3; font-size: .78rem; text-transform: uppercase;
    letter-spacing: .04em; color: var(--tinta-redup); white-space: nowrap;
}
.mon .tabel tbody tr:hover{ background: #fcfbf8; }
.mon .tabel .kanan{ text-align: right; }
.mon .tabel .tengah{ text-align: center; }
.mon .tabel .aksi{ white-space: nowrap; }
.mon .tabel .aksi form{ display: inline; }
.mon .tabel tfoot td{ font-weight: 700; background: #faf8f3; }
.mon .lencana{
    display: inline-block; padding: 2px 9px; border-radius: 999px;
    font-size: .76rem; font-weight: 600; background: #eceae3; color: var(--tinta);
}
.mon .lencana-hijau{ background: var(--hijau-muda); color: #1d6b3a; }
.mon .lencana-kuning{ background: var(--kuning-muda); color: #8a5a0a; }
.mon .lencana-merah{ background: var(--merah-muda); color: var(--merah); }
.mon .lencana-biru{ background: #e4ecf8; color: #264f8c; }
.mon .pesan{ padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; border: 1px solid; }
.mon .pesan-sukses{ background: var(--hijau-muda); border-color: #bfe0c8; color: #1d6b3a; }
.mon .pesan-galat{ background: var(--merah-muda); border-color: #efc3c3; color: var(--merah); }
.mon .pesan-info{ background: var(--kuning-muda); border-color: #efd9a4; color: #8a5a0a; }
.mon .kosong{ color: var(--tinta-redup); text-align: center; padding: 24px 0; margin: 0; }
.mon .paginasi{ display: flex; gap: 6px; flex-wrap: wrap; margin-top: 16px; }
.mon .paginasi a,.mon .paginasi span{
    padding: 6px 12px; border-radius: 8px; border: 1px solid var(--garis);
    background: #fff; text-decoration: none; font-size: .88rem;
}
.mon .paginasi a:hover{ background: var(--aksen-muda); }
.mon .paginasi a.aktif{ background: var(--aksen); color: #fff; border-color: var(--aksen); }
.mon .paginasi .mati{ color: #aaa; background: transparent; }
.mon .grafik-kolom{ display: flex; align-items: stretch; gap: 5px; height: 240px; padding-top: 6px; }
.mon .kolom{ flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: center; }
.mon .kolom-nilai{ font-size: .72rem; color: var(--tinta-redup); height: 16px; line-height: 16px; }
.mon .kolom-batang{ flex: 1; width: 100%; display: flex; align-items: flex-end; }
.mon .kolom-isi{ width: 100%; background: var(--aksen); border-radius: 4px 4px 0 0; min-height: 0; transition: background .15s; }
.mon .kolom:hover .kolom-isi{ background: var(--kuning); }
.mon .kolom-label{ font-size: .7rem; color: var(--tinta-redup); margin-top: 5px; white-space: nowrap; overflow: hidden; text-overflow: clip; max-width: 100%; }
.mon .baris-batang{ display: grid; grid-template-columns: 150px 1fr 110px; gap: 10px; align-items: center; margin-bottom: 9px; }
.mon .batang-label{ font-size: .9rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.mon .batang-jalur{ background: #eeebe3; border-radius: 999px; height: 14px; overflow: hidden; }
.mon .batang-isi{ height: 100%; background: var(--aksen); border-radius: 999px; }
.mon .batang-nilai{ font-size: .88rem; text-align: right; font-variant-numeric: tabular-nums; }
.mon .halaman-tengah{
    min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px;
    background:
        radial-gradient(circle at 15% 20%, rgba(31, 122, 109, .13), transparent 45%),
        radial-gradient(circle at 85% 80%, rgba(201, 138, 27, .12), transparent 45%),
        var(--kertas);
}
.mon .kotak-tengah{
    width: 100%; max-width: 440px; background: #fff; border: 1px solid var(--garis);
    border-radius: 14px; padding: 32px; box-shadow: 0 10px 40px rgba(27, 42, 65, .12);
}
.mon .kotak-lebar{ max-width: 560px; }
.mon .kotak-tengah .logo{ font-size: 2.4rem; text-align: center; }
.mon .kotak-tengah h1{ text-align: center; margin: 4px 0 4px; }
.mon .kotak-tengah .subjudul{ text-align: center; color: var(--tinta-redup); margin: 0 0 22px; }
.mon .tautan-bawah{ text-align: center; margin-top: 18px; font-size: .88rem; }
.mon .tab-pilihan{ display: flex; gap: 6px; margin-bottom: 18px; background: #f1eee6; padding: 5px; border-radius: 10px; }
.mon .tab-pilihan a{
    flex: 1; text-align: center; padding: 8px; border-radius: 7px; text-decoration: none;
    color: var(--tinta-redup); font-weight: 600; font-size: .92rem;
}
.mon .tab-pilihan a.aktif{ background: #fff; color: var(--aksen-gelap); box-shadow: 0 1px 3px rgba(0, 0, 0, .1); }
.mon .hasil-checkin{ text-align: center; padding: 6px 0 2px; }
.mon .hasil-checkin .besar{ font-size: 2.6rem; }
.mon .hasil-checkin .nama{  font-size: 1.3rem; font-weight: 700; }
@media (max-width: 1000px){.mon .grid-4{ grid-template-columns: repeat(2, minmax(0, 1fr)); }
.mon .grid-3,.mon .grid-2-1{ grid-template-columns: 1fr; }}
@media (max-width: 760px){.mon .grid-2,.mon .grid-4{ grid-template-columns: 1fr; }
.mon .form-baris{ grid-template-columns: 1fr; }
.mon .baris-batang{ grid-template-columns: 100px 1fr 90px; }
.mon .grafik-kolom{ gap: 2px; }
.mon .kolom-label{ font-size: .6rem; }}
@media print{.mon .tidak-dicetak,.mon .paginasi{ display: none !important; }
.mon .kartu{ box-shadow: none; border: none; padding: 0; }
.mon .kop-cetak{ display: block !important; }}
.mon .kop-cetak{ display: none; text-align: center; margin-bottom: 16px; border-bottom: 2px solid #000; padding-bottom: 10px; }
.mon .kop-cetak h2{ margin: 0; }
/* Label buku (ukuran dapat diubah di width/height) */
.labels{display:flex;flex-wrap:wrap;gap:8px}
.lbl{box-sizing:border-box;width:4cm;height:5cm;border:1px dashed #888;background:#fff;color:#000;display:flex;flex-direction:column;align-items:center;text-align:center;font-family:Arial,Helvetica,sans-serif;overflow:hidden;padding:0;font-size:inherit;letter-spacing:0}
.l-no{margin-top:4mm;font-size:14pt;font-weight:700;line-height:1.1}.l-pg{margin-top:2.5mm;font-size:16pt;font-weight:700;letter-spacing:1px;line-height:1.1}.l-jd{margin-top:1mm;font-size:16pt;font-weight:700;line-height:1.1}
.l-nm{margin-top:auto;width:100%;border-top:1px solid #000;padding:1.5mm 1mm;font-size:6.5pt;font-weight:700;text-transform:uppercase;line-height:1.2}
@media print{@page{margin:8mm}.labels{gap:0}.lbl{border:.5pt solid #000;break-inside:avoid}}
</style></head><body>
<aside class="side"><h1>📖 Perpustakaan</h1><div class="me">👤 <?=e($admin['nama']?:$admin['pengguna'])?></div><nav>
<?php foreach($grup as $nm=>$items): ?><div class="grp"><?=e($nm)?></div>
<?php foreach($items as $f=>$m): ?><a href="<?=$f?>.php" class="<?=$act==$f?'on':''?>"<?=$f=='buku_tamu'?' target="_blank"':''?>><span><?=$m[1]?></span><?=$m[0]?></a><?php endforeach; endforeach; ?>
</nav></aside><main><h2><?=e($judul)?></h2><?=tampilkan_pesan()?><?=$mon?'<div class="mon">':''?>
