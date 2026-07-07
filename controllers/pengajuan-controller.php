<?php
// controllers/pengajuan-controller.php
// Memproses input pengajuan surat baru dari warga

require_once '../config/database.php';
require_once '../helpers/functions.php';
require_once '../helpers/auth.php';

checkLogin();

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'create') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../dashboard-masyarakat.php');
        exit;
    }

    $userId = $_SESSION['user_id'];
    $layananId = (int)$_POST['jenis_layanan_id'];
    $keperluan = input_clean($_POST['keperluan']);

    if (empty($layananId) || empty($keperluan)) {
        header('Location: ../dashboard-masyarakat.php?error=empty_fields#pengajuan');
        exit;
    }

    // Generate Nomor Pengajuan unik
    $noPengajuan = generate_no_pengajuan();

    try {
        $pdo->beginTransaction();

        // 1. Simpan data pengajuan utama
        $stmt = $pdo->prepare("INSERT INTO pengajuan (no_pengajuan, user_id, jenis_layanan_id, keperluan, status) VALUES (?, ?, ?, ?, 'antrean')");
        $stmt->execute([$noPengajuan, $userId, $layananId, $keperluan]);
        $pengajuanId = $pdo->lastInsertId();

        // Helper untuk memproses file upload
        function uploadSyaratFile($fileInputName, $docLabel, $noPengajuan, $pengajuanId, $pdo) {
            if (isset($_FILES[$fileInputName]) && $_FILES[$fileInputName]['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES[$fileInputName]['tmp_name'];
                $fileName = $_FILES[$fileInputName]['name'];
                $fileSize = $_FILES[$fileInputName]['size'];
                $fileType = $_FILES[$fileInputName]['type'];
                
                $fileNameCmps = explode(".", $fileName);
                $fileExtension = strtolower(end($fileNameCmps));
                
                // Buat nama file unik: [label]_[nopengajuan]_[time].[ext]
                $cleanLabel = strtolower(str_replace(' ', '_', $docLabel));
                $newFileName = $cleanLabel . "_" . str_replace('-', '_', $noPengajuan) . "_" . time() . "." . $fileExtension;
                
                $uploadFileDir = '../assets/uploads/syarat/';
                $dest_path = $uploadFileDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    // Simpan ke database tabel dokumen
                    $dbPath = 'assets/uploads/syarat/' . $newFileName;
                    $stmtDoc = $pdo->prepare("INSERT INTO dokumen (pengajuan_id, nama_dokumen, file_path, tipe_file, ukuran_file) VALUES (?, ?, ?, ?, ?)");
                    $stmtDoc->execute([$pengajuanId, $docLabel, $dbPath, $fileExtension, $fileSize]);
                    return true;
                }
            }
            return false;
        }

        // 2. Upload Dokumen Wajib KTP & KK
        $ktpUploaded = uploadSyaratFile('upload_ktp', 'Scan KTP Asli', $noPengajuan, $pengajuanId, $pdo);
        $kkUploaded = uploadSyaratFile('upload_kk', 'Scan Kartu Keluarga', $noPengajuan, $pengajuanId, $pdo);

        if (!$ktpUploaded || !$kkUploaded) {
            $pdo->rollBack();
            header('Location: ../dashboard-masyarakat.php?error=upload_failed#pengajuan');
            exit;
        }

        // 3. Upload Dokumen Surat Pengantar (Opsional)
        uploadSyaratFile('upload_pengantar', 'Scan Surat Pengantar RT/RW', $noPengajuan, $pengajuanId, $pdo);

        // 4. Buat Notifikasi otomatis ke user
        $stmtNotif = $pdo->prepare("INSERT INTO notifikasi (user_id, judul, pesan, tipe) VALUES (?, ?, ?, ?)");
        $stmtNotif->execute([$userId, 'Pengajuan Dikirim', "Pengajuan $noPengajuan berhasil dikirim dan masuk dalam antrean verifikasi staf.", 'info']);

        $pdo->commit();
        header('Location: ../dashboard-masyarakat.php?success=submitted');
        exit;

    } catch (\Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header('Location: ../dashboard-masyarakat.php?error=db_error#pengajuan');
        exit;
    }
} else {
    header('Location: ../dashboard-masyarakat.php');
    exit;
}
?>
