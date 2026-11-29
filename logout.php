<?php
/**
 * logout.php
 * Mengakhiri sesi admin lalu kembali ke halaman login.
 */

require_once __DIR__ . '/config.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
}
session_destroy();

session_start();
atur_pesan('sukses', 'Anda sudah keluar dari sistem.');
arahkan('login.php');
