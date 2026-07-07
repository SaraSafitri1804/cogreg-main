<?php
// controllers/tte-controller.php
// Logika backend Kades untuk membubuhkan TTE, validasi PIN, dan manajemen staff petugas

require_once '../config/database.php';
require_once '../helpers/functions.php';
require_once '../helpers/auth.php';

checkRole('kades');

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'sign_document') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../dashboard-kades.php');
        exit;
    }

    $pengajuanId = (int)$_POST['pengajuan_id'];
    $pinInput = input_clean($_POST['pin_tte']);

    if (empty($pengajuanId) || empty($pinInput)) {
        header('Location: ../dashboard-kades.php?error=empty_fields');
        exit;
    }

    try {
        $kadesId = $_SESSION['user_id'];

        // 1. Ambil PIN TTE Kepala Desa yang tersimpan
        $stmt = $pdo->prepare("SELECT pin_tte, use_qr_code, tanda_tangan_path FROM pengaturan_tte WHERE kades_id = ?");
        $stmt->execute([$kadesId]);
        $tteConfig = $stmt->fetch();

        // Default fallback PIN jika belum diatur di DB
        $storedPin = $tteConfig ? $tteConfig['pin_tte'] : '123456';

        // 2. Validasi PIN
        if ($pinInput !== $storedPin) {
            header('Location: ../dashboard-kades.php?error=invalid_pin');
            exit;
        }

        // 3. Ambil data pengajuan & pemohon
        $stmt = $pdo->prepare("SELECT p.*, u.nama AS nama_warga, u.nik AS nik_warga, u.alamat AS alamat_warga, l.nama_layanan, l.template_surat 
                             FROM pengajuan p 
                             JOIN users u ON p.user_id = u.id 
                             JOIN jenis_layanan l ON p.jenis_layanan_id = l.id 
                             WHERE p.id = ?");
        $stmt->execute([$pengajuanId]);
        $pengajuan = $stmt->fetch();

        if (!$pengajuan) {
            header('Location: ../dashboard-kades.php?error=not_found');
            exit;
        }

        $noPengajuan = $pengajuan['no_pengajuan'];
        $wargaId = $pengajuan['user_id'];

        // --- SIMULASI CETAK PDF SURAT RESMI ---
        // Karena ini php native murni dan tidak ada library PDF eksternal yang di-composer,
        // kita membuat file HTML surat dinas yang rapi dan menyimpannya sebagai file ".pdf" (berisi teks HTML ter-replace).
        // Warga nanti bisa mendownload & membacanya langsung di browser secara presisi!
        
        $templateText = "";
        if (!empty($pengajuan['template_surat']) && strpos($pengajuan['template_surat'], 'assets/templates/') !== 0) {
            // Jika template berupa editor HTML text
            $templateText = $pengajuan['template_surat'];
        } else {
            // Default Fallback Template Surat Dinas
            $templateText = '
            <div style="font-family: Arial, sans-serif; padding: 40px; border: 1px solid #ddd; max-width: 800px; margin: auto; background: #fff; color: #000;">
                <div style="text-align: center; border-bottom: 3px double #000; padding-bottom: 20px; margin-bottom: 20px;">
                    <h2 style="margin: 0; font-size: 1.4rem; font-weight: 800;">PEMERINTAH KABUPATEN BOGOR</h2>
                    <h3 style="margin: 5px 0 0 0; font-size: 1.2rem; font-weight: 700;">KECAMATAN PARUNG - DESA COGREG</h3>
                    <p style="margin: 5px 0 0 0; font-size: 0.8rem; color: #555;">Jl. Raya Pahlawan RT. 001/005 Kode Pos 16330</p>
                </div>
                <div style="text-align: center; margin-bottom: 20px;">
                    <h4 style="margin: 0; text-decoration: underline; font-size: 1.1rem;">[NAMA_SURAT]</h4>
                    <p style="margin: 5px 0 0 0; font-size: 0.85rem;">Nomor: [NOMOR_SURAT]</p>
                </div>
                <p style="line-height: 1.6; font-size: 0.9rem;">Yang bertanda tangan di bawah ini, Kepala Desa Cogreg, Kecamatan Parung, Kabupaten Bogor, menerangkan dengan sebenarnya bahwa:</p>
                <table style="width: 100%; margin-left: 20px; margin-bottom: 20px; font-size: 0.9rem; border-collapse: collapse;">
                    <tr><td style="width: 180px; padding: 5px 0;">Nama Lengkap</td><td style="width: 20px;">:</td><td><b>[NAMA_WARGA]</b></td></tr>
                    <tr><td style="padding: 5px 0;">NIK</td><td>:</td><td>[NIK_WARGA]</td></tr>
                    <tr><td style="padding: 5px 0;">Alamat Rumah</td><td>:</td><td>[ALAMAT_WARGA]</td></tr>
                </table>
                <p style="line-height: 1.6; font-size: 0.9rem;">Orang tersebut di atas benar merupakan warga Desa Cogreg yang berkelakuan baik. Surat ini diterbitkan khusus untuk keperluan: <b>[KEPERLUAN]</b>.</p>
                <p style="line-height: 1.6; font-size: 0.9rem; margin-bottom: 40px;">Demikian surat keterangan ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.</p>
                
                <table style="width: 100%; font-size: 0.9rem;">
                    <tr>
                        <td></td>
                        <td style="width: 300px; text-align: center;">
                            <p style="margin-bottom: 5px;">Cogreg, [TANGGAL_SEKARANG]</p>
                            <p style="margin-top: 0; font-weight: 700;">Kepala Desa Cogreg,</p>
                            [GAMBAR_TTD]
                            <p style="margin-top: 5px; font-weight: 700; text-decoration: underline;">H. YUSUF SUPRIADI</p>
                            [QR_CODE_TTE]
                        </td>
                    </tr>
                </table>
            </div>';
        }

        // Jalankan Search & Replace Tag Dinamis
        $replaceTags = [
            '[NAMA_SURAT]' => strtoupper($pengajuan['nama_layanan']),
            '[NOMOR_SURAT]' => $noPengajuan,
            '[NAMA_WARGA]' => $pengajuan['nama_warga'],
            '[NIK_WARGA]' => $pengajuan['nik_warga'],
            '[ALAMAT_WARGA]' => $pengajuan['alamat_warga'],
            '[KEPERLUAN]' => $pengajuan['keperluan'],
            '[TANGGAL_SEKARANG]' => date('d F Y')
        ];

        // TTD & QR Code conditional
        $ttdHtml = '<div style="height: 60px; margin: 10px 0;"><span style="color: #ccc; font-style: italic;">(Tanda Tangan Digital)</span></div>';
        if ($tteConfig && !empty($tteConfig['tanda_tangan_path'])) {
            // Jika ada tanda tangan basah transparan, tempel (mockup icon signature)
            $ttdHtml = '<div style="margin: 10px 0;"><i class="fa-solid fa-signature" style="font-size: 2.5rem; color: #026838;"></i></div>';
        }
        $replaceTags['[GAMBAR_TTD]'] = $ttdHtml;

        $qrHtml = "";
        if (!$tteConfig || $tteConfig['use_qr_code'] == 1) {
            $qrHtml = '
            <div style="margin-top: 10px; border: 1px solid #ddd; padding: 5px; display: inline-block; background: #fafafa; font-size: 0.7rem;">
                <i class="fa-solid fa-qrcode" style="font-size: 3rem; color: #333;"></i>
                <div style="color: #666; margin-top: 3px;">TTE Sah / Terverifikasi</div>
            </div>';
        }
        $replaceTags['[QR_CODE_TTE]'] = $qrHtml;

        // Eksekusi replace
        $renderedHtml = str_replace(array_keys($replaceTags), array_values($replaceTags), $templateText);

        // Bungkus dengan standard HTML page
        $finalDocumentContent = '
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Surat Resmi - ' . $noPengajuan . '</title>
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
        </head>
        <body style="background:#f1f5f9; padding: 20px; font-family: sans-serif;">
            <div style="text-align: center; margin-bottom: 20px;">
                <button onclick="window.print()" style="padding: 10px 20px; background: #026838; color: #fff; border: none; border-radius: 5px; font-weight: 700; cursor: pointer;">
                    <i class="fa-solid fa-print"></i> Cetak / Print Surat
                </button>
            </div>
            ' . $renderedHtml . '
        </body>
        </html>';

        // Simpan file hasil ke folder assets/uploads/pdf_hasil/
        $pdfFileName = "surat_selesai_" . str_replace('-', '_', $noPengajuan) . "_" . time() . ".html"; // Kita simpan sebagai .html agar warga bisa buka & print langsung dengan css rapi!
        $destPath = '../assets/uploads/pdf_hasil/' . $pdfFileName;
        file_put_contents($destPath, $finalDocumentContent);

        // 4. Update status pengajuan di database ke 'selesai' dan catat file dokumen_hasil
        $stmt = $pdo->prepare("UPDATE pengajuan SET status = 'selesai', dokumen_hasil = ?, catatan_petugas = 'Surat resmi disetujui Kades dan siap diunduh.' WHERE id = ?");
        $stmt->execute([$pdfFileName, $pengajuanId]);

        // 5. Masukkan notifikasi ke warga
        $stmtNotif = $pdo->prepare("INSERT INTO notifikasi (user_id, judul, pesan, tipe) VALUES (?, ?, ?, ?)");
        $stmtNotif->execute([$wargaId, 'Surat Resmi Terbit', "Selamat! Surat pengajuan $noPengajuan Anda telah ditandatangani elektronik oleh Kepala Desa dan siap diunduh.", 'success']);

        header('Location: ../dashboard-kades.php?success=signed');
        exit;

    } catch (\PDOException $e) {
        header('Location: ../dashboard-kades.php?error=db_error');
        exit;
    }
}

