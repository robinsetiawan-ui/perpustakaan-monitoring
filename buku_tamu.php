<?php
/**
 * buku_tamu.php
 * Halaman check-in / check-out pengunjung (bisa dipasang di komputer meja depan).
 *  - Anggota : ketik atau scan nomor anggota. Scan pertama = masuk, scan berikutnya di hari yang sama = keluar.
 *  - Tamu    : isi nama dan asal instansi (check-out tamu dilakukan petugas dari menu Data Kunjungan).
 */

define('HALAMAN_PUBLIK', true);
require_once __DIR__ . '/config.php';

$pdo  = ambil_koneksi();
$mode = ($_GET['mode'] ?? 'anggota') === 'tamu' ? 'tamu' : 'anggota';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksa_csrf();

    $mode_kirim = ($_POST['mode'] ?? '') === 'tamu' ? 'tamu' : 'anggota';
    $tujuan     = (string) ($_POST['tujuan'] ?? '');
    if (!in_array($tujuan, DAFTAR_TUJUAN, true)) {
        $tujuan = DAFTAR_TUJUAN[0];
    }

    $sekarang = date('Y-m-d H:i:s');
    [$mulai_hari, $akhir_hari] = batas_waktu(date('Y-m-d'), date('Y-m-d'));

    if ($mode_kirim === 'anggota') {
        $nomor = trim((string) ($_POST['nomor_anggota'] ?? ''));

        if ($nomor === '') {
            atur_pesan('galat', 'Nomor anggota wajib diisi.');
        } else {
            $perintah = $pdo->prepare('SELECT id, nama, status AS jenis_anggota, fakultas_jurusan, aktif FROM anggota WHERE no_anggota = ? LIMIT 1');
            $perintah->execute([$nomor]);
            $anggota = $perintah->fetch();

            if (!$anggota) {
                atur_pesan('galat', 'Nomor anggota "' . $nomor . '" tidak ditemukan. Jika belum terdaftar, gunakan tab Tamu.');
            } elseif (!$anggota['aktif']) {
                atur_pesan('galat', 'Keanggotaan ' . $anggota['nama'] . ' tidak aktif. Silakan hubungi petugas perpustakaan.');
            } else {
                // Apakah anggota ini masih tercatat di dalam hari ini?
                $perintah = $pdo->prepare(
                    'SELECT id, waktu_masuk FROM kunjungan
                      WHERE anggota_id = ? AND waktu_masuk >= ? AND waktu_masuk < ? AND waktu_keluar IS NULL
                      ORDER BY waktu_masuk DESC LIMIT 1'
                );
                $perintah->execute([$anggota['id'], $mulai_hari, $akhir_hari]);
                $terbuka = $perintah->fetch();

                if ($terbuka) {
                    $pdo->prepare('UPDATE kunjungan SET waktu_keluar = ? WHERE id = ?')->execute([$sekarang, $terbuka['id']]);
                    $_SESSION['hasil_checkin'] = [
                        'jenis'  => 'keluar',
                        'nama'   => $anggota['nama'],
                        'durasi' => (int) round((strtotime($sekarang) - strtotime($terbuka['waktu_masuk'])) / 60),
                    ];
                } else {
                    $pdo->prepare(
                        'INSERT INTO kunjungan (anggota_id, nama_pengunjung, jenis_pengunjung, asal_instansi, tujuan, waktu_masuk)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    )->execute([
                        $anggota['id'], $anggota['nama'], $anggota['jenis_anggota'],
                        $anggota['fakultas_jurusan'], $tujuan, $sekarang,
                    ]);
                    $_SESSION['hasil_checkin'] = ['jenis' => 'masuk', 'nama' => $anggota['nama'], 'tujuan' => $tujuan];
                }
            }
        }
    } else {
        $nama     = trim((string) ($_POST['nama_pengunjung'] ?? ''));
        $instansi = trim((string) ($_POST['asal_instansi'] ?? ''));

        if ($nama === '') {
            atur_pesan('galat', 'Nama pengunjung wajib diisi.');
        } elseif (mb_strlen($nama) > 100 || mb_strlen($instansi) > 100) {
            atur_pesan('galat', 'Nama dan asal instansi maksimal 100 karakter.');
        } else {
            $pdo->prepare(
                "INSERT INTO kunjungan (anggota_id, nama_pengunjung, jenis_pengunjung, asal_instansi, tujuan, waktu_masuk)
                 VALUES (NULL, ?, 'Umum', ?, ?, ?)"
            )->execute([$nama, $instansi !== '' ? $instansi : null, $tujuan, $sekarang]);
            $_SESSION['hasil_checkin'] = ['jenis' => 'masuk', 'nama' => $nama, 'tujuan' => $tujuan];
        }
    }

    arahkan('buku_tamu.php?mode=' . $mode_kirim);
}

