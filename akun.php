<?php
/**
 * akun.php
 * Halaman "Akun Saya": ubah nama, ganti kata sandi, dan kelola akun admin lain.
 */

require_once __DIR__ . '/config.php';
wajib_login();

$pdo   = ambil_koneksi();
$admin = admin_saat_ini();

const PANJANG_SANDI_MINIMAL = 8;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksa_csrf();
    $aksi = (string) ($_POST['aksi'] ?? '');

    if ($aksi === 'ubah_nama') {
        $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
        if ($nama === '' || mb_strlen($nama) > 100) {
            atur_pesan('galat', 'Nama lengkap wajib diisi (maksimal 100 karakter).');
        } else {
            $pdo->prepare('UPDATE pengguna_admin SET nama_lengkap = ? WHERE id = ?')->execute([$nama, $admin['id']]);
            $_SESSION['admin_nama'] = $nama;
            atur_pesan('sukses', 'Nama berhasil diperbarui.');
        }

    } elseif ($aksi === 'ganti_sandi') {
        $lama      = (string) ($_POST['sandi_lama'] ?? '');
        $baru      = (string) ($_POST['sandi_baru'] ?? '');
        $konfirmasi = (string) ($_POST['sandi_konfirmasi'] ?? '');

        $perintah = $pdo->prepare('SELECT kata_sandi FROM pengguna_admin WHERE id = ?');
        $perintah->execute([$admin['id']]);
        $hash_sekarang = (string) $perintah->fetchColumn();

        if (!password_verify($lama, $hash_sekarang)) {
            atur_pesan('galat', 'Kata sandi lama tidak cocok.');
        } elseif (mb_strlen($baru) < PANJANG_SANDI_MINIMAL) {
            atur_pesan('galat', 'Kata sandi baru minimal ' . PANJANG_SANDI_MINIMAL . ' karakter.');
        } elseif ($baru !== $konfirmasi) {
            atur_pesan('galat', 'Konfirmasi kata sandi tidak sama dengan kata sandi baru.');
        } elseif ($baru === $lama) {
            atur_pesan('galat', 'Kata sandi baru harus berbeda dari kata sandi lama.');
        } else {
            $pdo->prepare('UPDATE pengguna_admin SET kata_sandi = ? WHERE id = ?')
                ->execute([password_hash($baru, PASSWORD_DEFAULT), $admin['id']]);
            session_regenerate_id(true);
            atur_pesan('sukses', 'Kata sandi berhasil diganti.');
        }

    } elseif ($aksi === 'tambah_admin') {
        $nama      = trim((string) ($_POST['nama_lengkap_baru'] ?? ''));
        $pengguna  = trim((string) ($_POST['nama_pengguna_baru'] ?? ''));
        $sandi     = (string) ($_POST['sandi_admin_baru'] ?? '');

        if ($nama === '' || mb_strlen($nama) > 100) {
            atur_pesan('galat', 'Nama lengkap admin baru wajib diisi (maksimal 100 karakter).');
        } elseif (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $pengguna)) {
            atur_pesan('galat', 'Nama pengguna 3-30 karakter, hanya huruf, angka, titik, dan garis bawah.');
        } elseif (mb_strlen($sandi) < PANJANG_SANDI_MINIMAL) {
            atur_pesan('galat', 'Kata sandi admin baru minimal ' . PANJANG_SANDI_MINIMAL . ' karakter.');
        } elseif (nilai_tunggal('SELECT COUNT(*) FROM pengguna_admin WHERE nama_pengguna = ?', [$pengguna]) > 0) {
            atur_pesan('galat', 'Nama pengguna "' . $pengguna . '" sudah dipakai.');
        } else {
            $pdo->prepare('INSERT INTO pengguna_admin (nama_lengkap, nama_pengguna, kata_sandi) VALUES (?, ?, ?)')
                ->execute([$nama, $pengguna, password_hash($sandi, PASSWORD_DEFAULT)]);
            atur_pesan('sukses', 'Admin "' . $pengguna . '" berhasil ditambahkan.');
        }

    } elseif ($aksi === 'hapus_admin') {
        $id_hapus = (int) ($_POST['id'] ?? 0);
        if ($id_hapus === $admin['id']) {
            atur_pesan('galat', 'Anda tidak dapat menghapus akun yang sedang dipakai.');
        } else {
            $dihapus = $pdo->prepare('DELETE FROM pengguna_admin WHERE id = ?');
            $dihapus->execute([$id_hapus]);
            atur_pesan($dihapus->rowCount() ? 'sukses' : 'galat', $dihapus->rowCount() ? 'Akun admin dihapus.' : 'Akun admin tidak ditemukan.');
        }
    }

    arahkan('akun.php');
}

