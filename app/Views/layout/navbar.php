<script>
  var BASE_URL = "<?= rtrim(base_url(), '/') . '/'; ?>";
</script>
<style>
  @media all and (min-width: 992px) {
    .hover-dropdown .dropdown-menu {
      display: none;
      margin-top: 0;
      transition: all 0.3s ease;
    }
    .hover-dropdown:hover .dropdown-menu {
      display: block;
    }
  }
  .dropdown-item:hover {
    background-color: #f8f9fa;
  }
</style>
<nav class="navbar navbar-expand-lg bg-light bg-gradient sticky-top shadow-sm mb-3">
  <div class="container-fluid">
    <a class="navbar-brand item-center" href="<?= base_url(); ?>">
      Checksheet Management <br> System
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarSupportedContent">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 align-items-center">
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
            $activeSos = (strpos(uri_string(), 'sosialisasi') === 0) ? ' active fw-semibold text-primary' : '';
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
                      <li><a class="dropdown-item py-2" href="' . base_url() . 'approve"><i class="fas fa-calendar-day text-primary me-2"></i> Daily / Startup</a></li>
                      <li><a class="dropdown-item py-2" href="' . base_url() . 'approval/weekly"><i class="fas fa-th-large text-success me-2"></i> Pusat Approval Checksheet</a></li>
                    </ul>
                  </li>';
              }

              // Menu Operations (Production, Startup, Foregoing) dibuka untuk semua user yang login (termasuk Operator biasa)
              echo '<li class="nav-item dropdown hover-dropdown">
                <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdownProcess" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                  <i class="fas fa-layer-group me-1"></i> Operations' . $badgeOperations . '
                </a>
                <ul class="dropdown-menu shadow-sm border-0" aria-labelledby="navbarDropdownProcess">
                  <li><a class="dropdown-item py-2" href="'.base_url().'production"><i class="fas fa-industry text-primary me-2"></i> Production</a></li>
                  <li>
                    <a class="dropdown-item py-2 d-flex justify-content-between align-items-center" href="'.base_url().'startup">
                      <span><i class="fas fa-rocket text-success me-2"></i> Startup</span>' . $badgeStartup . '
                    </a>
                  </li>
                  <li><a class="dropdown-item py-2" href="'.base_url().'foregoing"><i class="fas fa-clipboard-check text-warning me-2"></i> Foregoing</a></li>
                </ul>
              </li>';
          } else {
              echo '<li class="nav-item">
                <a class="nav-link" href="'.base_url().'login"><i class="fas fa-sign-in-alt"></i> Login</a>
              </li>';
          }
          
          if($session->get('isadmin')){
            echo '<li class="nav-item">
              <a class="nav-link" href="'.base_url().'log-activity"><i class="fas fa-clipboard-list"></i> Log Activity</a>
            </li>';
            echo '<li class="nav-item dropdown hover-dropdown">
              <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownMasterData" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-database"></i> Master Data
              </a>
              <ul class="dropdown-menu shadow-sm border-0" aria-labelledby="navbarDropdownMasterData">
                <li><a class="dropdown-item py-2" href="'.base_url().'device"><i class="fas fa-desktop text-primary me-2"></i> Device</a></li>
                <li><a class="dropdown-item py-2" href="'.base_url().'process"><i class="fas fa-cogs text-success me-2"></i> Process</a></li>
                <li><a class="dropdown-item py-2" href="'.base_url('machine').'"><i class="fas fa-server text-secondary me-2"></i> Machine</a></li>
              </ul>
            </li>';
            echo '<li class="nav-item">
              <a class="nav-link" href="'.base_url('form-builder').'"><i class="fas fa-hammer"></i> Form Builder</a>
            </li>';
            echo '<li class="nav-item">
              <a class="nav-link" href="'.base_url('documentation').'" target="_blank" rel="noopener noreferrer"><i class="fas fa-book-open"></i> Dokumentasi</a>
            </li>';
          }

          if($session->get('empid')){
            echo '<li class="nav-item ms-lg-2">
              <a href="'.base_url().'logout" class="btn btn-danger text-nowrap">
                <i class="fas fa-sign-out-alt"></i> Log Out
              </a>
            </li>';
          }
        ?>
      </ul>
    </div>
    <?php 
      if($session->get('empid')){
        $navEmpId = (string)$session->get('empid');
        $navName  = (string)($session->get('name') ?: $navEmpId);
        $navPos   = (string)($session->get('positionid') ?? '');
        $navTitle = trim($navEmpId . ($navPos !== '' ? ' - ' . $navPos : ''));
        echo '<div class="float-right me-5" title="' . esc($navTitle) . '">
        <p class="m-0"><i class="fas fa-user"></i> ' . esc($navName) . '</p>
        </div>';
      }
    ?>
  </div>
</nav>
