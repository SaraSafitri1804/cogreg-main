<?php
// controllers/verifikasi-controller.php
// Logika backend petugas untuk memproses persetujuan berkas dan manajemen template

require_once '../config/database.php';
require_once '../helpers/functions.php';
require_once '../helpers/auth.php';

checkRole('petugas');

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'verifikasi') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../dashboard-petugas.php');
        exit;
    }

    $pengajuanId = (int)$_POST['pengajuan_id'];
    $statusVerif = input_clean($_POST['status_verif']); // 'diproses' (setuju) atau 'revisi'
    $catatan = input_clean($_POST['catatan_petugas']);

    if (empty($pengajuanId) || empty($statusVerif)) {
        header('Location: ../dashboard-petugas.php?error=empty_fields');
        exit;
    }

    if ($statusVerif === 'revisi' && empty($catatan)) {
        header('Location: ../dashboard-petugas.php?error=empty_notes');
        exit;
    }

    try {
        $pdo->beginTransaction();

        // 1. Ambil data pengajuan & pemohon
        $stmt = $pdo->prepare("SELECT user_id, no_pengajuan FROM pengajuan WHERE id = ?");
        $stmt->execute([$pengajuanId]);
        $pengajuan = $stmt->fetch();

        if (!$pengajuan) {
            $pdo->rollBack();
            header('Location: ../dashboard-petugas.php?error=not_found');
            exit;
        }

        $wargaId = $pengajuan['user_id'];
        $noPengajuan = $pengajuan['no_pengajuan'];

        // 2. Update status pengajuan
        $stmt = $pdo->prepare("UPDATE pengajuan SET status = ?, catatan_petugas = ? WHERE id = ?");
        $stmt->execute([$statusVerif, $catatan, $pengajuanId]);

        // 3. Masukkan notifikasi untuk warga pemohon
        $judulNotif = "";
        $pesanNotif = "";
        if ($statusVerif === 'diproses') {
            $judulNotif = "Berkas Disetujui Staf";
            $pesanNotif = "Berkas pengajuan $noPengajuan disetujui petugas dan diteruskan ke Kades untuk ditandatangani.";
        } else {
            $judulNotif = "Berkas Perlu Revisi";
            $pesanNotif = "Pengajuan $noPengajuan ditangguhkan. Catatan: \"$catatan\". Harap perbaiki berkas.";
        }

        $stmtNotif = $pdo->prepare("INSERT INTO notifikasi (user_id, judul, pesan, tipe) VALUES (?, ?, ?, ?)");
        $stmtNotif->execute([$wargaId, $judulNotif, $pesanNotif, ($statusVerif === 'diproses' ? 'success' : 'warning')]);

        $pdo->commit();
        header('Location: ../dashboard-petugas.php?success=verified');
        exit;

    } catch (\PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        header('Location: ../dashboard-petugas.php?error=db_error');
        exit;
    }
}

elseif ($action === 'create_template') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../dashboard-petugas.php#template');
        exit;
    }

    $namaLayanan = input_clean($_POST['nama_layanan']);
    $metode = input_clean($_POST['metode_pembuatan']);
    $content = isset($_POST['isi_template']) ? $_POST['isi_template'] : '';

    if (empty($namaLayanan) || empty($metode)) {
        header('Location: ../dashboard-petugas.php?error=empty_fields#template');
        exit;
    }

    $fileNameDb = "";

    try {
        if ($metode === 'upload') {
            // Upload file Word
            if (isset($_FILES['file_template']) && $_FILES['file_template']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['file_template']['tmp_name'];
                $fileName = $_FILES['file_template']['name'];
                
                $fileNameCmps = explode(".", $fileName);
                $fileExtension = strtolower(end($fileNameCmps));
                
                $newFileName = "template_" . strtolower(str_replace(' ', '_', $namaLayanan)) . "_" . time() . "." . $fileExtension;
                $destPath = '../assets/templates/' . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    $fileNameDb = 'assets/templates/' . $newFileName;
                } else {
                    header('Location: ../dashboard-petugas.php?error=upload_failed#template');
                    exit;
                }
            } else {
                header('Location: ../dashboard-petugas.php?error=empty_file#template');
                exit;
            }
        } else {
            // Gunakan editor text/HTML
            $fileNameDb = $content; // Simpan isi template HTML mentah ke kolom database
        }

        // Simpan jenis layanan baru ke database
        $stmt = $pdo->prepare("INSERT INTO jenis_layanan (nama_layanan, deskripsi, syarat_dokumen, template_surat) VALUES (?, ?, ?, ?)");
        $stmt->execute([$namaLayanan, 'Layanan surat dinas yang dibuat dinamis oleh petugas.', 'KTP, KK', $fileNameDb]);

        header('Location: ../dashboard-petugas.php?success=template_created#template');
        exit;

    } catch (\PDOException $e) {
        header('Location: ../dashboard-petugas.php?error=db_error#template');
        exit;
    }
}

