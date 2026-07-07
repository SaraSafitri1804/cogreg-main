<?php
require_once 'helpers/auth.php';
checkRole('masyarakat');
require_once 'config/database.php';
require_once 'helpers/functions.php';

$userId = $_SESSION['user_id'];

// Ambil detail profil user terbaru dari DB
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header('Location: logout.php');
        exit;
    }
    
    // Inisial Nama (misal: "Ahmad Budiman" -> "AB")
    $names = explode(' ', $user['nama']);
    $initials = '';
    if (count($names) > 1) {
        $initials = strtoupper(substr($names[0], 0, 1) . substr($names[1], 0, 1));
    } else {
        $initials = strtoupper(substr($user['nama'], 0, 2));
    }

    // --- HITUNG STATISTIK DARI DATABASE ---
    
    // 1. Total Pengajuan
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pengajuan WHERE user_id = ?");
    $stmt->execute([$userId]);
    $totalPengajuan = $stmt->fetchColumn();

    // 2. Sedang Diproses
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pengajuan WHERE user_id = ? AND status IN ('antrean', 'verifikasi', 'diproses')");
    $stmt->execute([$userId]);
    $totalProses = $stmt->fetchColumn();

    // 3. Telah Disetujui (Selesai)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pengajuan WHERE user_id = ? AND status = 'selesai'");
    $stmt->execute([$userId]);
    $totalSelesai = $stmt->fetchColumn();

    // 4. Butuh Revisi
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pengajuan WHERE user_id = ? AND status = 'revisi'");
    $stmt->execute([$userId]);
    $totalRevisi = $stmt->fetchColumn();

    // --- KUMPULKAN DAFTAR SURAT WARGA ---
    $stmt = $pdo->prepare("SELECT p.*, l.nama_layanan FROM pengajuan p JOIN jenis_layanan l ON p.jenis_layanan_id = l.id WHERE p.user_id = ? ORDER BY p.tanggal_pengajuan DESC");
    $stmt->execute([$userId]);
    $submissions = $stmt->fetchAll();

    // --- DETAIL SURAT REVISI TERAKHIR UNTUK NOTIFIKASI CARD ---
    $stmt = $pdo->prepare("SELECT p.*, l.nama_layanan FROM pengajuan p JOIN jenis_layanan l ON p.jenis_layanan_id = l.id WHERE p.user_id = ? AND p.status = 'revisi' ORDER BY p.updated_at DESC LIMIT 1");
    $stmt->execute([$userId]);
    $revisionNotice = $stmt->fetch();

    // --- AMBIL JENIS LAYANAN UNTUK OPTION SELECT FORM ---
    $stmt = $pdo->query("SELECT id, nama_layanan FROM jenis_layanan ORDER BY nama_layanan ASC");
    $services = $stmt->fetchAll();

} catch (\PDOException $e) {
    die("Error Database: " . $e->getMessage());
}

