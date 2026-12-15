<?php
$pwaModal = \App\Controllers\Pwa::config();
$pwaOrigin = (parse_url(base_url(), PHP_URL_SCHEME) ?: 'https') . '://' . (parse_url(base_url(), PHP_URL_HOST) ?: '');
$pwaSession = \Config\Services::session();
$pwaIsAdmin = ! empty($pwaSession->get('empid')) && ! empty($pwaSession->get('isadmin'));
?>
<style>
  .modal {
    z-index: 100050;
  }
  #pwaInstallModal,
  #pwaCertModal {
    z-index: 100055;
  }
  .modal-backdrop,
  .modal-backdrop.show {
    z-index: 100040;
  }
  #pwaInstallModal .pwa-modal-card,
  #pwaCertModal .pwa-modal-card {
    border: 0;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 24px 60px rgba(15, 23, 42, 0.25);
  }
  #pwaInstallModal .pwa-modal-icon-wrap,
  #pwaCertModal .pwa-modal-icon-wrap {
    width: 64px;
    height: 64px;
    border-radius: 16px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 4px;
  }
  #pwaInstallModal .pwa-modal-icon-wrap img {
    width: 56px;
    height: 56px;
    border-radius: 12px;
    object-fit: contain;
  }
  #pwaInstallModal .pwa-guide-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 14px;
    font-size: 0.85rem;
    text-align: left;
  }
  #pwaInstallModal .pwa-ssl-box,
  #pwaCertModal .pwa-ssl-box {
    background: #fff7ed;
    border: 1px solid #fdba74;
    border-radius: 12px;
    padding: 12px 14px;
    font-size: 0.84rem;
    text-align: left;
    color: #7c2d12;
  }
  #pwaInstallModal code,
  #pwaCertModal code {
    background: rgba(15, 23, 42, 0.06);
    padding: 1px 5px;
    border-radius: 4px;
    font-size: 0.78rem;
    word-break: break-all;
  }
</style>

