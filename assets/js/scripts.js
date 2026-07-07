document.addEventListener('DOMContentLoaded', () => {
  // 1. Navbar Scroll Class Change
  const navbar = document.querySelector('.navbar-custom');
  
  const handleNavbarScroll = () => {
    if (window.scrollY > 50) {
      navbar.classList.add('scrolled');
    } else {
      navbar.classList.remove('scrolled');
    }
  };

  window.addEventListener('scroll', handleNavbarScroll);
  handleNavbarScroll(); // Initial check in case page starts scrolled

  // 2. Smooth Scrolling for Navigation Anchors
  const navLinks = document.querySelectorAll('.navbar-custom .nav-link, .btn-hero-primary');
  
  navLinks.forEach(link => {
    link.addEventListener('click', function(e) {
      const targetId = this.getAttribute('href');
      if (targetId && targetId.startsWith('#') && targetId.length > 1) {
        e.preventDefault();
        const targetElement = document.querySelector(targetId);
        if (targetElement) {
          // Close mobile navbar if open
          const navbarCollapse = document.getElementById('navbarNav');
          if (navbarCollapse && navbarCollapse.classList.contains('show')) {
            const bsCollapse = bootstrap.Collapse.getInstance(navbarCollapse);
            if (bsCollapse) bsCollapse.hide();
          }

          const navbarHeight = navbar.offsetHeight;
          const targetPosition = targetElement.getBoundingClientRect().top + window.scrollY - navbarHeight;
          
          window.scrollTo({
            top: targetPosition,
            behavior: 'smooth'
          });
        }
      }
    });
  });

  // 3. Stats Counter Animation using Intersection Observer
  const stats = document.querySelectorAll('.stat-number, .stat-number-new');
  
  const animateCounter = (el) => {
    const targetString = el.getAttribute('data-target');
    const targetVal = parseFloat(targetString);
    const hasDecimal = targetString.includes('.');
    const decimalPlaces = hasDecimal ? targetString.split('.')[1].length : 0;
    
    const duration = 2000; // 2 seconds animation duration
    const startTime = performance.now();
    
    const updateCount = (currentTime) => {
      const elapsedTime = currentTime - startTime;
      const progress = Math.min(elapsedTime / duration, 1); // Clamp progress to 1
      
      // Easing out quadratic function
      const easeOutQuad = progress * (2 - progress);
      const currentVal = easeOutQuad * targetVal;
      
      if (hasDecimal) {
        el.innerText = currentVal.toFixed(decimalPlaces);
      } else {
        el.innerText = Math.floor(currentVal).toLocaleString('id-ID'); // Format with Indonesian thousands separator
      }
      
      if (progress < 1) {
        requestAnimationFrame(updateCount);
      } else {
        // Guarantee precision at the end
        if (hasDecimal) {
          el.innerText = targetVal.toFixed(decimalPlaces);
        } else {
          el.innerText = Math.floor(targetVal).toLocaleString('id-ID');
        }
      }
    };
    
    requestAnimationFrame(updateCount);
  };

  const observerOptions = {
    root: null,
    rootMargin: '0px',
    threshold: 0.15
  };

  const statsObserver = new IntersectionObserver((entries, observer) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        animateCounter(entry.target);
        observer.unobserve(entry.target); // Animate once
      }
    });
  }, observerOptions);

  stats.forEach(stat => statsObserver.observe(stat));

  // 4. Tracking Status Simulation (Layanan Page)
  const btnCekStatus = document.getElementById('btnCekStatus');
  const trackingInput = document.getElementById('trackingInput');
  const trackingFeedback = document.getElementById('trackingFeedback');
  const timelineProgress = document.getElementById('timelineProgress');

  if (btnCekStatus && trackingInput) {
    const setStepState = (stepId, isActive, isCompleted, dateText) => {
      const stepEl = document.getElementById(stepId);
      if (stepEl) {
        if (isActive) {
          stepEl.classList.add('active');
        } else {
          stepEl.classList.remove('active');
        }

        if (isCompleted) {
          stepEl.classList.add('completed');
        } else {
          stepEl.classList.remove('completed');
        }

        const dateEl = stepEl.querySelector('.timeline-date-custom');
        if (dateEl) {
          dateEl.innerHTML = dateText;
        }
      }
    };

    const updateTimelineProgress = (percentage) => {
      if (timelineProgress) {
        const isMobile = window.innerWidth <= 767.98;
        if (isMobile) {
          timelineProgress.style.width = '3px';
          timelineProgress.style.height = `${percentage}%`;
        } else {
          timelineProgress.style.height = '3px';
          timelineProgress.style.width = `${percentage}%`;
        }
      }
    };

    const performTracking = () => {
      const code = trackingInput.value.trim().toUpperCase();
      
      // Reset validation states
      trackingInput.classList.remove('is-invalid');
      if (trackingFeedback) trackingFeedback.innerText = '';
      
      if (!code) {
        trackingInput.classList.add('is-invalid');
        if (trackingFeedback) trackingFeedback.innerText = 'Nomor pengajuan tidak boleh kosong.';
        return;
      }

      // Check different codes for simulation
      if (code === 'CGR-2025-000123') {
        updateTimelineProgress(66.66);
        setStepState('step-diajukan', true, true, '10 Mei 2025<br>10:30 WIB');
        setStepState('step-diverifikasi', true, true, '10 Mei 2025<br>11:15 WIB');
        setStepState('step-diproses', true, false, '10 Mei 2025<br>13:20 WIB');
        setStepState('step-selesai', false, false, 'Menunggu');
      } else if (code === 'CGR-2025-000111') {
        updateTimelineProgress(100);
        setStepState('step-diajukan', true, true, '08 Mei 2025<br>09:00 WIB');
        setStepState('step-diverifikasi', true, true, '08 Mei 2025<br>10:15 WIB');
        setStepState('step-diproses', true, true, '08 Mei 2025<br>11:30 WIB');
        setStepState('step-selesai', true, true, '08 Mei 2025<br>14:00 WIB');
      } else if (code === 'CGR-2025-000222') {
        updateTimelineProgress(0);
        setStepState('step-diajukan', true, false, '12 Mei 2025<br>08:30 WIB');
        setStepState('step-diverifikasi', false, false, 'Menunggu');
        setStepState('step-diproses', false, false, 'Menunggu');
        setStepState('step-selesai', false, false, 'Menunggu');
      } else {
        trackingInput.classList.add('is-invalid');
        if (trackingFeedback) {
          trackingFeedback.innerText = 'Nomor tidak ditemukan. Gunakan: CGR-2025-000123, CGR-2025-000111, atau CGR-2025-000222.';
        }
      }
    };

    btnCekStatus.addEventListener('click', performTracking);
    trackingInput.addEventListener('keypress', (e) => {
      if (e.key === 'Enter') {
        performTracking();
      }
    });

    // Handle screen resize to adapt progress bar direction
    window.addEventListener('resize', () => {
      const code = trackingInput.value.trim().toUpperCase();
      let percentage = 66.66;
      if (code === 'CGR-2025-000111') percentage = 100;
      if (code === 'CGR-2025-000222') percentage = 0;
      updateTimelineProgress(percentage);
    });
  }

  // ==========================================================================
  // 5. Auth Pages (Login & Register) Functionality
  // ==========================================================================
  
  // A. Password Visibility Toggle Setup
  const setupPasswordToggle = (btnId, inputId, eyeIconId) => {
    const btn = document.getElementById(btnId);
    const input = document.getElementById(inputId);
    const icon = document.getElementById(eyeIconId);
    
    if (btn && input && icon) {
      btn.addEventListener('click', () => {
        if (input.type === 'password') {
          input.type = 'text';
          icon.classList.remove('fa-eye');
          icon.classList.add('fa-eye-slash');
        } else {
          input.type = 'password';
          icon.classList.remove('fa-eye-slash');
          icon.classList.add('fa-eye');
        }
      });
    }
  };

  setupPasswordToggle('toggleLoginPassword', 'loginPassword', 'eyeIconLogin');
  setupPasswordToggle('toggleRegPassword', 'regPassword', 'eyeIconReg');
  setupPasswordToggle('toggleConfirmPassword', 'regConfirmPassword', 'eyeIconConfirm');

  // B. NIK Filter & Counter (Register Page)
  const regNik = document.getElementById('regNik');
  const nikCounter = document.getElementById('nikCounter');

  if (regNik && nikCounter) {
    regNik.addEventListener('input', function() {
      // Filter non-digits
      let cleanVal = this.value.replace(/\D/g, '');
      
      // Limit to 16 characters
      if (cleanVal.length > 16) {
        cleanVal = cleanVal.substring(0, 16);
      }
      
      this.value = cleanVal;
      nikCounter.innerText = `${cleanVal.length}/16`;
    });
  }

  // C. Form Login Validation
  const btnLogin = document.getElementById('btnLogin');
  const loginUsername = document.getElementById('loginUsername');
  const loginPassword = document.getElementById('loginPassword');

  if (btnLogin && loginUsername && loginPassword) {
    btnLogin.addEventListener('click', () => {
      let isValid = true;
      
      // Reset states
      loginUsername.classList.remove('is-invalid');
      loginPassword.classList.remove('is-invalid');
      
      if (!loginUsername.value.trim()) {
        loginUsername.classList.add('is-invalid');
        const feedback = document.getElementById('loginUsernameFeedback');
        if (feedback) feedback.innerText = 'Email atau username tidak boleh kosong.';
        isValid = false;
      }
      
      if (!loginPassword.value.trim()) {
        loginPassword.classList.add('is-invalid');
        const feedback = document.getElementById('loginPasswordFeedback');
        if (feedback) feedback.innerText = 'Password tidak boleh kosong.';
        isValid = false;
      }
      
      if (isValid) {
        alert('Login Berhasil! (Simulasi) Selamat datang kembali di sistem pelayanan Desa Cogreg.');
        window.location.href = 'index.html';
      }
    });
  }

  // D. Form Register Validation
  const btnRegister = document.getElementById('btnRegister');
  const regName = document.getElementById('regName');
  const regEmail = document.getElementById('regEmail');
  const regPhone = document.getElementById('regPhone');
  const regPassword = document.getElementById('regPassword');
  const regConfirmPassword = document.getElementById('regConfirmPassword');
  const regAgree = document.getElementById('regAgree');

  if (btnRegister && regName && regEmail && regPhone && regNik && regPassword && regConfirmPassword && regAgree) {
    btnRegister.addEventListener('click', () => {
      let isValid = true;
      
      // Reset states
      [regName, regEmail, regPhone, regNik, regPassword, regConfirmPassword].forEach(el => {
        el.classList.remove('is-invalid');
      });
      
      const agreeFeedback = document.getElementById('regAgreeFeedback');
      if (agreeFeedback) {
        agreeFeedback.style.display = 'none';
        agreeFeedback.innerText = '';
      }

      if (!regName.value.trim()) {
        regName.classList.add('is-invalid');
        const feedback = document.getElementById('regNameFeedback');
        if (feedback) feedback.innerText = 'Nama lengkap tidak boleh kosong.';
        isValid = false;
      }

      if (!regEmail.value.trim()) {
        regEmail.classList.add('is-invalid');
        const feedback = document.getElementById('regEmailFeedback');
        if (feedback) feedback.innerText = 'Email tidak boleh kosong.';
        isValid = false;
      } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(regEmail.value.trim())) {
        regEmail.classList.add('is-invalid');
        const feedback = document.getElementById('regEmailFeedback');
        if (feedback) feedback.innerText = 'Format email tidak valid.';
        isValid = false;
      }

      if (!regPhone.value.trim()) {
        regPhone.classList.add('is-invalid');
        const feedback = document.getElementById('regPhoneFeedback');
        if (feedback) feedback.innerText = 'Nomor telepon tidak boleh kosong.';
        isValid = false;
      } else if (!/^\d+$/.test(regPhone.value.trim())) {
        regPhone.classList.add('is-invalid');
        const feedback = document.getElementById('regPhoneFeedback');
        if (feedback) feedback.innerText = 'Nomor telepon harus berupa angka.';
        isValid = false;
      }

      if (!regNik.value.trim()) {
        regNik.classList.add('is-invalid');
        const feedback = document.getElementById('regNikFeedback');
        if (feedback) feedback.innerText = 'NIK tidak boleh kosong.';
        isValid = false;
      } else if (regNik.value.trim().length !== 16) {
        regNik.classList.add('is-invalid');
        const feedback = document.getElementById('regNikFeedback');
        if (feedback) feedback.innerText = 'NIK harus terdiri dari 16 digit.';
        isValid = false;
      }

      if (!regPassword.value.trim()) {
        regPassword.classList.add('is-invalid');
        const feedback = document.getElementById('regPasswordFeedback');
        if (feedback) feedback.innerText = 'Password tidak boleh kosong.';
        isValid = false;
      } else if (regPassword.value.trim().length < 6) {
        regPassword.classList.add('is-invalid');
        const feedback = document.getElementById('regPasswordFeedback');
        if (feedback) feedback.innerText = 'Password minimal terdiri dari 6 karakter.';
        isValid = false;
      }

      if (!regConfirmPassword.value.trim()) {
        regConfirmPassword.classList.add('is-invalid');
        const feedback = document.getElementById('regConfirmPasswordFeedback');
        if (feedback) feedback.innerText = 'Konfirmasi password tidak boleh kosong.';
        isValid = false;
      } else if (regConfirmPassword.value.trim() !== regPassword.value.trim()) {
        regConfirmPassword.classList.add('is-invalid');
        const feedback = document.getElementById('regConfirmPasswordFeedback');
        if (feedback) feedback.innerText = 'Konfirmasi password tidak cocok dengan password di atas.';
        isValid = false;
      }

      if (!regAgree.checked) {
        if (agreeFeedback) {
          agreeFeedback.style.display = 'block';
          agreeFeedback.innerText = 'Anda harus menyetujui syarat & ketentuan untuk mendaftar.';
        }
        isValid = false;
      }

      if (isValid) {
        alert('Registrasi Berhasil! (Simulasi) Akun Anda telah berhasil didaftarkan. Silakan masuk.');
        window.location.href = 'login.html';
      }
    });
  }
});

