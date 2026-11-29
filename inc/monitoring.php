<?php
/**
 * fungsi_bantuan.php
 * Kumpulan fungsi yang dipakai bersama oleh semua halaman:
 * sesi login, proteksi CSRF, pesan notifikasi, format tanggal, paginasi, dan grafik sederhana.
 */


if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ------------------------------------------------------------
// Data referensi
// ------------------------------------------------------------
// Tujuan yang dipilih pengunjung di buku tamu. "Meminjam" dan "Mengembalikan" tidak dipilih,
// tetapi dihitung otomatis dari data Sirkulasi (lihat data_tujuan_gabungan).
const DAFTAR_TUJUAN = ['Membaca', 'Diskusi', 'Lainnya'];

// Jenis pengunjung = status anggota di sistem manajemen (satu sumber data)
define('DAFTAR_JENIS_PENGUNJUNG', array_combine(STATUS_ANGGOTA, STATUS_ANGGOTA));

const NAMA_BULAN = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

const NAMA_HARI = [
    1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
    5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
];

// ------------------------------------------------------------
// Umum
// ------------------------------------------------------------
function h($nilai): string
{
    return htmlspecialchars((string) ($nilai ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function arahkan(string $tujuan): void
{
    header('Location: ' . $tujuan);
    exit;
}

// ------------------------------------------------------------
// Login admin
// ------------------------------------------------------------
function sudah_login(): bool
{
    return !empty($_SESSION['admin_id']);
}

function wajib_login(): void
{
    if (!sudah_login()) {
        arahkan('login.php');
    }
}

function admin_saat_ini(): array
{
    return [
        'id'       => (int) ($_SESSION['admin_id'] ?? 0),
        'nama'     => (string) ($_SESSION['admin_nama'] ?? ''),
        'pengguna' => (string) ($_SESSION['admin_pengguna'] ?? ''),
    ];
}

// ------------------------------------------------------------
// Proteksi CSRF
// ------------------------------------------------------------
function token_csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function kolom_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . h(token_csrf()) . '">';
}

function periksa_csrf(): void
{
    $dikirim = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals(token_csrf(), $dikirim)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Silakan muat ulang halaman lalu coba lagi.');
    }
}

// ------------------------------------------------------------
// Pesan notifikasi (flash message)
// ------------------------------------------------------------
function atur_pesan(string $jenis, string $teks): void
{
    $_SESSION['pesan'][] = ['jenis' => $jenis, 'teks' => $teks];
}

function tampilkan_pesan(): string
{
    if (empty($_SESSION['pesan'])) {
        return '';
    }
    $html = '';
    foreach ($_SESSION['pesan'] as $pesan) {
        $html .= '<div class="pesan pesan-' . h($pesan['jenis']) . '">' . h($pesan['teks']) . '</div>';
    }
    unset($_SESSION['pesan']);
    return $html;
}

// ------------------------------------------------------------
// Format tanggal & durasi
// ------------------------------------------------------------
function format_tanggal(?string $tanggal, bool $dengan_hari = false): string
{
    if (!$tanggal) {
        return '-';
    }
    $waktu = strtotime($tanggal);
    $teks  = date('j', $waktu) . ' ' . NAMA_BULAN[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
    return $dengan_hari ? NAMA_HARI[(int) date('N', $waktu)] . ', ' . $teks : $teks;
}

function format_jam(?string $waktu): string
{
    return $waktu ? date('H:i', strtotime($waktu)) : '-';
}

function format_durasi(?int $menit): string
{
    if ($menit === null) {
        return '-';
    }
    if ($menit < 60) {
        return $menit . ' menit';
    }
    $jam  = intdiv($menit, 60);
    $sisa = $menit % 60;
    return $jam . ' jam' . ($sisa > 0 ? ' ' . $sisa . ' menit' : '');
}

/**
 * Membaca rentang tanggal ?dari=...&sampai=... dari URL dengan validasi.
 * @return array{0:string,1:string}
 */
function ambil_rentang_tanggal(string $bawaan_dari, string $bawaan_sampai): array
{
    $valid = static function (string $nilai): bool {
        $objek = DateTime::createFromFormat('Y-m-d', $nilai);
        return $objek && $objek->format('Y-m-d') === $nilai;
    };

    $dari   = (string) ($_GET['dari'] ?? '');
    $sampai = (string) ($_GET['sampai'] ?? '');

    if (!$valid($dari)) {
        $dari = $bawaan_dari;
    }
    if (!$valid($sampai)) {
        $sampai = $bawaan_sampai;
    }
    if ($dari > $sampai) {
        [$dari, $sampai] = [$sampai, $dari];
    }
    return [$dari, $sampai];
}

// ------------------------------------------------------------
// Paginasi
// ------------------------------------------------------------
function html_paginasi(int $total, int $per_halaman, int $halaman, array $parameter = []): string
{
    $jumlah_halaman = (int) ceil($total / max(1, $per_halaman));
    if ($jumlah_halaman <= 1) {
        return '';
    }

    $buat_tautan = static function (int $nomor, string $teks, bool $aktif = false, bool $mati = false) use ($parameter): string {
        if ($mati) {
            return '<span class="mati">' . $teks . '</span>';
        }
        $alamat = '?' . http_build_query(array_merge($parameter, ['halaman' => $nomor]));
        return '<a href="' . h($alamat) . '"' . ($aktif ? ' class="aktif"' : '') . '>' . $teks . '</a>';
    };

    $awal  = max(1, $halaman - 2);
    $akhir = min($jumlah_halaman, $halaman + 2);

    $html  = '<nav class="paginasi">';
    $html .= $buat_tautan($halaman - 1, '&laquo; Sebelumnya', false, $halaman <= 1);
    if ($awal > 1) {
        $html .= $buat_tautan(1, '1');
        if ($awal > 2) {
            $html .= '<span class="mati">&hellip;</span>';
        }
    }
    for ($i = $awal; $i <= $akhir; $i++) {
        $html .= $buat_tautan($i, (string) $i, $i === $halaman);
    }
    if ($akhir < $jumlah_halaman) {
        if ($akhir < $jumlah_halaman - 1) {
            $html .= '<span class="mati">&hellip;</span>';
        }
        $html .= $buat_tautan($jumlah_halaman, (string) $jumlah_halaman);
    }
    $html .= $buat_tautan($halaman + 1, 'Berikutnya &raquo;', false, $halaman >= $jumlah_halaman);
    $html .= '</nav>';

    return $html;
}

function halaman_saat_ini(): int
{
    return max(1, (int) ($_GET['halaman'] ?? 1));
}

// ------------------------------------------------------------
// Grafik sederhana (HTML + CSS, tanpa pustaka luar)
// ------------------------------------------------------------

/**
 * Grafik kolom vertikal.
 * @param array<int,array{0:string,1:int}> $data  daftar [label, nilai]
 */
function grafik_kolom(array $data, string $satuan = 'kunjungan'): string
{
    if (!$data) {
        return '<p class="kosong">Belum ada data.</p>';
    }
    $maks = max(1, ...array_map(static fn($baris) => (int) $baris[1], $data));

    $html = '<div class="grafik-kolom">';
    foreach ($data as [$label, $nilai]) {
        $nilai  = (int) $nilai;
        $tinggi = $nilai > 0 ? max(2, round($nilai / $maks * 100)) : 0;
        $html  .= '<div class="kolom" title="' . h($label . ': ' . $nilai . ' ' . $satuan) . '">'
                . '<span class="kolom-nilai">' . ($nilai > 0 ? $nilai : '') . '</span>'
                . '<div class="kolom-batang"><div class="kolom-isi" style="height:' . $tinggi . '%"></div></div>'
                . '<span class="kolom-label">' . h($label) . '</span>'
                . '</div>';
    }
    return $html . '</div>';
}

/**
 * Grafik batang horizontal dengan persentase dari total.
 * @param array<int,array{0:string,1:int}> $data  daftar [label, nilai]
 */
function grafik_batang(array $data): string
{
    if (!$data) {
        return '<p class="kosong">Belum ada data.</p>';
    }
    $total = max(1, array_sum(array_map(static fn($baris) => (int) $baris[1], $data)));
    $maks  = max(1, ...array_map(static fn($baris) => (int) $baris[1], $data));

    $html = '<div class="grafik-batang">';
    foreach ($data as [$label, $nilai]) {
        $nilai    = (int) $nilai;
        $lebar    = round($nilai / $maks * 100);
        $persen   = round($nilai / $total * 100, 1);
        $html    .= '<div class="baris-batang">'
                  . '<div class="batang-label">' . h($label) . '</div>'
                  . '<div class="batang-jalur"><div class="batang-isi" style="width:' . $lebar . '%"></div></div>'
                  . '<div class="batang-nilai">' . number_format($nilai, 0, ',', '.') . ' <small>(' . str_replace('.', ',', (string) $persen) . '%)</small></div>'
                  . '</div>';
    }
    return $html . '</div>';
}

function angka(int|float $nilai, int $desimal = 0): string
{
    return number_format($nilai, $desimal, ',', '.');
}

// ------------------------------------------------------------
// Pertanyaan ke database
// ------------------------------------------------------------

/** Mengambil satu nilai (misalnya hasil COUNT) dari sebuah query. */
function nilai_tunggal(string $sql, array $parameter = []): int|float
{
    $perintah = ambil_koneksi()->prepare($sql);
    $perintah->execute($parameter);
    $nilai = $perintah->fetchColumn();
    return $nilai === false || $nilai === null ? 0 : $nilai + 0;
}

/** Batas awal (inklusif) dan akhir (eksklusif) sebuah rentang tanggal untuk query waktu_masuk. */
function batas_waktu(string $dari, string $sampai): array
{
    return [$dari . ' 00:00:00', date('Y-m-d', strtotime($sampai . ' +1 day')) . ' 00:00:00'];
}

/**
 * Tujuan kunjungan gabungan: buku tamu (Membaca, Diskusi, Lainnya) + Sirkulasi (Meminjam, Mengembalikan).
 * $mulai/$akhir = batas waktu [mulai, akhir).  Hasil: daftar [label, jumlah] urut terbanyak.
 */
function data_tujuan_gabungan(string $mulai, string $akhir): array
{
    $perintah = ambil_koneksi()->prepare(
        'SELECT tujuan, COUNT(*) FROM kunjungan WHERE waktu_masuk >= ? AND waktu_masuk < ? GROUP BY tujuan'
    );
    $perintah->execute([$mulai, $akhir]);
    $hasil = [];
    foreach ($perintah->fetchAll(PDO::FETCH_NUM) as [$tujuan, $jumlah]) {
        if (strpos((string) $tujuan, 'Meminjam') === 0) {
            continue; // data lama: kini dihitung dari Sirkulasi
        }
        $kunci = in_array($tujuan, DAFTAR_TUJUAN, true) ? $tujuan : 'Lainnya';
        $hasil[$kunci] = ($hasil[$kunci] ?? 0) + (int) $jumlah;
    }
    $hasil['Meminjam']      = (int) nilai_tunggal('SELECT COUNT(*) FROM peminjaman WHERE tgl_pinjam >= DATE(?) AND tgl_pinjam < DATE(?)', [$mulai, $akhir]);
    $hasil['Mengembalikan'] = (int) nilai_tunggal('SELECT COUNT(*) FROM peminjaman WHERE tgl_kembali >= DATE(?) AND tgl_kembali < DATE(?)', [$mulai, $akhir]);

    $data = [];
    foreach ($hasil as $label => $jumlah) {
        if ($jumlah > 0) {
            $data[] = [$label, $jumlah];
        }
    }
    usort($data, static fn($a, $b) => $b[1] <=> $a[1]);
    return $data;
}