elseif ($action === 'block_user') {
    $userId = (int)$_GET['user_id'];
    
    try {
        // Toggle role atau hapus user (Simulasi Blokir: di real app bisa diubah status_aktifnya. Di sini kita hapus saja)
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'masyarakat'");
        $stmt->execute([$userId]);
        
        header('Location: ../dashboard-petugas.php?success=user_blocked#warga');
        exit;
    } catch (\PDOException $e) {
        header('Location: ../dashboard-petugas.php?error=db_error#warga');
        exit;
    }
}

elseif ($action === 'delete_template') {
    $templateId = (int)$_GET['id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM jenis_layanan WHERE id = ?");
        $stmt->execute([$templateId]);
        
        header('Location: ../dashboard-petugas.php?success=template_deleted#template');
        exit;
    } catch (\PDOException $e) {
        if ($e->getCode() == '23000') {
            header('Location: ../dashboard-petugas.php?error=template_in_use#template');
        } else {
            header('Location: ../dashboard-petugas.php?error=db_error#template');
        }
        exit;
    }
}

elseif ($action === 'update_template') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../dashboard-petugas.php#template');
        exit;
    }

    $templateId = (int)$_POST['template_id'];
    $namaLayanan = input_clean($_POST['nama_layanan']);
    $metode = input_clean($_POST['metode_pembuatan']);
    $content = isset($_POST['isi_template']) ? $_POST['isi_template'] : '';

    if (empty($templateId) || empty($namaLayanan) || empty($metode)) {
        header('Location: ../dashboard-petugas.php?error=empty_fields#template');
        exit;
    }

    try {
        $fileNameDb = "";
        
        $stmtOld = $pdo->prepare("SELECT template_surat FROM jenis_layanan WHERE id = ?");
        $stmtOld->execute([$templateId]);
        $oldTemp = $stmtOld->fetch();
        $fileNameDb = $oldTemp ? $oldTemp['template_surat'] : "";

        if ($metode === 'upload') {
            if (isset($_FILES['file_template']) && $_FILES['file_template']['error'] === UPLOAD_ERR_OK) {
                $fileTmpPath = $_FILES['file_template']['tmp_name'];
                $fileName = $_FILES['file_template']['name'];
                
                $fileNameCmps = explode(".", $fileName);
                $fileExtension = strtolower(end($fileNameCmps));
                
                $newFileName = "template_" . strtolower(str_replace(' ', '_', $namaLayanan)) . "_" . time() . "." . $fileExtension;
                $destPath = '../assets/templates/' . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    $fileNameDb = 'assets/templates/' . $newFileName;
                } else {
                    header('Location: ../dashboard-petugas.php?error=upload_failed#template');
                    exit;
                }
            }
        } else {
            $fileNameDb = $content;
        }

        $stmt = $pdo->prepare("UPDATE jenis_layanan SET nama_layanan = ?, template_surat = ? WHERE id = ?");
        $stmt->execute([$namaLayanan, $fileNameDb, $templateId]);

        header('Location: ../dashboard-petugas.php?success=template_updated#template');
        exit;

    } catch (\PDOException $e) {
        header('Location: ../dashboard-petugas.php?error=db_error#template');
        exit;
    }
}

else {
    header('Location: ../dashboard-petugas.php');
    exit;
}
?>
