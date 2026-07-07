<?php
require_once 'helpers/auth.php';
checkRole('kades');
require_once 'config/database.php';
require_once 'helpers/functions.php';

$userId = $_SESSION['user_id'];
$namaUser = $_SESSION['nama'];

$allowedPeriods = ['hari_ini', '7_hari', '1_bulan', '1_tahun'];
$reportPeriod = isset($_GET['periode']) && in_array($_GET['periode'], $allowedPeriods, true) ? $_GET['periode'] : '1_bulan';
$reportPeriodLabels = [
    'hari_ini' => 'Hari Ini',
    '7_hari' => '7 Hari',
    '1_bulan' => '1 Bulan',
    '1_tahun' => '1 Tahun',
];
$reportDate = new DateTime('today');
$reportStart = clone $reportDate;

if ($reportPeriod === '7_hari') {
    $reportStart->modify('-6 days');
} elseif ($reportPeriod === '1_bulan') {
    $reportStart->modify('-1 month');
} elseif ($reportPeriod === '1_tahun') {
    $reportStart->modify('-1 year');
}

$reportStartSql = $reportStart->format('Y-m-d 00:00:00');
$reportEndSql = (clone $reportDate)->format('Y-m-d 23:59:59');
$reportPeriodLabel = $reportPeriodLabels[$reportPeriod];
$reportRangeText = format_tanggal($reportStartSql) . ' - ' . format_tanggal($reportEndSql);

// Initials (H. Yusuf Supriadi -> YS)
$names = explode(' ', $namaUser);
$initials = '';
if (count($names) > 1) {
    $initials = strtoupper(substr($names[0], 0, 1) . substr($names[1], 0, 1));
    // Jika ada gelar haji "H.", geser ke nama asli
    if ($names[0] === 'H.' && count($names) > 2) {
        $initials = strtoupper(substr($names[1], 0, 1) . substr($names[2], 0, 1));
    }
} else {
    $initials = strtoupper(substr($namaUser, 0, 2));
}