$daftar_admin = $pdo->query('SELECT id, nama_lengkap, nama_pengguna, dibuat_pada FROM pengguna_admin ORDER BY id')->fetchAll();

$judul_halaman = 'Akun Saya';
$menu_aktif    = 'akun.php';
require __DIR__ . '/inc/header.php';
?>

<div class="grid grid-2">
    <div class="kartu">
        <h2>Profil</h2>
        <form method="post">
            <?= kolom_csrf() ?>
            <input type="hidden" name="aksi" value="ubah_nama">
            <div class="form-grup">
                <label>Nama pengguna</label>
                <input type="text" value="<?= h($admin['pengguna']) ?>" disabled>
            </div>
            <div class="form-grup">
                <label for="nama_lengkap">Nama lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= h($admin['nama']) ?>" maxlength="100" required>
            </div>
            <button type="submit" class="tombol">Simpan nama</button>
        </form>
    </div>

    <div class="kartu">
        <h2>Ganti kata sandi</h2>
        <form method="post" autocomplete="off">
            <?= kolom_csrf() ?>
            <input type="hidden" name="aksi" value="ganti_sandi">
            <div class="form-grup">
                <label for="sandi_lama">Kata sandi lama</label>
                <input type="password" id="sandi_lama" name="sandi_lama" required>
            </div>
            <div class="form-grup">
                <label for="sandi_baru">Kata sandi baru</label>
                <input type="password" id="sandi_baru" name="sandi_baru" minlength="<?= PANJANG_SANDI_MINIMAL ?>" required>
                <div class="bantuan">Minimal <?= PANJANG_SANDI_MINIMAL ?> karakter.</div>
            </div>
            <div class="form-grup">
                <label for="sandi_konfirmasi">Ulangi kata sandi baru</label>
                <input type="password" id="sandi_konfirmasi" name="sandi_konfirmasi" required>
            </div>
            <button type="submit" class="tombol">Ganti kata sandi</button>
        </form>
    </div>
</div>

<div class="grid grid-2-1">
    <div class="kartu">
        <h2>Daftar admin</h2>
        <div class="gulung">
            <table class="tabel">
                <thead><tr><th>Nama</th><th>Nama pengguna</th><th>Dibuat</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($daftar_admin as $baris): ?>
                    <tr>
                        <td><?= h($baris['nama_lengkap']) ?></td>
                        <td><?= h($baris['nama_pengguna']) ?><?= (int) $baris['id'] === $admin['id'] ? ' <span class="lencana lencana-hijau">Anda</span>' : '' ?></td>
                        <td><?= h(format_tanggal($baris['dibuat_pada'])) ?></td>
                        <td class="aksi kanan">
                            <?php if ((int) $baris['id'] !== $admin['id']): ?>
                                <form method="post" onsubmit="return confirm('Hapus akun admin <?= h($baris['nama_pengguna']) ?>?')">
                                    <?= kolom_csrf() ?>
                                    <input type="hidden" name="aksi" value="hapus_admin">
                                    <input type="hidden" name="id" value="<?= (int) $baris['id'] ?>">
                                    <button type="submit" class="tombol tombol-kecil tombol-bahaya">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="kartu">
        <h2>Tambah admin baru</h2>
        <form method="post" autocomplete="off">
            <?= kolom_csrf() ?>
            <input type="hidden" name="aksi" value="tambah_admin">
            <div class="form-grup">
                <label for="nama_lengkap_baru">Nama lengkap</label>
                <input type="text" id="nama_lengkap_baru" name="nama_lengkap_baru" maxlength="100" required>
            </div>
            <div class="form-grup">
                <label for="nama_pengguna_baru">Nama pengguna</label>
                <input type="text" id="nama_pengguna_baru" name="nama_pengguna_baru" maxlength="30" required>
            </div>
            <div class="form-grup">
                <label for="sandi_admin_baru">Kata sandi</label>
                <input type="password" id="sandi_admin_baru" name="sandi_admin_baru" minlength="<?= PANJANG_SANDI_MINIMAL ?>" required>
            </div>
            <button type="submit" class="tombol">Tambah admin</button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/inc/footer.php'; ?>