$page_title = "Dashboard Warga - E-Desa Cogreg";
ob_start();
?>

    <!-- Sidebar Modular -->
    <?php include 'includes/sidebar-masyarakat.php'; ?>

    <!-- Content Area -->
    <main class="db-content">
      <!-- Header -->
      <header class="db-header">
        <div class="d-flex align-items-center">
          <button class="db-menu-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
            <i class="fa-solid fa-bars"></i>
          </button>
          <div class="db-header-title">
            <h2 id="tabTitle">Overview Pelayanan</h2>
            <p id="tabSubtitle">Pantau status berkas dan pengajuan Anda di sini</p>
          </div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <div class="text-end d-none d-sm-block">
            <strong class="d-block text-dark" style="font-size: 0.85rem; font-weight: 700;"><?= htmlspecialchars($user['nama']) ?></strong>
            <span class="text-muted" style="font-size: 0.75rem;">Masyarakat</span>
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
            if ($succ === 'submitted') echo 'Permohonan surat berhasil dikirim! Silakan pantau status berkas Anda di antrean.';
            elseif ($succ === 'profile_updated') echo 'Profil biodata Anda berhasil diperbarui!';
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
            if ($err === 'empty_fields') echo 'Harap isi semua kolom wajib pada form!';
            elseif ($err === 'upload_failed') echo 'Unggah berkas persyaratan gagal, pastikan formatnya benar (JPG/PNG)!';
            elseif ($err === 'email_taken') echo 'Alamat email tersebut sudah digunakan oleh warga lain!';
            elseif ($err === 'db_error') echo 'Terjadi kegagalan komunikasi database. Coba lagi.';
            else echo 'Terjadi kesalahan sistem, silakan coba lagi.';
          ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <!-- TAB 1: OVERVIEW -->
      <div id="tab-overview" class="db-tab-content">
        <!-- Stats Row -->
        <div class="row g-4 mb-4">
          <div class="col-6 col-lg-3">
            <div class="db-card-stat">
              <div class="db-card-stat-info">
                <h3><?= $totalPengajuan ?></h3>
                <p>Total Pengajuan</p>
              </div>
              <div class="db-card-stat-icon db-icon-primary">
                <i class="fa-solid fa-folder-open"></i>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="db-card-stat">
              <div class="db-card-stat-info">
                <h3><?= $totalProses ?></h3>
                <p>Sedang Diproses</p>
              </div>
              <div class="db-card-stat-icon db-icon-warning">
                <i class="fa-solid fa-spinner"></i>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="db-card-stat">
              <div class="db-card-stat-info">
                <h3><?= $totalSelesai ?></h3>
                <p>Telah Disetujui</p>
              </div>
              <div class="db-card-stat-icon db-icon-success">
                <i class="fa-solid fa-circle-check"></i>
              </div>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="db-card-stat">
              <div class="db-card-stat-info">
                <h3><?= $totalRevisi ?></h3>
                <p>Butuh Revisi</p>
              </div>
              <div class="db-card-stat-icon db-icon-danger">
                <i class="fa-solid fa-circle-exclamation"></i>
              </div>
            </div>
          </div>
        </div>

        <!-- Alert Notification (If there's revision) -->
        <?php if ($revisionNotice): ?>
          <div class="alert alert-danger border-0 rounded-4 shadow-sm p-3 mb-4 d-flex align-items-center gap-3">
            <i class="fa-solid fa-circle-exclamation fs-4 text-danger"></i>
            <div>
              <strong class="d-block" style="font-size: 0.85rem;">Perhatian: Ada berkas butuh revisi!</strong>
              <span style="font-size: 0.8rem; opacity: 0.9;">
                Pengajuan <strong><?= htmlspecialchars($revisionNotice['nama_layanan']) ?> (<?= htmlspecialchars($revisionNotice['no_pengajuan']) ?>)</strong> 
                ditangguhkan. Catatan Petugas: <span class="text-danger font-weight-700" style="font-weight: 700;">"<?= htmlspecialchars($revisionNotice['catatan_petugas']) ?>"</span>. 
                Silakan revisi berkas Anda.
              </span>
            </div>
          </div>
        <?php endif; ?>

        <!-- Recent Submissions Table -->
        <div class="db-table-card">
          <div class="db-table-title">Daftar Pengajuan Surat Saya</div>
          <div class="table-responsive">
            <table class="table db-table align-middle">
              <thead>
                <tr>
                  <th>No. Pengajuan</th>
                  <th>Tanggal</th>
                  <th>Jenis Layanan</th>
                  <th>Status</th>
                  <th>Catatan Petugas/Kades</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($submissions) === 0): ?>
                  <tr>
                    <td colspan="6" class="text-center text-muted py-4">Belum ada riwayat pengajuan surat.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($submissions as $sub): ?>
                    <tr>
                      <td class="font-weight-700 text-dark"><?= htmlspecialchars($sub['no_pengajuan']) ?></td>
                      <td><?= format_tanggal($sub['tanggal_pengajuan']) ?></td>
                      <td><?= htmlspecialchars($sub['nama_layanan']) ?></td>
                      <td>
                        <?php if ($sub['status'] === 'selfinished' || $sub['status'] === 'selesai'): ?>
                          <span class="db-badge db-badge-success">Selesai</span>
                        <?php elseif ($sub['status'] === 'revisi'): ?>
                          <span class="db-badge db-badge-revision">Butuh Revisi</span>
                        <?php elseif ($sub['status'] === 'ditolak'): ?>
                          <span class="db-badge db-badge-danger" style="background-color: #fde8e8; color: #e11d48; padding: 4px 12px; border-radius: 99px; font-weight: 600; font-size: 0.75rem;">Ditolak</span>
                        <?php else: ?>
                          <span class="db-badge db-badge-process">Diproses</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-muted">
                        <?php 
                          if ($sub['status'] === 'revisi') {
                            echo '<span class="text-danger font-weight-600">' . htmlspecialchars($sub['catatan_petugas']) . '</span>';
                          } else {
                            echo htmlspecialchars($sub['catatan_petugas'] ? $sub['catatan_petugas'] : 'Tidak ada catatan.');
                          }
                        ?>
                      </td>
                      <td class="text-center">
                        <?php if ($sub['status'] === 'selesai'): ?>
                          <a href="assets/uploads/pdf_hasil/<?= htmlspecialchars($sub['dokumen_hasil']) ?>" class="btn btn-db-action btn-db-action-primary" download><i class="fa-solid fa-download me-1"></i> Unduh PDF</a>
                        <?php elseif ($sub['status'] === 'revisi'): ?>
                          <button class="btn btn-db-action btn-db-action-primary bg-danger border-0" onclick="switchTab(null, 'pengajuan')"><i class="fa-solid fa-pen-to-square me-1"></i> Perbaiki</button>
                        <?php else: ?>
                          <button class="btn btn-db-action btn-db-action-outline" disabled><i class="fa-solid fa-clock me-1"></i> Tunggu</button>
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

      <!-- TAB 2: BUAT PENGAJUAN -->
      <div id="tab-pengajuan" class="db-tab-content d-none">
        <div class="row justify-content-center">
          <div class="col-lg-8">
            <div class="db-table-card">
              <div class="db-table-title">Formulir Permohonan Layanan Mandiri</div>
              
              <form action="controllers/pengajuan-controller.php?action=create" method="POST" enctype="multipart/form-data" id="submissionForm">
                <div class="row g-3">
                  <!-- Jenis Layanan -->
                  <div class="col-md-12">
                    <label for="layananType" class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Jenis Surat Pelayanan</label>
                    <select id="layananType" name="jenis_layanan_id" class="form-select py-2" style="font-size: 0.85rem; border-radius: 8px;" required>
                      <option value="" selected disabled>Pilih Jenis Surat...</option>
                      <?php foreach ($services as $srv): ?>
                        <option value="<?= $srv['id'] ?>"><?= htmlspecialchars($srv['nama_layanan']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <!-- Keperluan -->
                  <div class="col-md-12">
                    <label for="layananReason" class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Keperluan Pembuatan</label>
                    <textarea id="layananReason" name="keperluan" class="form-control" rows="3" placeholder="Contoh: Persyaratan pendaftaran beasiswa anak sekolah" style="font-size: 0.85rem; border-radius: 8px;" required></textarea>
                  </div>

                  <!-- Upload KTP -->
                  <div class="col-md-6">
                    <label class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Scan KTP (Format JPG/PNG)</label>
                    <div class="upload-zone" id="zoneKtp" onclick="document.getElementById('uploadKtp').click()">
                      <input type="file" id="uploadKtp" name="upload_ktp" class="d-none" accept="image/jpeg,image/png" required onchange="previewFile(this, 'previewKtp', 'zoneKtp')">
                      <div class="upload-zone-placeholder" id="placeholderKtp">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span>Klik atau seret gambar KTP ke sini</span>
                        <small>JPG, PNG — Maks 2MB</small>
                      </div>
                      <div class="upload-zone-preview d-none" id="previewKtp">
                        <img src="" alt="Preview KTP">
                        <button type="button" class="upload-zone-remove" onclick="removeFile(event, 'uploadKtp', 'previewKtp', 'zoneKtp', true)" title="Hapus foto">
                          <i class="fa-solid fa-xmark"></i>
                        </button>
                        <div class="upload-zone-filename" id="filenameKtp"></div>
                      </div>
                    </div>
                  </div>

                  <!-- Upload KK -->
                  <div class="col-md-6">
                    <label class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Scan Kartu Keluarga (KK)</label>
                    <div class="upload-zone" id="zoneKk" onclick="document.getElementById('uploadKk').click()">
                      <input type="file" id="uploadKk" name="upload_kk" class="d-none" accept="image/jpeg,image/png" required onchange="previewFile(this, 'previewKk', 'zoneKk')">
                      <div class="upload-zone-placeholder" id="placeholderKk">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span>Klik atau seret gambar KK ke sini</span>
                        <small>JPG, PNG — Maks 2MB</small>
                      </div>
                      <div class="upload-zone-preview d-none" id="previewKk">
                        <img src="" alt="Preview KK">
                        <button type="button" class="upload-zone-remove" onclick="removeFile(event, 'uploadKk', 'previewKk', 'zoneKk', true)" title="Hapus foto">
                          <i class="fa-solid fa-xmark"></i>
                        </button>
                        <div class="upload-zone-filename" id="filenameKk"></div>
                      </div>
                    </div>
                  </div>

                  <!-- Upload Surat Pengantar -->
                  <div class="col-md-12">
                    <label class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Scan Surat Pengantar RT/RW (Opsional)</label>
                    <div class="upload-zone" id="zonePengantar" onclick="document.getElementById('uploadPengantar').click()">
                      <input type="file" id="uploadPengantar" name="upload_pengantar" class="d-none" accept="image/jpeg,image/png" onchange="previewFile(this, 'previewPengantar', 'zonePengantar')">
                      <div class="upload-zone-placeholder" id="placeholderPengantar">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span>Klik atau seret gambar Surat Pengantar ke sini</span>
                        <small>JPG, PNG — Maks 2MB (opsional)</small>
                      </div>
                      <div class="upload-zone-preview d-none" id="previewPengantar">
                        <img src="" alt="Preview Pengantar">
                        <button type="button" class="upload-zone-remove" onclick="removeFile(event, 'uploadPengantar', 'previewPengantar', 'zonePengantar', false)" title="Hapus foto">
                          <i class="fa-solid fa-xmark"></i>
                        </button>
                        <div class="upload-zone-filename" id="filenamePengantar"></div>
                      </div>
                    </div>
                  </div>

                  <!-- Submit -->
                  <div class="col-md-12 mt-4 text-end">
                    <button type="submit" class="btn btn-db-action btn-db-action-primary px-4 py-2.5">Kirim Permohonan</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 3: PROFIL SAYA -->
      <div id="tab-profil" class="db-tab-content d-none">
        <div class="row justify-content-center">
          <div class="col-lg-8">
            <div class="db-table-card">
              <div class="db-table-title">Informasi Profil Akun</div>
              
              <form action="controllers/auth-controller.php?action=update_profile" method="POST" id="profileForm">
                <div class="row g-3">
                  <!-- Nama Lengkap -->
                  <div class="col-md-6">
                    <label for="profName" class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Nama Lengkap</label>
                    <input type="text" id="profName" name="nama" class="form-control py-2" value="<?= htmlspecialchars($user['nama']) ?>" style="font-size: 0.85rem; border-radius: 8px;" required>
                  </div>

                  <!-- NIK -->
                  <div class="col-md-6">
                    <label for="profNik" class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">NIK (16 Digit - Tidak Bisa Diubah)</label>
                    <input type="text" id="profNik" class="form-control py-2" value="<?= htmlspecialchars($user['nik']) ?>" style="font-size: 0.85rem; border-radius: 8px;" disabled>
                  </div>

                  <!-- Email -->
                  <div class="col-md-6">
                    <label for="profEmail" class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Email</label>
                    <input type="email" id="profEmail" name="email" class="form-control py-2" value="<?= htmlspecialchars($user['email']) ?>" style="font-size: 0.85rem; border-radius: 8px;" required>
                  </div>

                  <!-- Telepon -->
                  <div class="col-md-6">
                    <label for="profPhone" class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Nomor Telepon</label>
                    <input type="text" id="profPhone" name="telepon" class="form-control py-2" value="<?= htmlspecialchars($user['telepon']) ?>" style="font-size: 0.85rem; border-radius: 8px;" required>
                  </div>

                  <!-- Alamat -->
                  <div class="col-md-12">
                    <label for="profAddress" class="form-label font-weight-600" style="font-weight: 600; font-size: 0.8rem;">Alamat Rumah (Sesuai KTP)</label>
                    <textarea id="profAddress" name="alamat" class="form-control" rows="3" style="font-size: 0.85rem; border-radius: 8px;" required><?= htmlspecialchars($user['alamat']) ?></textarea>
                  </div>

                  <!-- Submit -->
                  <div class="col-md-12 mt-4 text-end">
                    <button type="submit" class="btn btn-db-action btn-db-action-primary px-4 py-2.5">Simpan Perubahan</button>
                  </div>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </main>
  <script>
    // 2. Dinamis Tab Switching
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
        // Fallback for button trigger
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
      
      if (tabId === 'overview') {
        tabTitle.innerText = "Overview Pelayanan";
        tabSubtitle.innerText = "Pantau status berkas dan pengajuan Anda di sini";
      } else if (tabId === 'pengajuan') {
        tabTitle.innerText = "Buat Pengajuan Baru";
        tabSubtitle.innerText = "Isi formulir dan unggah berkas persyaratan layanan";
      } else if (tabId === 'profil') {
        tabTitle.innerText = "Pengaturan Profil";
        tabSubtitle.innerText = "Lengkapi biodata akun pelayanan mandiri Anda";
      }
      
      // Close sidebar on mobile after clicking
      if (window.innerWidth <= 991.98) {
        const sidebar = document.getElementById('sidebar');
        if (sidebar) sidebar.classList.remove('show');
      }
      
      // Update URL hash without reload
      window.location.hash = tabId;
    }

    // Auto switch tab if URL has hash (e.g. #profil)
    document.addEventListener('DOMContentLoaded', () => {
      const hash = window.location.hash.substring(1);
      if (hash && ['overview', 'pengajuan', 'profil'].includes(hash)) {
        switchTab(null, hash);
      }

      // Init drag-and-drop for all upload zones
      document.querySelectorAll('.upload-zone').forEach(zone => {
        zone.addEventListener('dragover', (e) => {
          e.preventDefault();
          zone.classList.add('upload-zone-dragover');
        });
        zone.addEventListener('dragleave', () => {
          zone.classList.remove('upload-zone-dragover');
        });
        zone.addEventListener('drop', (e) => {
          e.preventDefault();
          zone.classList.remove('upload-zone-dragover');
          const fileInput = zone.querySelector('input[type="file"]');
          if (e.dataTransfer.files.length > 0) {
            fileInput.files = e.dataTransfer.files;
            fileInput.dispatchEvent(new Event('change'));
          }
        });
      });
    });

    // Image Preview Logic
    function previewFile(input, previewId, zoneId) {
      const previewContainer = document.getElementById(previewId);
      const zone = document.getElementById(zoneId);
      const placeholder = zone.querySelector('.upload-zone-placeholder');
      const filenameEl = previewContainer.querySelector('.upload-zone-filename');

      if (input.files && input.files[0]) {
        const file = input.files[0];

        // Validate file type
        if (!['image/jpeg', 'image/png'].includes(file.type)) {
          alert('Format file tidak valid! Hanya JPG dan PNG yang diperbolehkan.');
          input.value = '';
          return;
        }

        // Validate file size (2MB)
        if (file.size > 2 * 1024 * 1024) {
          alert('Ukuran file terlalu besar! Maksimal 2MB.');
          input.value = '';
          return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
          const img = previewContainer.querySelector('img');
          img.src = e.target.result;
          filenameEl.textContent = file.name;
          placeholder.classList.add('d-none');
          previewContainer.classList.remove('d-none');
          zone.classList.add('upload-zone-filled');
        };
        reader.readAsDataURL(file);
      }
    }

    function removeFile(event, inputId, previewId, zoneId, isRequired) {
      event.stopPropagation();
      const input = document.getElementById(inputId);
      const previewContainer = document.getElementById(previewId);
      const zone = document.getElementById(zoneId);
      const placeholder = zone.querySelector('.upload-zone-placeholder');

      // Clear the file input
      input.value = '';
      if (isRequired) {
        input.setAttribute('required', 'required');
      }

      // Reset UI
      previewContainer.querySelector('img').src = '';
      previewContainer.classList.add('d-none');
      placeholder.classList.remove('d-none');
      zone.classList.remove('upload-zone-filled');
    }
  </script>

<?php
$content = ob_get_clean();
include 'layouts/back.php';
?>
