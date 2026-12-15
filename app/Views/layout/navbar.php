<script>
  var BASE_URL = "<?= rtrim(base_url(), '/') . '/'; ?>";
</script>
<style>
  .cms-navbar {
    padding-top: 0.4rem;
    padding-bottom: 0.4rem;
  }
  .cms-navbar .navbar-brand {
    font-size: 14px;
    font-weight: 700;
    line-height: 1.2;
    margin-right: 0.85rem;
    white-space: nowrap;
    flex-shrink: 0;
  }
  .cms-navbar ul.navbar-nav {
    margin-top: 0 !important;
    text-align: left !important;
    gap: 1px;
  }
  .cms-navbar ul.navbar-nav > li > a.nav-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 13.5px !important;
    font-weight: 500;
    color: #555e68 !important;
    padding: 6px 8px !important;
    margin: 0 !important;
    white-space: nowrap;
    border-top: 2px solid transparent !important;
    border-bottom: 2px solid transparent !important;
    transition: color 0.2s ease, border-color 0.2s ease !important;
  }
  .cms-navbar ul.navbar-nav > li > a.nav-link:hover,
  .cms-navbar ul.navbar-nav > li > a.nav-link.active {
    color: #0d6efd !important;
    border-bottom: 2px solid #0d6efd !important;
    padding: 6px 8px !important;
  }
  .cms-navbar .dropdown-menu {
    min-width: 205px;
    border-radius: 0.5rem;
  }
  .cms-navbar .dropdown-menu a.dropdown-item {
    font-size: 13.5px !important;
    color: #212529 !important;
    padding: 8px 14px !important;
    margin: 0 !important;
    border: 0 !important;
    white-space: nowrap;
  }
  .cms-navbar .dropdown-menu a.dropdown-item:hover {
    background-color: #f1f5f9 !important;
    color: #0d6efd !important;
    border: 0 !important;
    padding: 8px 14px !important;
  }
  .cms-navbar .dropdown-menu a.dropdown-item.cms-logout-item {
    color: #dc3545 !important;
    font-weight: 600;
  }
  .cms-navbar .dropdown-menu a.dropdown-item.cms-logout-item:hover {
    background-color: #fef2f2 !important;
    color: #b91c1c !important;
  }
  .cms-navbar .cms-user-dropdown > a.cms-user-trigger {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #ffffff;
    border: 1px solid #dee2e6 !important;
    border-radius: 999px;
    padding: 5px 12px !important;
    font-size: 13px !important;
    font-weight: 600;
    color: #334155 !important;
    text-decoration: none;
    max-width: 195px;
    white-space: nowrap;
  }
  .cms-navbar .cms-user-dropdown > a.cms-user-trigger:hover {
    background: #f8fafc;
    border-color: #0d6efd !important;
    color: #0d6efd !important;
    padding: 5px 12px !important;
  }
  .cms-navbar .cms-user-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 135px;
    display: inline-block;
    vertical-align: middle;
  }
  .cms-navbar .cms-user-card-header {
    padding: 8px 14px;
    line-height: 1.3;
    max-width: 240px;
    white-space: normal;
  }
  .cms-navbar .cms-pwa-install-btn {
    border: 1px solid #0d6efd;
    color: #0d6efd;
    background: #ffffff;
    border-radius: 999px;
    padding: 5px 12px;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.2;
    white-space: nowrap;
    transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
  }
  .cms-navbar .cms-pwa-install-btn:hover {
    background-color: #0d6efd;
    color: #ffffff;
    border-color: #0d6efd;
  }
  @media all and (min-width: 992px) {
    .hover-dropdown .dropdown-menu {
      display: none;
      margin-top: 0;
      transition: all 0.2s ease;
    }
    .hover-dropdown:hover .dropdown-menu {
      display: block;
    }
  }
