<?php
/**
 * login.php
 * Halaman login untuk admin perpustakaan.
 */

define('HALAMAN_PUBLIK', true);
require_once __DIR__ . '/config.php';

if (sudah_login()) {
    arahkan('index.php');
}

const MAKS_PERCOBAAN_GAGAL = 5;
const LAMA_KUNCI_DETIK     = 60;

// Hash pembanding supaya waktu respons sama, baik nama pengguna ada maupun tidak.
const HASH_PEMBANDING = '$2y$10$gUXYvpM6pGR2Y7tjycoRAOoaUPY25TZ6vLz8xw3TLtFMgVbNNyz6O';

$galat         = '';
$nama_pengguna = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksa_csrf();

    $nama_pengguna = trim((string) ($_POST['nama_pengguna'] ?? ''));
    $kata_sandi    = (string) ($_POST['kata_sandi'] ?? '');
    $kunci_sampai  = (int) ($_SESSION['kunci_login_sampai'] ?? 0);

    if ($kunci_sampai > time()) {
        $galat = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . ($kunci_sampai - time()) . ' detik.';
    } elseif ($nama_pengguna === '' || $kata_sandi === '') {
        $galat = 'Nama pengguna dan kata sandi wajib diisi.';
    } else {
        $perintah = ambil_koneksi()->prepare(
            'SELECT id, nama_lengkap, nama_pengguna, kata_sandi
               FROM pengguna_admin WHERE nama_pengguna = ? LIMIT 1'
        );
        $perintah->execute([$nama_pengguna]);
        $admin = $perintah->fetch();

        $cocok = password_verify($kata_sandi, $admin['kata_sandi'] ?? HASH_PEMBANDING) && $admin !== false;

        if ($cocok) {
            session_regenerate_id(true);
            unset($_SESSION['gagal_login'], $_SESSION['kunci_login_sampai']);

            $_SESSION['admin_id']       = (int) $admin['id'];
            $_SESSION['admin_nama']     = $admin['nama_lengkap'];
            $_SESSION['admin_pengguna'] = $admin['nama_pengguna'];
            $_SESSION['csrf']           = bin2hex(random_bytes(32));

            if (password_needs_rehash($admin['kata_sandi'], PASSWORD_DEFAULT)) {
                ambil_koneksi()
                    ->prepare('UPDATE pengguna_admin SET kata_sandi = ? WHERE id = ?')
                    ->execute([password_hash($kata_sandi, PASSWORD_DEFAULT), $admin['id']]);
            }

            arahkan('index.php');
        }

        $_SESSION['gagal_login'] = (int) ($_SESSION['gagal_login'] ?? 0) + 1;
        if ($_SESSION['gagal_login'] >= MAKS_PERCOBAAN_GAGAL) {
            $_SESSION['kunci_login_sampai'] = time() + LAMA_KUNCI_DETIK;
            $_SESSION['gagal_login']        = 0;
            $galat = 'Terlalu banyak percobaan gagal. Login dikunci selama ' . LAMA_KUNCI_DETIK . ' detik.';
        } else {
            $galat = 'Nama pengguna atau kata sandi salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin &middot; Monitoring Perpustakaan</title>
    <style> :root { --kertas: #f6f4ef; --putih: #ffffff; --tinta: #1d2733; --tinta-redup: #5d6b7a; --garis: #e2ddd2; --sisi: #1b2a41; --sisi-teks: #c9d3e0; --aksen: #4f46e5; --aksen-gelap: #4338ca; --aksen-muda: #eef2ff; --kuning: #c98a1b; --merah: #b83b3b; --merah-muda: #fbeaea; --hijau-muda: #e6f4ea; --kuning-muda: #fdf3dc; --bayangan: 0 1px 2px rgba(27, 42, 65, .06), 0 4px 14px rgba(27, 42, 65, .06); --jari: 10px; } * { box-sizing: border-box; } html, body { margin: 0; padding: 0; } body { font-family: "Segoe UI", system-ui, -apple-system, "Helvetica Neue", Arial, sans-serif; font-size: 15px; line-height: 1.5; color: var(--tinta); background: var(--kertas); } h1, h2, h3 { font-family: Georgia, "Times New Roman", serif; font-weight: 700; margin: 0; } h1 { font-size: 1.6rem; } h2 { font-size: 1.15rem; margin-bottom: 14px; } h3 { font-size: 1rem; margin-bottom: 10px; } a { color: var(--aksen-gelap); } small { color: var(--tinta-redup); } .tata-letak { display: flex; min-height: 100vh; } .sisi { width: 250px; flex-shrink: 0; background: var(--sisi); color: var(--sisi-teks); display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh; } .merek { display: flex; gap: 12px; align-items: center; padding: 22px 20px; border-bottom: 1px solid rgba(255, 255, 255, .08); } .merek-ikon { font-size: 1.8rem; } .merek strong { display: block; color: #fff; font-family: Georgia, serif; font-size: 1.02rem; line-height: 1.2; } .merek small { color: #8fa1b8; } .menu { padding: 14px 10px; flex: 1; overflow-y: auto; } .menu a { display: flex; gap: 10px; align-items: center; padding: 10px 12px; margin-bottom: 2px; color: var(--sisi-teks); text-decoration: none; border-radius: 8px; } .menu a:hover { background: rgba(255, 255, 255, .07); color: #fff; } .menu a.aktif { background: var(--aksen); color: #fff; font-weight: 600; } .menu-ikon { width: 20px; text-align: center; opacity: .85; } .akun-sisi { padding: 16px 20px; border-top: 1px solid rgba(255, 255, 255, .08); } .akun-nama { color: #fff; font-weight: 600; } .akun-peran { font-size: .8rem; color: #8fa1b8; margin-bottom: 10px; } .konten { flex: 1; min-width: 0; padding: 28px 32px 20px; } .kepala-halaman { display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 8px; margin-bottom: 22px; } .tanggal-hari-ini { color: var(--tinta-redup); font-size: .92rem; } .kaki-halaman { margin-top: 36px; padding-top: 14px; border-top: 1px solid var(--garis); color: var(--tinta-redup); font-size: .82rem; } .kartu { background: var(--putih); border: 1px solid var(--garis); border-radius: var(--jari); padding: 20px; box-shadow: var(--bayangan); margin-bottom: 20px; } .kartu > h2:first-child { margin-top: 0; } .grid { display: grid; gap: 20px; } .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } .grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); } .grid-2-1 { grid-template-columns: 2fr 1fr; } .grid .kartu { margin-bottom: 0; } .grid { margin-bottom: 20px; } .kartu-angka { position: relative; overflow: hidden; } .kartu-angka::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: var(--aksen); } .kartu-angka.kuning::before { background: var(--kuning); } .kartu-angka.biru::before { background: #2f5d9e; } .kartu-angka.merah::before { background: var(--merah); } .kartu-angka .judul { color: var(--tinta-redup); font-size: .85rem; text-transform: uppercase; letter-spacing: .04em; } .kartu-angka .angka { font-family: Georgia, serif; font-size: 2.1rem; font-weight: 700; line-height: 1.15; margin-top: 4px; } .kartu-angka .ket { color: var(--tinta-redup); font-size: .85rem; } .tombol { display: inline-block; cursor: pointer; padding: 9px 16px; border-radius: 8px; border: 1px solid var(--aksen); background: var(--aksen); color: #fff; font: inherit; font-weight: 600; text-decoration: none; line-height: 1.2; } .tombol:hover { background: var(--aksen-gelap); border-color: var(--aksen-gelap); } .tombol-garis { background: transparent; color: inherit; border-color: currentColor; } .tombol-garis:hover { background: rgba(255, 255, 255, .12); border-color: currentColor; } .tombol-bahaya { background: var(--merah); border-color: var(--merah); } .tombol-bahaya:hover { background: #962e2e; border-color: #962e2e; } .tombol-kecil { padding: 5px 10px; font-size: .85rem; } .tombol-abu { background: #eceae3; color: var(--tinta); border-color: var(--garis); } .tombol-abu:hover { background: #e1ded4; border-color: var(--garis); } .tombol-lebar { width: 100%; padding: 12px; font-size: 1rem; } .form-grup { margin-bottom: 14px; } .form-grup label { display: block; font-weight: 600; margin-bottom: 5px; font-size: .9rem; } .form-grup .bantuan { font-size: .8rem; color: var(--tinta-redup); margin-top: 4px; } input[type=text], input[type=password], input[type=date], input[type=search], input[type=tel], select, textarea { width: 100%; padding: 9px 11px; font: inherit; color: var(--tinta); background: #fff; border: 1px solid #cfc9bb; border-radius: 8px; } input:focus, select:focus, textarea:focus { outline: 2px solid var(--aksen-muda); border-color: var(--aksen); } .form-baris { display: grid; gap: 14px; grid-template-columns: repeat(2, minmax(0, 1fr)); } .filter { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; } .filter .form-grup { margin-bottom: 0; flex: 1 1 160px; } .filter .form-grup.sempit { flex: 0 0 auto; } .gulung { overflow-x: auto; } table.tabel { width: 100%; border-collapse: collapse; font-size: .92rem; } .tabel th, .tabel td { padding: 10px 12px; text-align: left; border-bottom: 1px solid var(--garis); vertical-align: middle; } .tabel th { background: #faf8f3; font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: var(--tinta-redup); white-space: nowrap; } .tabel tbody tr:hover { background: #fcfbf8; } .tabel .kanan { text-align: right; } .tabel .tengah { text-align: center; } .tabel .aksi { white-space: nowrap; } .tabel .aksi form { display: inline; } .tabel tfoot td { font-weight: 700; background: #faf8f3; } .lencana { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: .76rem; font-weight: 600; background: #eceae3; color: var(--tinta); } .lencana-hijau { background: var(--hijau-muda); color: #1d6b3a; } .lencana-kuning { background: var(--kuning-muda); color: #8a5a0a; } .lencana-merah { background: var(--merah-muda); color: var(--merah); } .lencana-biru { background: #e4ecf8; color: #264f8c; } .pesan { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; border: 1px solid; } .pesan-sukses { background: var(--hijau-muda); border-color: #bfe0c8; color: #1d6b3a; } .pesan-galat { background: var(--merah-muda); border-color: #efc3c3; color: var(--merah); } .pesan-info { background: var(--kuning-muda); border-color: #efd9a4; color: #8a5a0a; } .kosong { color: var(--tinta-redup); text-align: center; padding: 24px 0; margin: 0; } .paginasi { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 16px; } .paginasi a, .paginasi span { padding: 6px 12px; border-radius: 8px; border: 1px solid var(--garis); background: #fff; text-decoration: none; font-size: .88rem; } .paginasi a:hover { background: var(--aksen-muda); } .paginasi a.aktif { background: var(--aksen); color: #fff; border-color: var(--aksen); } .paginasi .mati { color: #aaa; background: transparent; } .grafik-kolom { display: flex; align-items: stretch; gap: 5px; height: 240px; padding-top: 6px; } .kolom { flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: center; } .kolom-nilai { font-size: .72rem; color: var(--tinta-redup); height: 16px; line-height: 16px; } .kolom-batang { flex: 1; width: 100%; display: flex; align-items: flex-end; } .kolom-isi { width: 100%; background: var(--aksen); border-radius: 4px 4px 0 0; min-height: 0; transition: background .15s; } .kolom:hover .kolom-isi { background: var(--kuning); } .kolom-label { font-size: .7rem; color: var(--tinta-redup); margin-top: 5px; white-space: nowrap; overflow: hidden; text-overflow: clip; max-width: 100%; } .baris-batang { display: grid; grid-template-columns: 150px 1fr 110px; gap: 10px; align-items: center; margin-bottom: 9px; } .batang-label { font-size: .9rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; } .batang-jalur { background: #eeebe3; border-radius: 999px; height: 14px; overflow: hidden; } .batang-isi { height: 100%; background: var(--aksen); border-radius: 999px; } .batang-nilai { font-size: .88rem; text-align: right; font-variant-numeric: tabular-nums; } .halaman-tengah { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; background: radial-gradient(circle at 15% 20%, rgba(31, 122, 109, .13), transparent 45%), radial-gradient(circle at 85% 80%, rgba(201, 138, 27, .12), transparent 45%), var(--kertas); } .kotak-tengah { width: 100%; max-width: 440px; background: #fff; border: 1px solid var(--garis); border-radius: 14px; padding: 32px; box-shadow: 0 10px 40px rgba(27, 42, 65, .12); } .kotak-lebar { max-width: 560px; } .kotak-tengah .logo { font-size: 2.4rem; text-align: center; } .kotak-tengah h1 { text-align: center; margin: 4px 0 4px; } .kotak-tengah .subjudul { text-align: center; color: var(--tinta-redup); margin: 0 0 22px; } .tautan-bawah { text-align: center; margin-top: 18px; font-size: .88rem; } .tab-pilihan { display: flex; gap: 6px; margin-bottom: 18px; background: #f1eee6; padding: 5px; border-radius: 10px; } .tab-pilihan a { flex: 1; text-align: center; padding: 8px; border-radius: 7px; text-decoration: none; color: var(--tinta-redup); font-weight: 600; font-size: .92rem; } .tab-pilihan a.aktif { background: #fff; color: var(--aksen-gelap); box-shadow: 0 1px 3px rgba(0, 0, 0, .1); } .hasil-checkin { text-align: center; padding: 6px 0 2px; } .hasil-checkin .besar { font-size: 2.6rem; } .hasil-checkin .nama { font-family: Georgia, serif; font-size: 1.3rem; font-weight: 700; } @media (max-width: 1000px) { .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .grid-3, .grid-2-1 { grid-template-columns: 1fr; } } @media (max-width: 760px) { .tata-letak { flex-direction: column; } .sisi { width: 100%; height: auto; position: static; } .menu { display: flex; flex-wrap: wrap; gap: 4px; padding: 10px; } .menu a { margin: 0; padding: 8px 10px; font-size: .88rem; } .akun-sisi { display: flex; align-items: center; justify-content: space-between; gap: 10px; } .akun-peran { display: none; } .konten { padding: 20px 16px; } .grid-2, .grid-4 { grid-template-columns: 1fr; } .form-baris { grid-template-columns: 1fr; } .baris-batang { grid-template-columns: 100px 1fr 90px; } .grafik-kolom { gap: 2px; } .kolom-label { font-size: .6rem; } } @media print { .sisi, .tidak-dicetak, .paginasi, .kaki-halaman { display: none !important; } body { background: #fff; font-size: 12px; } .konten { padding: 0; } .kartu { box-shadow: none; border: none; padding: 0; } .kop-cetak { display: block !important; } } .kop-cetak { display: none; text-align: center; margin-bottom: 16px; border-bottom: 2px solid #000; padding-bottom: 10px; } .kop-cetak h2 { margin: 0; } </style>
</head>
<body>
<div class="halaman-tengah">
    <div class="kotak-tengah">
        <div class="logo">&#128214;</div>
        <h1>Masuk Admin</h1>
        <p class="subjudul"><?= h(NAMA_PERPUSTAKAAN) ?></p>

        <?= tampilkan_pesan() ?>
        <?php if ($galat !== ''): ?>
            <div class="pesan pesan-galat"><?= h($galat) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
            <?= kolom_csrf() ?>
            <div class="form-grup">
                <label for="nama_pengguna">Nama pengguna</label>
                <input type="text" id="nama_pengguna" name="nama_pengguna"
                       value="<?= h($nama_pengguna) ?>" required autofocus>
            </div>
            <div class="form-grup">
                <label for="kata_sandi">Kata sandi</label>
                <input type="password" id="kata_sandi" name="kata_sandi" required>
            </div>
            <button type="submit" class="tombol tombol-lebar">Masuk</button>
        </form>

        <p class="tautan-bawah"><a href="buku_tamu.php">&larr; Ke halaman buku tamu pengunjung</a></p>
    </div>
</div>
</body>
</html>
