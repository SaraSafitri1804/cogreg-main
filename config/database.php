<?php
// config/database.php
// File konfigurasi koneksi database E-Desa Cogreg menggunakan PDO

$host = 'localhost';
$db   = 'edesa_cogreg';
$user = 'root';
$pass = ''; // Kata sandi bawaan Laragon adalah kosong
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Jangan tampilkan detail error database ke publik untuk keamanan
     die("Koneksi database gagal: " . $e->getMessage());
}
?>
