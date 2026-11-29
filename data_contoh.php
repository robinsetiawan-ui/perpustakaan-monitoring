<?php
/**
 * data_contoh.php
 * Membuat (atau menghapus) data anggota dan kunjungan contoh supaya semua fitur
 * statistik dan laporan bisa dicoba. Hanya untuk admin yang sudah login.
 * Anggota contoh bernomor diawali "CTH" sehingga mudah dikenali dan dihapus.
 */

require_once __DIR__ . '/config.php';
wajib_login();

$pdo = ambil_koneksi();
const AWALAN_NOMOR_CONTOH = 'CTH';

/** Memilih satu kunci dari daftar [kunci => bobot]. */
function pilih_berbobot(array $bobot)
{
    $acak = mt_rand(1, (int) array_sum($bobot));
    foreach ($bobot as $kunci => $nilai) {
        $acak -= $nilai;
        if ($acak <= 0) {
            return $kunci;
        }
    }
    return array_key_first($bobot);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksa_csrf();
    $aksi = (string) ($_POST['aksi'] ?? '');

    if ($aksi === 'buat') {
        $jumlah_anggota = max(5, min(200, (int) ($_POST['jumlah_anggota'] ?? 40)));
        $jumlah_hari    = max(7, min(365, (int) ($_POST['jumlah_hari'] ?? 45)));

        $nama_depan    = ['Ahmad', 'Siti', 'Budi', 'Dewi', 'Rizky', 'Putri', 'Andi', 'Nur', 'Fajar', 'Lestari',
                          'Agus', 'Maya', 'Dian', 'Eko', 'Rina', 'Hendra', 'Wulan', 'Joko', 'Intan', 'Taufik'];
        $nama_belakang = ['Pratama', 'Wulandari', 'Santoso', 'Lestari', 'Saputra', 'Rahmawati', 'Hidayat', 'Nugroho',
                          'Putri', 'Kurniawan', 'Maharani', 'Setiawan', 'Permata', 'Firmansyah', 'Anggraini'];
        $jurusan       = ['Teknik Informatika', 'Sistem Informasi', 'Manajemen', 'Akuntansi', 'Hukum',
                          'Pendidikan Guru SD', 'Keperawatan', 'Agroteknologi', 'Ilmu Komunikasi', 'Teknik Sipil'];

        $jam_bobot    = [8 => 6, 9 => 10, 10 => 14, 11 => 12, 12 => 6, 13 => 12, 14 => 14, 15 => 10, 16 => 5];
        $tujuan_bobot = ['Membaca' => 55, 'Diskusi' => 30, 'Lainnya' => 15];
        $jenis_bobot  = ['Mahasiswa' => 55, 'Siswa' => 18, 'Guru' => 8, 'Dosen' => 5, 'Umum' => 12, 'ABRI' => 2];

        $pdo->beginTransaction();
        try {
            // --- Anggota contoh ---
            $tambah_anggota = $pdo->prepare(
                'INSERT INTO anggota (no_anggota, nama, status, fakultas_jurusan, jenis_kelamin, aktif)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $id_anggota = [];
            $dibuat     = 0;

            for ($i = 1; $i <= $jumlah_anggota; $i++) {
                $nomor = AWALAN_NOMOR_CONTOH . str_pad((string) $i, 4, '0', STR_PAD_LEFT);
                if (nilai_tunggal('SELECT COUNT(*) FROM anggota WHERE no_anggota = ?', [$nomor]) > 0) {
                    $id_anggota[] = (int) nilai_tunggal('SELECT id FROM anggota WHERE no_anggota = ?', [$nomor]);
                    continue;
                }
                $jenis_anggota = pilih_berbobot($jenis_bobot);
                $tambah_anggota->execute([
                    $nomor,
                    $nama_depan[array_rand($nama_depan)] . ' ' . $nama_belakang[array_rand($nama_belakang)],
                    $jenis_anggota,
                    $jenis_anggota === 'Umum' ? 'Masyarakat umum' : $jurusan[array_rand($jurusan)],
                    mt_rand(0, 1) ? 'L' : 'P',
                    1,
                ]);
                $id_anggota[] = (int) $pdo->lastInsertId();
                $dibuat++;
            }

            // --- Kunjungan contoh ---
            $ambil_anggota = $pdo->prepare('SELECT id, nama, status AS jenis_anggota, fakultas_jurusan FROM anggota WHERE id = ?');
            $tambah_kunjungan = $pdo->prepare(
                'INSERT INTO kunjungan (anggota_id, nama_pengunjung, jenis_pengunjung, asal_instansi, tujuan, waktu_masuk, waktu_keluar)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            $sekarang      = time();
            $jumlah_kunjungan = 0;

            for ($mundur = $jumlah_hari - 1; $mundur >= 0; $mundur--) {
                $hari      = strtotime("-$mundur days", strtotime('today'));
                $hari_ke   = (int) date('N', $hari);       // 1 = Senin ... 7 = Minggu
                if ($hari_ke === 7) {
                    continue;                              // perpustakaan tutup hari Minggu
                }
                $banyak = $hari_ke === 6 ? mt_rand(8, 20) : mt_rand(25, 60);

                for ($n = 0; $n < $banyak; $n++) {
                    $masuk = $hari + pilih_berbobot($jam_bobot) * 3600 + mt_rand(0, 59) * 60;
                    if ($masuk > $sekarang) {
                        continue;                          // jangan buat kunjungan di masa depan
                    }
                    $keluar = $masuk + mt_rand(15, 180) * 60;
                    $keluar_sql = $keluar > $sekarang ? null : date('Y-m-d H:i:s', $keluar);

                    $ambil_anggota->execute([$id_anggota[array_rand($id_anggota)]]);
                    $a = $ambil_anggota->fetch();

                    $tambah_kunjungan->execute([
                        $a['id'], $a['nama'], $a['jenis_anggota'], $a['fakultas_jurusan'],
                        pilih_berbobot($tujuan_bobot), date('Y-m-d H:i:s', $masuk), $keluar_sql,
                    ]);
                    $jumlah_kunjungan++;
                }
            }

            $pdo->commit();
            atur_pesan('sukses', "Data contoh dibuat: $dibuat anggota baru dan $jumlah_kunjungan kunjungan selama $jumlah_hari hari terakhir.");
        } catch (Throwable $e) {
            $pdo->rollBack();
            atur_pesan('galat', 'Gagal membuat data contoh: ' . $e->getMessage());
        }

    } elseif ($aksi === 'hapus') {
        $pdo->beginTransaction();
        try {
            $pola = AWALAN_NOMOR_CONTOH . '%';
            $hapus_kunjungan = $pdo->prepare(
                'DELETE k FROM kunjungan k JOIN anggota a ON a.id = k.anggota_id WHERE a.no_anggota LIKE ?'
            );
            $hapus_kunjungan->execute([$pola]);
            $kunjungan_dihapus = $hapus_kunjungan->rowCount();

            $hapus_anggota = $pdo->prepare('DELETE FROM anggota WHERE no_anggota LIKE ?');
            $hapus_anggota->execute([$pola]);

            $pdo->commit();
            atur_pesan('sukses', 'Data contoh dihapus: ' . $hapus_anggota->rowCount() . ' anggota dan ' . $kunjungan_dihapus . ' kunjungan.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            atur_pesan('galat', 'Gagal menghapus data contoh: ' . $e->getMessage());
        }
    }

    arahkan('data_contoh.php');
}

$anggota_contoh   = (int) nilai_tunggal('SELECT COUNT(*) FROM anggota WHERE no_anggota LIKE ?', [AWALAN_NOMOR_CONTOH . '%']);
$kunjungan_contoh = (int) nilai_tunggal(
    'SELECT COUNT(*) FROM kunjungan k JOIN anggota a ON a.id = k.anggota_id WHERE a.no_anggota LIKE ?',
    [AWALAN_NOMOR_CONTOH . '%']
);

$judul_halaman = 'Data Contoh';
$menu_aktif    = 'monitoring.php';
require __DIR__ . '/inc/header.php';
?>

<div class="grid grid-2">
    <div class="kartu">
        <h2>Buat data contoh</h2>
        <p>Membuat anggota dan riwayat kunjungan acak (Senin&ndash;Sabtu, jam sibuk pagi dan siang) supaya grafik,
           statistik, dan laporan langsung terisi. Anggota contoh bernomor <code><?= h(AWALAN_NOMOR_CONTOH) ?>0001</code>, dst.</p>
        <form method="post">
            <?= kolom_csrf() ?>
            <input type="hidden" name="aksi" value="buat">
            <div class="form-baris">
                <div class="form-grup">
                    <label for="jumlah_anggota">Jumlah anggota (5&ndash;200)</label>
                    <input type="text" id="jumlah_anggota" name="jumlah_anggota" value="40" inputmode="numeric">
                </div>
                <div class="form-grup">
                    <label for="jumlah_hari">Jumlah hari ke belakang (7&ndash;365)</label>
                    <input type="text" id="jumlah_hari" name="jumlah_hari" value="45" inputmode="numeric">
                </div>
            </div>
            <button type="submit" class="tombol">Buat data contoh</button>
        </form>
    </div>

    <div class="kartu">
        <h2>Hapus data contoh</h2>
        <p>Saat ini ada <strong><?= angka($anggota_contoh) ?></strong> anggota contoh dengan
           <strong><?= angka($kunjungan_contoh) ?></strong> kunjungan. Data asli (anggota dan kunjungan di luar contoh) tidak disentuh.</p>
        <form method="post" onsubmit="return confirm('Hapus semua anggota contoh beserta kunjungannya?')">
            <?= kolom_csrf() ?>
            <input type="hidden" name="aksi" value="hapus">
            <button type="submit" class="tombol tombol-bahaya" <?= $anggota_contoh === 0 ? 'disabled' : '' ?>>Hapus data contoh</button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
