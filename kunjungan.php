<?php
/**
 * kunjungan.php
 * Daftar semua kunjungan dengan filter, check-out manual, dan hapus data.
 */

require_once __DIR__ . '/config.php';
wajib_login();

$pdo = ambil_koneksi();
const BARIS_PER_HALAMAN = 20;

// ---------- Aksi (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksa_csrf();
    $aksi = (string) ($_POST['aksi'] ?? '');
    $id   = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'keluarkan') {
        $perintah = $pdo->prepare('UPDATE kunjungan SET waktu_keluar = ? WHERE id = ? AND waktu_keluar IS NULL');
        $perintah->execute([date('Y-m-d H:i:s'), $id]);
        atur_pesan($perintah->rowCount() ? 'sukses' : 'galat', $perintah->rowCount() ? 'Check-out berhasil dicatat.' : 'Kunjungan tidak ditemukan atau sudah check-out.');

    } elseif ($aksi === 'keluar_semua') {
        [$mulai_hari, $akhir_hari] = batas_waktu(date('Y-m-d'), date('Y-m-d'));
        $perintah = $pdo->prepare('UPDATE kunjungan SET waktu_keluar = ? WHERE waktu_masuk >= ? AND waktu_masuk < ? AND waktu_keluar IS NULL');
        $perintah->execute([date('Y-m-d H:i:s'), $mulai_hari, $akhir_hari]);
        atur_pesan('sukses', $perintah->rowCount() . ' pengunjung di dalam perpustakaan sudah di-check-out.');

    } elseif ($aksi === 'hapus') {
        $perintah = $pdo->prepare('DELETE FROM kunjungan WHERE id = ?');
        $perintah->execute([$id]);
        atur_pesan($perintah->rowCount() ? 'sukses' : 'galat', $perintah->rowCount() ? 'Data kunjungan dihapus.' : 'Data kunjungan tidak ditemukan.');
    }

    $sisa_alamat = (string) ($_SERVER['QUERY_STRING'] ?? '');
    arahkan('kunjungan.php' . ($sisa_alamat !== '' ? '?' . $sisa_alamat : ''));
}

// ---------- Filter ----------
[$dari, $sampai] = ambil_rentang_tanggal(date('Y-m-d', strtotime('-6 days')), date('Y-m-d'));
$jenis  = (string) ($_GET['jenis'] ?? '');
$tujuan = (string) ($_GET['tujuan'] ?? '');
$status = (string) ($_GET['status'] ?? '');
$cari   = trim((string) ($_GET['cari'] ?? ''));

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
if ($status === 'di_dalam') {
    $kondisi[] = 'waktu_keluar IS NULL';
} elseif ($status === 'selesai') {
    $kondisi[] = 'waktu_keluar IS NOT NULL';
} else {
    $status = '';
}
if ($cari !== '') {
    $kondisi[] = '(nama_pengunjung LIKE ? OR asal_instansi LIKE ?)';
    $param[]   = '%' . $cari . '%';
    $param[]   = '%' . $cari . '%';
}
$where = implode(' AND ', $kondisi);

$total   = (int) nilai_tunggal("SELECT COUNT(*) FROM kunjungan WHERE $where", $param);
$halaman = min(halaman_saat_ini(), max(1, (int) ceil($total / BARIS_PER_HALAMAN)));
$offset  = ($halaman - 1) * BARIS_PER_HALAMAN;

$perintah = $pdo->prepare(
    "SELECT id, nama_pengunjung, jenis_pengunjung, asal_instansi, tujuan, waktu_masuk, waktu_keluar,
            TIMESTAMPDIFF(MINUTE, waktu_masuk, waktu_keluar) AS durasi_menit
       FROM kunjungan
      WHERE $where
      ORDER BY waktu_masuk DESC
      LIMIT " . BARIS_PER_HALAMAN . " OFFSET " . (int) $offset
);
$perintah->execute($param);
$daftar = $perintah->fetchAll();

$parameter_url = array_filter([
    'dari' => $dari, 'sampai' => $sampai, 'jenis' => $jenis,
    'tujuan' => $tujuan, 'status' => $status, 'cari' => $cari,
], static fn($nilai) => $nilai !== '');

$judul_halaman = 'Data Kunjungan';
$menu_aktif    = 'kunjungan.php';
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
        <div class="form-grup">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua</option>
                <option value="di_dalam" <?= $status === 'di_dalam' ? 'selected' : '' ?>>Masih di dalam</option>
                <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Sudah keluar</option>
            </select>
        </div>
        <div class="form-grup">
            <label for="cari">Cari nama / instansi</label>
            <input type="search" id="cari" name="cari" value="<?= h($cari) ?>">
        </div>
        <div class="form-grup sempit">
            <button type="submit" class="tombol">Terapkan</button>
            <a href="kunjungan.php" class="tombol tombol-abu">Atur ulang</a>
        </div>
    </form>
</div>

<div class="kartu">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px">
        <h2 style="margin:0"><?= angka($total) ?> kunjungan ditemukan</h2>
        <form method="post" onsubmit="return confirm('Check-out semua pengunjung yang masih tercatat di dalam hari ini?')">
            <?= kolom_csrf() ?>
            <input type="hidden" name="aksi" value="keluar_semua">
            <button type="submit" class="tombol tombol-kecil tombol-abu">Check-out semua yang masih di dalam</button>
        </form>
    </div>

    <?php if (!$daftar): ?>
        <p class="kosong">Tidak ada kunjungan pada filter ini.</p>
    <?php else: ?>
        <div class="gulung">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>Tanggal</th><th>Masuk</th><th>Keluar</th><th>Durasi</th>
                        <th>Nama</th><th>Jenis</th><th>Instansi / Fakultas</th><th>Tujuan</th><th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($daftar as $baris): ?>
                    <tr>
                        <td><?= h(format_tanggal($baris['waktu_masuk'])) ?></td>
                        <td><?= h(format_jam($baris['waktu_masuk'])) ?></td>
                        <td>
                            <?php if ($baris['waktu_keluar']): ?>
                                <?= h(format_jam($baris['waktu_keluar'])) ?>
                            <?php else: ?>
                                <span class="lencana lencana-hijau">Di dalam</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $baris['durasi_menit'] !== null ? h(format_durasi((int) $baris['durasi_menit'])) : '-' ?></td>
                        <td><?= h($baris['nama_pengunjung']) ?></td>
                        <td><span class="lencana lencana-biru"><?= h(DAFTAR_JENIS_PENGUNJUNG[$baris['jenis_pengunjung']] ?? $baris['jenis_pengunjung']) ?></span></td>
                        <td><?= h($baris['asal_instansi'] ?: '-') ?></td>
                        <td><?= h($baris['tujuan']) ?></td>
                        <td class="aksi">
                            <?php if (!$baris['waktu_keluar']): ?>
                                <form method="post">
                                    <?= kolom_csrf() ?>
                                    <input type="hidden" name="aksi" value="keluarkan">
                                    <input type="hidden" name="id" value="<?= (int) $baris['id'] ?>">
                                    <button type="submit" class="tombol tombol-kecil">Check-out</button>
                                </form>
                            <?php endif; ?>
                            <form method="post" onsubmit="return confirm('Hapus data kunjungan <?= h($baris['nama_pengunjung']) ?> ini?')">
                                <?= kolom_csrf() ?>
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="id" value="<?= (int) $baris['id'] ?>">
                                <button type="submit" class="tombol tombol-kecil tombol-bahaya">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= html_paginasi($total, BARIS_PER_HALAMAN, $halaman, $parameter_url) ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
