<?php
/**
 * statistik.php
 * Analisis kunjungan: tren harian/bulanan, jam sibuk, hari sibuk, tujuan, jenis pengunjung,
 * fakultas/instansi, jenis kelamin anggota, dan pengunjung paling rajin.
 */

require_once __DIR__ . '/config.php';
wajib_login();

$pdo = ambil_koneksi();

[$dari, $sampai] = ambil_rentang_tanggal(date('Y-m-d', strtotime('-29 days')), date('Y-m-d'));
[$mulai, $akhir] = batas_waktu($dari, $sampai);
$param = [$mulai, $akhir];

/** Menjalankan query dan mengembalikan daftar pasangan [label, jumlah]. */
function ambil_pasangan(string $sql, array $param): array
{
    $perintah = ambil_koneksi()->prepare($sql);
    $perintah->execute($param);
    return array_map(static fn($baris) => [(string) $baris['label'], (int) $baris['jml']], $perintah->fetchAll());
}

$jumlah_hari = (int) round((strtotime($sampai) - strtotime($dari)) / 86400) + 1;

// ---------- Angka ringkasan ----------
$total_kunjungan = (int) nilai_tunggal('SELECT COUNT(*) FROM kunjungan WHERE waktu_masuk >= ? AND waktu_masuk < ?', $param);
$pengunjung_unik = (int) nilai_tunggal(
    'SELECT COUNT(DISTINCT anggota_id) FROM kunjungan WHERE waktu_masuk >= ? AND waktu_masuk < ? AND anggota_id IS NOT NULL',
    $param
);
$rata_durasi = (float) nilai_tunggal(
    'SELECT AVG(TIMESTAMPDIFF(MINUTE, waktu_masuk, waktu_keluar)) FROM kunjungan
      WHERE waktu_masuk >= ? AND waktu_masuk < ? AND waktu_keluar IS NOT NULL',
    $param
);
$rata_per_hari = $jumlah_hari > 0 ? $total_kunjungan / $jumlah_hari : 0;

// ---------- Tren: per hari (rentang pendek) atau per bulan (rentang panjang) ----------
if ($jumlah_hari <= 62) {
    $judul_tren = 'Kunjungan per hari';
    $mentah     = array_column(ambil_pasangan(
        'SELECT DATE(waktu_masuk) AS label, COUNT(*) AS jml FROM kunjungan
          WHERE waktu_masuk >= ? AND waktu_masuk < ? GROUP BY DATE(waktu_masuk)', $param
    ), 1, 0);

    $data_tren = [];
    for ($t = strtotime($dari); $t <= strtotime($sampai); $t = strtotime('+1 day', $t)) {
        $kunci       = date('Y-m-d', $t);
        $data_tren[] = [date('j', $t), $mentah[$kunci] ?? 0];
    }
} else {
    $judul_tren = 'Kunjungan per bulan';
    $mentah     = array_column(ambil_pasangan(
        "SELECT DATE_FORMAT(waktu_masuk, '%Y-%m') AS label, COUNT(*) AS jml FROM kunjungan
          WHERE waktu_masuk >= ? AND waktu_masuk < ? GROUP BY DATE_FORMAT(waktu_masuk, '%Y-%m')", $param
    ), 1, 0);

    $data_tren = [];
    $bulan     = strtotime(date('Y-m-01', strtotime($dari)));
    while ($bulan <= strtotime($sampai)) {
        $data_tren[] = [
            substr(NAMA_BULAN[(int) date('n', $bulan)], 0, 3) . ' ' . date('y', $bulan),
            $mentah[date('Y-m', $bulan)] ?? 0,
        ];
        $bulan = strtotime('+1 month', $bulan);
    }
}

// ---------- Jam sibuk ----------
$per_jam = array_column(ambil_pasangan(
    'SELECT HOUR(waktu_masuk) AS label, COUNT(*) AS jml FROM kunjungan
      WHERE waktu_masuk >= ? AND waktu_masuk < ? GROUP BY HOUR(waktu_masuk)', $param
), 1, 0);

$jam_awal  = $per_jam ? min(7, (int) min(array_keys($per_jam))) : 7;
$jam_akhir = $per_jam ? max(17, (int) max(array_keys($per_jam))) : 17;
$data_jam  = [];
for ($jam = $jam_awal; $jam <= $jam_akhir; $jam++) {
    $data_jam[] = [sprintf('%02d', $jam), $per_jam[$jam] ?? 0];
}
$jam_tersibuk = $per_jam ? (int) array_search(max($per_jam), $per_jam) : null;

