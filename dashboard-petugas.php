<?php
require_once 'helpers/auth.php';
checkRole('petugas');
require_once 'config/database.php';
require_once 'helpers/functions.php';

$userId = $_SESSION['user_id'];
$namaUser = $_SESSION['nama'];

// Initials (misal: "Herman Santoso" -> "HS")
$names = explode(' ', $namaUser);
$initials = '';
if (count($names) > 1) {
    $initials = strtoupper(substr($names[0], 0, 1) . substr($names[1], 0, 1));
} else {
    $initials = strtoupper(substr($namaUser, 0, 2));
}

try {
    // 1. Ambil Antrean Surat masuk (status: 'antrean', 'verifikasi', 'revisi')
    $stmt = $pdo->query("SELECT p.*, u.nama AS nama_warga, u.nik AS nik_warga, l.nama_layanan 
                         FROM pengajuan p 
                         JOIN users u ON p.user_id = u.id 
                         JOIN jenis_layanan l ON p.jenis_layanan_id = l.id 
                         WHERE p.status IN ('antrean', 'verifikasi', 'revisi') 
                         ORDER BY p.tanggal_pengajuan ASC");
    $queue = $stmt->fetchAll();

    // 2. Ambil semua file lampiran untuk dicocokkan di JS
    $stmt = $pdo->query("SELECT * FROM dokumen");
    $allDocs = $stmt->fetchAll();

    // 3. Ambil semua data template layanan
    $stmt = $pdo->query("SELECT * FROM jenis_layanan ORDER BY id ASC");
    $templates = $stmt->fetchAll();

    // 4. Ambil semua masyarakat terdaftar
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'masyarakat' ORDER BY created_at DESC");
    $citizens = $stmt->fetchAll();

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

$page_title = "Dashboard Petugas - E-Desa Cogreg";
ob_start();
?>

    <!-- Sidebar Modular -->
    <?php include 'includes/sidebar-petugas.php'; ?>

    <!-- Content Area -->
    <main class="db-content">
      <!-- Header -->
      <header class="db-header">
        <div class="d-flex align-items-center">
          <button class="db-menu-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
            <i class="fa-solid fa-bars"></i>
          </button>
          <div class="db-header-title">
            <h2 id="tabTitle">Antrean Pengajuan Surat</h2>
            <p id="tabSubtitle">Verifikasi dan proses berkas permohonan dari warga</p>
          </div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <div class="text-end d-none d-sm-block">
            <strong class="d-block text-dark" style="font-size: 0.85rem; font-weight: 700;"><?= htmlspecialchars($namaUser) ?></strong>
            <span class="text-muted" style="font-size: 0.75rem;">Staf Pelayanan</span>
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
            if ($succ === 'verified') echo 'Berkas berhasil diverifikasi dan diteruskan ke antrean Kades.';
            elseif ($succ === 'template_created') echo 'Template surat & layanan baru berhasil diaktifkan!';
            elseif ($succ === 'template_deleted') echo 'Template surat & layanan berhasil dihapus!';
            elseif ($succ === 'template_updated') echo 'Template surat & layanan berhasil diperbarui!';
            elseif ($succ === 'user_blocked') echo 'Akun warga berhasil dihapus secara permanen dari sistem.';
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
            if ($err === 'empty_fields') echo 'Harap lengkapi semua field wajib!';
            elseif ($err === 'empty_notes') echo 'Catatan wajib diisi jika Anda meminta revisi berkas warga!';
            elseif ($err === 'upload_failed') echo 'Unggah file template baru gagal, pastikan formatnya benar!';
            elseif ($err === 'template_in_use') echo 'Template gagal dihapus karena masih digunakan dalam berkas pengajuan warga!';
            elseif ($err === 'db_error') echo 'Terjadi kegagalan komunikasi database. Coba lagi.';
            else echo 'Terjadi kesalahan sistem, silakan coba lagi.';
          ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      <?php endif; ?>

      <!-- TAB 1: ANTREAN SURAT -->
      <div id="tab-antrean" class="db-tab-content">
        <div class="db-table-card">
          <div class="db-table-title">Daftar Berkas Masuk Menunggu Verifikasi</div>
          <div class="table-responsive">
            <table class="table db-table align-middle">
              <thead>
                <tr>
                  <th>No. Pengajuan</th>
                  <th>Warga Pemohon</th>
                  <th>Jenis Layanan Surat</th>
                  <th>Tanggal Pengajuan</th>
                  <th>Status</th>
                  <th class="text-center">Aksi Verif</th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($queue) === 0): ?>
                  <tr>
                    <td colspan="6" class="text-center text-muted py-4">Antrean kosong. Belum ada berkas masuk untuk diverifikasi.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($queue as $q): ?>
                    <tr>
                      <td class="font-weight-700 text-dark"><?= htmlspecialchars($q['no_pengajuan']) ?></td>
                      <td>
                        <strong><?= htmlspecialchars($q['nama_warga']) ?></strong>
                        <span class="d-block text-muted" style="font-size: 0.75rem;">NIK: <?= htmlspecialchars($q['nik_warga']) ?></span>
                      </td>
                      <td><?= htmlspecialchars($q['nama_layanan']) ?></td>
                      <td><?= format_tanggal($q['tanggal_pengajuan']) ?></td>
                      <td>
                        <?php if ($q['status'] === 'revisi'): ?>
                          <span class="db-badge db-badge-revision">Butuh Revisi</span>
                        <?php else: ?>
                          <span class="db-badge db-badge-process">Antrean Baru</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center">
                        <button class="btn btn-db-action btn-db-action-primary" onclick="openVerifModal(<?= $q['id'] ?>, '<?= htmlspecialchars($q['no_pengajuan']) ?>', '<?= htmlspecialchars($q['nama_warga']) ?>', '<?= htmlspecialchars($q['nama_layanan']) ?>', '<?= htmlspecialchars($q['keperluan']) ?>')">
                          <i class="fa-solid fa-list-check me-1"></i> Periksa Berkas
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

      <!-- TAB 2: KELOLA TEMPLATE -->
      <div id="tab-template" class="db-tab-content d-none">
        <div class="row g-4 mb-4">
          <div class="col-lg-12">
            <div class="db-table-card">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="db-table-title mb-0">Manajemen Template Surat Dinas</div>
                <button class="btn btn-db-action btn-db-action-primary" onclick="openUploadTemplateModal()">
                  <i class="fa-solid fa-plus me-1"></i> Unggah Template Baru
                </button>
              </div>
              <div class="table-responsive">
                <table class="table db-table align-middle">
                  <thead>
                    <tr>
                      <th>Nama Layanan</th>
                      <th>Format/Isi</th>
                      <th>Estimasi Waktu</th>
                      <th>Syarat Dokumen</th>
                      <th>Terakhir Diupdate</th>
                      <th class="text-center">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($templates as $temp): ?>
                      <tr>
                        <td><strong><?= htmlspecialchars($temp['nama_layanan']) ?></strong></td>
                        <td>
                          <?php if (strpos($temp['template_surat'], 'assets/templates/') === 0): ?>
                            <span class="badge bg-primary-subtle text-primary">File: <?= basename($temp['template_surat']) ?></span>
                          <?php else: ?>
                            <span class="badge bg-warning-subtle text-warning">HTML WYSIWYG Editor</span>
                          <?php endif; ?>
                        </td>
                        <td><?= $temp['estimasi_waktu'] ?> Hari Kerja</td>
                        <td><small class="text-muted"><?= htmlspecialchars($temp['syarat_dokumen']) ?></small></td>
                        <td><?= format_tanggal($temp['created_at']) ?></td>
                        <td class="text-center">
                          <button class="btn btn-db-action btn-db-action-outline me-1" onclick="openEditTemplateModal(<?= $temp['id'] ?>, '<?= htmlspecialchars($temp['nama_layanan'], ENT_QUOTES) ?>', '<?= htmlspecialchars($temp['template_surat'], ENT_QUOTES) ?>')"><i class="fa-solid fa-pen-to-square"></i></button>
                          <a href="controllers/verifikasi-controller.php?action=delete_template&id=<?= $temp['id'] ?>" class="btn btn-db-action btn-db-action-outline text-danger border-danger-hover" onclick="return confirm('Apakah Anda yakin ingin menghapus template layanan <?= htmlspecialchars($temp['nama_layanan']) ?>?');"><i class="fa-solid fa-trash"></i></a>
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

      <!-- TAB 3: KELOLA WARGA -->
      <div id="tab-warga" class="db-tab-content d-none">
        <div class="db-table-card">
          <div class="db-table-title">Daftar Akun Masyarakat Terdaftar</div>
          <div class="table-responsive">
            <table class="table db-table align-middle">
              <thead>
                <tr>
                  <th>Nama Lengkap</th>
                  <th>NIK</th>
                  <th>Email</th>
                  <th>No. Telepon</th>
                  <th>Alamat Rumah</th>
                  <th>Status Akun</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (count($citizens) === 0): ?>
                  <tr>
                    <td colspan="7" class="text-center text-muted py-4">Belum ada akun warga terdaftar.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($citizens as $cit): ?>
                    <tr>
                      <td><strong><?= htmlspecialchars($cit['nama']) ?></strong></td>
                      <td><?= htmlspecialchars($cit['nik']) ?></td>
                      <td><?= htmlspecialchars($cit['email']) ?></td>
                      <td><?= htmlspecialchars($cit['telepon']) ?></td>
                      <td><small class="text-muted"><?= htmlspecialchars($cit['alamat']) ?></small></td>
                      <td><span class="badge bg-success-subtle text-success px-3 py-1.5 rounded-pill">Aktif</span></td>
                      <td class="text-center">
                        <a href="controllers/verifikasi-controller.php?action=block_user&user_id=<?= $cit['id'] ?>" class="btn btn-db-action btn-db-action-outline text-danger border-danger-hover" onclick="return confirm('Apakah Anda yakin ingin memblokir/menghapus akun <?= htmlspecialchars($cit['nama']) ?>? Warga tersebut tidak akan bisa melakukan login.');"><i class="fa-solid fa-user-slash me-1"></i> Blokir</a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- TAB 4: RIWAYAT PENGAJUAN -->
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
                  <th>Tanggal</th>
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

  <!-- Upload Template Modal -->
  <div class="modal fade" id="uploadTemplateModal" tabindex="-1" aria-labelledby="uploadTemplateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 shadow-lg">
        <div class="modal-header border-bottom px-4">
          <h5 class="modal-title text-dark" id="uploadTemplateModalLabel" style="font-weight: 700; font-size: 1.05rem;">
            Unggah / Buat Template Surat Baru
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4" style="font-size: 0.85rem;">
          <form action="controllers/verifikasi-controller.php?action=create_template" method="POST" enctype="multipart/form-data" id="templateUploadForm">
            <div class="row g-3">
              <div class="col-md-6">
                <label for="tempName" class="form-label font-weight-600" style="font-weight: 600;">Nama Layanan Surat</label>
                <input type="text" id="tempName" name="nama_layanan" class="form-control" placeholder="Contoh: Surat Keterangan Kematian" style="font-size: 0.85rem; border-radius: 8px;" required>
              </div>
              <div class="col-md-6">
                <label for="tempType" class="form-label font-weight-600" style="font-weight: 600;">Metode Pembuatan</label>
                <select id="tempType" name="metode_pembuatan" class="form-select" style="font-size: 0.85rem; border-radius: 8px;" onchange="toggleUploadMethod(this.value)">
                  <option value="upload" selected>Unggah File (.docx / .rtf)</option>
                  <option value="editor">Tulis HTML/WYSIWYG Editor (Direkomendasikan)</option>
                </select>
              </div>
              
              <!-- Method 1: File Uploader -->
              <div id="method-upload" class="col-md-12">
                <label for="tempFile" class="form-label font-weight-600" style="font-weight: 600;">File Template Word (.docx)</label>
                <input type="file" id="tempFile" name="file_template" class="form-control" style="font-size: 0.85rem; border-radius: 8px;" required>
                <small class="text-muted mt-2 d-block">
                  *Gunakan variabel tag khusus dalam file Word Anda: <code>[NAMA_WARGA]</code>, <code>[NIK_WARGA]</code>, <code>[ALAMAT_WARGA]</code>, <code>[KEPERLUAN]</code>.
                </small>
              </div>
              
              <!-- Method 2: HTML Editor -->
              <div id="method-editor" class="col-md-12 d-none">
                <label for="tempContent" class="form-label font-weight-600" style="font-weight: 600;">Isi Kalimat Surat (HTML Template)</label>
                <textarea id="tempContent" name="isi_template" class="form-control" rows="8" placeholder="Tuliskan format surat dinas di sini..." style="font-family: monospace; font-size: 0.8rem; border-radius: 8px;"></textarea>
                <div class="mt-2 bg-light p-2.5 rounded border">
                  <strong>Pilihan Tag Cepat:</strong> 
                  <button type="button" class="btn btn-sm btn-outline-secondary py-0.5 px-2 mt-1" onclick="insertTag('[NAMA_WARGA]')">[NAMA_WARGA]</button>
                  <button type="button" class="btn btn-sm btn-outline-secondary py-0.5 px-2 mt-1" onclick="insertTag('[NIK_WARGA]')">[NIK_WARGA]</button>
                  <button type="button" class="btn btn-sm btn-outline-secondary py-0.5 px-2 mt-1" onclick="insertTag('[ALAMAT_WARGA]')">[ALAMAT_WARGA]</button>
                  <button type="button" class="btn btn-sm btn-outline-secondary py-0.5 px-2 mt-1" onclick="insertTag('[KEPERLUAN]')">[KEPERLUAN]</button>
                </div>
              </div>
              
              <div class="col-md-12 text-end mt-4">
                <button type="submit" class="btn btn-db-action btn-db-action-primary px-4 py-2">Simpan &amp; Aktifkan Layanan</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Verification Modal -->
  <div class="modal fade" id="verifModal" tabindex="-1" aria-labelledby="verifModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 shadow-lg">
        <div class="modal-header border-bottom px-4">
          <h5 class="modal-title text-dark" id="verifModalLabel" style="font-weight: 700; font-size: 1.05rem;">
            Verifikasi Pengajuan Berkas
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form action="controllers/verifikasi-controller.php?action=verifikasi" method="POST">
          <input type="hidden" id="verifPengajuanId" name="pengajuan_id">
          
          <div class="modal-body p-4" style="font-size: 0.85rem;">
            <!-- Detail Info -->
            <div class="row g-3 mb-4 bg-light p-3 rounded-3 border">
              <div class="col-md-6">
                <span class="text-muted d-block">Nomor Pengajuan</span>
                <strong id="modalNo" class="text-dark"></strong>
              </div>
              <div class="col-md-6">
                <span class="text-muted d-block">Nama Warga Pemohon</span>
                <strong id="modalWarga" class="text-dark"></strong>
              </div>
              <div class="col-md-6">
                <span class="text-muted d-block">Jenis Layanan Surat</span>
                <strong id="modalLayanan" class="text-dark"></strong>
              </div>
              <div class="col-md-6">
                <span class="text-muted d-block">Maksud Keperluan</span>
                <strong id="modalKeperluan" class="text-dark"></strong>
              </div>
            </div>

            <!-- Document Attachments Mockups -->
            <h6 class="text-dark mb-3" style="font-weight: 700; font-size: 0.9rem;">Dokumen Lampiran Syarat</h6>
            
            <div class="row g-3 mb-4" id="modalDocsContainer">
              <!-- Rendered Dynamically via JS -->
            </div>

            <!-- Notes & Verdict -->
            <h6 class="text-dark mb-3" style="font-weight: 700; font-size: 0.9rem;">Keputusan &amp; Catatan Petugas</h6>
            
            <div class="mb-3">
              <label for="statusVerifInput" class="form-label font-weight-600" style="font-weight: 600;">Status Verifikasi Berkas</label>
              <select name="status_verif" id="statusVerifInput" class="form-select" style="font-size: 0.85rem;" required onchange="toggleCatatanRequired(this.value)">
                <option value="diproses">Setujui &amp; Teruskan ke Kades</option>
                <option value="revisi">Tangguhkan &amp; Butuh Revisi Warga</option>
              </select>
            </div>

            <div class="mb-3">
              <label for="petugasCatatan" class="form-label font-weight-600" style="font-weight: 600;">Catatan / Alasan Penolakan</label>
              <textarea name="catatan_petugas" id="petugasCatatan" class="form-control" rows="3" placeholder="Tulis catatan jika butuh revisi berkas..." style="font-size: 0.85rem; border-radius: 8px;"></textarea>
            </div>
          </div>
          
          <div class="modal-footer border-top px-4 gap-2">
            <button type="button" class="btn btn-db-action btn-db-action-outline" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-db-action btn-db-action-primary">Simpan Keputusan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Preview Dokumen -->
  <div class="modal fade" id="viewDocModal" tabindex="-1" aria-labelledby="viewDocModalLabel" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 rounded-4 shadow-lg">
        <div class="modal-header border-bottom px-4">
          <h5 class="modal-title text-dark" id="viewDocModalLabel" style="font-weight: 700; font-size: 1.05rem;">
            Pratinjau Dokumen Syarat
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-3 text-center bg-light rounded-bottom-4">
          <div id="docPreviewContainer" class="d-flex justify-content-center align-items-center" style="min-height: 300px; max-height: 600px; overflow-y: auto;">
            <!-- Rendered dynamically -->
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap 5 Bundle JS (with Popper) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Script Dashboard Logic -->
  <script>
    // JSON data dari backend
    const allDocuments = <?= json_encode($allDocs) ?>;

    // 1. Sidebar Toggle & Collapse Logic
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const dbWrapper = document.querySelector('.db-wrapper');
    
    sidebarToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      if (window.innerWidth >= 992) {
        dbWrapper.classList.toggle('db-collapsed');
      } else {
        sidebar.classList.toggle('show');
      }
    });

    if (sidebarClose) {
      sidebarClose.addEventListener('click', () => {
        sidebar.classList.remove('show');
      });
    }

    document.addEventListener('click', (e) => {
      if (window.innerWidth <= 991.98 && sidebar.classList.contains('show')) {
        if (!sidebar.contains(e.target) && e.target !== sidebarToggle && e.target !== sidebarClose) {
          sidebar.classList.remove('show');
        }
      }
    });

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
      
      if (tabId === 'antrean') {
        tabTitle.innerText = "Antrean Pengajuan Surat";
        tabSubtitle.innerText = "Verifikasi dan proses berkas permohonan dari warga";
      } else if (tabId === 'template') {
        tabTitle.innerText = "Kelola Template Surat";
        tabSubtitle.innerText = "Tambah, ubah, atau hapus template dokumen pelayanan desa";
      } else if (tabId === 'warga') {
        tabTitle.innerText = "Kelola Akun Warga";
        tabSubtitle.innerText = "Aktifkan atau blokir akun pelayanan mandiri masyarakat";
      } else if (tabId === 'riwayat') {
        tabTitle.innerText = "Riwayat Pengajuan";
        tabSubtitle.innerText = "Pantau seluruh perjalanan berkas warga dari masuk sampai selesai";
      }
      
      if (window.innerWidth <= 991.98) {
        const sidebar = document.getElementById('sidebar');
        if (sidebar) sidebar.classList.remove('show');
      }
      
      window.location.hash = tabId;
    }

    // Auto-hash switch tab
    document.addEventListener('DOMContentLoaded', () => {
      const hash = window.location.hash.substring(1);
      if (hash && ['antrean', 'template', 'warga', 'riwayat'].includes(hash)) {
        switchTab(null, hash);
      }
    });

    let myVerifModal = null;
    let myTemplateModal = null;
    let myViewDocModal = null;
    document.addEventListener('DOMContentLoaded', () => {
      myVerifModal = new bootstrap.Modal(document.getElementById('verifModal'));
      myTemplateModal = new bootstrap.Modal(document.getElementById('uploadTemplateModal'));
      myViewDocModal = new bootstrap.Modal(document.getElementById('viewDocModal'));
    });

    function previewDocument(filePath, docName) {
      document.getElementById('viewDocModalLabel').innerText = "Pratinjau: " + docName;
      const container = document.getElementById('docPreviewContainer');
      container.innerHTML = '';
      
      const ext = filePath.split('.').pop().toLowerCase();
      if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
        container.innerHTML = `<img src="${filePath}" class="img-fluid rounded shadow-sm" style="max-height: 550px; object-fit: contain;">`;
      } else if (ext === 'pdf') {
        container.innerHTML = `<iframe src="${filePath}" width="100%" height="500px" style="border: none;"></iframe>`;
      } else {
        container.innerHTML = `
          <div class="text-center p-5">
            <i class="fa-solid fa-file-arrow-down text-secondary fs-1 mb-3"></i>
            <p class="text-dark">Berkas tidak dapat dipratinjau secara langsung (${ext.toUpperCase()}).</p>
            <a href="${filePath}" class="btn btn-db-action btn-db-action-primary py-2 px-4" download>Unduh Berkas</a>
          </div>`;
      }
      myViewDocModal.show();
    }

    function openVerifModal(id, no, warga, layanan, keperluan) {
      document.getElementById('verifPengajuanId').value = id;
      document.getElementById('modalNo').innerText = no;
      document.getElementById('modalWarga').innerText = warga;
      document.getElementById('modalLayanan').innerText = layanan;
      document.getElementById('modalKeperluan').innerText = keperluan;
      document.getElementById('petugasCatatan').value = "";
      document.getElementById('statusVerifInput').value = "diproses";
      toggleCatatanRequired("diproses");

      // Filter berkas upload warga dinamis
      const docsContainer = document.getElementById('modalDocsContainer');
      docsContainer.innerHTML = ''; // Reset

      const filteredDocs = allDocuments.filter(d => parseInt(d.pengajuan_id) === id);

      if (filteredDocs.length === 0) {
        docsContainer.innerHTML = '<div class="col-12 text-center text-muted"><p>Tidak ada berkas yang diunggah.</p></div>';
      } else {
        filteredDocs.forEach(d => {
          const docCard = `
            <div class="col-md-6">
              <div class="card p-3 border-2 text-center rounded-3 bg-white hover-shadow-sm h-100">
                <i class="fa-solid fa-file-image text-success fs-1 mb-2"></i>
                <div class="font-weight-700 text-dark mb-1">${d.nama_dokumen}</div>
                <small class="text-muted d-block mb-3">${d.file_path.split('/').pop()} (${(d.ukuran_file / 1024).toFixed(1)} KB)</small>
                <button type="button" class="btn btn-db-action btn-db-action-outline w-100 py-1.5 mt-auto" onclick="previewDocument('${d.file_path}', '${d.nama_dokumen}')">
                  <i class="fa-solid fa-eye me-1"></i> Buka Berkas
                </button>
              </div>
            </div>
          `;
          docsContainer.innerHTML += docCard;
        });
      }

      myVerifModal.show();
    }

    function toggleCatatanRequired(val) {
      const catatanInput = document.getElementById('petugasCatatan');
      if (val === 'revisi') {
        catatanInput.setAttribute('required', 'required');
      } else {
        catatanInput.removeAttribute('required');
      }
    }

    function openUploadTemplateModal() {
      document.getElementById('templateUploadForm').reset();
      document.getElementById('uploadTemplateModalLabel').innerText = "Unggah / Buat Template Surat Baru";
      document.getElementById('templateUploadForm').action = "controllers/verifikasi-controller.php?action=create_template";
      
      const hiddenInput = document.getElementById('editTemplateId');
      if (hiddenInput) {
        hiddenInput.value = "";
      }
      
      toggleUploadMethod('upload');
      myTemplateModal.show();
    }

    function openEditTemplateModal(id, nama, templateSurat) {
      document.getElementById('templateUploadForm').reset();
      document.getElementById('uploadTemplateModalLabel').innerText = "Edit Template Surat / Layanan";
      document.getElementById('templateUploadForm').action = "controllers/verifikasi-controller.php?action=update_template";
      
      let hiddenInput = document.getElementById('editTemplateId');
      if (!hiddenInput) {
        hiddenInput = document.createElement('input');
        hiddenInput.type = "hidden";
        hiddenInput.id = "editTemplateId";
        hiddenInput.name = "template_id";
        document.getElementById('templateUploadForm').appendChild(hiddenInput);
      }
      hiddenInput.value = id;
      
      document.getElementById('tempName').value = nama;
      
      const isUpload = templateSurat.startsWith('assets/templates/');
      if (isUpload) {
        document.getElementById('tempType').value = 'upload';
        toggleUploadMethod('upload');
        const tempFile = document.getElementById('tempFile');
        if (tempFile) tempFile.removeAttribute('required');
      } else {
        document.getElementById('tempType').value = 'editor';
        toggleUploadMethod('editor');
        document.getElementById('tempContent').value = templateSurat;
      }
      
      myTemplateModal.show();
    }

    // Perbaiki function toggleUploadMethod
    function toggleUploadMethod(value) {
      const mUpload = document.getElementById('method-upload');
      const mEditor = document.getElementById('method-editor');
      if (value === 'upload') {
        if (mUpload) mUpload.classList.remove('d-none');
        if (mEditor) mEditor.classList.add('d-none');
        const tempFile = document.getElementById('tempFile');
        if (tempFile) tempFile.setAttribute('required', 'required');
      } else {
        if (mUpload) mUpload.classList.add('d-none');
        if (mEditor) mEditor.classList.remove('d-none');
        const tempFile = document.getElementById('tempFile');
        if (tempFile) tempFile.removeAttribute('required');
      }
    }

    function insertTag(tag) {
      const textarea = document.getElementById('tempContent');
      if (textarea) {
        const startPos = textarea.selectionStart;
        const endPos = textarea.selectionEnd;
        const text = textarea.value;
        textarea.value = text.substring(0, startPos) + tag + text.substring(endPos, text.length);
        textarea.focus();
        textarea.selectionStart = startPos + tag.length;
        textarea.selectionEnd = startPos + tag.length;
      }
    }
  </script>

<?php
$content = ob_get_clean();
include 'layouts/back.php';
?>