</style>
<nav class="navbar navbar-expand-lg bg-light bg-gradient sticky-top shadow-sm mb-3 cms-navbar">
  <div class="container-fluid px-3">
    <a class="navbar-brand" href="<?= base_url(); ?>">
      Checksheet Management<br>System
    </a>
    <div class="d-flex align-items-center gap-2 ms-auto order-lg-3">
      <button type="button" id="btnPwaInstall" class="btn btn-sm cms-pwa-install-btn d-none align-items-center gap-1" title="Install aplikasi ke layar utama">
        <i class="fas fa-download"></i>
        <span>Install App</span>
      </button>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>
    <div class="collapse navbar-collapse order-lg-2" id="navbarSupportedContent">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 align-items-lg-center">
        <?php
          $session = \Config\Services::session();
          if($session->get('empid')){
            echo '
            <li class="nav-item">
              <a class="nav-link" href="'.base_url().'input"><i class="fas fa-plus-circle"></i> Input</a>
            </li>';
          }
        ?>
        <li class="nav-item">
          <a class="nav-link" href="<?php echo base_url();?>history"><i class="fas fa-history"></i> History</a>
        </li>
        <?php
          if ($session->get('empid')) {
            $activeSos = (strpos(uri_string(), 'sosialisasi') === 0) ? ' active fw-semibold' : '';
            echo '<li class="nav-item">
              <a class="nav-link' . $activeSos . '" href="' . base_url('sosialisasi') . '"><i class="fas fa-file-signature"></i> Form Sosialisasi</a>
            </li>';
          }
        ?>
        <?php
          // Cek jika user sudah login (punya empid)
          if ($session->get('empid')) {
              $position_string = (string)$session->get('positionid');
              $is_admin = $session->get('isadmin');
              $is_operator = (stripos($position_string, 'operator') !== false);

              // Ambil jumlah checksheet startup yang di-reject khusus untuk user yang login
              $startupModel = new \App\Models\StartupModel();
              $myRejectedCount = $startupModel->getRejectedCountByOperator($session->get('empid'), $session->get('name'));

              $badgeOperations = '';
              $badgeStartup = '';
              if ($myRejectedCount > 0) {
                  $badgeOperations = ' <span class="badge bg-danger rounded-pill ms-1" title="' . $myRejectedCount . ' Form Checksheet Di-Reject">' . $myRejectedCount . '</span>';
                  $badgeStartup = ' <span class="badge bg-danger rounded-pill ms-auto">' . $myRejectedCount . ' Reject</span>';
              }

              // Tampilkan menu Approval HANYA JIKA BUKAN Operator ATAU dia adalah Admin
              if ( !$is_operator || $is_admin ) {
                  echo '<li class="nav-item dropdown hover-dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownApproval" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                      <i class="fas fa-thumbs-up"></i> Approval
                    </a>
                    <ul class="dropdown-menu shadow-sm border-0" aria-labelledby="navbarDropdownApproval">
                      <li><a class="dropdown-item" href="' . base_url() . 'approve"><i class="fas fa-calendar-day text-primary me-2"></i> Daily / Startup</a></li>
                      <li><a class="dropdown-item" href="' . base_url() . 'approval/weekly"><i class="fas fa-th-large text-success me-2"></i> Pusat Approval Checksheet</a></li>
                    </ul>
                  </li>';
              }

              // Menu Operations (Production, Startup, Foregoing) dibuka untuk semua user yang login (termasuk Operator biasa)
              echo '<li class="nav-item dropdown hover-dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownProcess" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                  <i class="fas fa-layer-group"></i> Operations' . $badgeOperations . '
                </a>
                <ul class="dropdown-menu shadow-sm border-0" aria-labelledby="navbarDropdownProcess">
                  <li><a class="dropdown-item" href="'.base_url().'production"><i class="fas fa-industry text-primary me-2"></i> Production</a></li>
                  <li>
                    <a class="dropdown-item d-flex justify-content-between align-items-center" href="'.base_url().'startup">
                      <span><i class="fas fa-rocket text-success me-2"></i> Startup</span>' . $badgeStartup . '
                    </a>
                  </li>
                  <li><a class="dropdown-item" href="'.base_url().'foregoing"><i class="fas fa-clipboard-check text-warning me-2"></i> Foregoing</a></li>
                </ul>
              </li>';
          } else {
              echo '<li class="nav-item">
                <a class="nav-link" href="'.base_url().'login"><i class="fas fa-sign-in-alt"></i> Login</a>
              </li>';
          }
          
          if($session->get('isadmin')){
            echo '<li class="nav-item dropdown hover-dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownAdmin" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-sliders-h"></i> Admin
              </a>
              <ul class="dropdown-menu shadow-sm border-0" aria-labelledby="navbarDropdownAdmin">
                <li><h6 class="dropdown-header text-uppercase small text-muted pb-1">Master Data</h6></li>
                <li><a class="dropdown-item" href="'.base_url().'device"><i class="fas fa-desktop text-primary me-2"></i> Device</a></li>
                <li><a class="dropdown-item" href="'.base_url().'process"><i class="fas fa-cogs text-success me-2"></i> Process</a></li>
                <li><a class="dropdown-item" href="'.base_url('machine').'"><i class="fas fa-server text-secondary me-2"></i> Machine</a></li>
                <li><hr class="dropdown-divider my-1"></li>
                <li><h6 class="dropdown-header text-uppercase small text-muted pb-1">Monitoring</h6></li>
                <li><a class="dropdown-item" href="'.base_url().'log-activity"><i class="fas fa-clipboard-list text-info me-2"></i> Log Activity</a></li>
                <li><hr class="dropdown-divider my-1"></li>
                <li><h6 class="dropdown-header text-uppercase small text-muted pb-1">Tablet / PWA Setup</h6></li>
                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#pwaCertModal"><i class="fas fa-certificate text-danger me-2"></i> Install Sertifikat CA</a></li>
              </ul>
            </li>';
            echo '<li class="nav-item">
              <a class="nav-link" href="'.base_url('form-builder').'"><i class="fas fa-hammer"></i> Form Builder</a>
            </li>';
          }
        ?>
      </ul>
      <?php
        if($session->get('empid')){
          $navEmpId = (string)$session->get('empid');
          $navName  = (string)($session->get('name') ?: $navEmpId);
          $navPos   = (string)($session->get('positionid') ?? '');
          $navTitle = trim($navEmpId . ($navPos !== '' ? ' - ' . $navPos : ''));
          echo '<ul class="navbar-nav ms-lg-2 mb-0 flex-shrink-0">
            <li class="nav-item dropdown hover-dropdown cms-user-dropdown">
              <a class="dropdown-toggle cms-user-trigger" href="#" id="navbarDropdownUser" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="' . esc($navName . ($navTitle !== '' ? ' (' . $navTitle . ')' : '')) . '">
                <i class="fas fa-user-circle text-primary"></i>
                <span class="cms-user-name">' . esc($navName) . '</span>
              </a>
              <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" aria-labelledby="navbarDropdownUser">
                <li>
                  <div class="cms-user-card-header">
                    <div class="fw-bold text-dark" style="font-size:13px;">' . esc($navName) . '</div>
                    <div class="text-muted" style="font-size:11.5px;">' . esc($navTitle) . '</div>
                  </div>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                  <a class="dropdown-item cms-logout-item" href="'.base_url().'logout">
                    <i class="fas fa-sign-out-alt me-2"></i> Log Out
                  </a>
                </li>
              </ul>
            </li>
          </ul>';
        }
      ?>
    </div>
  </div>
</nav>
