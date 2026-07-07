<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($page_title)) {
    $page_title = "Dashboard - E-Desa Cogreg";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?></title>
  
  <!-- Google Fonts (Outfit) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- FontAwesome 6 Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  
  <!-- Custom CSS -->
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body style="font-family: 'Outfit', sans-serif; background-color: #f8fafc; font-size: 0.9rem;">

  <div class="db-wrapper">
      <?= $content ?>
  </div>

  <!-- Bootstrap 5 Bundle JS (with Popper) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Script Dashboard Logic (Sidebar Toggle & Mobile Collapse) -->
  <script>
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const dbWrapper = document.querySelector('.db-wrapper');
    
    if (sidebarToggle) {
      sidebarToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        if (window.innerWidth >= 992) {
          if (dbWrapper) dbWrapper.classList.toggle('db-collapsed');
        } else {
          if (sidebar) sidebar.classList.toggle('show');
        }
      });
    }

    if (sidebarClose) {
      sidebarClose.addEventListener('click', () => {
        if (sidebar) sidebar.classList.remove('show');
      });
    }

    document.addEventListener('click', (e) => {
      if (sidebar && window.innerWidth <= 991.98 && sidebar.classList.contains('show')) {
        if (!sidebar.contains(e.target) && e.target !== sidebarToggle && e.target !== sidebarClose) {
          sidebar.classList.remove('show');
        }
      }
    });
  </script>
</body>
</html>
