<?php
$page_title = "Layanan Desa Cogreg - Kabupaten Bogor";
$active_menu = "layanan";
ob_start();
?>

  <main>
    <!-- Hero Banner Halaman Layanan -->
    <section class="py-5 animate-fade-in-up position-relative overflow-hidden" style="margin-top: 85px;">
      <!-- Background decorator blobs -->
      <div class="bg-blob-green" style="top: -100px; left: -100px;"></div>
      
      <div class="container">
        <div class="profil-hero-card card border-0">
          <div class="row g-0 align-items-stretch">
            <!-- Kolom Kiri: Teks -->
            <div class="col-lg-6 d-flex align-items-center">
              <div class="profil-hero-content p-5">
                <h1 class="profil-hero-title">LAYANAN<br>DESA COGREG</h1>
                <div class="profil-hero-location">
                  <i class="fa-solid fa-circle-check"></i> Sistem Informasi Pelayanan Mandiri
                </div>
                <p class="profil-hero-desc">
                  Berbagai layanan administrasi desa yang dapat Anda ajukan secara online dengan mudah, cepat, dan transparan dari mana saja tanpa antre.
                </p>
              </div>
            </div>
            <!-- Kolom Kanan: Gambar -->
            <div class="col-lg-6 d-flex align-items-stretch profil-hero-img-col">
              <div class="profil-hero-image-overlay"></div>
              <img src="assets/images/cropped_office.png" alt="Kantor Pelayanan Desa Cogreg">
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Jenis Layanan Section -->
    <section class="py-5 bg-light border-bottom position-relative overflow-hidden">
      <!-- Background decorator blobs -->
      <div class="bg-blob-green" style="top: 10%; right: -250px; opacity: 0.4;"></div>
      <div class="bg-blob-gold" style="bottom: 10%; left: -250px; opacity: 0.3;"></div>
      
      <div class="container">
        <div class="mb-5">
          <h2 class="text-dark font-weight-800 mb-2" style="font-size: 1.8rem; font-weight: 800;">JENIS LAYANAN</h2>
          <div class="layanan-section-subtitle-line"></div>
        </div>
        
        <div class="layanan-grid">
          <!-- Card 1: Domisili -->
          <div class="layanan-card-new theme-domisili">
            <div class="layanan-icon-wrapper">
              <i class="fa-solid fa-house-chimney"></i>
            </div>
            <h3>Surat Keterangan Domisili</h3>
            <p>Surat keterangan yang menyatakan tempat tinggal seseorang di Desa Cogreg.</p>
            <a href="login.php" class="layanan-card-link">Ajukan Sekarang <i class="fa-solid fa-arrow-right"></i></a>
          </div>

          <!-- Card 2: Usaha -->
          <div class="layanan-card-new theme-usaha">
            <div class="layanan-icon-wrapper">
              <i class="fa-solid fa-briefcase"></i>
            </div>
            <h3>Surat Keterangan Usaha</h3>
            <p>Surat keterangan untuk menyatakan bahwa seseorang menjalankan usaha.</p>
            <a href="login.php" class="layanan-card-link">Ajukan Sekarang <i class="fa-solid fa-arrow-right"></i></a>
          </div>

          <!-- Card 3: SKCK -->
          <div class="layanan-card-new theme-skck">
            <div class="layanan-icon-wrapper">
              <i class="fa-solid fa-id-card-clip"></i>
            </div>
            <h3>Surat Pengantar SKCK</h3>
            <p>Surat pengantar untuk keperluan pembuatan SKCK di Kepolisian.</p>
            <a href="login.php" class="layanan-card-link">Ajukan Sekarang <i class="fa-solid fa-arrow-right"></i></a>
          </div>

          <!-- Card 4: SKTM -->
          <div class="layanan-card-new theme-sktm">
            <div class="layanan-icon-wrapper">
              <i class="fa-solid fa-people-group"></i>
            </div>
            <h3>Surat Keterangan Tidak Mampu</h3>
            <p>Surat keterangan untuk keperluan bantuan sosial atau persyaratan lainnya.</p>
            <a href="login.php" class="layanan-card-link">Ajukan Sekarang <i class="fa-solid fa-arrow-right"></i></a>
          </div>

          <!-- Card 5: Sehat -->
          <div class="layanan-card-new theme-sehat">
            <div class="layanan-icon-wrapper">
              <i class="fa-solid fa-heart-pulse"></i>
            </div>
            <h3>Surat Keterangan Sehat</h3>
            <p>Surat keterangan kondisi sehat untuk keperluan administrasi tertentu.</p>
            <a href="login.php" class="layanan-card-link">Ajukan Sekarang <i class="fa-solid fa-arrow-right"></i></a>
          </div>

          <!-- Card 6: Nikah -->
          <div class="layanan-card-new theme-nikah">
            <div class="layanan-icon-wrapper">
              <i class="fa-solid fa-ring"></i>
            </div>
            <h3>Surat Pengantar Nikah</h3>
            <p>Surat pengantar untuk keperluan administrasi pernikahan.</p>
            <a href="login.php" class="layanan-card-link">Ajukan Sekarang <i class="fa-solid fa-arrow-right"></i></a>
          </div>

          <!-- Card 7: Pelajar -->
          <div class="layanan-card-new theme-pelajar">
            <div class="layanan-icon-wrapper">
              <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <h3>Surat Keterangan Pelajar</h3>
            <p>Surat keterangan yang menyatakan seseorang sebagai pelajar/mahasiswa.</p>
            <a href="login.php" class="layanan-card-link">Ajukan Sekarang <i class="fa-solid fa-arrow-right"></i></a>
          </div>

          <!-- Card 8: Lainnya -->
          <div class="layanan-card-new theme-lainnya">
            <div class="layanan-icon-wrapper">
              <i class="fa-solid fa-ellipsis"></i>
            </div>
            <h3>Lainnya</h3>
            <p>Layanan surat keterangan lainnya sesuai kebutuhan masyarakat.</p>
            <a href="login.php" class="layanan-card-link">Ajukan Sekarang <i class="fa-solid fa-arrow-right"></i></a>
          </div>
        </div>
      </div>
    </section>

    <!-- Alur Pelayanan Section -->
    <section class="py-5 bg-white border-bottom position-relative overflow-hidden">
      <!-- Background decorator blobs -->
      <div class="bg-blob-green" style="bottom: -100px; left: -100px; opacity: 0.3;"></div>
      
      <div class="container">
        <div class="section-subtitle-center">Alur Pelayanan</div>
        
        <div class="position-relative">
          <div class="alur-connector-line"></div>
          <div class="alur-flow">
            <!-- Step 1 -->
            <div class="alur-step-item">
              <div class="alur-icon-circle">
                <i class="fa-solid fa-user"></i>
              </div>
              <div class="alur-number-badge">1</div>
              <h4 class="alur-step-title">Login</h4>
              <p class="alur-step-desc">Masuk ke sistem dengan akun yang telah terdaftar.</p>
            </div>
            
            <!-- Step 2 -->
            <div class="alur-step-item">
              <div class="alur-icon-circle">
                <i class="fa-solid fa-file-invoice"></i>
              </div>
              <div class="alur-number-badge">2</div>
              <h4 class="alur-step-title">Pilih Layanan</h4>
              <p class="alur-step-desc">Pilih jenis layanan surat yang ingin diajukan.</p>
            </div>
            
            <!-- Step 3 -->
            <div class="alur-step-item">
              <div class="alur-icon-circle">
                <i class="fa-solid fa-cloud-arrow-up"></i>
              </div>
              <div class="alur-number-badge">3</div>
              <h4 class="alur-step-title">Isi &amp; Upload Berkas</h4>
              <p class="alur-step-desc">Isi formulir pengajuan dan unggah berkas persyaratan.</p>
            </div>
            
            <!-- Step 4 -->
            <div class="alur-step-item">
              <div class="alur-icon-circle">
                <i class="fa-solid fa-clipboard-check"></i>
              </div>
              <div class="alur-number-badge">4</div>
              <h4 class="alur-step-title">Verifikasi</h4>
              <p class="alur-step-desc">Petugas akan memverifikasi berkas pengajuan Anda.</p>
            </div>
            
            <!-- Step 5 -->
            <div class="alur-step-item">
              <div class="alur-icon-circle">
                <i class="fa-solid fa-magnifying-glass"></i>
              </div>
              <div class="alur-number-badge">5</div>
              <h4 class="alur-step-title">Tracking Status</h4>
              <p class="alur-step-desc">Pantau status pengajuan secara real-time melalui menu tracking.</p>
            </div>
            
            <!-- Step 6 -->
            <div class="alur-step-item">
              <div class="alur-icon-circle">
                <i class="fa-solid fa-circle-check"></i>
              </div>
              <div class="alur-number-badge">6</div>
              <h4 class="alur-step-title">Selesai</h4>
              <p class="alur-step-desc">Dokumen selesai dan dapat diunduh atau diambil.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Tracking Status Pengajuan Section -->
    <section id="tracking" class="py-5 bg-light border-bottom position-relative overflow-hidden">
      <!-- Background decorator blobs -->
      <div class="bg-blob-green" style="top: -50px; right: -150px; opacity: 0.3;"></div>
      <div class="bg-blob-gold" style="bottom: -50px; left: -150px; opacity: 0.3;"></div>
      
      <div class="container py-4">
        <div class="row align-items-center g-5">
          <!-- Left side -->
          <div class="col-lg-6 position-relative">
            <div class="decorative-dots position-absolute" style="top: -25px; left: -15px; z-index: 0;"></div>
            <div class="offset-image-wrapper">
              <div class="p-4 bg-white rounded-4 shadow-lg border border-light position-relative" style="z-index: 1;">
                <!-- Decorative Top Bar -->
                <div class="d-flex align-items-center gap-2 mb-3 border-bottom pb-2">
                  <span class="d-inline-block rounded-circle bg-danger" style="width: 10px; height: 10px;"></span>
                  <span class="d-inline-block rounded-circle bg-warning" style="width: 10px; height: 10px;"></span>
                  <span class="d-inline-block rounded-circle bg-success" style="width: 10px; height: 10px;"></span>
                  <span class="text-muted ms-2" style="font-size: 0.75rem;">dashboard_tracking.html</span>
                </div>
                
                <!-- Mockup Content -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <div>
                    <h5 class="mb-0 text-dark" style="font-size: 0.95rem; font-weight: 700;">REG-2026-004812</h5>
                    <small class="text-muted">Surat Keterangan Domisili</small>
                  </div>
                  <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill" style="font-size: 0.75rem; font-weight: 600;">Diproses</span>
                </div>
                
                <!-- Mockup Progress Timeline -->
                <div class="border-start border-2 border-success ps-3 ms-2 position-relative" style="font-size: 0.8rem;">
                  <div class="mb-3 position-relative">
                    <span class="position-absolute bg-success rounded-circle" style="width: 10px; height: 10px; left: -21px; top: 4px;"></span>
                    <strong class="text-dark d-block">Surat Selesai &amp; Ditandatangani</strong>
                    <span class="text-muted">10 Mei 2026 - 13:20 WIB</span>
                  </div>
                  <div class="mb-3 position-relative">
                    <span class="position-absolute bg-success rounded-circle" style="width: 10px; height: 10px; left: -21px; top: 4px;"></span>
                    <strong class="text-dark d-block">Verifikasi Dokumen Disetujui</strong>
                    <span class="text-muted">10 Mei 2026 - 11:15 WIB</span>
                  </div>
                  <div class="position-relative">
                    <span class="position-absolute bg-success rounded-circle" style="width: 10px; height: 10px; left: -21px; top: 4px;"></span>
                    <strong class="text-dark d-block">Pengajuan Berhasil Dikirim</strong>
                    <span class="text-muted">10 Mei 2026 - 10:30 WIB</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Right side -->
          <div class="col-lg-6">
            <div class="section-title-left">
              <h2>Pantau Status Secara Aman</h2>
            </div>
            
            <p class="profile-block-text mt-3" style="font-size: 0.95rem; line-height: 1.7; font-weight: 500;">
              Demi menjaga kerahasiaan data pribadi warga Desa Cogreg dan mematuhi standar perlindungan data, pelacakan status permohonan kini dilakukan secara terintegrasi dan aman di dalam Dashboard Mandiri Warga.
            </p>
            <p class="profile-block-text" style="font-size: 0.95rem; line-height: 1.7; font-weight: 500;">
              Silakan masuk ke akun Anda untuk memantau status secara langsung, memperbaiki berkas yang perlu direvisi, atau mengunduh surat resmi yang telah ditandatangani oleh Kepala Desa.
            </p>
            
            <div class="mt-4">
              <a href="login.php" class="btn-profile-explore px-5 py-3 text-uppercase font-weight-700">
                Masuk ke Dashboard <i class="fa-solid fa-arrow-right ms-2"></i>
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Persyaratan Umum Section -->
    <section class="py-5 bg-white position-relative overflow-hidden">
      <!-- Background decorator blobs -->
      <div class="bg-blob-gold" style="top: -50px; left: -100px; opacity: 0.3;"></div>
      
      <div class="container">
        <div class="section-subtitle-center">Persyaratan Umum</div>
        
        <div class="persyaratan-grid mt-4">
          <!-- Persyaratan 1 -->
          <div class="persyaratan-card-new">
            <div class="persyaratan-icon-circle">
              <i class="fa-solid fa-id-card"></i>
            </div>
            <div class="persyaratan-content-new">
              <h4>KTP Elektronik</h4>
              <p>Fotokopi KTP pemohon yang masih berlaku.</p>
            </div>
          </div>
          
          <!-- Persyaratan 2 -->
          <div class="persyaratan-card-new">
            <div class="persyaratan-icon-circle">
              <i class="fa-solid fa-users"></i>
            </div>
            <div class="persyaratan-content-new">
              <h4>Kartu Keluarga</h4>
              <p>Fotokopi Kartu Keluarga (KK) terbaru.</p>
            </div>
          </div>
          
          <!-- Persyaratan 3 -->
          <div class="persyaratan-card-new">
            <div class="persyaratan-icon-circle">
              <i class="fa-solid fa-file-signature"></i>
            </div>
            <div class="persyaratan-content-new">
              <h4>Surat Pengantar RT/RW</h4>
              <p>Surat pengantar dari RT/RW setempat.</p>
            </div>
          </div>
          
          <!-- Persyaratan 4 -->
          <div class="persyaratan-card-new">
            <div class="persyaratan-icon-circle">
              <i class="fa-solid fa-folder-open"></i>
            </div>
            <div class="persyaratan-content-new">
              <h4>Dokumen Pendukung</h4>
              <p>Dokumen lain sesuai persyaratan masing-masing jenis layanan.</p>
            </div>
          </div>
        </div>
        
        <!-- Note Box -->
        <div class="persyaratan-note mt-4">
          <i class="fa-solid fa-circle-info" style="font-size: 1.15rem; color: var(--primary-green);"></i>
          <span>Catatan: Persyaratan dapat berbeda sesuai dengan jenis layanan yang diajukan.</span>
        </div>
      </div>
    </section>
  </main>

<?php
$content = ob_get_clean();
include 'layouts/front.php';
?>
