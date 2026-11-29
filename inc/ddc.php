<?php
// Klasifikasi DDC (pilihan tetap). Edit daftar ini bila perpustakaan memakai pilihan lain.
// Format: ['kode', 'nama']. Digit pertama kode menentukan kelas utama (kategori buku).
const DDC_KELAS=['Karya Umum & Ilmu Komputer','Filsafat & Psikologi','Agama','Ilmu Sosial','Bahasa','Ilmu Murni (Sains)','Ilmu Terapan (Teknologi)','Kesenian & Olahraga','Kesusastraan','Geografi & Sejarah'];
const DDC=[
['000','Ilmu komputer, pengetahuan & sistem'],['005','Pemrograman, program & data komputer'],['010','Bibliografi'],['020','Ilmu perpustakaan & informasi'],['030','Ensiklopedia & buku acuan umum'],['050','Majalah, jurnal & terbitan berseri'],['060','Organisasi & museum'],['070','Media berita, jurnalisme & penerbitan'],['080','Kutipan umum'],['090','Manuskrip & buku langka'],
['100','Filsafat & psikologi (umum)'],['110','Metafisika'],['120','Epistemologi'],['130','Parapsikologi & okultisme'],['140','Aliran filsafat'],['150','Psikologi'],['160','Logika'],['170','Etika'],['180','Filsafat kuno & Timur'],['190','Filsafat Barat modern'],
['200','Agama (umum)'],['210','Filsafat & teori agama'],['220','Alkitab'],['230','Kekristenan & teologi Kristen'],['240','Moral & ibadah Kristen'],['250','Ordo & pelayanan Kristen'],['260','Teologi sosial & gereja Kristen'],['270','Sejarah gereja Kristen'],['280','Denominasi & sekte Kristen'],['290','Agama lain & perbandingan agama'],['297','Islam'],
['300','Ilmu sosial (umum)'],['310','Statistik'],['320','Ilmu politik'],['330','Ekonomi'],['340','Hukum'],['350','Administrasi publik & ilmu militer'],['360','Masalah & layanan sosial'],['370','Pendidikan'],['380','Perdagangan, komunikasi & transportasi'],['390','Adat istiadat, etiket & cerita rakyat'],
['400','Bahasa (umum)'],['410','Linguistik'],['420','Bahasa Inggris'],['430','Bahasa Jerman'],['440','Bahasa Prancis'],['450','Bahasa Italia & Rumania'],['460','Bahasa Spanyol & Portugis'],['470','Bahasa Latin'],['480','Bahasa Yunani'],['490','Bahasa-bahasa lain'],['499','Bahasa Indonesia & Austronesia'],
['500','Sains (umum)'],['510','Matematika'],['520','Astronomi'],['530','Fisika'],['540','Kimia'],['550','Ilmu bumi'],['560','Paleontologi'],['570','Biologi'],['580','Tumbuhan'],['590','Hewan'],
['600','Teknologi (umum)'],['610','Kedokteran & kesehatan'],['620','Teknik'],['630','Pertanian'],['640','Ekonomi rumah tangga & keluarga'],['650','Manajemen & hubungan masyarakat'],['660','Teknik kimia'],['670','Manufaktur'],['680','Manufaktur barang tertentu'],['690','Bangunan & konstruksi'],
['700','Seni (umum)'],['710','Seni lanskap & tata ruang'],['720','Arsitektur'],['730','Seni plastik & patung'],['740','Seni gambar & dekoratif'],['750','Seni lukis'],['760','Seni grafis'],['770','Fotografi & seni komputer'],['780','Musik'],['790','Seni rekreasi, pertunjukan & olahraga'],
['800','Sastra (umum)'],['810','Sastra Amerika'],['820','Sastra Inggris'],['830','Sastra Jerman'],['840','Sastra Prancis'],['850','Sastra Italia'],['860','Sastra Spanyol & Portugis'],['870','Sastra Latin'],['880','Sastra Yunani'],['890','Sastra bahasa lain'],['899','Sastra Indonesia & Austronesia'],
['900','Sejarah & geografi (umum)'],['910','Geografi & perjalanan'],['920','Biografi'],['930','Sejarah dunia kuno'],['940','Sejarah Eropa'],['950','Sejarah Asia'],['960','Sejarah Afrika'],['970','Sejarah Amerika Utara'],['980','Sejarah Amerika Selatan'],['990','Sejarah wilayah lain'],
];
function ddc_ada($kode){foreach(DDC as $d)if($d[0]===$kode)return true;return false;}
function ddc_pilihan($nk){if($nk==='')return '';$p=substr($nk,0,3);return ddc_ada($p)?$p:substr($nk,0,2).'0';}
// Tiga huruf pertama entri pengarang (default: nama belakang pengarang pertama)
function label_pengarang($r){$x=trim($r['entri_pengarang']??'');
 if($x===''){$a=preg_split('/\s*(?:,|;|&|\bdan\b)\s*/iu',trim($r['pengarang']??''))[0]??'';$w=preg_split('/\s+/u',trim($a));$x=end($w)?:'';}
 return mb_strtoupper(mb_substr(preg_replace('/[^\p{L}\p{N}]/u','',$x),0,3));}
// Huruf (atau angka) pertama judul, huruf kecil
function label_judul($r){return preg_match('/[\p{L}\p{N}]/u',$r['judul']??'',$m)?mb_strtolower($m[0]):'';}
function html_label($r){return '<div class="lbl"><div class="l-no">'.e($r['no_klasifikasi']).'</div><div class="l-pg">'.e(label_pengarang($r)).'</div><div class="l-jd">'.e(label_judul($r)).'</div><div class="l-nm">'.e(NAMA_PERPUSTAKAAN).'</div></div>';}