elseif ($action === 'save_settings') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../dashboard-kades.php#tte-settings');
        exit;
    }

    $kadesId = $_SESSION['user_id'];
    $pinBaru = input_clean($_POST['pin_tte']);
    $pinKonf = input_clean($_POST['pin_confirm']);
    $useQr = isset($_POST['use_qr_code']) ? 1 : 0;

    // Cek kecocokan PIN
    if (!empty($pinBaru) && $pinBaru !== $pinKonf) {
        header('Location: ../dashboard-kades.php?error=pin_mismatch#tte-settings');
        exit;
    }

    try {
        // Cek apakah konfigurasi kades sudah ada
        $stmt = $pdo->prepare("SELECT id, pin_tte, tanda_tangan_path FROM pengaturan_tte WHERE kades_id = ?");
        $stmt->execute([$kadesId]);
        $config = $stmt->fetch();

        $destDbPath = $config ? $config['tanda_tangan_path'] : 'assets/uploads/tte/ttd_yusuf.png';
        $finalPin = $config ? $config['pin_tte'] : '123456';

        if (!empty($pinBaru)) {
            $finalPin = $pinBaru; // Simpan PIN teks biasa untuk kemudahan demo sidang
        }

        // Proses upload file TTD jika ada
        if (isset($_FILES['tte_image']) && $_FILES['tte_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['tte_image']['tmp_name'];
            $fileName = $_FILES['tte_image']['name'];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));

            $newFileName = "ttd_kades_" . time() . "." . $fileExtension;
            $destPath = '../assets/uploads/tte/' . $newFileName;
            
            if (move_uploaded_file($fileTmpPath, $destPath)) {
                $destDbPath = 'assets/uploads/tte/' . $newFileName;
            }
        }

        if ($config) {
            // Update
            $stmt = $pdo->prepare("UPDATE pengaturan_tte SET pin_tte = ?, tanda_tangan_path = ?, use_qr_code = ? WHERE kades_id = ?");
            $stmt->execute([$finalPin, $destDbPath, $useQr, $kadesId]);
        } else {
            // Insert
            $stmt = $pdo->prepare("INSERT INTO pengaturan_tte (kades_id, pin_tte, tanda_tangan_path, use_qr_code) VALUES (?, ?, ?, ?)");
            $stmt->execute([$kadesId, $finalPin, $destDbPath, $useQr]);
        }

        header('Location: ../dashboard-kades.php?success=settings_saved#tte-settings');
        exit;

    } catch (\PDOException $e) {
        header('Location: ../dashboard-kades.php?error=db_error#tte-settings');
        exit;
    }
}