// ---------- Hari dalam minggu ----------
$per_hari_minggu = array_column(ambil_pasangan(
    'SELECT WEEKDAY(waktu_masuk) AS label, COUNT(*) AS jml FROM kunjungan
      WHERE waktu_masuk >= ? AND waktu_masuk < ? GROUP BY WEEKDAY(waktu_masuk)', $param
), 1, 0);

$data_hari_minggu = [];
for ($i = 0; $i <= 6; $i++) {
    $data_hari_minggu[] = [NAMA_HARI[$i + 1], $per_hari_minggu[$i] ?? 0];
}
$hari_tersibuk = $per_hari_minggu ? NAMA_HARI[(int) array_search(max($per_hari_minggu), $per_hari_minggu) + 1] : null;

// ---------- Kategori ----------
$data_tujuan = data_tujuan_gabungan($mulai, $akhir);   // buku tamu + sirkulasi

$stmt_buku = $pdo->prepare(
    'SELECT b.judul, b.pengarang, b.kategori, COUNT(*) AS jml
       FROM peminjaman p JOIN buku b ON b.id = p.buku_id
      WHERE p.tgl_pinjam >= DATE(?) AND p.tgl_pinjam < DATE(?)
      GROUP BY b.id, b.judul, b.pengarang, b.kategori
      ORDER BY jml DESC, b.judul ASC LIMIT 10'
);
$stmt_buku->execute($param);
$buku_populer = $stmt_buku->fetchAll();

$data_jenis = array_map(
    static fn($b) => [DAFTAR_JENIS_PENGUNJUNG[$b[0]] ?? $b[0], $b[1]],
    ambil_pasangan(
        'SELECT jenis_pengunjung AS label, COUNT(*) AS jml FROM kunjungan
          WHERE waktu_masuk >= ? AND waktu_masuk < ? GROUP BY jenis_pengunjung ORDER BY jml DESC', $param
    )
);

$data_instansi = ambil_pasangan(
    "SELECT asal_instansi AS label, COUNT(*) AS jml FROM kunjungan
      WHERE waktu_masuk >= ? AND waktu_masuk < ? AND asal_instansi IS NOT NULL AND asal_instansi <> ''
      GROUP BY asal_instansi ORDER BY jml DESC LIMIT 10", $param
);

$nama_kelamin = ['L' => 'Laki-laki', 'P' => 'Perempuan'];
$data_kelamin = array_map(
    static fn($b) => [$nama_kelamin[$b[0]] ?? 'Tidak diketahui / tamu', $b[1]],
    ambil_pasangan(
        "SELECT COALESCE(a.jenis_kelamin, '-') AS label, COUNT(*) AS jml
           FROM kunjungan k LEFT JOIN anggota a ON a.id = k.anggota_id
          WHERE k.waktu_masuk >= ? AND k.waktu_masuk < ?
          GROUP BY COALESCE(a.jenis_kelamin, '-') ORDER BY jml DESC", $param
    )
);

$pengunjung_rajin = ambil_pasangan(
    'SELECT MAX(nama_pengunjung) AS label, COUNT(*) AS jml FROM kunjungan
      WHERE waktu_masuk >= ? AND waktu_masuk < ? AND anggota_id IS NOT NULL
      GROUP BY anggota_id ORDER BY jml DESC, label ASC LIMIT 10', $param
);

$judul_halaman = 'Statistik Kunjungan';
$menu_aktif    = 'statistik.php';
require __DIR__ . '/inc/header.php';
?>

<div class="kartu">
    <form method="get" class="filter">
        <div class="form-grup">
            <label for="dari">Dari tanggal</label>
            <input type="date" id="dari" name="dari" value="<?= h($dari) ?>">
        </div>
        <div class="form-grup">
            <label for="sampai">Sampai tanggal</label>
            <input type="date" id="sampai" name="sampai" value="<?= h($sampai) ?>">
        </div>
        <div class="form-grup sempit">
            <button type="submit" class="tombol">Tampilkan</button>
            <a href="?dari=<?= h(date('Y-m-d', strtotime('-6 days'))) ?>&sampai=<?= h(date('Y-m-d')) ?>" class="tombol tombol-abu">7 hari</a>
            <a href="?dari=<?= h(date('Y-m-01')) ?>&sampai=<?= h(date('Y-m-d')) ?>" class="tombol tombol-abu">Bulan ini</a>
            <a href="?dari=<?= h(date('Y-01-01')) ?>&sampai=<?= h(date('Y-m-d')) ?>" class="tombol tombol-abu">Tahun ini</a>
        </div>
    </form>
