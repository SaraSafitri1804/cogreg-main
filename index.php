<?php
$page_title = "Pemerintah Desa Cogreg - Kabupaten Bogor";
$active_menu = "home";
ob_start();
?>

  <main>
    <!-- Hero Section -->
    <section class="hero-wrapper animate-fade-in-up position-relative" style="margin-top: 85px;">
      <!-- Decorative Background Blobs -->
      <div class="bg-blob-green" style="top: -100px; left: -100px;"></div>
      <div class="bg-blob-gold" style="bottom: -50px; right: -50px;"></div>
      
      <div class="container">
        <div class="hero-card card border-0">
          <div class="row g-0">
            <div class="col-lg-6 hero-left">
              <div>
                <span class="badge-hero"><i class="fa-solid fa-circle-check text-warning me-2"></i> Layanan Mandiri Online</span>
              </div>
              <h1 class="hero-title">SISTEM INFORMASI PELAYANAN DESA COGREG</h1>
              <p class="hero-subtitle">Ajukan dokumen desa secara online dengan mudah, cepat, dan transparan tanpa harus mengantre di kantor desa.</p>
              <div class="d-flex flex-wrap gap-3">
                <a href="layanan.php" class="btn-hero-primary">Ajukan Sekarang <i class="fa-solid fa-arrow-right ms-2"></i></a>
                <a href="layanan.php#tracking" class="btn-hero-secondary"><i class="fa-solid fa-magnifying-glass me-2"></i> Cek Status Pengajuan</a>
              </div>
            </div>
            <div class="col-lg-6 hero-right d-flex align-items-center justify-content-center p-4">
              <div class="hero-img-container">
                <img src="assets/images/hero.PNG" alt="Kantor Desa Cogreg dan Pelayanan" class="hero-img rounded-4">
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Stepper Section (Cara Pengajuan Dokumen) -->
    <section id="layanan" class="py-5 position-relative">
      <div class="bg-blob-green" style="bottom: -150px; right: 50px;"></div>
      
      <div class="container">
        <div class="section-title">
          <h2>Cara Pengajuan Dokumen</h2>
        </div>
        
        <div class="stepper-row d-flex flex-wrap justify-content-between align-items-stretch mb-4">
          <!-- Step 1 -->
          <div class="step-card-new">
            <div class="step-icon-circle-new">
              <i class="fa-solid fa-right-to-bracket"></i>
              <div class="step-number-new">1</div>
            </div>
            <h4 class="step-title">Login</h4>
            <p class="step-desc">Masuk ke sistem menggunakan akun pelayanan mandiri Anda.</p>
          </div>
          
          <div class="step-connector d-none d-lg-block"></div>
          
          <!-- Step 2 -->
          <div class="step-card-new">
            <div class="step-icon-circle-new">
              <i class="fa-solid fa-file-signature"></i>
              <div class="step-number-new">2</div>
            </div>
            <h4 class="step-title">Isi Formulir</h4>
            <p class="step-desc">Lengkapi formulir pengajuan sesuai dokumen yang dibutuhkan.</p>
          </div>
          
          <div class="step-connector d-none d-lg-block"></div>
          
          <!-- Step 3 -->
          <div class="step-card-new">
            <div class="step-icon-circle-new">
              <i class="fa-solid fa-cloud-arrow-up"></i>
              <div class="step-number-new">3</div>
            </div>
            <h4 class="step-title">Upload Berkas</h4>
            <p class="step-desc">Unggah berkas persyaratan digital yang diminta secara lengkap.</p>
          </div>
          
          <div class="step-connector d-none d-lg-block"></div>
          
          <!-- Step 4 -->
          <div class="step-card-new">
            <div class="step-icon-circle-new">
              <i class="fa-solid fa-clipboard-check"></i>
              <div class="step-number-new">4</div>
            </div>
            <h4 class="step-title">Verifikasi</h4>
            <p class="step-desc">Tunggu proses validasi dan verifikasi berkas oleh petugas desa.</p>
          </div>
          
          <div class="step-connector d-none d-lg-block"></div>
          
          <!-- Step 5 -->
          <div class="step-card-new">
            <div class="step-icon-circle-new">
              <i class="fa-solid fa-file-circle-check"></i>
              <div class="step-number-new">5</div>
            </div>
            <h4 class="step-title">Selesai</h4>
            <p class="step-desc">Unduh dokumen hasil pelayanan yang telah ditandatangani secara digital.</p>
          </div>
        </div>
        
        <div class="text-end">
          <a href="layanan.php" class="btn-selengkapnya">LIHAT LAYANAN <i class="fa-solid fa-chevron-right"></i></a>
        </div>
      </div>
    </section>

    <!-- Profil Desa Section -->
    <section id="profil-desa" class="profile-section position-relative overflow-hidden">
      <!-- Background Decorative Blobs -->
      <div class="bg-blob-green" style="top: 10%; right: -200px;"></div>
      <div class="bg-blob-gold" style="bottom: 10%; left: -200px;"></div>
      
      <div class="container">
        <div class="section-title text-center mb-5">
          <h2>Profil Desa</h2>
        </div>
        
        <div class="row align-items-center g-5">
          <!-- Stats Grid Left -->
          <div class="col-lg-7">
            <div class="profile-header-pill">Kondisi Umum Wilayah</div>
            
            <div class="row g-4">
              <!-- Stat 1 -->
              <div class="col-md-6">
                <div class="stat-card-new">
                  <div class="stat-icon-new">
                    <i class="fa-solid fa-map-location-dot"></i>
                  </div>
                  <div class="stat-number-new" data-target="437.19">0</div>
                  <div class="stat-label-new">
                    Luas Wilayah
                    <span class="stat-unit-new">Hektar (Ha)</span>
                  </div>
                </div>
              </div>
              
              <!-- Stat 2 -->
              <div class="col-md-6">
                <div class="stat-card-new">
                  <div class="stat-icon-new">
                    <i class="fa-solid fa-people-roof"></i>
                  </div>
                  <div class="stat-number-new" data-target="6149">0</div>
                  <div class="stat-label-new">
                    Jumlah Keluarga
                    <span class="stat-unit-new">Kepala Keluarga (KK)</span>
                  </div>
                </div>
              </div>
              
              <!-- Stat 3 -->
              <div class="col-md-6">
                <div class="stat-card-new">
                  <div class="stat-icon-new">
                    <i class="fa-solid fa-users"></i>
                  </div>
                  <div class="stat-number-new" data-target="19296">0</div>
                  <div class="stat-label-new">
                    Jumlah Penduduk
                    <span class="stat-unit-new">Jiwa</span>
                  </div>
                </div>
              </div>
              
              <!-- Stat 4 -->
              <div class="col-md-6">
                <div class="stat-card-new">
                  <div class="stat-icon-new">
                    <i class="fa-solid fa-chart-area"></i>
                  </div>
                  <div class="stat-number-new" data-target="44.14">0</div>
                  <div class="stat-label-new">
                    Kepadatan Penduduk
                    <span class="stat-unit-new">Jiwa / Hektar</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Image Right -->
          <div class="col-lg-5 position-relative">
            <!-- Decorative Dot Grid -->
            <div class="decorative-dots position-absolute" style="top: -30px; right: -15px;"></div>
            <div class="decorative-dots position-absolute" style="bottom: -15px; left: 5px;"></div>
            
            <div class="offset-image-wrapper">
              <img src="assets/images/profil.PNG" alt="Geografis dan Lingkungan Desa Cogreg" class="profile-img rounded-4 img-fluid w-100">
            </div>
          </div>
        </div>

        <!-- Button to Profile Page -->
        <div class="text-center mt-5 animate-fade-in-up">
          <a href="profil.php" class="btn-profile-explore px-5 py-3 text-uppercase font-weight-700">
            Lihat Profil Desa<i class="fa-solid fa-arrow-right ms-2"></i>
          </a>
        </div>
      </div>
    </section>
  </main>

  <script>
    // Stats Counter Animation
    const counters = document.querySelectorAll('.stat-number-new');
    counters.forEach(counter => {
      counter.innerText = '0';
      const updateCounter = () => {
        const target = +counter.getAttribute('data-target');
        const c = +counter.innerText;
        const increment = target / 100;
        
        if (c < target) {
          if (target % 1 === 0) {
            counter.innerText = `${Math.ceil(c + increment)}`;
          } else {
            counter.innerText = `${(c + increment).toFixed(2)}`;
          }
          setTimeout(updateCounter, 15);
        } else {
          counter.innerText = target;
        }
      };
      
      // Simple scroll observer trigger
      const observer = new IntersectionObserver((entries) => {
        if(entries[0].isIntersecting) {
          updateCounter();
          observer.disconnect();
        }
      }, { threshold: 0.5 });
      observer.observe(counter);
    });
  </script>

<?php
$content = ob_get_clean();
include 'layouts/front.php';
?>
