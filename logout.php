<?php
// logout.php
// Menghancurkan session login dan redirect ke halaman login

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION = [];
session_destroy();

header('Location: login.php?success=logged_out');
exit;
?>