<div class="modal fade" id="pwaInstallModal" tabindex="-1" aria-labelledby="pwaInstallModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content pwa-modal-card">
      <div class="modal-body p-3 p-sm-4 text-center">
        <div class="mb-2">
          <div class="pwa-modal-icon-wrap">
            <img src="<?= base_url('assets/img/pwa/' . $pwaModal['icon_192']) ?>" alt="<?= esc($pwaModal['short_name']) ?>">
          </div>
        </div>

        <div class="mb-1">
          <?php if ($pwaModal['is_trial']): ?>
            <span class="badge rounded-pill bg-danger px-3 py-1" style="font-size: 0.7rem; letter-spacing: 0.08em;">TRIAL</span>
          <?php else: ?>
            <span class="badge rounded-pill bg-primary px-3 py-1" style="font-size: 0.7rem; letter-spacing: 0.08em;">FULLSCREEN</span>
          <?php endif; ?>
        </div>

        <h5 class="fw-bold text-dark mt-2 mb-1" id="pwaInstallModalLabel">
          Install <?= esc($pwaModal['short_name']) ?>
        </h5>
        <p class="text-muted small mb-3">
          Pasang ke layar utama tablet agar tampilan penuh tanpa address bar.
        </p>

        <!-- 1. Browser mendukung install 1-klik -->
        <div id="pwaModalDirectArea" class="d-none">
          <button type="button" id="btnPwaModalInstall" class="btn btn-primary w-100 py-2 fw-semibold rounded-3 shadow-sm">
            <i class="fas fa-download me-2"></i>Install Sekarang
          </button>
          <div class="text-muted mt-2" style="font-size: 0.78rem;">
            Klik tombol di atas lalu pilih <strong>Install</strong> pada dialog browser.
          </div>
        </div>

        <!-- 2. Sertifikat HTTPS internal belum dipercaya perangkat -->
        <div id="pwaModalSslArea" class="d-none">
          <?php if ($pwaIsAdmin): ?>
            <a href="<?= base_url('pwa/ca-cert') ?>" class="btn btn-danger w-100 py-2 fw-semibold rounded-3 shadow-sm mb-2" download="fti-foxconn.crt">
              <i class="fas fa-certificate me-2"></i>Download Sertifikat CA
            </a>
            <div class="pwa-ssl-box mb-2">
              <div class="fw-bold mb-1">
                <i class="fas fa-exclamation-triangle text-danger me-1"></i>
                Sertifikat HTTPS intranet belum dipercaya
              </div>
              <p class="mb-2" style="font-size: 0.81rem;">
                Sertifikat HTTPS intranet (<code>fti-foxconn</code>) belum terpasang di tablet ini (ikon silang merah di address bar), sehingga tombol install otomatis Chrome masih diblokir.
              </p>
              <ol class="ps-3 mb-2" style="font-size: 0.8rem;">
                <li class="mb-1">
                  Klik <strong>Download Sertifikat CA</strong> di atas (<code>fti-foxconn.crt</code>).
                </li>
                <li class="mb-1">
                  Buka <strong>Settings</strong> Android &rarr; <strong>Security</strong> &rarr; <strong>Encryption &amp; credentials</strong> &rarr; <strong>Install a certificate</strong> &rarr; pilih <strong>CA certificate</strong> <em>(bukan Wi-Fi)</em> &rarr; ketuk <strong>Install anyway</strong> &rarr; pilih <code>fti-foxconn.crt</code> di folder <strong>Downloads</strong>.
                </li>
                <li>
                  <strong>Tutup Chrome sepenuhnya</strong> dari Recent Apps lalu buka lagi halaman ini &rarr; tombol biru <strong>Install Sekarang</strong> akan langsung muncul <em>(berlaku untuk Prod &amp; Trial)</em>.
                </li>
              </ol>
              <div class="pt-1 border-top border-warning-subtle" style="font-size: 0.75rem;">
                <strong>Alternatif tes cepat (tanpa cert):</strong> buka <code>chrome://flags/#unsafely-treat-insecure-origin-as-secure</code> lalu tambahkan <code><?= esc($pwaOrigin) ?></code>.
              </div>
            </div>
          <?php else: ?>
            <div class="pwa-ssl-box mb-2">
              <div class="fw-bold mb-1">
                <i class="fas fa-info-circle text-danger me-1"></i>
                Setup Sertifikat Perangkat Diperlukan
              </div>
              <p class="mb-0" style="font-size: 0.81rem;">
                Perangkat ini belum memiliki sertifikat intranet untuk mode layar penuh. Silakan login menggunakan akun <strong>Admin</strong> (atau hubungi IT/MIS) untuk memasang sertifikat tablet.
              </p>
            </div>
          <?php endif; ?>
        </div>

        <!-- 3. Panduan manual (cooldown Chrome / iOS Safari) -->
        <div id="pwaModalManualArea" class="d-none">
          <div class="pwa-guide-box mb-2">
            <div class="fw-semibold text-dark mb-2">
              <i class="fas fa-mobile-alt text-primary me-1"></i>
              Cara Pasang Manual
            </div>
            <ol class="ps-3 mb-0 text-secondary" style="font-size: 0.82rem;">
              <li class="mb-1">
                <strong>Android Chrome:</strong> Ketuk menu <strong>&#8942;</strong> di pojok kanan atas &rarr; scroll ke bawah &rarr; pilih <strong>Install app</strong> atau <strong>Add to Home screen</strong>.
              </li>
              <li>
                <strong>iPhone / iPad (Safari):</strong> Ketuk ikon <strong>Share</strong> &rarr; pilih <strong>Add to Home Screen</strong>.
              </li>
            </ol>
          </div>
        </div>

        <div class="mt-3">
          <button type="button" id="btnPwaModalLater" class="btn btn-outline-secondary w-100 rounded-3" data-bs-dismiss="modal">
            Nanti Saja
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if ($pwaIsAdmin): ?>
<div class="modal fade" id="pwaCertModal" tabindex="-1" aria-labelledby="pwaCertModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content pwa-modal-card">
      <div class="modal-body p-3 p-sm-4 text-center">
        <div class="mb-2">
          <div class="pwa-modal-icon-wrap" style="background: #fef2f2; border-color: #fecaca;">
            <i class="fas fa-certificate text-danger" style="font-size: 2rem;"></i>
          </div>
        </div>

        <div class="mb-1">
          <span class="badge rounded-pill bg-danger px-3 py-1" style="font-size: 0.7rem; letter-spacing: 0.08em;">ADMIN ONLY</span>
        </div>

        <h5 class="fw-bold text-dark mt-2 mb-1" id="pwaCertModalLabel">
          Install Sertifikat CA
        </h5>
        <p class="text-muted small mb-3">
          Pasang sertifikat HTTPS intranet pada tablet baru agar PWA full screen dapat di-install.
        </p>

        <a href="<?= base_url('pwa/ca-cert') ?>" class="btn btn-danger w-100 py-2 fw-semibold rounded-3 shadow-sm mb-2" download="fti-foxconn.crt">
          <i class="fas fa-certificate me-2"></i>Download Sertifikat CA
        </a>

        <div class="pwa-ssl-box mb-2">
          <div class="fw-bold mb-1">
            <i class="fas fa-mobile-alt text-danger me-1"></i>
            Langkah Pemasangan di Tablet Android
          </div>
          <ol class="ps-3 mb-2" style="font-size: 0.8rem;">
            <li class="mb-1">
              Klik <strong>Download Sertifikat CA</strong> di atas (<code>fti-foxconn.crt</code>).
            </li>
            <li class="mb-1">
              Buka <strong>Settings</strong> Android &rarr; <strong>Security</strong> &rarr; <strong>Encryption &amp; credentials</strong> &rarr; <strong>Install a certificate</strong> &rarr; pilih <strong>CA certificate</strong> <em>(bukan Wi-Fi)</em> &rarr; ketuk <strong>Install anyway</strong> &rarr; pilih <code>fti-foxconn.crt</code> di folder <strong>Downloads</strong>.
            </li>
            <li>
              <strong>Tutup Chrome sepenuhnya</strong> dari Recent Apps lalu buka lagi aplikasi &rarr; tombol <strong>Install App</strong> / pop-up install otomatis akan aktif <em>(berlaku untuk Prod &amp; Trial)</em>.
            </li>
          </ol>
          <div class="pt-1 border-top border-warning-subtle" style="font-size: 0.75rem;">
            <strong>Alternatif tes cepat (tanpa cert):</strong> buka <code>chrome://flags/#unsafely-treat-insecure-origin-as-secure</code> lalu tambahkan <code><?= esc($pwaOrigin) ?></code>.
          </div>
        </div>

        <div class="mt-3">
          <button type="button" id="btnPwaCertClose" class="btn btn-outline-secondary w-100 rounded-3" data-bs-dismiss="modal">
            Tutup
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
