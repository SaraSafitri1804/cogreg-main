<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Jika sudah login, langsung lempar ke dashboardnya masing-masing
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'masyarakat') {
        header('Location: dashboard-masyarakat.php');
    } elseif ($_SESSION['role'] === 'petugas') {
        header('Location: dashboard-petugas.php');
    } elseif ($_SESSION['role'] === 'kades') {
        header('Location: dashboard-kades.php');
    }
    exit;
}

$page_title = "Login - Desa Cogreg";
$active_menu = "login";
ob_start();
?>

  <main>
    <!-- Centered Decorative Auth Section -->
    <section class="py-5 position-relative overflow-hidden" style="margin-top: 85px; min-height: calc(100vh - 85px); display: flex; align-items: center; justify-content: center; background-color: var(--bg-light);">
      <!-- Background decorator blobs -->
      <div class="bg-blob-green" style="top: -100px; left: -100px; opacity: 0.5;"></div>
      <div class="bg-blob-gold" style="bottom: -100px; right: -100px; opacity: 0.5;"></div>
      
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-md-8 col-lg-5 col-xl-4 position-relative">
            <!-- Decorative background ornaments -->
            <div class="auth-shape-1"></div>
            <div class="auth-shape-2"></div>
            <div class="auth-shape-4"></div>
            <!-- Decorative dots behind card -->
            <div class="decorative-dots position-absolute" style="top: -25px; left: -15px; z-index: 0;"></div>
            <div class="decorative-dots position-absolute" style="bottom: -25px; right: -15px; z-index: 0;"></div>
            
            <!-- Auth Card with Aesthetic Decorative Border -->
            <div class="auth-card-new card border-0 shadow-lg position-relative" style="z-index: 1;">
              <!-- Border Accent -->
              <div class="auth-card-accent-border"></div>
              
              <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                  <img src="assets/images/logo/logo.png" alt="Logo Desa Cogreg" width="55" height="55" class="mb-3">
                  <h2 class="auth-card-title-new">Masuk Layanan</h2>
                  <p class="auth-card-subtitle-new">Silakan masuk ke akun pelayanan mandiri Anda</p>
                </div>

                <!-- Alert Message Dinamik -->
                <?php if (isset($_GET['error'])): ?>
                  <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 mb-4" role="alert" style="font-size: 0.85rem;">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>
                    <?php
                      $err = $_GET['error'];
                      if ($err === 'empty_fields') echo 'Kolom email dan password wajib diisi!';
                      elseif ($err === 'invalid_credentials') echo 'Email atau password salah. Coba lagi!';
                      elseif ($err === 'db_error') echo 'Terjadi kesalahan pada database. Coba lagi.';
                      else echo 'Terjadi kesalahan sistem, silakan coba lagi.';
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>
                <?php endif; ?>

                <?php if (isset($_GET['success'])): ?>
                  <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-4" role="alert" style="font-size: 0.85rem;">
                    <i class="fa-solid fa-circle-check me-2"></i>
                    <?php
                      $succ = $_GET['success'];
                      if ($succ === 'registered') echo 'Pendaftaran berhasil! Silakan masuk menggunakan akun baru Anda.';
                      elseif ($succ === 'logged_out') echo 'Anda berhasil keluar dari sistem secara aman.';
                      else echo 'Operasi sukses.';
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>
                <?php endif; ?>
                
                <form class="auth-form" action="controllers/auth-controller.php?action=login" method="POST" id="loginForm">
                  <!-- Email atau Username -->
                  <div class="form-group mb-3">
                    <label for="loginUsername" class="form-label text-dark" style="font-weight: 600; font-size: 0.85rem;">Alamat Email</label>
                    <div class="input-icon-wrapper-new">
                      <input type="email" id="loginUsername" name="email" class="form-control-new" placeholder="Masukkan email terdaftar" required>
                      <i class="fa-solid fa-envelope input-icon-left"></i>
                    </div>
                  </div>
                  
                  <!-- Password -->
                  <div class="form-group mb-3">
                    <label for="loginPassword" class="form-label text-dark" style="font-weight: 600; font-size: 0.85rem;">Password</label>
                    <div class="input-icon-wrapper-new">
                      <input type="password" id="loginPassword" name="password" class="form-control-new" placeholder="Masukkan password" required>
                      <i class="fa-solid fa-lock input-icon-left"></i>
                      <button type="button" class="password-toggle-btn" id="toggleLoginPassword" aria-label="Toggle password visibility">
                        <i class="fa-solid fa-eye" id="eyeIconLogin"></i>
                      </button>
                    </div>
                  </div>
                  
                  <!-- Ingat saya & Lupa password -->
                  <div class="d-flex justify-content-between align-items-center mb-4" style="font-size: 0.85rem;">
                    <div class="form-check">
                      <input class="form-check-input" type="checkbox" id="rememberMe">
                      <label class="form-check-label text-dark font-weight-600" for="rememberMe" style="cursor: pointer; font-weight: 600;">
                        Ingat saya
                      </label>
                    </div>
                    <a href="#" class="text-decoration-none font-weight-700" style="color: var(--primary-green); font-weight: 700;">Lupa password?</a>
                  </div>
                  
                  <!-- Submit Button -->
                  <button type="submit" class="btn-auth-submit-new w-100">MASUK</button>
                </form>
                
                <!-- Card Footer -->
                <div class="auth-card-footer-new mt-4 text-center">
                  Belum punya akun? <a href="register.php">Daftar di sini</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <script>
    // Password Visiblity Toggle
    const toggleLoginPassword = document.getElementById('toggleLoginPassword');
    const loginPassword = document.getElementById('loginPassword');
    const eyeIconLogin = document.getElementById('eyeIconLogin');

    toggleLoginPassword.addEventListener('click', () => {
      const type = loginPassword.getAttribute('type') === 'password' ? 'text' : 'password';
      loginPassword.setAttribute('type', type);
      eyeIconLogin.classList.toggle('fa-eye');
      eyeIconLogin.classList.toggle('fa-eye-slash');
    });
  </script>

<?php
$content = ob_get_clean();
include 'layouts/front.php';
?>
