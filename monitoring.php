<?php
/**
 * monitoring.php
 * Ringkasan kunjungan perpustakaan: angka hari ini, grafik 7 hari, tujuan kunjungan, dan kunjungan terbaru.
 */

require_once __DIR__ . '/config.php';
wajib_login();

$pdo      = ambil_koneksi();
$hari_ini = date('Y-m-d');

[$mulai_hari, $akhir_hari]   = batas_waktu($hari_ini, $hari_ini);
[$mulai_bulan, $akhir_bulan] = batas_waktu(date('Y-m-01'), date('Y-m-t'));

// ---------- Angka ringkasan ----------
$kunjungan_hari_ini = (int) nilai_tunggal(
    'SELECT COUNT(*) FROM kunjungan WHERE waktu_masuk >= ? AND waktu_masuk < ?',
    [$mulai_hari, $akhir_hari]
);
$sedang_di_dalam = (int) nilai_tunggal(
    'SELECT COUNT(*) FROM kunjungan WHERE waktu_masuk >= ? AND waktu_masuk < ? AND waktu_keluar IS NULL',
    [$mulai_hari, $akhir_hari]
);
$kunjungan_bulan_ini = (int) nilai_tunggal(
    'SELECT COUNT(*) FROM kunjungan WHERE waktu_masuk >= ? AND waktu_masuk < ?',
    [$mulai_bulan, $akhir_bulan]
);
$anggota_aktif = (int) nilai_tunggal("SELECT COUNT(*) FROM anggota WHERE aktif = 1");
$rata_durasi   = (float) nilai_tunggal(
    'SELECT AVG(TIMESTAMPDIFF(MINUTE, waktu_masuk, waktu_keluar))
       FROM kunjungan
      WHERE waktu_masuk >= ? AND waktu_masuk < ? AND waktu_keluar IS NOT NULL',
    [$mulai_bulan, $akhir_bulan]
);

// ---------- Grafik 7 hari terakhir ----------
$tujuh_hari_lalu = date('Y-m-d', strtotime('-6 days'));
[$mulai_tujuh, $akhir_tujuh] = batas_waktu($tujuh_hari_lalu, $hari_ini);

$perintah = $pdo->prepare(
    'SELECT DATE(waktu_masuk) AS tgl, COUNT(*) AS jml
       FROM kunjungan
      WHERE waktu_masuk >= ? AND waktu_masuk < ?
      GROUP BY DATE(waktu_masuk)'
);
$perintah->execute([$mulai_tujuh, $akhir_tujuh]);
$per_hari = array_column($perintah->fetchAll(), 'jml', 'tgl');

$data_grafik = [];
for ($i = 6; $i >= 0; $i--) {
    $tanggal       = date('Y-m-d', strtotime("-$i days"));
    $stempel       = strtotime($tanggal);
    $data_grafik[] = [
        substr(NAMA_HARI[(int) date('N', $stempel)], 0, 3) . ' ' . date('j', $stempel),
        (int) ($per_hari[$tanggal] ?? 0),
    ];
}

// ---------- Tujuan kunjungan bulan ini ----------
$data_tujuan = data_tujuan_gabungan($mulai_bulan, $akhir_bulan);

// ---------- Kunjungan terbaru hari ini ----------
$perintah = $pdo->prepare(
    'SELECT nama_pengunjung, jenis_pengunjung, tujuan, waktu_masuk, waktu_keluar
       FROM kunjungan
      WHERE waktu_masuk >= ? AND waktu_masuk < ?
      ORDER BY waktu_masuk DESC LIMIT 8'
);
$perintah->execute([$mulai_hari, $akhir_hari]);
$kunjungan_terbaru = $perintah->fetchAll();

$belum_ada_data = (int) nilai_tunggal('SELECT COUNT(*) FROM kunjungan') === 0;

$judul_halaman = 'Ringkasan Pengunjung';
$menu_aktif    = 'monitoring.php';
require __DIR__ . '/inc/header.php';
?>

<?php if ($belum_ada_data): ?>
    <div class="pesan pesan-info">
        Belum ada data kunjungan. Tambahkan anggota lewat menu <a href="anggota.php">Data Anggota</a>,
        atau <a href="data_contoh.php">isi data contoh</a> untuk mencoba semua fitur statistik dan laporan.
    </div>
<?php endif; ?>

<div class="grid grid-4">
    <div class="kartu kartu-angka">
        <div class="judul">Kunjungan hari ini</div>
        <div class="angka"><?= angka($kunjungan_hari_ini) ?></div>
        <div class="ket"><?= h(format_tanggal($hari_ini)) ?></div>
    </div>
    <div class="kartu kartu-angka kuning">
        <div class="judul">Sedang di perpustakaan</div>
        <div class="angka"><?= angka($sedang_di_dalam) ?></div>
        <div class="ket">belum check-out hari ini</div>
    </div>
    <div class="kartu kartu-angka biru">
        <div class="judul">Kunjungan bulan ini</div>
        <div class="angka"><?= angka($kunjungan_bulan_ini) ?></div>
        <div class="ket">rata-rata durasi <?= h(format_durasi($rata_durasi > 0 ? (int) round($rata_durasi) : null)) ?></div>
    </div>
    <div class="kartu kartu-angka merah">
        <div class="judul">Anggota aktif</div>
        <div class="angka"><?= angka($anggota_aktif) ?></div>
        <div class="ket">terdaftar di sistem</div>
    </div>
</div>

<div class="grid grid-2-1">
    <div class="kartu">
        <h2>Kunjungan 7 hari terakhir</h2>
        <?= grafik_kolom($data_grafik) ?>
    </div>
    <div class="kartu">
        <h2>Tujuan kunjungan bulan <?= h(NAMA_BULAN[(int) date('n')]) ?></h2>
        <?= grafik_batang($data_tujuan) ?>
    </div>
</div>

<div class="kartu">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
        <h2 style="margin:0">Kunjungan terbaru hari ini</h2>
        <div>
            <a href="buku_tamu.php" class="tombol tombol-kecil">Buka buku tamu</a>
            <a href="kunjungan.php" class="tombol tombol-kecil tombol-abu">Semua kunjungan</a>
        </div>
    </div>

    <?php if (!$kunjungan_terbaru): ?>
        <p class="kosong">Belum ada pengunjung hari ini.</p>
    <?php else: ?>
        <div class="gulung">
            <table class="tabel">
                <thead>
                    <tr><th>Masuk</th><th>Nama</th><th>Jenis</th><th>Tujuan</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php foreach ($kunjungan_terbaru as $baris): ?>
                    <tr>
                        <td><?= h(format_jam($baris['waktu_masuk'])) ?></td>
                        <td><?= h($baris['nama_pengunjung']) ?></td>
                        <td><span class="lencana lencana-biru"><?= h(DAFTAR_JENIS_PENGUNJUNG[$baris['jenis_pengunjung']] ?? $baris['jenis_pengunjung']) ?></span></td>
                        <td><?= h($baris['tujuan']) ?></td>
                        <td>
                            <?php if ($baris['waktu_keluar']): ?>
                                <span class="lencana">Keluar <?= h(format_jam($baris['waktu_keluar'])) ?></span>
                            <?php else: ?>
                                <span class="lencana lencana-hijau">Di dalam</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
