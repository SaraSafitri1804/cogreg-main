<?php
// helpers/auth.php
// Skrip otentikasi dan pengaman sesi login pengguna E-Desa

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Cek apakah user sudah login. Jika belum, lempar ke halaman login.
 */
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Cek apakah user memiliki role yang sesuai. Jika tidak, kembalikan ke dashboard defaultnya.
 * @param string $allowedRole Role yang diperbolehkan ('masyarakat', 'petugas', 'kades')
 */
function checkRole($allowedRole) {
    checkLogin();
    
    if ($_SESSION['role'] !== $allowedRole) {
        if ($_SESSION['role'] === 'masyarakat') {
            header('Location: dashboard-masyarakat.php');
        } elseif ($_SESSION['role'] === 'petugas') {
            header('Location: dashboard-petugas.php');
        } elseif ($_SESSION['role'] === 'kades') {
            header('Location: dashboard-kades.php');
        } else {
            header('Location: login.php');
        }
        exit;
    }
}
?>
