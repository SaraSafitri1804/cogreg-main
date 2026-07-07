-- database.sql
-- Database schema for E-Desa Cogreg
-- Based on corrected_class_diagram.md


CREATE DATABASE IF NOT EXISTS `edesa_cogreg`;

USE `edesa_cogreg`;


SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW IF EXISTS `laporan`;
DROP TABLE IF EXISTS `pengaturan_tte`;
DROP TABLE IF EXISTS `notifikasi`;
DROP TABLE IF EXISTS `dokumen`;
DROP TABLE IF EXISTS `pengajuan`;
DROP TABLE IF EXISTS `jenis_layanan`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Table users (Base class for Masyarakat, Petugas, and KepalaDesa)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `nik` CHAR(16) UNIQUE NOT NULL,
  `email` VARCHAR(100) UNIQUE NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `telepon` VARCHAR(15) NULL,
  `alamat` TEXT NULL,
  `role` ENUM('masyarakat', 'petugas', 'kades') DEFAULT 'masyarakat',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Table jenis_layanan
CREATE TABLE `jenis_layanan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_layanan` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT NULL,
  `syarat_dokumen` TEXT NULL,
  `template_surat` TEXT NULL,
  `estimasi_waktu` INT DEFAULT 2,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Table pengajuan
CREATE TABLE `pengajuan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `no_pengajuan` VARCHAR(50) UNIQUE NOT NULL,
  `user_id` INT NOT NULL,
  `jenis_layanan_id` INT NOT NULL,
  `keperluan` TEXT NOT NULL,
  `status` ENUM('antrean', 'verifikasi', 'revisi', 'diproses', 'selesai', 'ditolak') DEFAULT 'antrean',
  `catatan_petugas` TEXT NULL,
  `dokumen_hasil` VARCHAR(255) NULL,
  `tanggal_pengajuan` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pengajuan_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pengajuan_layanan` FOREIGN KEY (`jenis_layanan_id`) REFERENCES `jenis_layanan` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Table dokumen (Composition relation to Pengajuan)
CREATE TABLE `dokumen` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pengajuan_id` INT NOT NULL,
  `nama_dokumen` VARCHAR(100) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `tipe_file` VARCHAR(10) NOT NULL,
  `ukuran_file` INT NOT NULL,
  `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_dokumen_pengajuan` FOREIGN KEY (`pengajuan_id`) REFERENCES `pengajuan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Table notifikasi