</div>

<div class="grid grid-4">
    <div class="kartu kartu-angka">
        <div class="judul">Total kunjungan</div>
        <div class="angka"><?= angka($total_kunjungan) ?></div>
        <div class="ket"><?= angka($jumlah_hari) ?> hari dipilih</div>
    </div>
    <div class="kartu kartu-angka kuning">
        <div class="judul">Rata-rata per hari</div>
        <div class="angka"><?= angka($rata_per_hari, 1) ?></div>
        <div class="ket">kunjungan</div>
    </div>
    <div class="kartu kartu-angka biru">
        <div class="judul">Anggota berbeda</div>
        <div class="angka"><?= angka($pengunjung_unik) ?></div>
        <div class="ket">pernah berkunjung</div>
    </div>
    <div class="kartu kartu-angka merah">
        <div class="judul">Rata-rata durasi</div>
        <div class="angka" style="font-size:1.5rem"><?= h(format_durasi($rata_durasi > 0 ? (int) round($rata_durasi) : null)) ?></div>
        <div class="ket">per kunjungan selesai</div>
    </div>
</div>

<div class="kartu">
    <h2><?= h($judul_tren) ?> <small>(<?= h(format_tanggal($dari)) ?> &ndash; <?= h(format_tanggal($sampai)) ?>)</small></h2>
    <?= grafik_kolom($data_tren) ?>
</div>

<div class="grid grid-2">
    <div class="kartu">
        <h2>Jam sibuk
            <?php if ($jam_tersibuk !== null): ?>
                <small>&middot; tersibuk pukul <?= sprintf('%02d.00', $jam_tersibuk) ?></small>
            <?php endif; ?>
        </h2>
        <?= grafik_kolom($data_jam) ?>
    </div>
    <div class="kartu">
        <h2>Hari dalam seminggu
            <?php if ($hari_tersibuk): ?>
                <small>&middot; tersibuk hari <?= h($hari_tersibuk) ?></small>
            <?php endif; ?>
        </h2>
        <?= grafik_kolom($data_hari_minggu) ?>
    </div>
</div>

<div class="grid grid-2">
    <div class="kartu">
        <h2>Tujuan kunjungan</h2>
        <?= grafik_batang($data_tujuan) ?>
        <p class="bantuan" style="margin-top:10px">Membaca, Diskusi, dan Lainnya dari buku tamu; Meminjam dan Mengembalikan dihitung otomatis dari transaksi Sirkulasi.</p>
    </div>
    <div class="kartu">
        <h2>Jenis pengunjung</h2>
        <?= grafik_batang($data_jenis) ?>
    </div>
</div>

<div class="grid grid-2">
    <div class="kartu">
        <h2>Fakultas / instansi terbanyak</h2>
        <?= grafik_batang($data_instansi) ?>
    </div>
    <div class="kartu">
        <h2>Jenis kelamin</h2>
        <?= grafik_batang($data_kelamin) ?>
    </div>
</div>

<div class="kartu">
    <h2>10 buku paling sering dipinjam</h2>
    <?php if (!$buku_populer): ?>
        <p class="kosong">Belum ada peminjaman pada periode ini.</p>
    <?php else: ?>
        <div class="gulung">
            <table class="tabel">
                <thead><tr><th class="tengah">#</th><th>Judul</th><th>Pengarang</th><th>Kategori</th><th class="kanan">Dipinjam</th></tr></thead>
                <tbody>
                <?php foreach ($buku_populer as $urutan => $bk): ?>
                    <tr>
                        <td class="tengah"><?= $urutan + 1 ?></td>
                        <td><strong><?= h($bk['judul']) ?></strong></td>
                        <td><?= h($bk['pengarang']) ?></td>
                        <td><?= h($bk['kategori']) ?></td>
                        <td class="kanan"><?= angka((int) $bk['jml']) ?>&times;</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="kartu">
    <h2>10 anggota paling sering berkunjung</h2>
    <?php if (!$pengunjung_rajin): ?>
        <p class="kosong">Belum ada data.</p>
    <?php else: ?>
        <div class="gulung">
            <table class="tabel">
                <thead><tr><th class="tengah">#</th><th>Nama</th><th class="kanan">Jumlah kunjungan</th></tr></thead>
                <tbody>
                <?php foreach ($pengunjung_rajin as $urutan => [$nama, $jumlah]): ?>
                    <tr>
                        <td class="tengah"><?= $urutan + 1 ?></td>
                        <td><?= h($nama) ?></td>
                        <td class="kanan"><?= angka($jumlah) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
