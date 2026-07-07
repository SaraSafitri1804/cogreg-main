<?php
$page_title = "Profil Desa Cogreg - Kabupaten Bogor";
$active_menu = "profil";
ob_start();
?>

  <main>
    <!-- Sub-Hero Section -->
    <section class="py-5 animate-fade-in-up position-relative overflow-hidden" style="margin-top: 85px;">
      <!-- Background decorator blobs -->
      <div class="bg-blob-green" style="top: -100px; left: -100px;"></div>
      
      <div class="container">
        <div class="profil-hero-card card border-0">
          <div class="row g-0 align-items-stretch">
            <!-- Kolom Kiri: Teks -->
            <div class="col-lg-6 d-flex align-items-center">
              <div class="profil-hero-content p-5">
                <h1 class="profil-hero-title">PROFIL<br>DESA COGREG</h1>
                <div class="profil-hero-location">
                  <i class="fa-solid fa-location-dot"></i> Kecamatan Parung, Kabupaten Bogor
                </div>
                <p class="profil-hero-desc">
                  Desa Cogreg berkomitmen memberikan pelayanan publik yang cepat, mudah, dan transparan serta terus mengembangkan potensi desa di berbagai sektor.
                </p>
              </div>
            </div>
            <!-- Kolom Kanan: Gambar profil.PNG -->
            <div class="col-lg-6 d-flex align-items-stretch profil-hero-img-col">
              <div class="profil-hero-image-overlay"></div>
              <img src="assets/images/profil.PNG" alt="Profil Desa Cogreg">
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Section: Tentang Desa & Visi Misi -->
    <section class="py-5 position-relative overflow-hidden">
      <!-- Decorative Background Blobs -->
      <div class="bg-blob-green" style="bottom: 10%; right: -250px; opacity: 0.5;"></div>
      <div class="bg-blob-gold" style="top: 10%; left: -250px; opacity: 0.5;"></div>
      
      <div class="container">
        <!-- Part 1: Tentang Desa -->
        <div class="row align-items-center g-5 mb-5">
          <!-- Image Left -->
          <div class="col-lg-5 position-relative">
            <div class="decorative-dots position-absolute" style="top: -25px; left: -15px;"></div>
            <div class="offset-image-wrapper border-green">
              <img src="assets/images/tentang.png" alt="Gapura Selamat Datang Desa Cogreg" class="profile-img rounded-4 img-fluid w-100">
            </div>
          </div>
          <!-- Text Right -->
          <div class="col-lg-7">
            <div class="section-title-left">
              <h2>Tentang Desa</h2>
            </div>
            <p class="profile-block-text mt-3" style="font-size: 0.95rem; line-height: 1.7; font-weight: 500;">
              Desa Cogreg merupakan salah satu desa yang berada di Kecamatan Parung, Kabupaten Bogor. Desa ini memiliki luas wilayah sekitar 511,856 hektar dengan kondisi geografis dataran rendah pada ketinggian ±100 meter di atas permukaan laut. Sebagian besar wilayah desa berupa lahan pertanian, sawah, dan ladang.
            </p>
            <p class="profile-block-text" style="font-size: 0.95rem; line-height: 1.7; font-weight: 500;">
              Pemerintah Desa Cogreg berkomitmen memberikan pelayanan publik yang cepat, mudah, dan transparan serta terus mengembangkan potensi desa untuk meningkatkan kesejahteraan masyarakat.
            </p>
          </div>
        </div>

        <!-- Part 2: Visi & Misi Cards -->
        <div class="row g-4">
          <!-- Visi Card -->
          <div class="col-lg-6">
            <div class="visi-misi-card-new">
              <div class="visi-misi-badge-icon">
                <i class="fa-solid fa-eye"></i>
              </div>
              <div class="visi-misi-card-content">
                <h3>Visi</h3>
                <p>
                  "Mewujudkan Desa Cogreg yang maju, mandiri, bersih, aman, nyaman, dan sejahtera melalui pelayanan publik yang berkualitas."
                </p>
              </div>
            </div>
          </div>
          
          <!-- Misi Card -->
          <div class="col-lg-6">
            <div class="visi-misi-card-new">
              <div class="visi-misi-badge-icon">
                <i class="fa-solid fa-bullseye"></i>
              </div>
              <div class="visi-misi-card-content">
                <h3>Misi</h3>
                <ul class="misi-list-new">
                  <li><i class="fa-solid fa-circle-check"></i> Meningkatkan kualitas pelayanan publik yang cepat dan transparan.</li>
                  <li><i class="fa-solid fa-circle-check"></i> Mengembangkan potensi desa di berbagai sektor.</li>
                  <li><i class="fa-solid fa-circle-check"></i> Meningkatkan kesejahteraan dan kualitas hidup masyarakat.</li>
                  <li><i class="fa-solid fa-circle-check"></i> Mewujudkan pemerintahan desa yang bersih dan akuntabel.</li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Section: Peta Desa -->
    <section class="py-5 position-relative overflow-hidden" style="background-color: var(--primary-light);">
      <!-- Decorative Background Blobs -->
      <div class="bg-blob-green" style="top: 10%; right: -250px; opacity: 0.4;"></div>
      
      <div class="container">
        <div class="section-title-left">
          <h2>Peta Desa</h2>
        </div>
        
        <div class="row align-items-center g-5">
          <!-- Map Image Left -->
          <div class="col-lg-6 position-relative">
            <div class="decorative-dots position-absolute" style="bottom: -20px; left: -15px;"></div>
            <div class="map-container-wrapper p-2 bg-white rounded-4 shadow-sm" style="border: 1px solid rgba(0, 0, 0, 0.04); overflow: hidden;">
              <iframe src="https://bestie.bogorkab.go.id/webgis.info.php?cd_page=mapprofildesa&cKec=10&cKel=17" width="100%" height="380" style="border:0; border-radius: 16px; z-index: 1;" allowfullscreen="" loading="lazy"></iframe>
            </div>
          </div>
          
          <!-- Contact Card Right -->
          <div class="col-lg-6">
            <div class="contact-info-card-new">
              <!-- Item 1: Alamat -->
              <div class="contact-item-new">
                <div class="contact-icon-badge-new">
                  <i class="fa-solid fa-location-dot"></i>
                </div>
                <div class="contact-text-new">
                  <strong>Alamat</strong>
                  Jl. Raya Pahlawan RT. 001/005 Desa Cogreg, Kecamatan Parung, Kabupaten Bogor
                </div>
              </div>
              
              <!-- Item 2: Telp -->
              <div class="contact-item-new">
                <div class="contact-icon-badge-new">
                  <i class="fa-solid fa-phone"></i>
                </div>
                <div class="contact-text-new">
                  <strong>Telp.</strong>
                  (021) 47483647
                </div>
              </div>
              
              <!-- Item 3: Email -->
              <div class="contact-item-new">
                <div class="contact-icon-badge-new">
                  <i class="fa-solid fa-envelope"></i>
                </div>
                <div class="contact-text-new">
                  <strong>Email</strong>
                  desacogreg16330@gmail.com
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>
<?php
$content = ob_get_clean();
include 'layouts/front.php';
?>