CREATE TABLE `notifikasi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `judul` VARCHAR(150) NOT NULL,
  `pesan` TEXT NOT NULL,
  `tipe` ENUM('info', 'warning', 'success') DEFAULT 'info',
  `dibaca` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_notifikasi_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Table pengaturan_tte (Specific to KepalaDesa)
CREATE TABLE `pengaturan_tte` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kades_id` INT NOT NULL,
  `pin_tte` VARCHAR(255) NOT NULL,
  `tanda_tangan_path` VARCHAR(255) NULL,
  `use_qr_code` TINYINT(1) DEFAULT 1,
  CONSTRAINT `fk_tte_users` FOREIGN KEY (`kades_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. View Laporan (Dynamic report view based on Pengajuan)
CREATE VIEW `laporan` AS
SELECT 
  DATE(tanggal_pengajuan) AS `periode`,
  COUNT(id) AS `total_pengajuan`,
  SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) AS `selesai`,
  SUM(CASE WHEN status IN ('antrean', 'verifikasi', 'diproses') THEN 1 ELSE 0 END) AS `diproses`,
  SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) AS `ditolak`
FROM `pengajuan`
GROUP BY DATE(tanggal_pengajuan);



-- ==========================================
-- INSERT INITIAL SEED DATA
-- ==========================================

-- Seed Akun Default (Kades & Petugas)
-- Passwords:
-- kades123   -> $2y$10$SpnUv5MAOKb6Jwz4H2e10Os69/qetbLHZvgd6RAvmtVtjJTJIj7.O
-- petugas123 -> $2y$10$90LNtQN1aFOqhXkja1FRgOeJRsWScm6C1YuZT6NScSwl86TAnLSea
-- Note: PHP password_hash default value generated in seed.php

-- 1. Users (Default Kades, Petugas, & Warga)
INSERT INTO `users` (`id`, `nama`, `nik`, `email`, `password`, `telepon`, `alamat`, `role`) VALUES
(1, 'H. Yusuf Supriadi', '3201100000000001', 'kades@cogreg-desa.go.id', '$2y$10$SpnUv5MAOKb6Jwz4H2e10Os69/qetbLHZvgd6RAvmtVtjJTJIj7.O', '081234567801', 'Kantor Desa Cogreg', 'kades'),
(2, 'Herman Santoso', '3201100000000002', 'herman.s@cogreg-desa.go.id', '$2y$10$90LNtQN1aFOqhXkja1FRgOeJRsWScm6C1YuZT6NScSwl86TAnLSea', '081234567802', 'Kantor Pelayanan Desa Cogreg', 'petugas'),
(3, 'Budi Santoso', '3201100000000099', 'warga.test@gmail.com', '$2y$10$o5.giUL93GKOc3ph6DOryOH87Tzxl5Fci.a2OtZACxmKgC6.6Y.gS', '081234567899', 'Jl. Raya Parung RT 02/03', 'masyarakat');

-- 2. TTE Config Kades (PIN: 123456)
INSERT INTO `pengaturan_tte` (`id`, `kades_id`, `pin_tte`, `tanda_tangan_path`, `use_qr_code`) VALUES
(1, 1, '123456', 'assets/uploads/tte/ttd_yusuf.png', 1);

-- 3. Jenis Layanan & Syarat Dokumen
INSERT INTO `jenis_layanan` (`id`, `nama_layanan`, `deskripsi`, `syarat_dokumen`, `estimasi_waktu`, `template_surat`) VALUES
(1, 'Surat Keterangan Domisili', 'Surat keterangan domisili warga untuk berbagai keperluan administrasi umum.', 'Kartu Tanda Penduduk (KTP), Kartu Keluarga (KK), Surat Pengantar RT/RW', 1, '<div style=\"font-family: \'Bookman Old Style\', Georgia, \'Times New Roman\', serif; padding: 40px; border: 1px solid #ddd; max-width: 800px; margin: auto; background: #fff; color: #000; line-height: 1.6;\"><div style=\"text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px;\"><h2 style=\"margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;\">Pemerintah Kabupaten Bogor</h2><h2 style=\"margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;\">Kecamatan Parung</h2><h1 style=\"margin: 5px 0 0 0; font-size: 1.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px;\">Kantor Kepala Desa Cogreg</h1><p style=\"margin: 5px 0 0 0; font-size: 0.85rem; font-style: italic; color: #444;\">Jl. Raya Pahlawan RT. 001/005 Kode Pos 16330</p></div><div style=\"text-align: center; margin-bottom: 25px;\"><h3 style=\"margin: 0; text-decoration: underline; font-size: 1.25rem; font-weight: bold; text-transform: uppercase;\">[NAMA_SURAT]</h3><p style=\"margin: 5px 0 0 0; font-size: 0.95rem;\">Nomor: [NOMOR_SURAT]</p></div><p style=\"text-indent: 40px; margin-bottom: 15px; text-align: justify;\">Yang bertanda tangan di bawah ini, Kepala Desa Cogreg, Kecamatan Parung, Kabupaten Bogor menerangkan dengan sebenarnya bahwa:</p><table style=\"width: 100%; margin-left: 40px; margin-bottom: 20px; border-collapse: collapse;\"><tr><td style=\"width: 180px; padding: 4px 0; vertical-align: top;\">Nama Lengkap</td><td style=\"width: 20px; padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; font-weight: bold; text-transform: uppercase;\">[NAMA_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">NIK</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0;\">[NIK_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">Alamat Rumah</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; text-align: justify;\">[ALAMAT_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">Keperluan / Keterangan</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; text-align: justify; font-style: italic;\">[KEPERLUAN]</td></tr></table><p style=\"text-indent: 40px; margin-bottom: 30px; text-align: justify;\">Orang tersebut di atas adalah benar-benar warga yang berdomisili di Desa Cogreg, Kecamatan Parung, Kabupaten Bogor. Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.</p><table style=\"width: 100%; margin-top: 40px;\"><tr><td></td><td style=\"width: 320px; text-align: center;\"><p style=\"margin-bottom: 5px;\">Cogreg, [TANGGAL_SEKARANG]</p><p style=\"margin-top: 0; margin-bottom: 10px; font-weight: bold;\">Kepala Desa Cogreg,</p><div style=\"position: relative; height: 120px; display: flex; align-items: center; justify-content: center; margin: 10px auto;\"><div style=\"position: absolute; z-index: 2; opacity: 0.95;\">[GAMBAR_TTD]</div><div style=\"position: absolute; z-index: 1;\">[QR_CODE_TTE]</div></div><p style=\"margin-top: 10px; margin-bottom: 0; font-weight: bold; text-decoration: underline; text-transform: uppercase;\">H. YUSUF SUPRIADI</p><p style=\"margin: 0; font-size: 0.8rem; color: #666; font-style: italic;\">Dokumen ini ditandatangani secara elektronik</p></td></tr></table></div>'),
(2, 'Surat Keterangan Usaha', 'Surat keterangan resmi untuk warga yang menjalankan bidang usaha di Desa Cogreg.', 'Kartu Tanda Penduduk (KTP), Surat Pengantar RT/RW, Foto Lokasi Usaha', 2, '<div style=\"font-family: \'Bookman Old Style\', Georgia, \'Times New Roman\', serif; padding: 40px; border: 1px solid #ddd; max-width: 800px; margin: auto; background: #fff; color: #000; line-height: 1.6;\"><div style=\"text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px;\"><h2 style=\"margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;\">Pemerintah Kabupaten Bogor</h2><h2 style=\"margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;\">Kecamatan Parung</h2><h1 style=\"margin: 5px 0 0 0; font-size: 1.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px;\">Kantor Kepala Desa Cogreg</h1><p style=\"margin: 5px 0 0 0; font-size: 0.85rem; font-style: italic; color: #444;\">Jl. Raya Pahlawan RT. 001/005 Kode Pos 16330</p></div><div style=\"text-align: center; margin-bottom: 25px;\"><h3 style=\"margin: 0; text-decoration: underline; font-size: 1.25rem; font-weight: bold; text-transform: uppercase;\">[NAMA_SURAT]</h3><p style=\"margin: 5px 0 0 0; font-size: 0.95rem;\">Nomor: [NOMOR_SURAT]</p></div><p style=\"text-indent: 40px; margin-bottom: 15px; text-align: justify;\">Yang bertanda tangan di bawah ini, Kepala Desa Cogreg, Kecamatan Parung, Kabupaten Bogor menerangkan dengan sebenarnya bahwa:</p><table style=\"width: 100%; margin-left: 40px; margin-bottom: 20px; border-collapse: collapse;\"><tr><td style=\"width: 180px; padding: 4px 0; vertical-align: top;\">Nama Lengkap</td><td style=\"width: 20px; padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; font-weight: bold; text-transform: uppercase;\">[NAMA_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">NIK</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0;\">[NIK_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">Alamat Rumah</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; text-align: justify;\">[ALAMAT_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">Jenis Usaha / Keterangan</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; text-align: justify; font-style: italic;\">[KEPERLUAN]</td></tr></table><p style=\"text-indent: 40px; margin-bottom: 30px; text-align: justify;\">Bahwa benar yang bersangkutan memiliki bidang usaha tersebut yang berlokasi dan berjalan aktif di wilayah administrasi Desa Cogreg. Demikian surat keterangan usaha ini diberikan agar dapat dipergunakan secara sah.</p><table style=\"width: 100%; margin-top: 40px;\"><tr><td></td><td style=\"width: 320px; text-align: center;\"><p style=\"margin-bottom: 5px;\">Cogreg, [TANGGAL_SEKARANG]</p><p style=\"margin-top: 0; margin-bottom: 10px; font-weight: bold;\">Kepala Desa Cogreg,</p><div style=\"position: relative; height: 120px; display: flex; align-items: center; justify-content: center; margin: 10px auto;\"><div style=\"position: absolute; z-index: 2; opacity: 0.95;\">[GAMBAR_TTD]</div><div style=\"position: absolute; z-index: 1;\">[QR_CODE_TTE]</div></div><p style=\"margin-top: 10px; margin-bottom: 0; font-weight: bold; text-decoration: underline; text-transform: uppercase;\">H. YUSUF SUPRIADI</p><p style=\"margin: 0; font-size: 0.8rem; color: #666; font-style: italic;\">Dokumen ini ditandatangani secara elektronik</p></td></tr></table></div>'),
(3, 'Surat Pengantar SKCK', 'Surat rekomendasi pengantar kelakuan baik untuk pembuatan SKCK di kepolisian setempat.', 'Kartu Tanda Penduduk (KTP), Kartu Keluarga (KK), Surat Pengantar RT/RW', 1, '<div style=\"font-family: \'Bookman Old Style\', Georgia, \'Times New Roman\', serif; padding: 40px; border: 1px solid #ddd; max-width: 800px; margin: auto; background: #fff; color: #000; line-height: 1.6;\"><div style=\"text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px;\"><h2 style=\"margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;\">Pemerintah Kabupaten Bogor</h2><h2 style=\"margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;\">Kecamatan Parung</h2><h1 style=\"margin: 5px 0 0 0; font-size: 1.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px;\">Kantor Kepala Desa Cogreg</h1><p style=\"margin: 5px 0 0 0; font-size: 0.85rem; font-style: italic; color: #444;\">Jl. Raya Pahlawan RT. 001/005 Kode Pos 16330</p></div><div style=\"text-align: center; margin-bottom: 25px;\"><h3 style=\"margin: 0; text-decoration: underline; font-size: 1.25rem; font-weight: bold; text-transform: uppercase;\">[NAMA_SURAT]</h3><p style=\"margin: 5px 0 0 0; font-size: 0.95rem;\">Nomor: [NOMOR_SURAT]</p></div><p style=\"text-indent: 40px; margin-bottom: 15px; text-align: justify;\">Yang bertanda tangan di bawah ini, Kepala Desa Cogreg, Kecamatan Parung, Kabupaten Bogor menerangkan dengan sebenarnya bahwa:</p><table style=\"width: 100%; margin-left: 40px; margin-bottom: 20px; border-collapse: collapse;\"><tr><td style=\"width: 180px; padding: 4px 0; vertical-align: top;\">Nama Lengkap</td><td style=\"width: 20px; padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; font-weight: bold; text-transform: uppercase;\">[NAMA_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">NIK</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0;\">[NIK_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">Alamat Rumah</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; text-align: justify;\">[ALAMAT_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">Keperluan Pembuatan</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; text-align: justify; font-style: italic;\">[KEPERLUAN]</td></tr></table><p style=\"text-indent: 40px; margin-bottom: 30px; text-align: justify;\">Sepanjang pengetahuan kami, orang tersebut di atas berkelakuan baik, tidak pernah tersangkut perkara kriminal/hukum, serta aktif bermasyarakat di lingkungan kami. Surat pengantar ini dibuat khusus untuk keperluan pembuatan Surat Keterangan Catatan Kepolisian (SKCK).</p><table style=\"width: 100%; margin-top: 40px;\"><tr><td></td><td style=\"width: 320px; text-align: center;\"><p style=\"margin-bottom: 5px;\">Cogreg, [TANGGAL_SEKARANG]</p><p style=\"margin-top: 0; margin-bottom: 10px; font-weight: bold;\">Kepala Desa Cogreg,</p><div style=\"position: relative; height: 120px; display: flex; align-items: center; justify-content: center; margin: 10px auto;\"><div style=\"position: absolute; z-index: 2; opacity: 0.95;\">[GAMBAR_TTD]</div><div style=\"position: absolute; z-index: 1;\">[QR_CODE_TTE]</div></div><p style=\"margin-top: 10px; margin-bottom: 0; font-weight: bold; text-decoration: underline; text-transform: uppercase;\">H. YUSUF SUPRIADI</p><p style=\"margin: 0; font-size: 0.8rem; color: #666; font-style: italic;\">Dokumen ini ditandatangani secara elektronik</p></td></tr></table></div>'),
(4, 'Surat Keterangan Tidak Mampu', 'Surat keterangan bagi keluarga kurang mampu untuk pengajuan keringanan biaya / bantuan.', 'Kartu Tanda Penduduk (KTP), Kartu Keluarga (KK), Surat Pengantar RT/RW, Surat Pernyataan Pendapatan', 2, '<div style=\"font-family: \'Bookman Old Style\', Georgia, \'Times New Roman\', serif; padding: 40px; border: 1px solid #ddd; max-width: 800px; margin: auto; background: #fff; color: #000; line-height: 1.6;\"><div style=\"text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px;\"><h2 style=\"margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;\">Pemerintah Kabupaten Bogor</h2><h2 style=\"margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;\">Kecamatan Parung</h2><h1 style=\"margin: 5px 0 0 0; font-size: 1.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px;\">Kantor Kepala Desa Cogreg</h1><p style=\"margin: 5px 0 0 0; font-size: 0.85rem; font-style: italic; color: #444;\">Jl. Raya Pahlawan RT. 001/005 Kode Pos 16330</p></div><div style=\"text-align: center; margin-bottom: 25px;\"><h3 style=\"margin: 0; text-decoration: underline; font-size: 1.25rem; font-weight: bold; text-transform: uppercase;\">[NAMA_SURAT]</h3><p style=\"margin: 5px 0 0 0; font-size: 0.95rem;\">Nomor: [NOMOR_SURAT]</p></div><p style=\"text-indent: 40px; margin-bottom: 15px; text-align: justify;\">Yang bertanda tangan di bawah ini, Kepala Desa Cogreg, Kecamatan Parung, Kabupaten Bogor menerangkan dengan sebenarnya bahwa:</p><table style=\"width: 100%; margin-left: 40px; margin-bottom: 20px; border-collapse: collapse;\"><tr><td style=\"width: 180px; padding: 4px 0; vertical-align: top;\">Nama Lengkap</td><td style=\"width: 20px; padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; font-weight: bold; text-transform: uppercase;\">[NAMA_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">NIK</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0;\">[NIK_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">Alamat Rumah</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; text-align: justify;\">[ALAMAT_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">Tujuan Penggunaan</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; text-align: justify; font-style: italic;\">[KEPERLUAN]</td></tr></table><p style=\"text-indent: 40px; margin-bottom: 30px; text-align: justify;\">Berdasarkan data yang ada pada kami, yang bersangkutan adalah benar-benar tergolong dalam keluarga kurang mampu/prasejahtera di wilayah Desa Cogreg. Demikian surat keterangan tidak mampu (SKTM) ini kami berikan untuk dipergunakan sebagaimana mestinya.</p><table style=\"width: 100%; margin-top: 40px;\"><tr><td></td><td style=\"width: 320px; text-align: center;\"><p style=\"margin-bottom: 5px;\">Cogreg, [TANGGAL_SEKARANG]</p><p style=\"margin-top: 0; margin-bottom: 10px; font-weight: bold;\">Kepala Desa Cogreg,</p><div style=\"position: relative; height: 120px; display: flex; align-items: center; justify-content: center; margin: 10px auto;\"><div style=\"position: absolute; z-index: 2; opacity: 0.95;\">[GAMBAR_TTD]</div><div style=\"position: absolute; z-index: 1;\">[QR_CODE_TTE]</div></div><p style=\"margin-top: 10px; margin-bottom: 0; font-weight: bold; text-decoration: underline; text-transform: uppercase;\">H. YUSUF SUPRIADI</p><p style=\"margin: 0; font-size: 0.8rem; color: #666; font-style: italic;\">Dokumen ini ditandatangani secara elektronik</p></td></tr></table></div>'),
(5, 'Surat Keterangan Sehat', 'Surat keterangan sehat fisik bagi keperluan pendaftaran atau administrasi umum.', 'Kartu Tanda Penduduk (KTP), Surat Keterangan Dokter / Puskesmas', 1, '<div style=\"font-family: \'Bookman Old Style\', Georgia, \'Times New Roman\', serif; padding: 40px; border: 1px solid #ddd; max-width: 800px; margin: auto; background: #fff; color: #000; line-height: 1.6;\"><div style=\"text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 20px;\"><h2 style=\"margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;\">Pemerintah Kabupaten Bogor</h2><h2 style=\"margin: 0; font-size: 1.3rem; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;\">Kecamatan Parung</h2><h1 style=\"margin: 5px 0 0 0; font-size: 1.6rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1.5px;\">Kantor Kepala Desa Cogreg</h1><p style=\"margin: 5px 0 0 0; font-size: 0.85rem; font-style: italic; color: #444;\">Jl. Raya Pahlawan RT. 001/005 Kode Pos 16330</p></div><div style=\"text-align: center; margin-bottom: 25px;\"><h3 style=\"margin: 0; text-decoration: underline; font-size: 1.25rem; font-weight: bold; text-transform: uppercase;\">[NAMA_SURAT]</h3><p style=\"margin: 5px 0 0 0; font-size: 0.95rem;\">Nomor: [NOMOR_SURAT]</p></div><p style=\"text-indent: 40px; margin-bottom: 15px; text-align: justify;\">Yang bertanda tangan di bawah ini, Kepala Desa Cogreg, Kecamatan Parung, Kabupaten Bogor menerangkan dengan sebenarnya bahwa:</p><table style=\"width: 100%; margin-left: 40px; margin-bottom: 20px; border-collapse: collapse;\"><tr><td style=\"width: 180px; padding: 4px 0; vertical-align: top;\">Nama Lengkap</td><td style=\"width: 20px; padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; font-weight: bold; text-transform: uppercase;\">[NAMA_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">NIK</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0;\">[NIK_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">Alamat Rumah</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; text-align: justify;\">[ALAMAT_WARGA]</td></tr><tr><td style=\"padding: 4px 0; vertical-align: top;\">Keterangan / Keperluan</td><td style=\"padding: 4px 0; vertical-align: top;\">:</td><td style=\"padding: 4px 0; text-align: justify; font-style: italic;\">[KEPERLUAN]</td></tr></table><p style=\"text-indent: 40px; margin-bottom: 30px; text-align: justify;\">Berdasarkan bukti fisik dan berkas pemeriksaan kesehatan terlampir, yang bersangkutan berada dalam kondisi fisik yang sehat walafiat untuk keperluan di atas. Demikian surat keterangan sehat ini diterbitkan agar dapat dipergunakan sebagaimana mestinya.</p><table style=\"width: 100%; margin-top: 40px;\"><tr><td></td><td style=\"width: 320px; text-align: center;\"><p style=\"margin-bottom: 5px;\">Cogreg, [TANGGAL_SEKARANG]</p><p style=\"margin-top: 0; margin-bottom: 10px; font-weight: bold;\">Kepala Desa Cogreg,</p><div style=\"position: relative; height: 120px; display: flex; align-items: center; justify-content: center; margin: 10px auto;\"><div style=\"position: absolute; z-index: 2; opacity: 0.95;\">[GAMBAR_TTD]</div><div style=\"position: absolute; z-index: 1;\">[QR_CODE_TTE]</div></div><p style=\"margin-top: 10px; margin-bottom: 0; font-weight: bold; text-decoration: underline; text-transform: uppercase;\">H. YUSUF SUPRIADI</p><p style=\"margin: 0; font-size: 0.8rem; color: #666; font-style: italic;\">Dokumen ini ditandatangani secara elektronik</p></td></tr></table></div>');
