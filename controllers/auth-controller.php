<?php
// controllers/auth-controller.php
// Memproses otentikasi login, register, dan logout di E-Desa Cogreg

require_once '../config/database.php';
require_once '../helpers/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek parameter action
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'register') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../register.php');
        exit;
    }

    $nama = input_clean($_POST['nama']);
    $nik = input_clean($_POST['nik']);
    $email = input_clean($_POST['email']);
    $password = $_POST['password'];
    $telepon = input_clean($_POST['telepon']);
    $alamat = input_clean($_POST['alamat']);

    // Validasi input wajib
    if (empty($nama) || empty($nik) || empty($email) || empty($password)) {
        header('Location: ../register.php?error=empty_fields');
        exit;
    }

    // Validasi panjang NIK
    if (strlen($nik) !== 16) {
        header('Location: ../register.php?error=invalid_nik');
        exit;
    }

    try {
        // Cek apakah NIK atau Email sudah terdaftar
        $stmt = $pdo->prepare("SELECT id FROM users WHERE nik = ? OR email = ?");
        $stmt->execute([$nik, $email]);
        if ($stmt->fetch()) {
            header('Location: ../register.php?error=already_exists');
            exit;
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Simpan masyarakat baru ke database
        $stmt = $pdo->prepare("INSERT INTO users (nama, nik, email, password, telepon, alamat, role) VALUES (?, ?, ?, ?, ?, ?, 'masyarakat')");
        $stmt->execute([$nama, $nik, $email, $hashedPassword, $telepon, $alamat]);

        header('Location: ../login.php?success=registered');
        exit;

    } catch (\PDOException $e) {
        header('Location: ../register.php?error=db_error');
        exit;
    }
} elseif ($action === 'login') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../login.php');
        exit;
    }

    $email = input_clean($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        header('Location: ../login.php?error=empty_fields');
        exit;
    }

    try {
        // Ambil data user berdasarkan email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Berhasil login, simpan session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['nik'] = $user['nik'];
            $_SESSION['role'] = $user['role'];

            // Arahkan ke dashboard masing-masing sesuai role
            if ($user['role'] === 'masyarakat') {
                header('Location: ../dashboard-masyarakat.php');
            } elseif ($user['role'] === 'petugas') {
                header('Location: ../dashboard-petugas.php');
            } elseif ($user['role'] === 'kades') {
                header('Location: ../dashboard-kades.php');
            }
            exit;
        } else {
            // Email atau Password salah
            header('Location: ../login.php?error=invalid_credentials');
            exit;
        }

    } catch (\PDOException $e) {
        header('Location: ../login.php?error=db_error');
        exit;
    }
} elseif ($action === 'update_profile') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../dashboard-masyarakat.php');
        exit;
    }

    $userId = $_SESSION['user_id'];
    $nama = input_clean($_POST['nama']);
    $email = input_clean($_POST['email']);
    $telepon = input_clean($_POST['telepon']);
    $alamat = input_clean($_POST['alamat']);

    if (empty($nama) || empty($email) || empty($telepon) || empty($alamat)) {
        header('Location: ../dashboard-masyarakat.php?error=empty_profile_fields#profil');
        exit;
    }

    try {
        // Cek jika email dipakai oleh user lain
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $userId]);
        if ($stmt->fetch()) {
            header('Location: ../dashboard-masyarakat.php?error=email_taken#profil');
            exit;
        }

        // Update ke database
        $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, telepon = ?, alamat = ? WHERE id = ?");
        $stmt->execute([$nama, $email, $telepon, $alamat, $userId]);

        // Perbarui session
        $_SESSION['nama'] = $nama;

        header('Location: ../dashboard-masyarakat.php?success=profile_updated#profil');
        exit;

    } catch (\PDOException $e) {
        header('Location: ../dashboard-masyarakat.php?error=db_error#profil');
        exit;
    }
} else {
    // Jika tidak ada action yang valid, kembalikan ke beranda
    header('Location: ../index.php');
    exit;
}
?>
