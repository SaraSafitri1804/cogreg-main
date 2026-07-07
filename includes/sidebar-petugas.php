<!-- Sidebar -->
<aside class="db-sidebar" id="sidebar">
  <div class="db-sidebar-brand d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-2">
      <img src="assets/images/logo/logo.png" alt="Logo Desa" width="36" height="36">
      <div>
        <h4>E-DESA COGREG</h4>
        <small>PORTAL PETUGAS</small>
      </div>
    </div>
    <!-- Close button for mobile sidebar -->
    <button class="btn-close btn-close-white d-lg-none" id="sidebarClose" aria-label="Close"></button>
  </div>
  
  <ul class="db-sidebar-menu">
    <li class="db-sidebar-item">
      <a href="#" class="db-sidebar-link active" onclick="switchTab(event, 'antrean')">
        <i class="fa-solid fa-list-check"></i>
        <span>Antrean Surat</span>
      </a>
    </li>
    <li class="db-sidebar-item">
      <a href="#" class="db-sidebar-link" onclick="switchTab(event, 'template')">
        <i class="fa-solid fa-file-invoice"></i>
        <span>Kelola Template</span>
      </a>
    </li>
    <li class="db-sidebar-item">
      <a href="#" class="db-sidebar-link" onclick="switchTab(event, 'warga')">
        <i class="fa-solid fa-users"></i>
        <span>Kelola Warga</span>
      </a>
    </li>
    <li class="db-sidebar-item">
      <a href="#" class="db-sidebar-link" onclick="switchTab(event, 'riwayat')">
        <i class="fa-solid fa-clock-rotate-left"></i>
        <span>Riwayat Pengajuan</span>
      </a>
    </li>
  </ul>
  
  <div class="db-sidebar-footer">
    <a href="index.php" class="db-sidebar-link" style="border-left: none;">
      <i class="fa-solid fa-house"></i>
      <span>Kembali ke Web</span>
    </a>
    <a href="logout.php" class="db-sidebar-link text-danger-hover" style="border-left: none; margin-top: 5px;">
      <i class="fa-solid fa-right-from-bracket"></i>
      <span>Logout</span>
    </a>
  </div>
</aside>