try {
    // 1. Ambil Antrean TTE Kades (status: 'diproses')
    $stmt = $pdo->query("SELECT p.*, u.nama AS nama_warga, l.nama_layanan 
                         FROM pengajuan p 
                         JOIN users u ON p.user_id = u.id 
                         JOIN jenis_layanan l ON p.jenis_layanan_id = l.id 
                         WHERE p.status = 'diproses' 
                         ORDER BY p.tanggal_pengajuan ASC");
    $queue = $stmt->fetchAll();

    // 2. Ambil data staff petugas
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'petugas' ORDER BY created_at DESC");
    $officers = $stmt->fetchAll();

    // 3. Ambil konfigurasi TTE Kades
    $stmt = $pdo->prepare("SELECT * FROM pengaturan_tte WHERE kades_id = ?");
    $stmt->execute([$userId]);
    $tteConfig = $stmt->fetch();

    // 4. Hitung Statistik Overview sesuai periode laporan
    $reportStats = [
        'total' => 0,
        'diproses' => 0,
        'selesai' => 0,
        'revisi' => 0,
        'ditolak' => 0,
    ];

    $stmt = $pdo->prepare("SELECT status, COUNT(*) AS total
                           FROM pengajuan
                           WHERE tanggal_pengajuan BETWEEN ? AND ?
                           GROUP BY status");
    $stmt->execute([$reportStartSql, $reportEndSql]);
    foreach ($stmt->fetchAll() as $row) {
        $reportStats[$row['status']] = (int)$row['total'];
        $reportStats['total'] += (int)$row['total'];
    }

    $totalSurat = $reportStats['total'];
    $totalAntreanTte = $reportStats['diproses'];
    $totalSelesai = $reportStats['selesai'];
    $totalPetugas = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'petugas'")->fetchColumn();

    $stmt = $pdo->prepare("SELECT l.nama_layanan, COUNT(*) AS total
                           FROM pengajuan p
                           JOIN jenis_layanan l ON p.jenis_layanan_id = l.id
                           WHERE p.tanggal_pengajuan BETWEEN ? AND ?
                           GROUP BY l.id, l.nama_layanan
                           ORDER BY total DESC, l.nama_layanan ASC
                           LIMIT 8");
    $stmt->execute([$reportStartSql, $reportEndSql]);
    $serviceChartRows = $stmt->fetchAll();

    $statusChartRows = [];
    foreach (['antrean', 'verifikasi', 'revisi', 'diproses', 'selesai', 'ditolak'] as $statusKey) {
        $statusChartRows[] = [
            'status' => $statusKey,
            'label' => status_pengajuan_label($statusKey),
            'total' => isset($reportStats[$statusKey]) ? (int)$reportStats[$statusKey] : 0,
        ];
    }

    $stmt = $pdo->prepare("SELECT p.*, u.nama AS nama_warga, u.nik AS nik_warga, l.nama_layanan
                           FROM pengajuan p
                           JOIN users u ON p.user_id = u.id
                           JOIN jenis_layanan l ON p.jenis_layanan_id = l.id
                           WHERE p.tanggal_pengajuan BETWEEN ? AND ?
                           ORDER BY p.tanggal_pengajuan DESC
                           LIMIT 8");
    $stmt->execute([$reportStartSql, $reportEndSql]);
    $reportLatest = $stmt->fetchAll();

    // 5. Ambil riwayat seluruh pengajuan surat
    $stmt = $pdo->query("SELECT p.*, u.nama AS nama_warga, u.nik AS nik_warga, l.nama_layanan
                         FROM pengajuan p
                         JOIN users u ON p.user_id = u.id
                         JOIN jenis_layanan l ON p.jenis_layanan_id = l.id
                         ORDER BY p.updated_at DESC, p.tanggal_pengajuan DESC");
    $submissionHistory = $stmt->fetchAll();

} catch (\PDOException $e) {
    die("Error Database: " . $e->getMessage());
}

$page_title = "Dashboard Kepala Desa - E-Desa Cogreg";
ob_start();
?>
    <!-- Sidebar Modular -->
    <?php include 'includes/sidebar-kades.php'; ?>

    <!-- Content Area -->
    <main class="db-content">
      <!-- Header -->
      <header class="db-header">
        <div class="d-flex align-items-center">
          <button class="db-menu-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
            <i class="fa-solid fa-bars"></i>
          </button>
          <div class="db-header-title">
            <h2 id="tabTitle">Monitoring &amp; Rekapitulasi</h2>
            <p id="tabSubtitle">Laporan kinerja pelayanan administrasi online Desa Cogreg</p>
          </div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <div class="text-end d-none d-sm-block">
            <strong class="d-block text-dark" style="font-size: 0.85rem; font-weight: 700;"><?= htmlspecialchars($namaUser) ?></strong>
            <span class="text-muted" style="font-size: 0.75rem;">Kepala Desa</span>
          </div>
          <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; font-weight: 700; font-size: 0.85rem;">
            <?= $initials ?>
          </div>
        </div>
      </header>

      <!-- Alert Notification Banner (Dinamis) -->
      <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-4 shadow-sm p-3 mb-4" role="alert" style="font-size: 0.85rem;">
          <i class="fa-solid fa-circle-check me-2"></i>
          <?php
            $succ = $_GET['success'];
            if ($succ === 'signed') echo 'Tanda tangan elektronik berhasil dibubuhkan! Surat resmi terbit secara sah.';
            elseif ($succ === 'settings_saved') echo 'Konfigurasi TTE & PIN berhasil disimpan!';
            elseif ($succ === 'petugas_created') echo 'Akun petugas baru berhasil didaftarkan!';
            elseif ($succ === 'petugas_deleted') echo 'Akun petugas berhasil dinonaktifkan dan dihapus!';
            elseif ($succ === 'petugas_updated') echo 'Data akun petugas berhasil diperbarui!';
            else echo 'Operasi sukses dilakukan.';
          ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show border-0 rounded-4 shadow-sm p-3 mb-4" role="alert" style="font-size: 0.85rem;">
          <i class="fa-solid fa-triangle-exclamation me-2"></i>
          <?php
            $err = $_GET['error'];
            if ($err === 'empty_fields') echo 'Harap isi semua bidang wajib!';
            elseif ($err === 'invalid_pin') echo 'PIN TTE yang Anda masukkan salah! Tanda tangan dokumen ditangguhkan.';
            elseif ($err === 'pin_mismatch') echo 'Konfirmasi PIN baru Anda tidak cocok!';
            elseif ($err === 'email_taken') echo 'Alamat email petugas tersebut sudah terdaftar!';
            elseif ($err === 'db_error') echo 'Terjadi kegagalan komunikasi database. Coba lagi.';
            else echo 'Terjadi kesalahan sistem, silakan coba lagi.';
          ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <!-- TAB 1: MONITORING (OVERVIEW) -->
      <div id="tab-monitoring" class="db-tab-content">
        <div class="db-report-toolbar">
          <div>
            <span class="db-report-eyebrow">Periode Laporan</span>
            <h3><?= htmlspecialchars($reportPeriodLabel) ?></h3>
            <p><?= htmlspecialchars($reportRangeText) ?></p>
          </div>
          <div class="db-report-actions">
            <div class="db-period-switcher" aria-label="Filter periode laporan">
              <a href="dashboard-kades.php?periode=hari_ini#monitoring" class="<?= $reportPeriod === 'hari_ini' ? 'active' : '' ?>">Hari ini</a>
              <a href="dashboard-kades.php?periode=7_hari#monitoring" class="<?= $reportPeriod === '7_hari' ? 'active' : '' ?>">7 hari</a>
              <a href="dashboard-kades.php?periode=1_bulan#monitoring" class="<?= $reportPeriod === '1_bulan' ? 'active' : '' ?>">1 bulan</a>
              <a href="dashboard-kades.php?periode=1_tahun#monitoring" class="<?= $reportPeriod === '1_tahun' ? 'active' : '' ?>">1 tahun</a>
            </div>
            <button type="button" class="btn btn-db-action btn-db-action-primary db-export-btn" onclick="exportLaporanPdf()">
              <i class="fa-solid fa-file-pdf me-1"></i> Export PDF
            </button>
          </div>
        </div>

        <section id="reportArea" class="db-report-area">
          <div class="db-report-heading">
            <div>
              <span>Laporan Pelayanan Desa Cogreg</span>
              <h3>Monitoring &amp; Rekapitulasi</h3>
            </div>
            <div class="text-end">
              <span>Periode</span>
              <strong><?= htmlspecialchars($reportPeriodLabel) ?></strong>
              <small><?= htmlspecialchars($reportRangeText) ?></small>
            </div>
          </div>

          <!-- Stats Row -->
          <div class="row g-4 mb-4">
            <div class="col-6 col-lg-3">
              <div class="db-card-stat-premium card-total shadow-sm border-0">
                <div class="db-card-stat-info">
                  <div class="premium-stat-number"><?= $totalSurat ?></div>
                  <div class="premium-stat-label">Total Pengajuan</div>
                </div>
                <div class="premium-stat-icon-wrapper icon-wrapper-total">
                  <i class="fa-solid fa-folder-open"></i>
                </div>
              </div>
            </div>
            <div class="col-6 col-lg-3">
              <div class="db-card-stat-premium card-tte shadow-sm border-0">
                <div class="db-card-stat-info">
                  <div class="premium-stat-number"><?= $totalAntreanTte ?></div>
                  <div class="premium-stat-label">Antrean TTE</div>
                </div>
                <div class="premium-stat-icon-wrapper icon-wrapper-tte">
                  <i class="fa-solid fa-spinner fa-spin-pulse"></i>
                </div>
              </div>
            </div>
            <div class="col-6 col-lg-3">
              <div class="db-card-stat-premium card-selesai shadow-sm border-0">
                <div class="db-card-stat-info">
                  <div class="premium-stat-number"><?= $totalSelesai ?></div>
                  <div class="premium-stat-label">Surat Terbit</div>
                </div>
                <div class="premium-stat-icon-wrapper icon-wrapper-selesai">
                  <i class="fa-solid fa-circle-check"></i>
                </div>
              </div>
            </div>
            <div class="col-6 col-lg-3">
              <div class="db-card-stat-premium card-petugas shadow-sm border-0">
                <div class="db-card-stat-info">
                  <div class="premium-stat-number"><?= $totalPetugas ?></div>
                  <div class="premium-stat-label">Staff Petugas</div>
                </div>
                <div class="premium-stat-icon-wrapper icon-wrapper-petugas">
                  <i class="fa-solid fa-user-tie"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="row g-4 mb-4">
            <div class="col-xl-8">
              <div class="db-chart-card shadow-sm border-0 rounded-4">
                <div class="db-chart-header d-flex justify-content-between align-items-center mb-3">
                  <div>
                    <span class="db-report-eyebrow text-uppercase fw-bold text-success" id="serviceChartEyebrow" style="font-size: 0.7rem; letter-spacing: 1px;">Grafik Batang</span>
                    <h4 class="m-0 fw-bold text-dark">Pengajuan Berdasarkan Jenis Layanan</h4>
                  </div>
                  <div class="d-flex align-items-center gap-2">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Toggle Chart Type">
                      <button type="button" class="btn btn-outline-success active btn-db-chart-toggle" id="btnServiceBar" onclick="toggleServiceChart('bar')"><i class="fa-solid fa-chart-bar me-1"></i> Bar</button>
                      <button type="button" class="btn btn-outline-success btn-db-chart-toggle" id="btnServiceHorizontal" onclick="toggleServiceChart('horizontal')"><i class="fa-solid fa-align-left me-1"></i> List</button>
                      <button type="button" class="btn btn-outline-success btn-db-chart-toggle" id="btnServicePolar" onclick="toggleServiceChart('polarArea')"><i class="fa-solid fa-circle-notch me-1"></i> Polar</button>
                    </div>
                    <span class="db-chart-meta bg-success-subtle text-success fw-bold px-2.5 py-1 rounded-pill" style="font-size: 0.7rem;"><?= htmlspecialchars($reportPeriodLabel) ?></span>
                  </div>
                </div>
                <div class="db-chart-frame db-chart-frame-bar" style="height: 340px;">
                  <canvas id="serviceBarChart"></canvas>
                </div>
              </div>
            </div>
            <div class="col-xl-4">
              <div class="db-chart-card shadow-sm border-0 rounded-4">
                <div class="db-chart-header d-flex justify-content-between align-items-center mb-3">
                  <div>
                    <span class="db-report-eyebrow text-uppercase fw-bold text-warning" id="statusChartEyebrow" style="font-size: 0.7rem; letter-spacing: 1px;">Grafik Lingkaran</span>
                    <h4 class="m-0 fw-bold text-dark">Komposisi Status</h4>
                  </div>
                  <div class="btn-group btn-group-sm" role="group" aria-label="Toggle Chart Type">
                    <button type="button" class="btn btn-outline-warning active text-dark-hover btn-db-chart-toggle" id="btnStatusDoughnut" onclick="toggleStatusChart('doughnut')"><i class="fa-solid fa-circle-dot me-1"></i> Donut</button>
                    <button type="button" class="btn btn-outline-warning text-dark-hover btn-db-chart-toggle" id="btnStatusPie" onclick="toggleStatusChart('pie')"><i class="fa-solid fa-chart-pie me-1"></i> Pie</button>
                  </div>
                </div>
                <div class="db-chart-frame db-chart-frame-pie" style="height: 340px;">
                  <canvas id="statusPieChart"></canvas>
                </div>
              </div>
            </div>
          </div>

          <div class="db-table-card db-report-table-card">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
              <div class="db-table-title mb-0">Ringkasan Pengajuan Terbaru</div>
              <span class="text-muted" style="font-size: 0.8rem;">Maksimal 8 data terbaru</span>
            </div>
            <div class="table-responsive">
              <table class="table db-table align-middle">
                <thead>
                  <tr>
                    <th>No. Pengajuan</th>
                    <th>Warga</th>
                    <th>Layanan</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (count($reportLatest) === 0): ?>
                    <tr>
                      <td colspan="5" class="text-center text-muted py-4">Belum ada pengajuan pada periode ini.</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($reportLatest as $reportItem): ?>
                      <tr>
                        <td class="font-weight-700 text-dark"><?= htmlspecialchars($reportItem['no_pengajuan']) ?></td>
                        <td><?= htmlspecialchars($reportItem['nama_warga']) ?></td>
                        <td><?= htmlspecialchars($reportItem['nama_layanan']) ?></td>
                        <td><?= format_tanggal($reportItem['tanggal_pengajuan']) ?></td>
                        <td><span class="db-badge <?= status_pengajuan_badge_class($reportItem['status']) ?>"><?= status_pengajuan_label($reportItem['status']) ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>
      </div>

      <!-- TAB 2: ANTREAN TTE -->
      <div id="tab-tte" class="db-tab-content d-none">
        <div class="db-table-card">
          <div class="db-table-title">Daftar Dokumen Menunggu Tanda Tangan Digital</div>
          <div class="table-responsive">
            <table class="table db-table align-middle">
              <thead>
                <tr>
                  <th>No. Pengajuan</th>
                  <th>Warga Pemohon</th>
                  <th>Jenis Layanan Surat</th>
                  <th>Keperluan</th>
                  <th class="text-center">Aksi TTE</th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($queue) === 0): ?>
                  <tr>
                    <td colspan="5" class="text-center text-muted py-4">Antrean TTE kosong. Belum ada dokumen yang siap ditandatangani.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($queue as $q): ?>
                    <tr>
                      <td class="font-weight-700 text-dark"><?= htmlspecialchars($q['no_pengajuan']) ?></td>
                      <td><strong><?= htmlspecialchars($q['nama_warga']) ?></strong></td>
                      <td><?= htmlspecialchars($q['nama_layanan']) ?></td>
                      <td><?= htmlspecialchars($q['keperluan']) ?></td>
                      <td class="text-center">
                        <button class="btn btn-db-action btn-db-action-primary" onclick="openTteModal(<?= $q['id'] ?>, '<?= htmlspecialchars($q['no_pengajuan']) ?>', '<?= htmlspecialchars($q['nama_warga']) ?>', '<?= htmlspecialchars($q['nama_layanan']) ?>', '<?= htmlspecialchars($q['keperluan']) ?>')">
                          <i class="fa-solid fa-signature me-1"></i> Tanda Tangan
                        </button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB 3: PENGATURAN TANDA TANGAN & PIN (TTE) -->
      <div id="tab-tte-settings" class="db-tab-content d-none">
        <div class="row justify-content-center">
          <div class="col-lg-8">
            <div class="db-table-card">
              <div class="db-table-title">Pengaturan Tanda Tangan Elektronik & PIN</div>
              
              <form action="controllers/tte-controller.php?action=save_settings" method="POST" enctype="multipart/form-data" id="tteSettingsForm">
                <div class="row g-4">
                  <!-- Upload PNG Tanda Tangan -->
                  <div class="col-md-6">
                    <label for="tteImage" class="form-label font-weight-700 text-dark" style="font-weight: 700; font-size: 0.85rem;">Unggah Tanda Tangan Basah (PNG Transparan)</label>
                    <input type="file" id="tteImage" name="tte_image" class="form-control mb-2" style="font-size: 0.85rem; border-radius: 8px;">
                    <small class="text-muted d-block mb-3">*Format PNG transparan dianjurkan agar rapi di file PDF.</small>
                    
                    <!-- Preview signature image -->
                    <div class="border rounded p-3 text-center bg-light" style="max-width: 200px;">
                      <span class="text-muted d-block mb-2" style="font-size: 0.75rem;">Preview Aktif</span>
                      <i class="fa-solid fa-signature fs-2 text-success"></i>
                      <div class="text-success font-weight-600 mt-1" style="font-size: 0.75rem;">
                        <?= ($tteConfig && $tteConfig['tanda_tangan_path']) ? basename($tteConfig['tanda_tangan_path']) : 'ttd_yusuf.png' ?>
                      </div>
                    </div>
                  </div>
                  
                  <!-- Switch QR Code -->
                  <div class="col-md-6">
                    <label class="form-label font-weight-700 text-dark d-block mb-3" style="font-weight: 700; font-size: 0.85rem;">Fitur Tambahan Keamanan</label>
                    
                    <div class="form-check form-switch mb-3">
                      <input class="form-check-input" type="checkbox" id="useQrCode" name="use_qr_code" <?= (!$tteConfig || $tteConfig['use_qr_code'] == 1) ? 'checked' : '' ?>>
                      <label class="form-check-label text-dark" for="useQrCode" style="font-weight: 600; font-size: 0.85rem;">Sematkan QR Code Verifikasi di PDF</label>
                      <small class="text-muted d-block mt-1">Sistem otomatis mencetak QR Code verifikasi dinamis di pojok kanan bawah surat dinas.</small>
                    </div>
                  </div>
                  
                  <hr class="my-4">
                  
                  <!-- Set PIN TTE -->
                  <div class="col-md-6">
                    <label for="ttePin" class="form-label font-weight-700 text-dark" style="font-weight: 700; font-size: 0.85rem;">PIN Keamanan TTE Baru (6 Digit)</label>
                    <input type="password" id="ttePin" name="pin_tte" class="form-control" placeholder="******" maxlength="6" style="font-size: 0.85rem; border-radius: 8px;">
                    <small class="text-muted">Masukkan 6 digit angka untuk memverifikasi tanda tangan berkas.</small>
                  </div>
                  
                  <div class="col-md-6">
                    <label for="ttePinConfirm" class="form-label font-weight-700 text-dark" style="font-weight: 700; font-size: 0.85rem;">Konfirmasi PIN Keamanan</label>
                    <input type="password" id="ttePinConfirm" name="pin_confirm" class="form-control" placeholder="******" maxlength="6" style="font-size: 0.85rem; border-radius: 8px;">
                  </div>
                  
                  <div class="col-md-12 text-end mt-4">
                    <button type="submit" class="btn btn-db-action btn-db-action-primary px-4 py-2.5">Simpan Pengaturan TTE</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 4: KELOLA PETUGAS -->
      <div id="tab-petugas" class="db-tab-content d-none">
        <div class="row g-4">
          <!-- Left: Add/Edit Officer Form -->
          <div class="col-lg-4">
            <div class="db-table-card">
              <div class="db-table-title" id="formCardTitle">Tambah Petugas Baru</div>
              
              <form action="controllers/tte-controller.php?action=create_petugas" method="POST" id="addOfficerForm">
                <input type="hidden" id="offId" name="petugas_id">
                
                <div class="mb-3">
                  <label for="offName" class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Nama Lengkap</label>
                  <input type="text" id="offName" name="nama" class="form-control py-2" style="font-size: 0.85rem; border-radius: 8px;" required>
                </div>
                <div class="mb-3">
                  <label for="offEmail" class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Email</label>
                  <input type="email" id="offEmail" name="email" class="form-control py-2" style="font-size: 0.85rem; border-radius: 8px;" required>
                </div>
                <div class="mb-3">
                  <label for="offPass" id="offPassLabel" class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Password Default</label>
                  <input type="password" id="offPass" name="password" class="form-control py-2" style="font-size: 0.85rem; border-radius: 8px;" required>
                </div>
                <button type="submit" id="btnSubmitOfficer" class="btn btn-db-action btn-db-action-primary w-100 py-2">Simpan Petugas</button>
                <button type="button" id="btnCancelEdit" class="btn btn-db-action btn-db-action-outline text-muted w-100 py-2 mt-2 d-none" onclick="resetOfficerForm()">Batal Edit</button>
              </form>
            </div>
          </div>

          <!-- Right: Officer List Table -->
          <div class="col-lg-8">
            <div class="db-table-card">
              <div class="db-table-title">Daftar Petugas Desa Aktif</div>
              <div class="table-responsive">
                <table class="table db-table align-middle">
                  <thead>
                    <tr>
                      <th>Nama Lengkap</th>
                      <th>Email</th>
                      <th>Jabatan / Hak Akses</th>
                      <th>Status</th>
                      <th class="text-center">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($officers as $off): ?>
                      <tr>
                        <td><strong><?= htmlspecialchars($off['nama']) ?></strong></td>
                        <td><?= htmlspecialchars($off['email']) ?></td>
                        <td><span class="badge bg-success-subtle text-success">Staf Pelayanan</span></td>
                        <td><span class="badge bg-success text-white rounded-pill px-2 py-1">Aktif</span></td>
                        <td class="text-center">
                          <button type="button" class="btn btn-db-action btn-db-action-outline text-primary border-primary-hover me-1" onclick="editOfficer(<?= $off['id'] ?>, '<?= htmlspecialchars($off['nama'], ENT_QUOTES) ?>', '<?= htmlspecialchars($off['email'], ENT_QUOTES) ?>')">
                            <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                          </button>
                          <a href="controllers/tte-controller.php?action=delete_petugas&id=<?= $off['id'] ?>" class="btn btn-db-action btn-db-action-outline text-danger border-danger-hover" onclick="return confirm('Apakah Anda yakin ingin menonaktifkan dan menghapus petugas ini?');"><i class="fa-solid fa-trash me-1"></i> Hapus</a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 5: RIWAYAT PENGAJUAN -->
      <div id="tab-riwayat" class="db-tab-content d-none">
        <div class="db-table-card">
          <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div class="db-table-title mb-0">Riwayat Seluruh Pengajuan Surat</div>
            <span class="text-muted" style="font-size: 0.8rem;">Total <?= count($submissionHistory) ?> pengajuan</span>
          </div>
          <div class="table-responsive">
            <table class="table db-table align-middle">
              <thead>
                <tr>
                  <th>No. Pengajuan</th>
                  <th>Warga Pemohon</th>
                  <th>Jenis Layanan</th>
                  <th>Tanggal Masuk</th>
                  <th>Status</th>
                  <th>Catatan</th>
                  <th class="text-center">Dokumen</th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($submissionHistory) === 0): ?>
                  <tr>
                    <td colspan="7" class="text-center text-muted py-4">Belum ada riwayat pengajuan surat.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($submissionHistory as $history): ?>
                    <tr>
                      <td class="font-weight-700 text-dark"><?= htmlspecialchars($history['no_pengajuan']) ?></td>
                      <td>
                        <strong><?= htmlspecialchars($history['nama_warga']) ?></strong>
                        <span class="d-block text-muted" style="font-size: 0.75rem;">NIK: <?= htmlspecialchars($history['nik_warga']) ?></span>
                      </td>
                      <td><?= htmlspecialchars($history['nama_layanan']) ?></td>
                      <td><?= format_tanggal($history['tanggal_pengajuan']) ?></td>
                      <td><span class="db-badge <?= status_pengajuan_badge_class($history['status']) ?>"><?= status_pengajuan_label($history['status']) ?></span></td>
                      <td class="text-muted">
                        <small><?= htmlspecialchars($history['catatan_petugas'] ? $history['catatan_petugas'] : 'Tidak ada catatan.') ?></small>
                      </td>
                      <td class="text-center">
                        <?php if ($history['status'] === 'selesai' && !empty($history['dokumen_hasil'])): ?>
                          <a href="assets/uploads/pdf_hasil/<?= htmlspecialchars($history['dokumen_hasil']) ?>" class="btn btn-db-action btn-db-action-primary" download><i class="fa-solid fa-download me-1"></i> Unduh</a>
                        <?php else: ?>
                          <button class="btn btn-db-action btn-db-action-outline" disabled><i class="fa-solid fa-minus me-1"></i> Belum Ada</button>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- TTE Signature Modal -->
  <div class="modal fade" id="tteModal" tabindex="-1" aria-labelledby="tteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 shadow-lg">
        <div class="modal-header border-bottom px-4">
          <h5 class="modal-title text-dark" id="tteModalLabel" style="font-weight: 700; font-size: 1.05rem;">
            Tanda Tangan Elektronik (TTE) Dokumen
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="controllers/tte-controller.php?action=sign_document" method="POST">
          <input type="hidden" id="ttePengajuanId" name="pengajuan_id">
          
          <div class="modal-body p-4 text-center" style="font-size: 0.85rem;">
            <i class="fa-solid fa-file-pdf text-danger fs-1 mb-3"></i>
            
            <p class="text-dark mb-3" style="line-height: 1.6;">
              Apakah Anda setuju untuk menandatangani dokumen surat <strong id="modalLayananName"></strong> atas nama <strong id="modalWargaName"></strong> secara elektronik? 
              <br><span class="text-muted" style="font-size: 0.775rem;">Sistem akan menyematkan QR Code verifikasi dan tanda tangan digital Anda yang sah.</span>
            </p>

            <div class="text-start bg-light p-3 rounded-3 border mb-3">
              <div class="mb-2"><strong>Nomor Dokumen:</strong> <span id="modalDocNo"></span></div>
              <div><strong>Keperluan:</strong> <span id="modalDocKeperluan"></span></div>
            </div>

            <!-- PIN Input for Security -->
            <div class="text-start mt-3 pt-3 border-top">
              <label for="ttePinInput" class="form-label font-weight-700 text-dark" style="font-weight: 700;">Masukkan 6 Digit PIN TTE Anda</label>
              <input type="password" id="ttePinInput" name="pin_tte" class="form-control text-center fs-5" placeholder="******" maxlength="6" style="letter-spacing: 6px; border-radius: 8px;" required>
              <div class="invalid-feedback text-center mt-1" id="pinFeedback" style="font-size: 0.8rem;">PIN salah, silakan coba lagi!</div>
              <small class="text-muted d-block mt-1 text-center">*PIN Simulasi bawaan Kades: <code>123456</code></small>
            </div>
          </div>
          <div class="modal-footer border-top px-4 gap-2">
            <button type="button" class="btn btn-db-action btn-db-action-outline text-danger border-danger-hover" data-bs-dismiss="modal">
              Batal
            </button>
            <button type="submit" class="btn btn-db-action btn-db-action-primary">
              <i class="fa-solid fa-signature me-1"></i> Bubuhkan TTE &amp; Terbitkan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <!-- Report Export & Chart CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>

  <script>
    const reportChartData = {
      periodLabel: <?= json_encode($reportPeriodLabel) ?>,
      rangeText: <?= json_encode($reportRangeText) ?>,
      services: <?= json_encode(array_map(function ($row) { return ['label' => $row['nama_layanan'], 'total' => (int)$row['total']]; }, $serviceChartRows)) ?>,
      statuses: <?= json_encode($statusChartRows) ?>,
      latest: <?= json_encode(array_map(function ($row) { return ['no' => $row['no_pengajuan'], 'warga' => $row['nama_warga'], 'layanan' => $row['nama_layanan'], 'tanggal' => format_tanggal($row['tanggal_pengajuan']), 'status' => status_pengajuan_label($row['status'])]; }, $reportLatest)) ?>
    };

    // 1. Dinamis Tab Switching
    function switchTab(event, tabId) {
      if (event) event.preventDefault();
      
      // Remove active classes
      document.querySelectorAll('.db-sidebar-link').forEach(link => {
        link.classList.remove('active');
      });
      document.querySelectorAll('.db-tab-content').forEach(content => {
        content.classList.add('d-none');
      });
      
      // Add active class to clicked link
      if (event) {
        event.currentTarget.classList.add('active');
      } else {
        const link = document.querySelector(`.db-sidebar-link[onclick*='${tabId}']`);
        if (link) link.classList.add('active');
      }
      
      // Show content
      const activeTabContent = document.getElementById(`tab-${tabId}`);
      if (activeTabContent) {
        activeTabContent.classList.remove('d-none');
      }
      
      // Update Title & Subtitle in Header
      const tabTitle = document.getElementById('tabTitle');
      const tabSubtitle = document.getElementById('tabSubtitle');
      
      if (tabId === 'monitoring') {
        tabTitle.innerText = "Monitoring & Rekapitulasi";
        tabSubtitle.innerText = "Laporan kinerja pelayanan administrasi online Desa Cogreg";
      } else if (tabId === 'tte') {
        tabTitle.innerText = "Antrean Tanda Tangan Kades";
        tabSubtitle.innerText = "Bubuhkan Tanda Tangan Elektronik (TTE) pada surat siap rilis";
      } else if (tabId === 'tte-settings') {
        tabTitle.innerText = "Pengaturan Tanda Tangan & PIN TTE";
        tabSubtitle.innerText = "Kelola tanda tangan basah transparan dan PIN pengamanan TTE";
      } else if (tabId === 'petugas') {
        tabTitle.innerText = "Kelola Akun Petugas";
        tabSubtitle.innerText = "Kelola hak akses dan akun petugas pelayanan desa";
      } else if (tabId === 'riwayat') {
        tabTitle.innerText = "Riwayat Pengajuan";
        tabSubtitle.innerText = "Pantau arsip pengajuan warga dari antrean sampai dokumen terbit";
      }
      
      if (window.innerWidth <= 991.98) {
        const sidebar = document.getElementById('sidebar');
        if (sidebar) sidebar.classList.remove('show');
      }

      window.location.hash = tabId;
    }

    // Auto-switch hash tab
    document.addEventListener('DOMContentLoaded', () => {
      const hash = window.location.hash.substring(1);
      if (hash && ['monitoring', 'tte', 'tte-settings', 'petugas', 'riwayat'].includes(hash)) {
        switchTab(null, hash);
      }
    });

    // 2. Chart.js Interactive Implementation
    let serviceChartInstance = null;
    let statusChartInstance = null;
    const chartFont = "Outfit, sans-serif";

    function createServiceChart(type) {
      const canvas = document.getElementById('serviceBarChart');
      if (!canvas) return;

      const ctx = canvas.getContext('2d');
      const serviceLabels = reportChartData.services.length ? reportChartData.services.map(item => item.label) : ['Belum ada data'];
      const serviceTotals = reportChartData.services.length ? reportChartData.services.map(item => item.total) : [0];
      
      // Professional Emerald-Mint Gradient
      const primaryGradient = ctx.createLinearGradient(0, 0, 0, 320);
      primaryGradient.addColorStop(0, '#026838');
      primaryGradient.addColorStop(1, '#10b981');

      let chartConfig = {};

      if (type === 'bar') {
        chartConfig = {
          type: 'bar',
          data: {
            labels: serviceLabels,
            datasets: [{
              label: 'Jumlah Pengajuan',
              data: serviceTotals,
              backgroundColor: primaryGradient,
              borderRadius: 8,
              borderSkipped: false,
              maxBarThickness: 34
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
              tooltip: {
                backgroundColor: '#0d1e15',
                titleFont: { family: chartFont, weight: '700', size: 12 },
                bodyFont: { family: chartFont },
                padding: 12,
                cornerRadius: 8,
                displayColors: false
              }
            },
            scales: {
              y: {
                beginAtZero: true,
                ticks: { precision: 0, font: { family: chartFont, size: 11 } },
                grid: { color: 'rgba(15, 23, 42, 0.05)' }
              },
              x: {
                ticks: { font: { family: chartFont, size: 10.5 }, maxRotation: 20, minRotation: 0, autoSkip: false },
                grid: { display: false }
              }
            }
          }
        };
      } else if (type === 'horizontal') {
        // Horizontal bar gradient direction correction
        const horizontalGradient = ctx.createLinearGradient(0, 0, 400, 0);
        horizontalGradient.addColorStop(0, '#026838');
        horizontalGradient.addColorStop(1, '#10b981');

        chartConfig = {
          type: 'bar',
          data: {
            labels: serviceLabels,
            datasets: [{
              label: 'Jumlah Pengajuan',
              data: serviceTotals,
              backgroundColor: horizontalGradient,
              borderRadius: 6,
              borderSkipped: false,
              maxBarThickness: 20
            }]
          },
          options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: { display: false },
              tooltip: {
                backgroundColor: '#0d1e15',
                titleFont: { family: chartFont, weight: '700', size: 12 },
                bodyFont: { family: chartFont },
                padding: 12,
                cornerRadius: 8,
                displayColors: false
              }
            },
            scales: {
              x: {
                beginAtZero: true,
                ticks: { precision: 0, font: { family: chartFont, size: 11 } },
                grid: { color: 'rgba(15, 23, 42, 0.05)' }
              },
              y: {
                ticks: { font: { family: chartFont, size: 10.5 } },
                grid: { display: false }
              }
            }
          }
        };
      } else if (type === 'polarArea') {
        chartConfig = {
          type: 'polarArea',
          data: {
            labels: serviceLabels,
            datasets: [{
              data: serviceTotals,
              backgroundColor: [
                'rgba(2, 104, 56, 0.75)',
                'rgba(16, 185, 129, 0.75)',
                'rgba(5, 150, 105, 0.75)',
                'rgba(245, 158, 11, 0.75)',
                'rgba(59, 130, 246, 0.75)',
                'rgba(139, 92, 246, 0.75)',
                'rgba(239, 68, 68, 0.75)',
                'rgba(14, 165, 233, 0.75)'
              ],
              borderColor: '#ffffff',
              borderWidth: 2
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
              legend: {
                position: 'right',
                labels: { boxWidth: 10, usePointStyle: true, font: { family: chartFont, size: 10 } }
              },
              tooltip: {
                backgroundColor: '#0d1e15',
                titleFont: { family: chartFont, weight: '700', size: 11 },
                bodyFont: { family: chartFont },
                padding: 12,
                cornerRadius: 8
              }
            },
            scales: {
              r: {
                ticks: { display: false },
                grid: { color: 'rgba(15, 23, 42, 0.05)' }
              }
            }
          }
        };
      }

      serviceChartInstance = new Chart(canvas, chartConfig);
    }

    function createStatusChart(type) {
      const canvas = document.getElementById('statusPieChart');
      if (!canvas) return;

      const rawStatusLabels = reportChartData.statuses.map(item => item.label);
      const rawStatusTotals = reportChartData.statuses.map(item => item.total);
      const hasStatusData = rawStatusTotals.some(total => total > 0);
      const statusLabels = hasStatusData ? rawStatusLabels : ['Belum ada data'];
      const statusTotals = hasStatusData ? rawStatusTotals : [1];

      // Standard village status color mapping
      const statusColorMapping = {
        'antrean': '#f59e0b',     // Amber
        'verifikasi': '#3b82f6',  // Blue
        'revisi': '#ef4444',      // Red
        'diproses': '#06b6d4',    // Cyan
        'selesai': '#10b981',     // Emerald Green
        'ditolak': '#881337'      // Rose
      };

      const statusColors = hasStatusData 
        ? reportChartData.statuses.map(item => statusColorMapping[item.status] || '#cbd5e1')
        : ['#cbd5e1'];

      let pluginsList = [];
      if (type === 'doughnut') {
        // Plugin to render interactive center summary text
        pluginsList.push({
          id: 'centerText',
          beforeDraw: function(chart) {
            const ctx = chart.ctx;
            const chartArea = chart.chartArea;
            if (!chartArea) return;
            const centerX = (chartArea.left + chartArea.right) / 2;
            const centerY = (chartArea.top + chartArea.bottom) / 2;

            ctx.restore();

            // Total label
            ctx.font = "600 9px Outfit, sans-serif";
            ctx.fillStyle = "#94a3b8";
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillText("TOTAL SURAT", centerX, centerY - 10);

            // Total count
            const total = hasStatusData ? rawStatusTotals.reduce((sum, val) => sum + val, 0) : 0;
            ctx.font = "bold 26px Outfit, sans-serif";
            ctx.fillStyle = "#0d1e15";
            ctx.fillText(total, centerX, centerY + 12);

            ctx.save();
          }
        });
      }

      statusChartInstance = new Chart(canvas, {
        type: type,
        data: {
          labels: statusLabels,
          datasets: [{
            data: statusTotals,
            backgroundColor: statusColors,
            borderColor: '#ffffff',
            borderWidth: type === 'doughnut' ? 4 : 2,
            hoverOffset: 8
          }]
        },
        plugins: pluginsList,
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: type === 'doughnut' ? '65%' : '0%',
          plugins: {
            legend: {
              position: 'bottom',
              labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, font: { family: chartFont, size: 10.5 } }
            },
            tooltip: {
              backgroundColor: '#0d1e15',
              titleFont: { family: chartFont, weight: '700', size: 11 },
              bodyFont: { family: chartFont },
              padding: 12,
              cornerRadius: 8
            }
          }
        }
      });
    }

    function toggleServiceChart(chartType) {
      document.querySelectorAll('#btnServiceBar, #btnServiceHorizontal, #btnServicePolar').forEach(btn => btn.classList.remove('active'));
      const activeBtn = {
        'bar': 'btnServiceBar',
        'horizontal': 'btnServiceHorizontal',
        'polarArea': 'btnServicePolar'
      }[chartType];
      const el = document.getElementById(activeBtn);
      if (el) el.classList.add('active');

      const eyebrowText = {
        'bar': 'Grafik Batang Vertikal',
        'horizontal': 'Grafik Batang Horizontal',
        'polarArea': 'Grafik Polar Area'
      }[chartType];
      document.getElementById('serviceChartEyebrow').innerText = eyebrowText;

      if (serviceChartInstance) {
        serviceChartInstance.destroy();
      }
      createServiceChart(chartType);
    }

    function toggleStatusChart(chartType) {
      document.querySelectorAll('#btnStatusDoughnut, #btnStatusPie').forEach(btn => btn.classList.remove('active'));
      const activeBtn = {
        'doughnut': 'btnStatusDoughnut',
        'pie': 'btnStatusPie'
      }[chartType];
      const el = document.getElementById(activeBtn);
      if (el) el.classList.add('active');

      const eyebrowText = {
        'doughnut': 'Grafik Donat',
        'pie': 'Grafik Lingkaran'
      }[chartType];
      document.getElementById('statusChartEyebrow').innerText = eyebrowText;

      if (statusChartInstance) {
        statusChartInstance.destroy();
      }
      createStatusChart(chartType);
    }

    // Initialize Charts on Load
    document.addEventListener('DOMContentLoaded', () => {
      createServiceChart('bar');
      createStatusChart('doughnut');
    });

    // 3. Export PDF using jsPDF + jsPDF-AutoTable
    async function exportLaporanPdf() {
      const button = document.querySelector('.db-export-btn');
      if (!window.jspdf || !window.jspdf.jsPDF) {
        alert('Fitur export PDF belum siap. Pastikan koneksi internet aktif untuk memuat library.');
        return;
      }

      const oldButtonText = button ? button.innerHTML : '';
      if (button) {
        button.disabled = true;
        button.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Membuat PDF...';
      }

      try {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'mm', 'a4');
        
        // Document configurations
        const pageWidth = doc.internal.pageSize.getWidth();
        const pageHeight = doc.internal.pageSize.getHeight();
        let currentY = 15;
        
        // --- 1. KOP SURAT RESMI DESA COGREG ---
        doc.setFillColor(1, 59, 32); // Dark Green Bar
        doc.rect(0, 0, pageWidth, 5, 'F');
        currentY += 5;
        
        doc.setFont("Helvetica", "bold");
        doc.setFontSize(13);
        doc.setTextColor(1, 59, 32);
        doc.text("PEMERINTAH KABUPATEN BOGOR", pageWidth / 2, currentY + 8, { align: 'center' });
        doc.text("KECAMATAN PARUNG - DESA COGREG", pageWidth / 2, currentY + 14, { align: 'center' });
        
        doc.setFont("Helvetica", "normal");
        doc.setFontSize(8.5);
        doc.setTextColor(71, 85, 105);
        doc.text("Jl. Raya Cogreg No. 1 Kode Pos 16330, email: info@desacogreg.go.id", pageWidth / 2, currentY + 19, { align: 'center' });
        
        // Double lines divider
        doc.setDrawColor(2, 104, 56);
        doc.setLineWidth(0.8);
        doc.line(15, currentY + 23, pageWidth - 15, currentY + 23);
        
        doc.setDrawColor(241, 196, 15); // Accent Gold Line
        doc.setLineWidth(0.3);
        doc.line(15, currentY + 24.5, pageWidth - 15, currentY + 24.5);
        
        currentY += 32;
        
        // --- 2. JUDUL LAPORAN & METADATA ---
        doc.setFont("Helvetica", "bold");
        doc.setFontSize(11);
        doc.setTextColor(15, 23, 42);
        doc.text("LAPORAN KINERJA PELAYANAN ADMINISTRASI ONLINE", 15, currentY);
        
        doc.setFont("Helvetica", "normal");
        doc.setFontSize(8.5);
        doc.setTextColor(100, 116, 139);
        doc.text("Periode Laporan: " + reportChartData.periodLabel + " (" + reportChartData.rangeText + ")", 15, currentY + 5.5);
        doc.text("Tanggal Cetak: " + new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }) + " WIB", 15, currentY + 10);
        
        currentY += 17;
        
        // --- 3. TABEL 1: SUMMARY STATISTIK (OVERVIEW) ---
        doc.setFont("Helvetica", "bold");
        doc.setFontSize(9.5);
        doc.setTextColor(1, 59, 32);
        doc.text("I. RINGKASAN DATA STATISTIK UTAMA", 15, currentY);
        currentY += 4;
        
        const summaryHeaders = [["Parameter Pelayanan", "Jumlah Data", "Satuan", "Keterangan Status"]];
        const summaryData = [
          ["Total Pengajuan Masuk", "<?= $totalSurat ?>", "Berkas", "Jumlah seluruh pengajuan pelayanan warga dalam periode ini"],
          ["Antrean Menunggu TTE Kades", "<?= $totalAntreanTte ?>", "Berkas", "Pengajuan disetujui staf, menunggu TTE digital Kades"],
          ["Surat Terbit & Selesai", "<?= $totalSelesai ?>", "Berkas", "Surat resmi yang sudah ditandatangani sah dan terbit"],
          ["Staff Petugas Pelayanan", "<?= $totalPetugas ?>", "Orang", "Jumlah akun petugas pelayanan desa aktif saat ini"]
        ];
        
        doc.autoTable({
          startY: currentY,
          head: summaryHeaders,
          body: summaryData,
          theme: 'striped',
          headStyles: { fillColor: [2, 104, 56], textColor: [255, 255, 255], fontStyle: 'bold', fontSize: 8.5 },
          bodyStyles: { fontSize: 8, textColor: [51, 65, 85] },
          columnStyles: {
            0: { fontStyle: 'bold', cellWidth: 50 },
            1: { halign: 'center', fontStyle: 'bold', textColor: [1, 59, 32], cellWidth: 25 },
            2: { halign: 'center', cellWidth: 25 },
            3: { cellWidth: 80 }
          },
          margin: { left: 15, right: 15 }
        });
        
        currentY = doc.lastAutoTable.finalY + 10;
        
        // --- 4. TABEL 2: DETAIL PER JENIS LAYANAN ---
        doc.setFont("Helvetica", "bold");
        doc.setFontSize(9.5);
        doc.setTextColor(1, 59, 32);
        doc.text("II. REKAPITULASI BERDASARKAN JENIS LAYANAN", 15, currentY);
        currentY += 4;
        
        const serviceHeaders = [["No", "Nama Jenis Layanan Surat Dinas", "Total Pengajuan Berkas"]];
        const serviceData = reportChartData.services.length 
          ? reportChartData.services.map((item, idx) => [idx + 1, item.label, item.total + " berkas"]) 
          : [["-", "Tidak ada data pengajuan dalam periode ini", "0 berkas"]];
          
        doc.autoTable({
          startY: currentY,
          head: serviceHeaders,
          body: serviceData,
          theme: 'striped',
          headStyles: { fillColor: [13, 30, 21], textColor: [255, 255, 255], fontStyle: 'bold', fontSize: 8.5 },
          bodyStyles: { fontSize: 8, textColor: [51, 65, 85] },
          columnStyles: {
            0: { halign: 'center', cellWidth: 15 },
            1: { fontStyle: 'bold', cellWidth: 125 },
            2: { halign: 'right', fontStyle: 'bold', cellWidth: 40 }
          },
          margin: { left: 15, right: 15 }
        });
        
        currentY = doc.lastAutoTable.finalY + 10;
        
        // --- 5. TABEL 3: REKAPITULASI STATUS PENGAJUAN ---
        doc.setFont("Helvetica", "bold");
        doc.setFontSize(9.5);
        doc.setTextColor(1, 59, 32);
        doc.text("III. KOMPOSISI STATUS PENGAJUAN SURAT", 15, currentY);
        currentY += 4;
        
        const statusHeaders = [["No", "Status Berkas Pengajuan", "Jumlah Berkas"]];
        const statusData = reportChartData.statuses.map((item, idx) => [idx + 1, item.label, item.total + " berkas"]);
        
        doc.autoTable({
          startY: currentY,
          head: statusHeaders,
          body: statusData,
          theme: 'striped',
          headStyles: { fillColor: [202, 138, 4], textColor: [255, 255, 255], fontStyle: 'bold', fontSize: 8.5 },
          bodyStyles: { fontSize: 8, textColor: [51, 65, 85] },
          columnStyles: {
            0: { halign: 'center', cellWidth: 15 },
            1: { fontStyle: 'bold', cellWidth: 125 },
            2: { halign: 'right', fontStyle: 'bold', cellWidth: 40 }
          },
          margin: { left: 15, right: 15 }
        });
        
        // Check page overflow for Table 4
        let finalY = doc.lastAutoTable.finalY;
        if (finalY + 72 > pageHeight) {
          doc.addPage();
          currentY = 20;
        } else {
          currentY = finalY + 10;
        }
        
        // --- 6. TABEL 4: RINCIAN PENGAJUAN SURAT TERBARU ---
        doc.setFont("Helvetica", "bold");
        doc.setFontSize(9.5);
        doc.setTextColor(1, 59, 32);
        doc.text("IV. DETAIL RINCIAN DATA PENGAJUAN TERBARU", 15, currentY);
        currentY += 4;
        
        const latestHeaders = [["No", "No. Registrasi", "Nama Warga Pemohon", "Jenis Layanan Surat", "Tanggal Masuk", "Status Berkas"]];
        const latestData = reportChartData.latest.length
          ? reportChartData.latest.map((item, idx) => [
              idx + 1,
              item.no,
              item.warga,
              item.layanan,
              item.tanggal,
              item.status
            ])
          : [["-", "Belum ada data pengajuan dalam periode ini.", "-", "-", "-", "-"]];
          
        doc.autoTable({
          startY: currentY,
          head: latestHeaders,
          body: latestData,
          theme: 'striped',
          headStyles: { fillColor: [2, 104, 56], textColor: [255, 255, 255], fontStyle: 'bold', fontSize: 8.5 },
          bodyStyles: { fontSize: 8, textColor: [51, 65, 85] },
          columnStyles: {
            0: { halign: 'center', cellWidth: 12 },
            1: { fontStyle: 'bold', cellWidth: 32 },
            2: { fontStyle: 'bold', cellWidth: 40 },
            3: { cellWidth: 45 },
            4: { halign: 'center', cellWidth: 28 },
            5: { halign: 'center', fontStyle: 'bold', cellWidth: 23 }
          },
          margin: { left: 15, right: 15 }
        });
        
        // Check page overflow for Signature block
        finalY = doc.lastAutoTable.finalY;
        if (finalY + 45 > pageHeight) {
          doc.addPage();
          currentY = 20;
        } else {
          currentY = finalY + 12;
        }
        
        // --- 7. BLOK TANDA TANGAN KEPALA DESA ---
        const signatureX = pageWidth - 75;
        doc.setFont("Helvetica", "normal");
        doc.setFontSize(9);
        doc.setTextColor(30, 41, 59);
        
        const todayDate = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
        doc.text("Cogreg, " + todayDate, signatureX, currentY);
        doc.setFont("Helvetica", "bold");
        doc.text("Kepala Desa Cogreg,", signatureX, currentY + 5);
        
        // Digital sign marker
        doc.setFont("Helvetica", "italic");
        doc.setFontSize(7.5);
        doc.setTextColor(148, 163, 184);
        doc.text("[ Tanda Tangan Elektronik Sah ]", signatureX, currentY + 18);
        
        doc.setFont("Helvetica", "bold");
        doc.setFontSize(9.5);
        doc.setTextColor(1, 59, 32);
        doc.text("H. YUSUF SUPRIADI", signatureX, currentY + 28);
        
        // Underline name
        doc.setDrawColor(1, 59, 32);
        doc.setLineWidth(0.4);
        doc.line(signatureX, currentY + 29.5, signatureX + 42, currentY + 29.5);
        
        // Add headers/footers to all pages dynamically
        const totalPages = doc.internal.getNumberOfPages();
        for (let i = 1; i <= totalPages; i++) {
          doc.setPage(i);
          doc.setFont("Helvetica", "normal");
          doc.setFontSize(8);
          doc.setTextColor(148, 163, 184);
          doc.text("Halaman " + i + " dari " + totalPages, pageWidth - 15, pageHeight - 8, { align: 'right' });
          doc.text("E-Desa Cogreg - Sistem Laporan Pelayanan Administrasi Mandiri", 15, pageHeight - 8);
        }

        const safePeriod = reportChartData.periodLabel.toLowerCase().replace(/\s+/g, '-');
        doc.save(`laporan-kades-cogreg-${safePeriod}.pdf`);
      } catch (error) {
        console.error(error);
        alert('Terjadi kesalahan saat memproses laporan PDF. Silakan coba lagi.');
      } finally {
        if (button) {
          button.disabled = false;
          button.innerHTML = oldButtonText;
        }
      }
    }

    // 4. TTE Modal Logic
    let myTteModal = null;
    document.addEventListener('DOMContentLoaded', () => {
      const modalEl = document.getElementById('tteModal');
      if (modalEl) {
        myTteModal = new bootstrap.Modal(modalEl);
      }
    });

    function openTteModal(id, no, warga, layanan, keperluan) {
      document.getElementById('ttePengajuanId').value = id;
      document.getElementById('modalDocNo').innerText = no;
      document.getElementById('modalWargaName').innerText = warga;
      document.getElementById('modalLayananName').innerText = layanan;
      document.getElementById('modalDocKeperluan').innerText = keperluan;
      document.getElementById('ttePinInput').value = "";
      if (myTteModal) myTteModal.show();
    }

    // 5. Kelola Petugas Edit Logic
    function editOfficer(id, nama, email) {
      document.getElementById('offId').value = id;
      document.getElementById('offName').value = nama;
      document.getElementById('offEmail').value = email;
      
      // Make password optional during edit
      const passInput = document.getElementById('offPass');
      passInput.removeAttribute('required');
      passInput.value = "";
      
      // Update UI elements
      document.getElementById('formCardTitle').innerText = 'Edit Petugas: ' + nama;
      document.getElementById('offPassLabel').innerText = 'Password Baru (Kosongkan jika tidak diubah)';
      document.getElementById('btnSubmitOfficer').innerText = 'Simpan Perubahan';
      
      // Show cancel button
      document.getElementById('btnCancelEdit').classList.remove('d-none');
      
      // Update form action
      document.getElementById('addOfficerForm').action = 'controllers/tte-controller.php?action=update_petugas';
      
      // Scroll to form smoothly on mobile
      document.getElementById('addOfficerForm').scrollIntoView({ behavior: 'smooth' });
    }

    function resetOfficerForm() {
      document.getElementById('offId').value = "";
      document.getElementById('offName').value = "";
      document.getElementById('offEmail').value = "";
      
      // Restore password settings
      const passInput = document.getElementById('offPass');
      passInput.setAttribute('required', 'required');
      passInput.value = "";
      
      // Restore UI elements
      document.getElementById('formCardTitle').innerText = 'Tambah Petugas Baru';
      document.getElementById('offPassLabel').innerText = 'Password Default';
      document.getElementById('btnSubmitOfficer').innerText = 'Simpan Petugas';
      
      // Hide cancel button
      document.getElementById('btnCancelEdit').classList.add('d-none');
      
      // Restore form action
      document.getElementById('addOfficerForm').action = 'controllers/tte-controller.php?action=create_petugas';
    }
  </script>

<?php
$content = ob_get_clean();
include 'layouts/back.php';
?>
