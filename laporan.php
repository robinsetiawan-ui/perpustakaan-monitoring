<?php
/**
 * laporan.php
 * Laporan kunjungan dalam dua bentuk: rekap harian dan daftar rinci.
 * Bisa dicetak (Ctrl+P / tombol Cetak) dan diunduh sebagai CSV yang dapat dibuka di Excel.
 */

require_once __DIR__ . '/config.php';
wajib_login();

$pdo = ambil_koneksi();
const BATAS_BARIS_RINCI = 5000;

// ---------- Filter ----------
[$dari, $sampai] = ambil_rentang_tanggal(date('Y-m-01'), date('Y-m-d'));
$bentuk = ($_GET['bentuk'] ?? 'rekap') === 'rinci' ? 'rinci' : 'rekap';
$jenis  = (string) ($_GET['jenis'] ?? '');
$tujuan = (string) ($_GET['tujuan'] ?? '');

[$mulai, $akhir] = batas_waktu($dari, $sampai);
$kondisi = ['waktu_masuk >= ?', 'waktu_masuk < ?'];
$param   = [$mulai, $akhir];

if (isset(DAFTAR_JENIS_PENGUNJUNG[$jenis])) {
    $kondisi[] = 'jenis_pengunjung = ?';
    $param[]   = $jenis;
} else {
    $jenis = '';
}
if (in_array($tujuan, DAFTAR_TUJUAN, true)) {
    $kondisi[] = 'tujuan = ?';
    $param[]   = $tujuan;
} else {
    $tujuan = '';
}
$where = implode(' AND ', $kondisi);

// ---------- Data ----------
$sum_jenis = '';
foreach (array_keys(DAFTAR_JENIS_PENGUNJUNG) as $i => $k) { $sum_jenis .= 'SUM(jenis_pengunjung = ' . $pdo->quote($k) . ") AS j$i,\n"; }
if ($bentuk === 'rekap') {
    $perintah = $pdo->prepare(
        "SELECT DATE(waktu_masuk) AS tanggal,
                COUNT(*) AS total,
                $sum_jenis
                AVG(TIMESTAMPDIFF(MINUTE, waktu_masuk, waktu_keluar)) AS rata_durasi
           FROM kunjungan
          WHERE $where
          GROUP BY DATE(waktu_masuk)
          ORDER BY tanggal ASC"
    );
    $perintah->execute($param);
    $baris_laporan = $perintah->fetchAll();
} else {
    $perintah = $pdo->prepare(
        "SELECT waktu_masuk, waktu_keluar, nama_pengunjung, jenis_pengunjung, asal_instansi, tujuan,
                TIMESTAMPDIFF(MINUTE, waktu_masuk, waktu_keluar) AS durasi_menit
           FROM kunjungan
          WHERE $where
          ORDER BY waktu_masuk ASC
          LIMIT " . BATAS_BARIS_RINCI
    );
    $perintah->execute($param);
    $baris_laporan = $perintah->fetchAll();
}

$total_kunjungan = (int) nilai_tunggal("SELECT COUNT(*) FROM kunjungan WHERE $where", $param);

// ---------- Unduh CSV ----------
if (($_GET['unduh'] ?? '') === 'csv') {
    $nama_berkas = 'laporan_kunjungan_' . $bentuk . '_' . $dari . '_sd_' . $sampai . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nama_berkas . '"');

    $keluaran = fopen('php://output', 'w');
    fwrite($keluaran, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar
    $tulis = static fn(array $baris) => fputcsv($keluaran, $baris, ';', '"', '');

    if ($bentuk === 'rekap') {
        $tulis(['Tanggal', 'Total', ...array_values(DAFTAR_JENIS_PENGUNJUNG), 'Rata-rata durasi (menit)']);
        foreach ($baris_laporan as $b) {
            $tulis([
                $b['tanggal'], $b['total'], ...array_map(static fn($i) => $b["j$i"], range(0, count(DAFTAR_JENIS_PENGUNJUNG) - 1)),
                $b['rata_durasi'] !== null ? round((float) $b['rata_durasi']) : '',
            ]);
        }
    } else {
        $tulis(['Waktu masuk', 'Waktu keluar', 'Durasi (menit)', 'Nama', 'Jenis', 'Instansi / Fakultas', 'Tujuan']);
        foreach ($baris_laporan as $b) {
            $tulis([
                $b['waktu_masuk'], $b['waktu_keluar'] ?? '', $b['durasi_menit'] ?? '', $b['nama_pengunjung'],
                DAFTAR_JENIS_PENGUNJUNG[$b['jenis_pengunjung']] ?? $b['jenis_pengunjung'],
                $b['asal_instansi'] ?? '', $b['tujuan'],
            ]);
        }
    }
    fclose($keluaran);
    exit;
}

// ---------- Tampilan ----------
$jumlah_jenis = array_fill(0, count(DAFTAR_JENIS_PENGUNJUNG), 0);
if ($bentuk === 'rekap') {
    foreach ($baris_laporan as $b) {
        foreach ($jumlah_jenis as $kode => $_) {
            $jumlah_jenis[$kode] += (int) $b["j$kode"];
        }
    }
}

$parameter_unduh = http_build_query(array_filter([
    'dari' => $dari, 'sampai' => $sampai, 'bentuk' => $bentuk, 'jenis' => $jenis, 'tujuan' => $tujuan, 'unduh' => 'csv',
], static fn($n) => $n !== ''));

$judul_halaman = 'Laporan Kunjungan';
$menu_aktif    = 'laporan.php';
require __DIR__ . '/inc/header.php';
?>

