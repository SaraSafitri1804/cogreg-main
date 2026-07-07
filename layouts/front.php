<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Set default title jika belum didefinisikan
if (!isset($page_title)) {
    $page_title = "Pemerintah Desa Cogreg - Kabupaten Bogor";
}
// Set default active menu jika belum didefinisikan
if (!isset($active_menu)) {
    $active_menu = "";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Sistem Informasi Pelayanan Desa Cogreg, Kecamatan Parung, Kabupaten Bogor. Ajukan dokumen desa secara online dengan mudah, cepat, dan transparan.">
  <title><?= htmlspecialchars($page_title) ?></title>
  
  <!-- Google Fonts: Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- FontAwesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <!-- Custom CSS -->
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <!-- Header & Navbar -->
  <header>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom fixed-top">
      <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-3" href="index.php">
          <img src="assets/images/logo/logo.png" alt="Logo Desa Cogreg" width="40" height="40" class="img-fluid">
          <div class="navbar-brand-wrapper">
            <span class="brand-title">DESA COGREG</span>
            <span class="brand-subtitle">KABUPATEN BOGOR</span>
          </div>
        </a>
        
        <!-- Toggle button for offcanvas on mobile -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar" aria-controls="offcanvasNavbar" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        
        <!-- Offcanvas Sidebar Menu -->
        <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasNavbar" aria-labelledby="offcanvasNavbarLabel">
          <div class="offcanvas-header">
            <h5 class="offcanvas-title d-flex align-items-center gap-3" id="offcanvasNavbarLabel">
              <img src="assets/images/logo/logo.png" alt="Logo Desa Cogreg" width="35" height="35">
              <div class="text-start">
                <span class="d-block" style="font-size: 0.95rem; font-weight: 800; letter-spacing: 0.5px; line-height: 1.2;">DESA COGREG</span>
                <span class="d-block" style="font-size: 0.7rem; font-weight: 600; letter-spacing: 0.5px;">KABUPATEN BOGOR</span>
              </div>
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
          </div>
          <div class="offcanvas-body">
            <ul class="navbar-nav ms-auto align-items-center gap-2 gap-lg-0">
              <li class="nav-item">
                <a class="nav-link <?= ($active_menu === 'home') ? 'active' : '' ?>" href="index.php">HOME</a>
              </li>
              <li class="nav-item">
                <a class="nav-link <?= ($active_menu === 'profil') ? 'active' : '' ?>" href="profil.php">PROFIL DESA</a>
              </li>
              <li class="nav-item">
                <a class="nav-link <?= ($active_menu === 'layanan') ? 'active' : '' ?>" href="layanan.php">LAYANAN</a>
              </li>
              
              <?php if (isset($_SESSION['user_id'])): ?>
                <?php
                  $dashLink = "dashboard-masyarakat.php";
                  if ($_SESSION['role'] === 'petugas') $dashLink = "dashboard-petugas.php";
                  elseif ($_SESSION['role'] === 'kades') $dashLink = "dashboard-kades.php";
                ?>
                <li class="nav-item ms-lg-3 mt-3 mt-lg-0 w-100 w-lg-auto">
                  <a class="nav-link btn-login px-4 text-center text-white" href="<?= $dashLink ?>" style="background-color: var(--primary-green); border-color: var(--primary-green); color: #fff !important;">DASHBOARD</a>
                </li>
              <?php else: ?>
                <li class="nav-item ms-lg-3 mt-3 mt-lg-0 w-100 w-lg-auto">
                  <a class="nav-link btn-login px-4 text-center <?= ($active_menu === 'login' || $active_menu === 'register') ? 'active' : '' ?>" href="login.php">LOGIN</a>
                </li>
              <?php endif; ?>
            </ul>
          </div>
        </div>
      </div>
    </nav>
  </header>

  <!-- ========================================== -->
  <!-- KONTEN HALAMAN UTAMA                       -->
  <!-- ========================================== -->
  <main>
      <?= $content ?>
  </main>
  <!-- ========================================== -->

  <!-- Footer Section -->
  <footer class="footer-custom">
    <div class="container">
      <div class="row g-5">
        <!-- Col 1: Brand Info -->
        <div class="col-lg-4">
          <div class="footer-brand">
            <div class="d-flex align-items-center gap-3 mb-4">
              <img src="assets/images/logo/logo.png" alt="Logo Desa Cogreg" width="45" height="45" class="img-fluid">
              <div>
                <h4 class="mb-0 text-white" style="font-size: 1.15rem; font-weight: 800; letter-spacing: 0.5px;">Desa Cogreg</h4>
                <small style="color: var(--accent-gold); letter-spacing: 1px; font-weight: 600;">Kabupaten Bogor</small>
              </div>
            </div>
            <p>Mewujudkan pelayanan desa yang mudah, cepat, dan transparan untuk semua melalui digitalisasi administrasi desa.</p>
            <div class="social-links">
              <a href="#" class="social-icon" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
              <a href="#" class="social-icon" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
              <a href="#" class="social-icon" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
            </div>
          </div>
        </div>

        <!-- Col 2: Services Quick Links -->
        <div class="col-md-4 col-lg-2">
          <h5>Layanan</h5>
          <ul class="footer-links">
            <li><a href="layanan.php"><i class="fa-solid fa-chevron-right" style="font-size: 0.75rem;"></i> Pengajuan Dokumen</a></li>
            <li><a href="layanan.php#tracking"><i class="fa-solid fa-chevron-right" style="font-size: 0.75rem;"></i> Cek Status Pengajuan</a></li>
            <li><a href="#"><i class="fa-solid fa-chevron-right" style="font-size: 0.75rem;"></i> Unduh Dokumen</a></li>
            <li><a href="#"><i class="fa-solid fa-chevron-right" style="font-size: 0.75rem;"></i> Notifikasi</a></li>
            <li><a href="#"><i class="fa-solid fa-chevron-right" style="font-size: 0.75rem;"></i> Panduan Penggunaan</a></li>
            <li><a href="#"><i class="fa-solid fa-chevron-right" style="font-size: 0.75rem;"></i> FAQ</a></li>
          </ul>
        </div>

        <!-- Col 3: Contact Info -->
        <div class="col-md-4 col-lg-3">
          <h5>Kontak</h5>
          <div class="contact-item">
            <i class="fa-solid fa-location-dot"></i>
            <div class="contact-text">
              Jl. Raya Pahlawan RT. 001/005 Desa Cogreg, Kecamatan Parung, Kabupaten Bogor.
            </div>
          </div>
          <div class="contact-item">
            <i class="fa-solid fa-phone"></i>
            <div class="contact-text">
              (021) 47483647
            </div>
          </div>
          <div class="contact-item">
            <i class="fa-solid fa-envelope"></i>
            <div class="contact-text">
              desacogreg18330@gmail.com
            </div>
          </div>
        </div>

        <!-- Col 4: Service Hours -->
        <div class="col-md-4 col-lg-3">
          <h5>Jam Layanan</h5>
          <div class="service-hours-card">
            <div class="d-flex align-items-center gap-3">
              <i class="fa-regular fa-calendar-check"></i>
              <div>
                <strong class="text-white d-block" style="font-size: 0.95rem;">Senin - Jumat</strong>
                <span style="font-size: 0.85rem; color: #8fa087;">07.00 - 16.00 WIB</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Footer Bottom -->
    <div class="footer-bottom">
      <div class="container">
        <div class="row">
          <div class="col-md-12 text-center text-white-50">
            <p class="mb-0">&copy; 2025 Desa Cogreg - Kabupaten Bogor. All rights reserved.</p>
          </div>
        </div>
      </div>
    </div>
  </footer>

  <!-- Bootstrap 5 Bundle JS (with Popper) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