$hasil = $_SESSION['hasil_checkin'] ?? null;
unset($_SESSION['hasil_checkin']);

[$mulai_hari, $akhir_hari] = batas_waktu(date('Y-m-d'), date('Y-m-d'));
$sedang_di_dalam = (int) nilai_tunggal(
    'SELECT COUNT(*) FROM kunjungan WHERE waktu_masuk >= ? AND waktu_masuk < ? AND waktu_keluar IS NULL',
    [$mulai_hari, $akhir_hari]
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buku Tamu &middot; <?= h(NAMA_PERPUSTAKAAN) ?></title>
    <style> :root { --kertas: #f6f4ef; --putih: #ffffff; --tinta: #1d2733; --tinta-redup: #5d6b7a; --garis: #e2ddd2; --sisi: #1b2a41; --sisi-teks: #c9d3e0; --aksen: #4f46e5; --aksen-gelap: #4338ca; --aksen-muda: #eef2ff; --kuning: #c98a1b; --merah: #b83b3b; --merah-muda: #fbeaea; --hijau-muda: #e6f4ea; --kuning-muda: #fdf3dc; --bayangan: 0 1px 2px rgba(27, 42, 65, .06), 0 4px 14px rgba(27, 42, 65, .06); --jari: 10px; } * { box-sizing: border-box; } html, body { margin: 0; padding: 0; } body { font-family: "Segoe UI", system-ui, -apple-system, "Helvetica Neue", Arial, sans-serif; font-size: 15px; line-height: 1.5; color: var(--tinta); background: var(--kertas); } h1, h2, h3 { font-family: Georgia, "Times New Roman", serif; font-weight: 700; margin: 0; } h1 { font-size: 1.6rem; } h2 { font-size: 1.15rem; margin-bottom: 14px; } h3 { font-size: 1rem; margin-bottom: 10px; } a { color: var(--aksen-gelap); } small { color: var(--tinta-redup); } .tata-letak { display: flex; min-height: 100vh; } .sisi { width: 250px; flex-shrink: 0; background: var(--sisi); color: var(--sisi-teks); display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh; } .merek { display: flex; gap: 12px; align-items: center; padding: 22px 20px; border-bottom: 1px solid rgba(255, 255, 255, .08); } .merek-ikon { font-size: 1.8rem; } .merek strong { display: block; color: #fff; font-family: Georgia, serif; font-size: 1.02rem; line-height: 1.2; } .merek small { color: #8fa1b8; } .menu { padding: 14px 10px; flex: 1; overflow-y: auto; } .menu a { display: flex; gap: 10px; align-items: center; padding: 10px 12px; margin-bottom: 2px; color: var(--sisi-teks); text-decoration: none; border-radius: 8px; } .menu a:hover { background: rgba(255, 255, 255, .07); color: #fff; } .menu a.aktif { background: var(--aksen); color: #fff; font-weight: 600; } .menu-ikon { width: 20px; text-align: center; opacity: .85; } .akun-sisi { padding: 16px 20px; border-top: 1px solid rgba(255, 255, 255, .08); } .akun-nama { color: #fff; font-weight: 600; } .akun-peran { font-size: .8rem; color: #8fa1b8; margin-bottom: 10px; } .konten { flex: 1; min-width: 0; padding: 28px 32px 20px; } .kepala-halaman { display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 8px; margin-bottom: 22px; } .tanggal-hari-ini { color: var(--tinta-redup); font-size: .92rem; } .kaki-halaman { margin-top: 36px; padding-top: 14px; border-top: 1px solid var(--garis); color: var(--tinta-redup); font-size: .82rem; } .kartu { background: var(--putih); border: 1px solid var(--garis); border-radius: var(--jari); padding: 20px; box-shadow: var(--bayangan); margin-bottom: 20px; } .kartu > h2:first-child { margin-top: 0; } .grid { display: grid; gap: 20px; } .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } .grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)); } .grid-2-1 { grid-template-columns: 2fr 1fr; } .grid .kartu { margin-bottom: 0; } .grid { margin-bottom: 20px; } .kartu-angka { position: relative; overflow: hidden; } .kartu-angka::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 5px; background: var(--aksen); } .kartu-angka.kuning::before { background: var(--kuning); } .kartu-angka.biru::before { background: #2f5d9e; } .kartu-angka.merah::before { background: var(--merah); } .kartu-angka .judul { color: var(--tinta-redup); font-size: .85rem; text-transform: uppercase; letter-spacing: .04em; } .kartu-angka .angka { font-family: Georgia, serif; font-size: 2.1rem; font-weight: 700; line-height: 1.15; margin-top: 4px; } .kartu-angka .ket { color: var(--tinta-redup); font-size: .85rem; } .tombol { display: inline-block; cursor: pointer; padding: 9px 16px; border-radius: 8px; border: 1px solid var(--aksen); background: var(--aksen); color: #fff; font: inherit; font-weight: 600; text-decoration: none; line-height: 1.2; } .tombol:hover { background: var(--aksen-gelap); border-color: var(--aksen-gelap); } .tombol-garis { background: transparent; color: inherit; border-color: currentColor; } .tombol-garis:hover { background: rgba(255, 255, 255, .12); border-color: currentColor; } .tombol-bahaya { background: var(--merah); border-color: var(--merah); } .tombol-bahaya:hover { background: #962e2e; border-color: #962e2e; } .tombol-kecil { padding: 5px 10px; font-size: .85rem; } .tombol-abu { background: #eceae3; color: var(--tinta); border-color: var(--garis); } .tombol-abu:hover { background: #e1ded4; border-color: var(--garis); } .tombol-lebar { width: 100%; padding: 12px; font-size: 1rem; } .form-grup { margin-bottom: 14px; } .form-grup label { display: block; font-weight: 600; margin-bottom: 5px; font-size: .9rem; } .form-grup .bantuan { font-size: .8rem; color: var(--tinta-redup); margin-top: 4px; } input[type=text], input[type=password], input[type=date], input[type=search], input[type=tel], select, textarea { width: 100%; padding: 9px 11px; font: inherit; color: var(--tinta); background: #fff; border: 1px solid #cfc9bb; border-radius: 8px; } input:focus, select:focus, textarea:focus { outline: 2px solid var(--aksen-muda); border-color: var(--aksen); } .form-baris { display: grid; gap: 14px; grid-template-columns: repeat(2, minmax(0, 1fr)); } .filter { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; } .filter .form-grup { margin-bottom: 0; flex: 1 1 160px; } .filter .form-grup.sempit { flex: 0 0 auto; } .gulung { overflow-x: auto; } table.tabel { width: 100%; border-collapse: collapse; font-size: .92rem; } .tabel th, .tabel td { padding: 10px 12px; text-align: left; border-bottom: 1px solid var(--garis); vertical-align: middle; } .tabel th { background: #faf8f3; font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: var(--tinta-redup); white-space: nowrap; } .tabel tbody tr:hover { background: #fcfbf8; } .tabel .kanan { text-align: right; } .tabel .tengah { text-align: center; } .tabel .aksi { white-space: nowrap; } .tabel .aksi form { display: inline; } .tabel tfoot td { font-weight: 700; background: #faf8f3; } .lencana { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: .76rem; font-weight: 600; background: #eceae3; color: var(--tinta); } .lencana-hijau { background: var(--hijau-muda); color: #1d6b3a; } .lencana-kuning { background: var(--kuning-muda); color: #8a5a0a; } .lencana-merah { background: var(--merah-muda); color: var(--merah); } .lencana-biru { background: #e4ecf8; color: #264f8c; } .pesan { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; border: 1px solid; } .pesan-sukses { background: var(--hijau-muda); border-color: #bfe0c8; color: #1d6b3a; } .pesan-galat { background: var(--merah-muda); border-color: #efc3c3; color: var(--merah); } .pesan-info { background: var(--kuning-muda); border-color: #efd9a4; color: #8a5a0a; } .kosong { color: var(--tinta-redup); text-align: center; padding: 24px 0; margin: 0; } .paginasi { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 16px; } .paginasi a, .paginasi span { padding: 6px 12px; border-radius: 8px; border: 1px solid var(--garis); background: #fff; text-decoration: none; font-size: .88rem; } .paginasi a:hover { background: var(--aksen-muda); } .paginasi a.aktif { background: var(--aksen); color: #fff; border-color: var(--aksen); } .paginasi .mati { color: #aaa; background: transparent; } .grafik-kolom { display: flex; align-items: stretch; gap: 5px; height: 240px; padding-top: 6px; } .kolom { flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: center; } .kolom-nilai { font-size: .72rem; color: var(--tinta-redup); height: 16px; line-height: 16px; } .kolom-batang { flex: 1; width: 100%; display: flex; align-items: flex-end; } .kolom-isi { width: 100%; background: var(--aksen); border-radius: 4px 4px 0 0; min-height: 0; transition: background .15s; } .kolom:hover .kolom-isi { background: var(--kuning); } .kolom-label { font-size: .7rem; color: var(--tinta-redup); margin-top: 5px; white-space: nowrap; overflow: hidden; text-overflow: clip; max-width: 100%; } .baris-batang { display: grid; grid-template-columns: 150px 1fr 110px; gap: 10px; align-items: center; margin-bottom: 9px; } .batang-label { font-size: .9rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; } .batang-jalur { background: #eeebe3; border-radius: 999px; height: 14px; overflow: hidden; } .batang-isi { height: 100%; background: var(--aksen); border-radius: 999px; } .batang-nilai { font-size: .88rem; text-align: right; font-variant-numeric: tabular-nums; } .halaman-tengah { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; background: radial-gradient(circle at 15% 20%, rgba(31, 122, 109, .13), transparent 45%), radial-gradient(circle at 85% 80%, rgba(201, 138, 27, .12), transparent 45%), var(--kertas); } .kotak-tengah { width: 100%; max-width: 440px; background: #fff; border: 1px solid var(--garis); border-radius: 14px; padding: 32px; box-shadow: 0 10px 40px rgba(27, 42, 65, .12); } .kotak-lebar { max-width: 560px; } .kotak-tengah .logo { font-size: 2.4rem; text-align: center; } .kotak-tengah h1 { text-align: center; margin: 4px 0 4px; } .kotak-tengah .subjudul { text-align: center; color: var(--tinta-redup); margin: 0 0 22px; } .tautan-bawah { text-align: center; margin-top: 18px; font-size: .88rem; } .tab-pilihan { display: flex; gap: 6px; margin-bottom: 18px; background: #f1eee6; padding: 5px; border-radius: 10px; } .tab-pilihan a { flex: 1; text-align: center; padding: 8px; border-radius: 7px; text-decoration: none; color: var(--tinta-redup); font-weight: 600; font-size: .92rem; } .tab-pilihan a.aktif { background: #fff; color: var(--aksen-gelap); box-shadow: 0 1px 3px rgba(0, 0, 0, .1); } .hasil-checkin { text-align: center; padding: 6px 0 2px; } .hasil-checkin .besar { font-size: 2.6rem; } .hasil-checkin .nama { font-family: Georgia, serif; font-size: 1.3rem; font-weight: 700; } @media (max-width: 1000px) { .grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .grid-3, .grid-2-1 { grid-template-columns: 1fr; } } @media (max-width: 760px) { .tata-letak { flex-direction: column; } .sisi { width: 100%; height: auto; position: static; } .menu { display: flex; flex-wrap: wrap; gap: 4px; padding: 10px; } .menu a { margin: 0; padding: 8px 10px; font-size: .88rem; } .akun-sisi { display: flex; align-items: center; justify-content: space-between; gap: 10px; } .akun-peran { display: none; } .konten { padding: 20px 16px; } .grid-2, .grid-4 { grid-template-columns: 1fr; } .form-baris { grid-template-columns: 1fr; } .baris-batang { grid-template-columns: 100px 1fr 90px; } .grafik-kolom { gap: 2px; } .kolom-label { font-size: .6rem; } } @media print { .sisi, .tidak-dicetak, .paginasi, .kaki-halaman { display: none !important; } body { background: #fff; font-size: 12px; } .konten { padding: 0; } .kartu { box-shadow: none; border: none; padding: 0; } .kop-cetak { display: block !important; } } .kop-cetak { display: none; text-align: center; margin-bottom: 16px; border-bottom: 2px solid #000; padding-bottom: 10px; } .kop-cetak h2 { margin: 0; } </style>
</head>
<body>
<div class="halaman-tengah">
    <div class="kotak-tengah kotak-lebar">
        <div class="logo">&#128214;</div>
        <h1>Selamat Datang</h1>
        <p class="subjudul"><?= h(NAMA_PERPUSTAKAAN) ?><br>
            <small><?= h(format_tanggal(date('Y-m-d'), true)) ?> &middot; <?= $sedang_di_dalam ?> pengunjung di dalam</small></p>

        <?= tampilkan_pesan() ?>

        <?php if ($hasil): ?>
            <div class="pesan pesan-sukses hasil-checkin">
                <?php if ($hasil['jenis'] === 'masuk'): ?>
                    <div class="besar">&#9989;</div>
                    <div class="nama"><?= h($hasil['nama']) ?></div>
                    <div>Check-in berhasil &middot; tujuan: <?= h($hasil['tujuan']) ?></div>
                <?php else: ?>
                    <div class="besar">&#128075;</div>
                    <div class="nama"><?= h($hasil['nama']) ?></div>
                    <div>Check-out berhasil &middot; lama berkunjung <?= h(format_durasi($hasil['durasi'])) ?>. Sampai jumpa!</div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="tab-pilihan">
            <a href="?mode=anggota" class="<?= $mode === 'anggota' ? 'aktif' : '' ?>">Anggota</a>
            <a href="?mode=tamu" class="<?= $mode === 'tamu' ? 'aktif' : '' ?>">Tamu / Non-anggota</a>
        </div>

        <form method="post" autocomplete="off">
            <?= kolom_csrf() ?>
            <input type="hidden" name="mode" value="<?= h($mode) ?>">

            <?php if ($mode === 'anggota'): ?>
                <div class="form-grup">
                    <label for="nomor_anggota">Nomor anggota / NIM / NIP</label>
                    <input type="text" id="nomor_anggota" name="nomor_anggota" required autofocus
                           placeholder="Ketik atau scan kartu anggota">
                    <div class="bantuan">Scan pertama = masuk, scan berikutnya hari ini = keluar.</div>
                </div>
            <?php else: ?>
                <div class="form-grup">
                    <label for="nama_pengunjung">Nama lengkap</label>
                    <input type="text" id="nama_pengunjung" name="nama_pengunjung" maxlength="100" required autofocus>
                </div>
                <div class="form-grup">
                    <label for="asal_instansi">Asal instansi (opsional)</label>
                    <input type="text" id="asal_instansi" name="asal_instansi" maxlength="100"
                           placeholder="Sekolah, kampus, kantor, atau umum">
                </div>
            <?php endif; ?>

            <div class="form-grup">
                <label for="tujuan">Tujuan kunjungan</label>
                <select id="tujuan" name="tujuan">
                    <?php foreach (DAFTAR_TUJUAN as $pilihan): ?>
                        <option value="<?= h($pilihan) ?>"><?= h($pilihan) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="bantuan">Meminjam atau mengembalikan buku? Cukup ke meja sirkulasi, otomatis tercatat &mdash; tidak perlu dipilih di sini.</div>
            </div>

            <button type="submit" class="tombol tombol-lebar"><?= $mode === 'anggota' ? 'Check-in / Check-out' : 'Catat kunjungan' ?></button>
        </form>

        <p class="tautan-bawah">
            <?php if (sudah_login()): ?>
                <a href="monitoring.php">&larr; Kembali ke dasbor admin</a>
            <?php else: ?>
                <a href="login.php">Masuk sebagai admin &rarr;</a>
            <?php endif; ?>
        </p>
    </div>
</div>
</body>
</html>