<div class="kartu tidak-dicetak">
    <form method="get" class="filter">
        <div class="form-grup">
            <label for="dari">Dari tanggal</label>
            <input type="date" id="dari" name="dari" value="<?= h($dari) ?>">
        </div>
        <div class="form-grup">
            <label for="sampai">Sampai tanggal</label>
            <input type="date" id="sampai" name="sampai" value="<?= h($sampai) ?>">
        </div>
        <div class="form-grup">
            <label for="bentuk">Bentuk laporan</label>
            <select id="bentuk" name="bentuk">
                <option value="rekap" <?= $bentuk === 'rekap' ? 'selected' : '' ?>>Rekap harian</option>
                <option value="rinci" <?= $bentuk === 'rinci' ? 'selected' : '' ?>>Daftar rinci</option>
            </select>
        </div>
        <div class="form-grup">
            <label for="jenis">Jenis pengunjung</label>
            <select id="jenis" name="jenis">
                <option value="">Semua</option>
                <?php foreach (DAFTAR_JENIS_PENGUNJUNG as $kode => $nama): ?>
                    <option value="<?= h($kode) ?>" <?= $jenis === $kode ? 'selected' : '' ?>><?= h($nama) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-grup">
            <label for="tujuan">Tujuan</label>
            <select id="tujuan" name="tujuan">
                <option value="">Semua</option>
                <?php foreach (DAFTAR_TUJUAN as $pilihan): ?>
                    <option value="<?= h($pilihan) ?>" <?= $tujuan === $pilihan ? 'selected' : '' ?>><?= h($pilihan) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-grup sempit">
            <button type="submit" class="tombol">Tampilkan</button>
        </div>
    </form>
</div>

<div class="kartu">
    <div class="kop-cetak">
        <h2>Laporan Kunjungan <?= h(NAMA_PERPUSTAKAAN) ?></h2>
        <div>Periode <?= h(format_tanggal($dari)) ?> s.d. <?= h(format_tanggal($sampai)) ?></div>
    </div>

    <div class="tidak-dicetak" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
        <h2 style="margin:0">
            <?= $bentuk === 'rekap' ? 'Rekap harian' : 'Daftar rinci' ?>
            <small>&middot; <?= angka($total_kunjungan) ?> kunjungan</small>
        </h2>
        <div>
            <a href="?<?= h($parameter_unduh) ?>" class="tombol tombol-kecil">Unduh CSV (Excel)</a>
            <button type="button" class="tombol tombol-kecil tombol-abu" onclick="window.print()">Cetak</button>
        </div>
    </div>

    <?php if (!$baris_laporan): ?>
        <p class="kosong">Tidak ada data pada periode dan filter ini.</p>

    <?php elseif ($bentuk === 'rekap'): ?>
        <div class="gulung">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>Tanggal</th><th class="kanan">Total</th><?php foreach (DAFTAR_JENIS_PENGUNJUNG as $nj): ?><th class="kanan"><?= h($nj) ?></th><?php endforeach; ?>
                        <th class="kanan">Rata-rata durasi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($baris_laporan as $b): ?>
                    <tr>
                        <td><?= h(format_tanggal($b['tanggal'], true)) ?></td>
                        <td class="kanan"><strong><?= angka((int) $b['total']) ?></strong></td>
<?php for ($i = 0; $i < count(DAFTAR_JENIS_PENGUNJUNG); $i++): ?><td class="kanan"><?= angka((int) $b["j$i"]) ?></td><?php endfor; ?>
                        <td class="kanan"><?= $b['rata_durasi'] !== null ? h(format_durasi((int) round((float) $b['rata_durasi']))) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td>Jumlah (<?= count($baris_laporan) ?> hari ada kunjungan)</td>
                        <td class="kanan"><?= angka($total_kunjungan) ?></td>
<?php for ($i = 0; $i < count(DAFTAR_JENIS_PENGUNJUNG); $i++): ?><td class="kanan"><?= angka($jumlah_jenis[$i]) ?></td><?php endfor; ?>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

    <?php else: ?>
        <?php if ($total_kunjungan > BATAS_BARIS_RINCI): ?>
            <div class="pesan pesan-info">Laporan rinci dibatasi <?= angka(BATAS_BARIS_RINCI) ?> baris pertama. Persempit rentang tanggal atau gunakan rekap harian.</div>
        <?php endif; ?>
        <div class="gulung">
            <table class="tabel">
                <thead>
                    <tr>
                        <th class="tengah">No</th><th>Tanggal</th><th>Masuk</th><th>Keluar</th><th>Durasi</th>
                        <th>Nama</th><th>Jenis</th><th>Instansi / Fakultas</th><th>Tujuan</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($baris_laporan as $nomor => $b): ?>
                    <tr>
                        <td class="tengah"><?= $nomor + 1 ?></td>
                        <td><?= h(format_tanggal($b['waktu_masuk'])) ?></td>
                        <td><?= h(format_jam($b['waktu_masuk'])) ?></td>
                        <td><?= h(format_jam($b['waktu_keluar'])) ?></td>
                        <td><?= $b['durasi_menit'] !== null ? h(format_durasi((int) $b['durasi_menit'])) : '-' ?></td>
                        <td><?= h($b['nama_pengunjung']) ?></td>
                        <td><?= h(DAFTAR_JENIS_PENGUNJUNG[$b['jenis_pengunjung']] ?? $b['jenis_pengunjung']) ?></td>
                        <td><?= h($b['asal_instansi'] ?: '-') ?></td>
                        <td><?= h($b['tujuan']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