elseif ($action === 'create_petugas') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../dashboard-kades.php#petugas');
        exit;
    }

    $nama = input_clean($_POST['nama']);
    $email = input_clean($_POST['email']);
    $password = $_POST['password'];

    if (empty($nama) || empty($email) || empty($password)) {
        header('Location: ../dashboard-kades.php?error=empty_fields#petugas');
        exit;
    }

    try {
        // Cek email petugas ganda
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            header('Location: ../dashboard-kades.php?error=email_taken#petugas');
            exit;
        }

        // Buat NIK acak khusus petugas
        $nikPetugas = "32011088" . rand(10000000, 99999999);
        $hashedPass = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO users (nama, nik, email, password, role) VALUES (?, ?, ?, ?, 'petugas')");
        $stmt->execute([$nama, $nikPetugas, $email, $hashedPass]);

        header('Location: ../dashboard-kades.php?success=petugas_created#petugas');
        exit;

    } catch (\PDOException $e) {
        header('Location: ../dashboard-kades.php?error=db_error#petugas');
        exit;
    }
}

elseif ($action === 'delete_petugas') {
    $petugasId = (int)$_GET['id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'petugas'");
        $stmt->execute([$petugasId]);
        
        header('Location: ../dashboard-kades.php?success=petugas_deleted#petugas');
        exit;
    } catch (\PDOException $e) {
        header('Location: ../dashboard-kades.php?error=db_error#petugas');
        exit;
    }
}

elseif ($action === 'update_petugas') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../dashboard-kades.php#petugas');
        exit;
    }

    $petugasId = (int)$_POST['petugas_id'];
    $nama = input_clean($_POST['nama']);
    $email = input_clean($_POST['email']);
    $password = $_POST['password'];

    if (empty($petugasId) || empty($nama) || empty($email)) {
        header('Location: ../dashboard-kades.php?error=empty_fields#petugas');
        exit;
    }

    try {
        // Cek email petugas ganda (kecuali milik petugas itu sendiri)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $petugasId]);
        if ($stmt->fetch()) {
            header('Location: ../dashboard-kades.php?error=email_taken#petugas');
            exit;
        }

        if (!empty($password)) {
            $hashedPass = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, password = ? WHERE id = ? AND role = 'petugas'");
            $stmt->execute([$nama, $email, $hashedPass, $petugasId]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ? WHERE id = ? AND role = 'petugas'");
            $stmt->execute([$nama, $email, $petugasId]);
        }

        header('Location: ../dashboard-kades.php?success=petugas_updated#petugas');
        exit;

    } catch (\PDOException $e) {
        header('Location: ../dashboard-kades.php?error=db_error#petugas');
        exit;
    }
}

else {
    header('Location: ../dashboard-kades.php');
    exit;
}
?>
