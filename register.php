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

$page_title = "Daftar Akun - Desa Cogreg";
$active_menu = "register";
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
          <div class="col-md-10 col-lg-6 col-xl-5 position-relative">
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
                  <h2 class="auth-card-title-new">Buat Akun Baru</h2>
                  <p class="auth-card-subtitle-new">Lengkapi data diri Anda untuk mengakses pelayanan mandiri online</p>
                </div>

                <!-- Alert Message Dinamik -->
                <?php if (isset($_GET['error'])): ?>
                  <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 mb-4" role="alert" style="font-size: 0.85rem;">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>
                    <?php
                      $err = $_GET['error'];
                      if ($err === 'empty_fields') echo 'Semua kolom wajib diisi!';
                      elseif ($err === 'invalid_nik') echo 'NIK harus berjumlah tepat 16 digit!';
                      elseif ($err === 'password_mismatch') echo 'Konfirmasi password tidak cocok!';
                      elseif ($err === 'already_exists') echo 'NIK atau Email sudah terdaftar di sistem!';
                      elseif ($err === 'db_error') echo 'Terjadi kesalahan pada database. Coba lagi.';
                      else echo 'Terjadi kesalahan sistem, silakan coba lagi.';
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                  </div>
                <?php endif; ?>
                
                <form class="auth-form" action="controllers/auth-controller.php?action=register" method="POST" id="registerForm">
                  <!-- Nama Lengkap -->
                  <div class="form-group mb-3">
                    <label for="regName" class="form-label text-dark" style="font-weight: 600; font-size: 0.85rem;">Nama Lengkap</label>
                    <div class="input-icon-wrapper-new">
                      <input type="text" id="regName" name="nama" class="form-control-new" placeholder="Masukkan nama lengkap" required>
                      <i class="fa-solid fa-user input-icon-left"></i>
                    </div>
                  </div>

                  <!-- Email -->
                  <div class="form-group mb-3">
                    <label for="regEmail" class="form-label text-dark" style="font-weight: 600; font-size: 0.85rem;">Email</label>
                    <div class="input-icon-wrapper-new">
                      <input type="email" id="regEmail" name="email" class="form-control-new" placeholder="Masukkan email" required>
                      <i class="fa-solid fa-envelope input-icon-left"></i>
                    </div>
                  </div>

                  <!-- Nomor Telepon -->
                  <div class="form-group mb-3">
                    <label for="regPhone" class="form-label text-dark" style="font-weight: 600; font-size: 0.85rem;">Nomor Telepon</label>
                    <div class="input-icon-wrapper-new">
                      <input type="text" id="regPhone" name="telepon" class="form-control-new" placeholder="Masukkan nomor telepon">
                      <i class="fa-solid fa-phone input-icon-left"></i>
                    </div>
                  </div>

                  <!-- NIK -->
                  <div class="form-group mb-3">
                    <div class="nik-label-wrapper-new">
                      <label for="regNik" class="form-label text-dark" style="font-weight: 600; font-size: 0.85rem; margin-bottom: 0;">NIK</label>
                      <span class="nik-counter-new" id="nikCounter">0/16</span>
                    </div>
                    <div class="input-icon-wrapper-new mt-2">
                      <input type="text" id="regNik" name="nik" class="form-control-new" placeholder="Masukkan NIK (16 digit)" maxlength="16" required>
                      <i class="fa-solid fa-id-card input-icon-left"></i>
                    </div>
                  </div>

                  <!-- Alamat Lengkap -->
                  <div class="form-group mb-3">
                    <label for="regAlamat" class="form-label text-dark" style="font-weight: 600; font-size: 0.85rem;">Alamat Lengkap</label>
                    <textarea id="regAlamat" name="alamat" class="form-control" rows="3" placeholder="Contoh: Jl. Raya Pahlawan RT 01/RW 05, Desa Cogreg" style="font-size: 0.85rem; border-radius: 10px; border: 1.5px solid #e2e8f0; padding: 10px;" required></textarea>
                  </div>

                  <!-- Password -->
                  <div class="form-group mb-3">
                    <label for="regPassword" class="form-label text-dark" style="font-weight: 600; font-size: 0.85rem;">Password</label>
                    <div class="input-icon-wrapper-new">
                      <input type="password" id="regPassword" name="password" class="form-control-new" placeholder="Masukkan password" required>
                      <i class="fa-solid fa-lock input-icon-left"></i>
                      <button type="button" class="password-toggle-btn" id="toggleRegPassword" aria-label="Toggle password visibility">
                        <i class="fa-solid fa-eye" id="eyeIconReg"></i>
                      </button>
                    </div>
                  </div>

                  <!-- Konfirmasi Password -->
                  <div class="form-group mb-3">
                    <label for="regConfirmPassword" class="form-label text-dark" style="font-weight: 600; font-size: 0.85rem;">Konfirmasi Password</label>
                    <div class="input-icon-wrapper-new">
                      <input type="password" id="regConfirmPassword" name="confirm_password" class="form-control-new" placeholder="Konfirmasi password" required>
                      <i class="fa-solid fa-lock input-icon-left"></i>
                      <button type="button" class="password-toggle-btn" id="toggleConfirmPassword" aria-label="Toggle password visibility">
                        <i class="fa-solid fa-eye" id="eyeIconConfirm"></i>
                      </button>
                    </div>
                  </div>

                  <!-- Syarat & Ketentuan -->
                  <div class="form-check mb-4" style="font-size: 0.85rem;">
                    <input class="form-check-input" type="checkbox" id="regAgree" required>
                    <label class="form-check-label text-dark" for="regAgree" style="cursor: pointer; line-height: 1.4;">
                      Saya menyetujui <a href="#" class="text-decoration-none font-weight-700" style="color: var(--primary-green); font-weight:700;">Syarat &amp; Ketentuan</a> dan <a href="#" class="text-decoration-none font-weight-700" style="color: var(--primary-green); font-weight:700;">Kebijakan Privasi</a>
                    </label>
                  </div>
                  
                  <!-- Submit Button -->
                  <button type="submit" id="btnRegister" class="btn-auth-submit-new w-100">DAFTAR</button>
                </form>
                
                <!-- Card Footer -->
                <div class="auth-card-footer-new mt-4 text-center">
                  Sudah punya akun? <a href="login.php">Masuk di sini</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <script>
    // Live NIK Counter
    const regNik = document.getElementById('regNik');
    const nikCounter = document.getElementById('nikCounter');
    if (regNik) {
      regNik.addEventListener('input', () => {
        const len = regNik.value.length;
        nikCounter.innerText = `${len}/16`;
        if (len === 16) {
          nikCounter.style.color = '#026838';
        } else {
          nikCounter.style.color = '#ef4444';
        }
      });
    }

    // Password Visiblity Toggles
    const toggleRegPassword = document.getElementById('toggleRegPassword');
    const regPassword = document.getElementById('regPassword');
    const eyeIconReg = document.getElementById('eyeIconReg');

    if (toggleRegPassword) {
      toggleRegPassword.addEventListener('click', () => {
        const type = regPassword.getAttribute('type') === 'password' ? 'text' : 'password';
        regPassword.setAttribute('type', type);
        eyeIconReg.classList.toggle('fa-eye');
        eyeIconReg.classList.toggle('fa-eye-slash');
      });
    }

    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
    const regConfirmPassword = document.getElementById('regConfirmPassword');
    const eyeIconConfirm = document.getElementById('eyeIconConfirm');

    if (toggleConfirmPassword) {
      toggleConfirmPassword.addEventListener('click', () => {
        const type = regConfirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
        regConfirmPassword.setAttribute('type', type);
        eyeIconConfirm.classList.toggle('fa-eye');
        eyeIconConfirm.classList.toggle('fa-eye-slash');
      });
    }
  </script>

<?php
$content = ob_get_clean();
include 'layouts/front.php';
?>
