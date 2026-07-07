<?php
// config/seed.php
// Skrip otomatis untuk membuat tabel database dan mengisi data sampel default (seeder)

require_once 'database.php';

try {
    // 1. Buat Tabel users jika belum ada
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama VARCHAR(100) NOT NULL,
        nik CHAR(16) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        telepon VARCHAR(15) NULL,
        alamat TEXT NULL,
        role ENUM('masyarakat', 'petugas', 'kades') DEFAULT 'masyarakat',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // 2. Buat Tabel jenis_layanan
    $pdo->exec("CREATE TABLE IF NOT EXISTS jenis_layanan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nama_layanan VARCHAR(100) NOT NULL,
        deskripsi TEXT NULL,
        syarat_dokumen TEXT NULL,
        template_surat TEXT NULL,
        estimasi_waktu INT DEFAULT 2,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    // 3. Buat Tabel pengajuan
    $pdo->exec("CREATE TABLE IF NOT EXISTS pengajuan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        no_pengajuan VARCHAR(50) UNIQUE NOT NULL,
        user_id INT NOT NULL,
        jenis_layanan_id INT NOT NULL,
        keperluan TEXT NOT NULL,
        status ENUM('antrean', 'verifikasi', 'revisi', 'diproses', 'selesai', 'ditolak') DEFAULT 'antrean',
        catatan_petugas TEXT NULL,
        dokumen_hasil VARCHAR(255) NULL,
        tanggal_pengajuan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (jenis_layanan_id) REFERENCES jenis_layanan(id)
    ) ENGINE=InnoDB");

    // 4. Buat Tabel dokumen
    $pdo->exec("CREATE TABLE IF NOT EXISTS dokumen (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pengajuan_id INT NOT NULL,
        nama_dokumen VARCHAR(100) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        tipe_file VARCHAR(10) NOT NULL,
        ukuran_file INT NOT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // 5. Buat Tabel notifikasi
    $pdo->exec("CREATE TABLE IF NOT EXISTS notifikasi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        judul VARCHAR(150) NOT NULL,
        pesan TEXT NOT NULL,
        tipe ENUM('info', 'warning', 'success') DEFAULT 'info',
        dibaca TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    // 6. Buat Tabel pengaturan_tte
    $pdo->exec("CREATE TABLE IF NOT EXISTS pengaturan_tte (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kades_id INT NOT NULL,
        pin_tte VARCHAR(255) NOT NULL,
        tanda_tangan_path VARCHAR(255) NULL,
        use_qr_code TINYINT(1) DEFAULT 1,
        FOREIGN KEY (kades_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");

    echo "<h3>1. Tabel-tabel berhasil dibuat!</h3>";

    // --- SEED DATA DEFAULT ---

    // Cek Kades Akun
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['kades@cogreg-desa.go.id']);
    $kades = $stmt->fetch();
    
    if (!$kades) {
        $kadesPass = password_hash('kades123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (nama, nik, email, password, telepon, alamat, role) VALUES (?, ?, ?, ?, ?, ?, 'kades')");
        $stmt->execute(['H. Yusuf Supriadi', '3201100000000001', 'kades@cogreg-desa.go.id', $kadesPass, '081234567801', 'Kantor Desa Cogreg']);
        $kadesId = $pdo->lastInsertId();
        
        // Simpan default PIN TTE: 123456
        $stmt = $pdo->prepare("INSERT INTO pengaturan_tte (kades_id, pin_tte, tanda_tangan_path, use_qr_code) VALUES (?, ?, ?, 1)");
        $stmt->execute([$kadesId, '123456', 'assets/uploads/tte/ttd_yusuf.png']);
        
        echo "<p>Akun Kepala Desa berhasil ditambahkan. (Email: <b>kades@cogreg-desa.go.id</b>, Pass: <b>kades123</b>)</p>";
    }

    // Cek Petugas Akun
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['herman.s@cogreg-desa.go.id']);
    if (!$stmt->fetch()) {
        $petugasPass = password_hash('petugas123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (nama, nik, email, password, telepon, alamat, role) VALUES (?, ?, ?, ?, ?, ?, 'petugas')");
        $stmt->execute(['Herman Santoso', '3201100000000002', 'herman.s@cogreg-desa.go.id', $petugasPass, '081234567802', 'Kampung Baru RT 01/05']);
        echo "<p>Akun Petugas Desa berhasil ditambahkan. (Email: <b>herman.s@cogreg-desa.go.id</b>, Pass: <b>petugas123</b>)</p>";
    }

    // Cek Masyarakat Akun Bawaan
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['warga.test@gmail.com']);
    if (!$stmt->fetch()) {
        $wargaPass = password_hash('warga123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (nama, nik, email, password, telepon, alamat, role) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute(['Budi Santoso', '3201100000000099', 'warga.test@gmail.com', $wargaPass, '081234567899', 'Jl. Raya Parung RT 02/03', 'masyarakat']);
        echo "<p>Akun Warga / Masyarakat berhasil ditambahkan. (Email: <b>warga.test@gmail.com</b>, Pass: <b>warga123</b>)</p>";
    }

    // Cek Layanan Bawaan
    $stmt = $pdo->query("SELECT COUNT(*) FROM jenis_layanan");
    if ($stmt->fetchColumn() == 0) {
        $services = [
            [
                'Surat Keterangan Domisili', 
                'Surat keterangan domisili warga untuk berbagai keperluan administrasi umum.', 
                'Kartu Tanda Penduduk (KTP), Kartu Keluarga (KK), Surat Pengantar RT/RW',
                '<div style="font-family: \'Bookman Old Style\', Georgia, \'Times New Roman\', serif; padding: 40px; border: 1px solid #ddd; max-width: 800px; margin: auto; background: #fff; color: #000; line-height: 1.6;"><div style="text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px;"><h2 style="margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Pemerintah Kabupaten Bogor</h2><h2 style="margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Kecamatan Parung</h2><h1 style="margin: 5px 0 0 0; font-size: 1.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px;">Kantor Kepala Desa Cogreg</h1><p style="margin: 5px 0 0 0; font-size: 0.85rem; font-style: italic; color: #444;">Jl. Raya Pahlawan RT. 001/005 Kode Pos 16330</p></div><div style="text-align: center; margin-bottom: 25px;"><h3 style="margin: 0; text-decoration: underline; font-size: 1.25rem; font-weight: bold; text-transform: uppercase;">[NAMA_SURAT]</h3><p style="margin: 5px 0 0 0; font-size: 0.95rem;">Nomor: [NOMOR_SURAT]</p></div><p style="text-indent: 40px; margin-bottom: 15px; text-align: justify;">Yang bertanda tangan di bawah ini, Kepala Desa Cogreg, Kecamatan Parung, Kabupaten Bogor menerangkan dengan sebenarnya bahwa:</p><table style="width: 100%; margin-left: 40px; margin-bottom: 20px; border-collapse: collapse;"><tr><td style="width: 180px; padding: 4px 0; vertical-align: top;">Nama Lengkap</td><td style="width: 20px; padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0; font-weight: bold; text-transform: uppercase;">[NAMA_WARGA]</td></tr><tr><td style="padding: 4px 0; vertical-align: top;">NIK</td><td style="padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0;">[NIK_WARGA]</td></tr><tr><td style="padding: 4px 0; vertical-align: top;">Alamat Rumah</td><td style="padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0; text-align: justify;">[ALAMAT_WARGA]</td></tr><tr><td style="padding: 4px 0; vertical-align: top;">Keperluan / Keterangan</td><td style="padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0; text-align: justify; font-style: italic;">[KEPERLUAN]</td></tr></table><p style="text-indent: 40px; margin-bottom: 30px; text-align: justify;">Orang tersebut di atas adalah benar-benar warga yang berdomisili di Desa Cogreg, Kecamatan Parung, Kabupaten Bogor. Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.</p><table style="width: 100%; margin-top: 40px;"><tr><td></td><td style="width: 320px; text-align: center;"><p style="margin-bottom: 5px;">Cogreg, [TANGGAL_SEKARANG]</p><p style="margin-top: 0; margin-bottom: 10px; font-weight: bold;">Kepala Desa Cogreg,</p><div style="position: relative; height: 120px; display: flex; align-items: center; justify-content: center; margin: 10px auto;"><div style="position: absolute; z-index: 2; opacity: 0.95;">[GAMBAR_TTD]</div><div style="position: absolute; z-index: 1;">[QR_CODE_TTE]</div></div><p style="margin-top: 10px; margin-bottom: 0; font-weight: bold; text-decoration: underline; text-transform: uppercase;">H. YUSUF SUPRIADI</p><p style="margin: 0; font-size: 0.8rem; color: #666; font-style: italic;">Dokumen ini ditandatangani secara elektronik</p></td></tr></table></div>'
            ],
            [
                'Surat Keterangan Kurang Mampu (SKTM)', 
                'Surat keterangan untuk keringanan biaya sekolah, kesehatan, dll.', 
                'Scan KTP, Scan KK, Surat Pengantar RT/RW, Surat Pernyataan Tidak Mampu',
                '<div style="font-family: \'Bookman Old Style\', Georgia, \'Times New Roman\', serif; padding: 40px; border: 1px solid #ddd; max-width: 800px; margin: auto; background: #fff; color: #000; line-height: 1.6;"><div style="text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px;"><h2 style="margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Pemerintah Kabupaten Bogor</h2><h2 style="margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Kecamatan Parung</h2><h1 style="margin: 5px 0 0 0; font-size: 1.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px;">Kantor Kepala Desa Cogreg</h1><p style="margin: 5px 0 0 0; font-size: 0.85rem; font-style: italic; color: #444;">Jl. Raya Pahlawan RT. 001/005 Kode Pos 16330</p></div><div style="text-align: center; margin-bottom: 25px;"><h3 style="margin: 0; text-decoration: underline; font-size: 1.25rem; font-weight: bold; text-transform: uppercase;">[NAMA_SURAT]</h3><p style="margin: 5px 0 0 0; font-size: 0.95rem;">Nomor: [NOMOR_SURAT]</p></div><p style="text-indent: 40px; margin-bottom: 15px; text-align: justify;">Yang bertanda tangan di bawah ini, Kepala Desa Cogreg, Kecamatan Parung, Kabupaten Bogor menerangkan dengan sebenarnya bahwa:</p><table style="width: 100%; margin-left: 40px; margin-bottom: 20px; border-collapse: collapse;"><tr><td style="width: 180px; padding: 4px 0; vertical-align: top;">Nama Lengkap</td><td style="width: 20px; padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0; font-weight: bold; text-transform: uppercase;">[NAMA_WARGA]</td></tr><tr><td style="padding: 4px 0; vertical-align: top;">NIK</td><td style="padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0;">[NIK_WARGA]</td></tr><tr><td style="padding: 4px 0; vertical-align: top;">Alamat Rumah</td><td style="padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0; text-align: justify;">[ALAMAT_WARGA]</td></tr><tr><td style="padding: 4px 0; vertical-align: top;">Tujuan Penggunaan</td><td style="padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0; text-align: justify; font-style: italic;">[KEPERLUAN]</td></tr></table><p style="text-indent: 40px; margin-bottom: 30px; text-align: justify;">Berdasarkan data yang ada pada kami, yang bersangkutan adalah benar-benar tergolong dalam keluarga kurang mampu/prasejahtera di wilayah Desa Cogreg. Demikian surat keterangan tidak mampu (SKTM) ini kami berikan untuk dipergunakan sebagaimana mestinya.</p><table style="width: 100%; margin-top: 40px;"><tr><td></td><td style="width: 320px; text-align: center;"><p style="margin-bottom: 5px;">Cogreg, [TANGGAL_SEKARANG]</p><p style="margin-top: 0; margin-bottom: 10px; font-weight: bold;">Kepala Desa Cogreg,</p><div style="position: relative; height: 120px; display: flex; align-items: center; justify-content: center; margin: 10px auto;"><div style="position: absolute; z-index: 2; opacity: 0.95;">[GAMBAR_TTD]</div><div style="position: absolute; z-index: 1;">[QR_CODE_TTE]</div></div><p style="margin-top: 10px; margin-bottom: 0; font-weight: bold; text-decoration: underline; text-transform: uppercase;">H. YUSUF SUPRIADI</p><p style="margin: 0; font-size: 0.8rem; color: #666; font-style: italic;">Dokumen ini ditandatangani secara elektronik</p></td></tr></table></div>'
            ],
            [
                'Surat Keterangan Usaha (SKU)', 
                'Surat keterangan legalitas usaha mikro di wilayah hukum Desa Cogreg.', 
                'Scan KTP, Scan KK, Surat Pengantar RT/RW, Foto Unit Usaha',
                '<div style="font-family: \'Bookman Old Style\', Georgia, \'Times New Roman\', serif; padding: 40px; border: 1px solid #ddd; max-width: 800px; margin: auto; background: #fff; color: #000; line-height: 1.6;"><div style="text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px;"><h2 style="margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Pemerintah Kabupaten Bogor</h2><h2 style="margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;">Kecamatan Parung</h2><h1 style="margin: 5px 0 0 0; font-size: 1.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px;">Kantor Kepala Desa Cogreg</h1><p style="margin: 5px 0 0 0; font-size: 0.85rem; font-style: italic; color: #444;">Jl. Raya Pahlawan RT. 001/005 Kode Pos 16330</p></div><div style="text-align: center; margin-bottom: 25px;"><h3 style="margin: 0; text-decoration: underline; font-size: 1.25rem; font-weight: bold; text-transform: uppercase;">[NAMA_SURAT]</h3><p style="margin: 5px 0 0 0; font-size: 0.95rem;">Nomor: [NOMOR_SURAT]</p></div><p style="text-indent: 40px; margin-bottom: 15px; text-align: justify;">Yang bertanda tangan di bawah ini, Kepala Desa Cogreg, Kecamatan Parung, Kabupaten Bogor menerangkan dengan sebenarnya bahwa:</p><table style="width: 100%; margin-left: 40px; margin-bottom: 20px; border-collapse: collapse;"><tr><td style="width: 180px; padding: 4px 0; vertical-align: top;">Nama Lengkap</td><td style="width: 20px; padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0; font-weight: bold; text-transform: uppercase;">[NAMA_WARGA]</td></tr><tr><td style="padding: 4px 0; vertical-align: top;">NIK</td><td style="padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0;">[NIK_WARGA]</td></tr><tr><td style="padding: 4px 0; vertical-align: top;">Alamat Rumah</td><td style="padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0; text-align: justify;">[ALAMAT_WARGA]</td></tr><tr><td style="padding: 4px 0; vertical-align: top;">Jenis Usaha / Keterangan</td><td style="padding: 4px 0; vertical-align: top;">:</td><td style="padding: 4px 0; text-align: justify; font-style: italic;">[KEPERLUAN]</td></tr></table><p style="text-indent: 40px; margin-bottom: 30px; text-align: justify;">Bahwa benar yang bersangkutan memiliki bidang usaha tersebut yang berlokasi dan berjalan aktif di wilayah administrasi Desa Cogreg. Demikian surat keterangan usaha ini diberikan agar dapat dipergunakan secara sah.</p><table style="width: 100%; margin-top: 40px;"><tr><td></td><td style="width: 320px; text-align: center;"><p style="margin-bottom: 5px;">Cogreg, [TANGGAL_SEKARANG]</p><p style="margin-top: 0; margin-bottom: 10px; font-weight: bold;">Kepala Desa Cogreg,</p><div style="position: relative; height: 120px; display: flex; align-items: center; justify-content: center; margin: 10px auto;"><div style="position: absolute; z-index: 2; opacity: 0.95;">[GAMBAR_TTD]</div><div style="position: absolute; z-index: 1;">[QR_CODE_TTE]</div></div><p style="margin-top: 10px; margin-bottom: 0; font-weight: bold; text-decoration: underline; text-transform: uppercase;">H. YUSUF SUPRIADI</p><p style="margin: 0; font-size: 0.8rem; color: #666; font-style: italic;">Dokumen ini ditandatangani secara elektronik</p></td></tr></table></div>'
            ]
        ];
        
        $stmt = $pdo->prepare("INSERT INTO jenis_layanan (nama_layanan, deskripsi, syarat_dokumen, template_surat) VALUES (?, ?, ?, ?)");
        foreach ($services as $srv) {
            $stmt->execute($srv);
        }
        echo "<p>Daftar Layanan Bawaan (Domisili, SKTM, SKU) berhasil dimasukkan.</p>";
    }

    echo "<h3>2. Seeding Berhasil Selesai! Sistem E-Desa Cogreg siap digunakan.</h3>";

} catch (\PDOException $e) {
    die("Error Seeding: " . $e->getMessage());
}
?>
