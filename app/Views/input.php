<?= $this->extend('layout/templ-home'); ?>

<?= $this->section('content'); ?>
<main>
<link rel="stylesheet" href="<?= base_url('assets/css/jquery-ui.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/global.css') ?>">
<!-- CSS Select2 -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<!-- jQuery hanya dimuat SATU kali -->
<script src="<?= base_url('assets/js/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('assets/js/jquery-ui.js') ?>"></script>
<script src="<?= base_url('assets/js/form/test.js?v=' . (file_exists(FCPATH . 'assets/js/form/test.js') ? filemtime(FCPATH . 'assets/js/form/test.js') : '20261103')); ?>"></script>
<!-- JS Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <?= $this->include('layout/navbar'); ?>

  <form name="checksheet" id="form-action" action="<?= base_url('input') ?>" method="POST" novalidate>
  <?= csrf_field(); ?>
  <?php
    helper('workdate');
    $session = \Config\Services::session();
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $initialDate = $today;
    $autoShift = function_exists('getAutoShift') ? getAutoShift() : 'A';
    $isAdmin = (bool) $session->get('isadmin');
    $isRegularOp = \App\Models\EmpModel::isOperatorPosition(
        (string) $session->get('positionid'),
        $isAdmin
    );
    $isEarlyShiftC = ((int) date('H') < 7);
  ?>

    <div class="container-fluid">
      <div class="card shadow mb-5">
        <div class="card-header py-3">
          <h3 class="m-0 font-weight-bold">Input Checksheet</h3>
        </div>
        <input type="hidden" name="cnt-error-input" id="cnt-error-input" value="0">

        <div class="card-body">

          <div class="row">
            <div class="col-md-6">
              <div class="mb-3 row">
                <label for="date" class="col-sm-2 col-form-label">Date</label>
                <div class="col-sm-6">
                  <?php if ($isAdmin): ?>
                    <input type="date" class="form-control font-weight-bold" id="date" name="date"
                           value="<?= $initialDate ?>" required>
                  <?php else: ?>
                    <input type="date" class="form-control font-weight-bold" id="date" name="date"
                           value="<?= $initialDate ?>"
                           min="<?= $yesterday ?>"
                           max="<?= $today ?>"
                           data-min-date="<?= $yesterday ?>"
                           data-max-date="<?= $today ?>"
                           required>
                  <?php endif; ?>
                  <small class="form-text text-muted d-block mt-1">
                    <?php if ($isEarlyShiftC): ?>
                      <i class="fas fa-info-circle text-primary"></i> Jam server saat ini dini hari (00:00&ndash;06:59). Untuk Shift C, biarkan tanggal hari ini &mdash; sistem otomatis mencatat ke tanggal operasional kemarin (<strong><?= date('d/m/Y', strtotime('-1 day')) ?></strong>).<?= !$isAdmin ? ' (Batas pilih tanggal: H-1 s/d hari ini, tidak bisa maju.)' : '' ?>
                    <?php elseif ($isAdmin): ?>
                      Mode Admin: tanggal input dapat diatur bebas (maju/mundur). Khusus input Shift C dini hari (00:00&ndash;06:59), gunakan tanggal hari ini agar otomatis masuk ke operasional H-1.
                    <?php else: ?>
                      Batas tanggal: <strong><?= date('d/m/Y', strtotime('-1 day')) ?></strong> (H-1) s/d <strong><?= date('d/m/Y') ?></strong> (Hari ini) &mdash; tidak dapat diatur maju. Khusus Shift C dini hari (00:00&ndash;06:59), gunakan tanggal hari ini agar otomatis masuk ke operasional H-1.
                    <?php endif; ?>
                  </small>
                </div>
                <div class="col-sm-4 d-flex flex-column align-items-start">
                  <?php if (!$isRegularOp): ?>
                    <button type="button"
                            class="btn btn-outline-primary btn-sm fw-bold shadow-sm d-inline-flex align-items-center gap-1"
                            id="btn-libur-panjang"
                            data-bs-toggle="modal"
                            data-bs-target="#modalLiburPanjang"
                            title="Atur jadwal Libur Panjang (otomatis mengisi Mesin Libur pada semua Startup)">
                      <i class="fas fa-calendar-times"></i>
                      <span>Libur Panjang</span>
                      <span id="lh-btn-count" class="badge bg-primary d-none">0</span>
                    </button>
                  <?php endif; ?>
                  <?php
                    $lhSummary  = $longHolidaySummary ?? ['active' => [], 'upcoming' => null];
                    $lhActive   = is_array($lhSummary['active'] ?? null) ? $lhSummary['active'] : [];
                    $lhUpcoming = $lhSummary['upcoming'] ?? null;
                    $formatLhRange = static function (array $row): string {
                        $s = date('d/m/Y', strtotime((string)$row['start_date']));
                        $e = date('d/m/Y', strtotime((string)$row['end_date']));
                        return ($s === $e) ? $s : ($s . ' - ' . $e);
                    };
                    $formatLhSetter = static function (array $row): string {
                        $emp = trim((string)($row['updated_by_empid'] ?? ''));
                        if ($emp === '') {
                            $emp = trim((string)($row['created_by_empid'] ?? ''));
                        }
                        return $emp !== '' ? $emp : '-';
                    };
                  ?>
                  <div id="long-holiday-status-note" class="<?= !$isRegularOp ? 'mt-1' : 'mt-0' ?> small">
                    <?php if (!empty($lhActive)): ?>
                      <?php foreach ($lhActive as $lhItem): ?>
                        <div class="text-primary fw-semibold" style="font-size: 0.76rem; line-height: 1.35;">
                          <i class="fas fa-calendar-check me-1"></i>Libur Panjang aktif: <?= esc($formatLhRange($lhItem)) ?> (Disetting oleh: <strong><?= esc($formatLhSetter($lhItem)) ?></strong>)
                        </div>
                      <?php endforeach; ?>
                    <?php elseif (!empty($lhUpcoming)): ?>
                      <div class="text-secondary" style="font-size: 0.76rem; line-height: 1.35;">
                        <i class="fas fa-calendar-alt text-primary me-1"></i>Jadwal Libur Panjang: <?= esc($formatLhRange($lhUpcoming)) ?> (Disetting oleh: <strong><?= esc($formatLhSetter($lhUpcoming)) ?></strong>)
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <div class="mb-3 row">
                <label for="device-txt" class="col-sm-2 col-form-label">Device</label>
                <div class="col-sm-6">
                  <select class="form-control" id="device-txt" name="device-txt" onchange="updateDevice()" required>
                    <option class="dropdown-item" value="-">choose device</option>
                    <?php
                      $userRole = strtolower((string)$session->get('role'));
                      $isAdmin  = (bool)$session->get('isadmin');

                      if ($isAdmin || !in_array($userRole, ['fl', 'sl'], true)) {
                        echo '
                          <option value="sl33">Single Laser 3.3</option>
                          <option value="sl38">Single Laser 3.8</option>
                          <option value="sl56">Single Laser 5.6</option>
                          <option value="sl90">Single Laser 9.0</option>
                          <option value="fl18">Frame Laser 1.8</option>
                        ';
                      }
                      else if ($userRole === 'fl') {
                        echo '
                          <option value="fl18">Frame Laser 1.8</option>
                        ';
                      }
                      else if ($userRole === 'sl') {
                        echo '
                          <option value="sl33">Single Laser 3.3</option>
                          <option value="sl38">Single Laser 3.8</option>
                          <option value="sl56">Single Laser 5.6</option>
                          <option value="sl90">Single Laser 9.0</option>
                        ';
                      }
                    ?>
                  </select>
                </div>
              </div>

              <div class="mb-3 row">
                <label for="process-name-txt" class="col-sm-2 col-form-label">Process</label>
                <div class="col-sm-6">
                  <select class="form-control" id="process-name-txt">
                    <option value="-">choose process</option>
                  </select>
                </div>
              </div>

              <div class="mb-3 row">
                <label for="type-process-txt" class="col-sm-2 col-form-label">Doc. Type</label>
                <div class="col-sm-6">
                  <!-- name="process-txt" tetap berisi process_code, jadi backend tidak berubah -->
                  <select class="form-control" id="process-txt" name="process-txt" required>
                    <option value="-">choose type document</option>
                  </select>
                  <!-- name="type-process-txt" tetap dikirim (production/startup/foregoing), diisi otomatis -->
                  <input type="hidden" id="type-process-txt" name="type-process-txt" value="-">
                </div>
              </div>

<!-- Model name (Select2 Dropdown + Auto-Register jika ketik model baru) -->
              <div class="mb-3 row">
                <label for="model-txt" class="col-sm-2 col-form-label">Model Name <span id="req-model" class="text-danger d-none">*</span></label>
                <div class="col-sm-6">
                  <select class="form-control" id="model-txt" name="model-txt">
                    <option value="">-- Ketik atau Pilih Model Name --</option>
                  </select>
                </div>
              </div>

              <div class="mb-3 row">
                <label for="docno" class="col-sm-2 col-form-label">Doc. No</label>
                <div class="col-sm-6">
                  <input type="text" class="form-control-plaintext" id="docno" name="docno" value="-" readonly>
                </div>
              </div>

              <button type="button" class="btn btn-lg btn-warning" data-bs-toggle="modal" data-bs-target="#myModal">
                Catatan
              </button>

              <div class="modal" id="myModal">
                <div class="modal-dialog modal-xl">
                  <div class="modal-content">
                    <div class="modal-header">
                      <h4 class="modal-title" id="catatan-modal-header">Catatan</h4>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="catatan-modal-body">
                      Modal body..
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="mb-3 row">
                <label for="lotno-txt" class="col-sm-2 col-form-label">Lot Number <span id="req-lot" class="text-danger d-none">*</span></label>
                <div class="col-sm-6">
                  <select class="form-control" id="lotno-txt" name="lotno-txt">
                    <option value="">-- Ketik atau Pilih Lot Number --</option>
                  </select>
                </div>
              </div>

              <div class="mb-3 row">
                <label for="machno-txt" class="col-sm-2 col-form-label">Machine Number <span style="color:red;">*</span></label>
                <div class="col-sm-6">
                  <select class="form-control" id="machno-txt" name="machno-txt">
                    <option value="">-- Ketik atau Pilih Machine Number --</option>
                  </select>
                </div>
              </div>

              <div class="mb-3 row">
                <label for="revisi-txt" class="col-sm-2 col-form-label">Revisi</label>
                <div class="col-sm-6">
                  <input type="text" class="form-control" id="revisi-txt" name="revisi-txt" readonly>
                </div>
              </div>

              <div class="mb-3 row">
                <label for="empid-txt" class="col-sm-2 col-form-label">Operator</label>
                <div class="col-sm-6">
                  <div class="input-group mb-1" id="empid-div1">
                    <span class="input-group-text" id="basic-addon1">Emp. ID :</span>
                    <!-- Diubah dari type="number" ke type="text" agar value "admin" tidak error -->
                    <input type="text" class="form-control" id="empid-txt" value="<?= esc($session->get('empid')) ?>" name="empid-txt" readonly required>
                  </div>
                  <div class="input-group mb-1">
                    <span class="input-group-text" id="basic-addon3">Name--:</span>
                    <input type="text" class="form-control" id="name-txt" name="name-txt" value="<?= esc($session->get('name')) ?>" readonly>
                  </div>
                  <div class="input-group mb-1">
                    <span class="input-group-text" id="basic-addon-pos">Position:</span>
                    <input type="text" class="form-control" id="position-txt" name="position-txt" value="<?= esc($session->get('positionid')) ?>" readonly>
                  </div>
                  
                  <div class="input-group mb-1 border rounded" style="border-color: #0d6efd !important; border-width: 2px !important;">
                    <span class="input-group-text text-primary font-weight-bold" id="basic-addon2" style="background-color: #f0f7ff;">Shift----:</span>
                    <select class="form-control font-weight-bold" id="shift-txt" name="shift-txt" required>
                        <option value="">Pilih Shift (Wajib)</option>
                        <option value="A" <?= $autoShift === 'A' ? 'selected' : '' ?>>A (Pagi: 07:00 - 15:40)</option>
                        <option value="B" <?= $autoShift === 'B' ? 'selected' : '' ?>>B (Sore: 15:41 - 23:20)</option>
                        <option value="C" <?= $autoShift === 'C' ? 'selected' : '' ?>>C (Malam: 23:21 - 06:59)</option>
                    </select>
                  </div>

                  <div class="input-group mb-1">
                    <span class="input-group-text" id="basic-addon3">Group--:</span>
                    <input type="text" class="form-control" id="group-txt" name="group-txt" value="<?= esc($session->get('groupid') ?? '') ?>" placeholder="Contoh: 1S2GW1" onkeyup="this.value = this.value.toUpperCase()">
                  </div>
                  <input type="hidden" name="name-operator" id="name-operator" value="<?= esc($session->get('name') ?? '') ?>">
                </div>
              </div>

              <div class="form-control alert-success invisible" id="empid-lbl" name="empid-lbl">
                <span style="color:#dc143c;text-align:justify;">Perhatian!<br>Data shift/group untuk ID karyawan di atas tidak ditemukan atau belum lengkap. Silakan isi shift &amp; group di atas secara manual, atau hubungi bagian GA/P jika jadwal Anda tidak sesuai.</span>
              </div>

            </div>

          </div>
          <?php
            if (session()->getFlashdata('message')){
              echo '<p id="msgsuccess" class="invisible">' . esc(session()->getFlashdata('message')) . '</p>';
            }else{
              echo '<p id="msgsuccess" class="invisible">Kosong</p>';
            }
          ?>
          <div id="standby-wrapper" class="card border-warning mb-3 shadow-sm" style="display: none; background: #fffdf5; border-radius: 6px;">
            <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div class="d-flex flex-wrap align-items-center gap-3">
                <div class="d-flex align-items-center">
                  <div class="form-check form-switch me-2 mb-0" style="min-height: auto;">
                    <input class="form-check-input" type="checkbox" id="is-standby" name="is_standby" value="1" style="cursor: pointer; width: 2em; height: 1.1em; margin-top: 0.15em;">
                  </div>
                  <label for="is-standby" class="form-check-label fw-bold text-dark mb-0 small" style="cursor: pointer;">
                    <i class="fas fa-power-off text-warning me-1"></i> Mesin Stand By
                  </label>
                </div>

                <div class="vr d-none d-sm-inline-block" style="height: 20px; opacity: 0.25;"></div>

                <div class="d-flex align-items-center">
                  <div class="form-check form-switch me-2 mb-0" style="min-height: auto;">
                    <input class="form-check-input" type="checkbox" id="is-libur" name="is_libur" value="1" style="cursor: pointer; width: 2em; height: 1.1em; margin-top: 0.15em;">
                  </div>
                  <label for="is-libur" class="form-check-label fw-bold text-dark mb-0 small" style="cursor: pointer;">
                    <i class="fas fa-calendar-times text-primary me-1"></i> Mesin Libur
                  </label>
                </div>

                <span class="text-muted d-none d-md-inline" style="font-size: 0.78rem;">
                  (Parameter otomatis "-", Note otomatis terisi &amp; dapat ditambah keterangan)
                </span>
              </div>
              <div class="d-flex align-items-center gap-2">
                <div id="standby-badge" class="badge bg-warning text-dark px-2 py-1 fw-bold shadow-sm" style="display: none; font-size: 0.75rem;">
                  <i class="fas fa-pause-circle me-1"></i> STAND BY AKTIF
                </div>
                <div id="libur-badge" class="badge bg-primary text-white px-2 py-1 fw-bold shadow-sm" style="display: none; font-size: 0.75rem;">
                  <i class="fas fa-calendar-times me-1"></i> HARI LIBUR AKTIF
                </div>
              </div>
            </div>
          </div>

          <div id="form-input" class="">

          </div>
          <div class="d-flex justify-content-center mt-3">
            <button type="submit" class="btn btn-lg btn-primary btn-block mx-auto" id="submit" onclick="return checkSubmit();">Submit</button>
          </div>

        </div>
      </div>
    </div>
  </form>

  <?php if (!$isRegularOp): ?>
  <!-- Modal Pengaturan Libur Panjang (terpisah di luar #form-action agar tidak nested form) -->
  <div class="modal fade" id="modalLiburPanjang" tabindex="-1" aria-labelledby="modalLiburPanjangLabel" aria-hidden="true" style="z-index: 100060;">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content border-0 shadow">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title fw-bold" id="modalLiburPanjangLabel">
            <i class="fas fa-calendar-times me-2"></i>Pengaturan Libur Panjang (Startup)
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div id="lh-modal-alert" class="alert d-none py-2 small" role="alert"></div>

          <div class="card border-primary-subtle bg-light mb-3">
            <div class="card-body py-3">
              <h6 class="fw-bold text-primary mb-2" id="lh-form-title">
                <i class="fas fa-plus-circle me-1"></i>Tambah Jadwal Libur Panjang
              </h6>
              <form id="form-long-holiday" novalidate>
                <input type="hidden" id="lh-id" value="">
                <div class="row g-2 align-items-end">
                  <div class="col-md-4">
                    <label for="lh-start-date" class="form-label small fw-bold mb-1">Tanggal Mulai <span class="text-danger">*</span></label>
                    <input type="date" class="form-control form-control-sm" id="lh-start-date" required>
                  </div>
                  <div class="col-md-4">
                    <label for="lh-end-date" class="form-label small fw-bold mb-1">Tanggal Selesai <span class="text-danger">*</span></label>
                    <input type="date" class="form-control form-control-sm" id="lh-end-date" required>
                  </div>
                  <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm fw-bold flex-grow-1" id="lh-btn-submit">
                      <i class="fas fa-save me-1"></i>Simpan Jadwal
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm d-none" id="lh-btn-cancel-edit">
                      Batal
                    </button>
                  </div>
                </div>
                <div class="form-text text-muted mt-2" style="font-size: 0.78rem;">
                  <i class="fas fa-info-circle text-primary me-1"></i>
                  Keterangan default: <strong>Hari libur</strong> &bull; Berlaku global untuk semua proses <strong>Startup</strong> yang memiliki Machine Number. Jika di rentang tanggal ini ada operator tetap submit, data libur tanggal tersebut otomatis digantikan oleh data submit terbaru.
                </div>
              </form>
            </div>
          </div>

          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="fw-bold text-dark m-0">
              <i class="fas fa-list-alt me-1 text-primary"></i>Daftar Jadwal Libur Panjang
            </h6>
            <span class="small text-muted" id="lh-total-label">Memuat...</span>
          </div>

          <style>
            #lh-category-tabs .nav-link {
              color: #495057;
              background-color: #f8f9fa;
              border-color: #dee2e6 #dee2e6 transparent;
              font-size: 0.82rem;
              transition: background-color 0.15s ease;
            }
            #lh-category-tabs .nav-link:hover {
              background-color: #eef2f7;
              color: #0d6efd;
            }
            #lh-category-tabs .nav-link.active {
              color: #0d6efd;
              background-color: #ffffff;
              border-top: 2px solid #0d6efd;
              border-left-color: #dee2e6;
              border-right-color: #dee2e6;
              border-bottom-color: #ffffff;
            }
          </style>

          <ul class="nav nav-tabs nav-fill mb-2" id="lh-category-tabs" role="tablist">
            <li class="nav-item" role="presentation">
              <button type="button" class="nav-link fw-semibold lh-tab-btn active" data-lh-tab="active" role="tab" aria-selected="true">
                <i class="fas fa-calendar-check text-success me-1"></i>Sedang Berlangsung
                <span class="badge rounded-pill bg-secondary bg-opacity-50 ms-1" id="lh-tab-count-active">0</span>
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button type="button" class="nav-link fw-semibold lh-tab-btn" data-lh-tab="upcoming" role="tab" aria-selected="false">
                <i class="fas fa-clock text-info me-1"></i>Akan Datang
                <span class="badge rounded-pill bg-secondary bg-opacity-50 ms-1" id="lh-tab-count-upcoming">0</span>
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button type="button" class="nav-link fw-semibold lh-tab-btn" data-lh-tab="past" role="tab" aria-selected="false">
                <i class="fas fa-history text-secondary me-1"></i>Selesai
                <span class="badge rounded-pill bg-secondary bg-opacity-50 ms-1" id="lh-tab-count-past">0</span>
              </button>
            </li>
            <li class="nav-item" role="presentation">
              <button type="button" class="nav-link fw-semibold lh-tab-btn" data-lh-tab="all" role="tab" aria-selected="false">
                <i class="fas fa-list text-dark me-1"></i>Semua
                <span class="badge rounded-pill bg-secondary bg-opacity-50 ms-1" id="lh-tab-count-all">0</span>
              </button>
            </li>
          </ul>

          <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover align-middle mb-0" style="width: 100% !important; table-layout: auto;">
              <thead class="table-light text-center small">
                <tr>
                  <th style="width: 45px;">No</th>
                  <th>Rentang Tanggal &amp; Status</th>
                  <th style="width: 110px;">Note</th>
                  <th>Disetting Oleh</th>
                  <th style="width: 120px;">Aksi</th>
                </tr>
              </thead>
              <tbody id="lh-table-body" class="small">
                <tr>
                  <td colspan="5" class="text-center text-muted py-3">Memuat daftar jadwal...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

</main>
<script>
var registeredMachinesMap = {};
var IS_ADMIN_USER = <?= $isAdmin ? 'true' : 'false' ?>;
var DATE_BOUNDS_STATE = {
    min: "<?= $yesterday ?>",
    max: "<?= $today ?>",
    epochAtSyncMs: <?= time() * 1000 ?>,
    perfAtSyncMs: (typeof performance !== 'undefined' && performance.now) ? performance.now() : 0
};

function formatJakartaYmd(epochMs) {
    var d = new Date(epochMs + (7 * 3600 * 1000));
    var y = d.getUTCFullYear();
    var m = String(d.getUTCMonth() + 1).padStart(2, '0');
    var day = String(d.getUTCDate()).padStart(2, '0');
    return y + '-' + m + '-' + day;
}

function formatDmy(ymd) {
    if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return ymd || '-';
    var p = ymd.split('-');
    return p[2] + '/' + p[1] + '/' + p[0];
}

function getAllowedDateBounds() {
    var nowPerf = (typeof performance !== 'undefined' && performance.now) ? performance.now() : 0;
    var elapsed = Math.max(0, nowPerf - DATE_BOUNDS_STATE.perfAtSyncMs);
    var curServerEpoch = DATE_BOUNDS_STATE.epochAtSyncMs + elapsed;
    return {
        min: formatJakartaYmd(curServerEpoch - (24 * 3600 * 1000)),
        max: formatJakartaYmd(curServerEpoch)
    };
}

function syncServerDateBounds(updateDefaultIfUnchanged) {
    $.ajax({
        url: "<?= base_url('input/server-date') ?>",
        type: "GET",
        dataType: "json",
        cache: false
    }).done(function(res) {
        if (!res || !res.today || !res.yesterday) return;
        var prevMax = DATE_BOUNDS_STATE.max;
        DATE_BOUNDS_STATE.min = res.yesterday;
        DATE_BOUNDS_STATE.max = res.today;
        if (typeof res.epoch_ms === 'number' && res.epoch_ms > 0) {
            DATE_BOUNDS_STATE.epochAtSyncMs = res.epoch_ms;
            DATE_BOUNDS_STATE.perfAtSyncMs = (typeof performance !== 'undefined' && performance.now) ? performance.now() : 0;
        }
        var $dateEl = $('#date');
        if (!IS_ADMIN_USER && $dateEl.length) {
            $dateEl.attr('min', res.yesterday).attr('max', res.today);
            $dateEl.attr('data-min-date', res.yesterday).attr('data-max-date', res.today);
            var curVal = $.trim($dateEl.val() || '');
            if (updateDefaultIfUnchanged && curVal === prevMax && res.today !== prevMax) {
                $dateEl.val(res.today);
            } else if (curVal && (curVal > res.today || curVal < res.yesterday)) {
                $dateEl.val(res.today);
            }
        }
    });
}

function enforceInputDateBounds(showAlert) {
    if (IS_ADMIN_USER) return true;
    var $dateEl = $('#date');
    if (!$dateEl.length) return true;

    var bounds = getAllowedDateBounds();
    $dateEl.attr('min', bounds.min).attr('max', bounds.max);
    $dateEl.attr('data-min-date', bounds.min).attr('data-max-date', bounds.max);

    var val = $.trim($dateEl.val() || '');
    if (!val || !/^\d{4}-\d{2}-\d{2}$/.test(val)) {
        $dateEl.val(bounds.max);
        if (showAlert) {
            alert('GAGAL: Tanggal input tidak valid. Tanggal dikembalikan ke hari ini (' + formatDmy(bounds.max) + ').');
        }
        return false;
    }

    if (val > bounds.max) {
        $dateEl.val(bounds.max);
        if (showAlert) {
            alert('GAGAL: Tanggal input tidak boleh diatur maju dari hari ini (' + formatDmy(bounds.max) + ').\nTanggal dikembalikan ke hari ini.');
        }
        return false;
    }

    if (val < bounds.min) {
        $dateEl.val(bounds.max);
        if (showAlert) {
            alert('GAGAL: Tanggal input hanya boleh mundur maksimal H-1 (' + formatDmy(bounds.min) + ') s/d hari ini (' + formatDmy(bounds.max) + ').\nTanggal dikembalikan ke hari ini.');
        }
        return false;
    }

    return true;
}

$(document).ready(function()
{
    $('#date').on('change blur', function() {
        enforceInputDateBounds(true);
    });
    $('#form-action').on('submit', function(e) {
        if (!enforceInputDateBounds(true)) {
            e.preventDefault();
            return false;
        }
    });
    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) syncServerDateBounds(true);
    });
    window.addEventListener('focus', function() {
        syncServerDateBounds(true);
    });
    window.addEventListener('pageshow', function(e) {
        if (e.persisted) syncServerDateBounds(true);
    });
    $('#machno-txt').select2({
        placeholder: "-- Ketik atau Pilih Machine Number --",
        allowClear: true,
        tags: true,
        width: '100%',
        createTag: function (params) {
            var term = $.trim(params.term || '').replace(/\s+/g, ' ').toUpperCase();
            if (term === '' || term === '-' || registeredMachinesMap[term]) return null;
            return {
                id: term,
                text: term,
                newTag: true
            };
        },
        templateResult: function (data) {
            if (data.newTag) {
                return data.text + ' (+ Daftarkan Mesin Baru)';
            }
            return data.text;
        }
    });

    $('#machno-txt').on('select2:select', function(e) {
        var data = e.params ? e.params.data : null;
        if (!data || !data.newTag) {
            return;
        }

        var newMach = $.trim(data.id || '').replace(/\s+/g, ' ').toUpperCase();
        var processCode = $('#process-txt').val();

        if (!processCode || processCode === '-' || processCode === 'null') {
            alert('Pilih Device, Process, dan Doc. Type terlebih dahulu sebelum mendaftarkan Machine Number baru!');
            $('#machno-txt option').filter(function() { return $(this).val() === newMach && !registeredMachinesMap[newMach]; }).remove();
            $('#machno-txt').val('').trigger('change');
            return;
        }

        if (!confirm("Mesin '" + newMach + "' belum terdaftar untuk proses ini.\nYakin ingin mendaftarkan sebagai Machine Number baru?")) {
            $('#machno-txt option').filter(function() { return $(this).val() === newMach && !registeredMachinesMap[newMach]; }).remove();
            $('#machno-txt').val('').trigger('change');
            return;
        }

        var postData = {
            process_code: processCode,
            machine_name: newMach
        };
        var $csrfInp = $('#form-action input[name="<?= csrf_token() ?>"]');
        if ($csrfInp.length) {
            postData[$csrfInp.attr('name')] = $csrfInp.val();
        }

        $.post("<?= base_url('machine/auto-register') ?>", postData, function(res) {
            if (res && (res.status === 'registered' || res.status === 'exists')) {
                registeredMachinesMap[newMach] = true;
                data.newTag = false;
            } else {
                alert((res && res.message) ? res.message : 'Gagal mendaftarkan Machine Number baru.');
                $('#machno-txt option').filter(function() { return $(this).val() === newMach; }).remove();
                $('#machno-txt').val('').trigger('change');
            }
        }, 'json').fail(function(xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal mendaftarkan Machine Number baru.';
            alert(msg);
            $('#machno-txt option').filter(function() { return $(this).val() === newMach; }).remove();
            $('#machno-txt').val('').trigger('change');
        });
    });

    $('#lotno-txt').select2({
        placeholder: "-- Ketik atau Pilih Lot Number --",
        allowClear: true,
        tags: true,
        width: '100%',
        ajax: {
            url: "<?= base_url('lot/list') ?>",
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    device: $('#device-txt').val() || '',
                    process: $('#process-txt').val() || '',
                    q: params.term || ''
                };
            },
            processResults: function (data) {
                return {
                    results: (data && Array.isArray(data.results)) ? data.results : []
                };
            },
            cache: false
        },
        createTag: function (params) {
            var term = $.trim(params.term || '').toUpperCase();
            if (term === '' || term === '-') return null;
            return {
                id: term,
                text: term,
                newTag: true
            };
        },
        templateResult: function (data) {
            if (data.newTag) {
                return data.text + ' (Lot Baru)';
            }
            return data.text;
        }
    });

    $('#lotno-txt').on('select2:select', function(e) {
        var selectedLot = $.trim($(this).val() || '').toUpperCase();
        var deviceVal   = $('#device-txt').val() || '';
        var processCode = $('#process-txt').val() || '';

        if (selectedLot && selectedLot !== '-') {
            var postData = {
                device: (deviceVal && deviceVal !== '-') ? deviceVal : '',
                process_code: (processCode && processCode !== '-') ? processCode : '',
                lot_number: selectedLot
            };
            var $csrfInp = $('#form-action input[name="<?= csrf_token() ?>"]');
            if ($csrfInp.length) {
                postData[$csrfInp.attr('name')] = $csrfInp.val();
            }

            $.post("<?= base_url('lot/auto-register') ?>", postData, function() {}, 'json');
        }
    });

    $('#device-txt').change(updateDevice);
    updateDevice();
    $('#submit').hide();
    var flashMsg = $.trim($('#msgsuccess').text());
    if(flashMsg && flashMsg !== "Kosong"){
        alert(flashMsg);
    }

    $('#process-name-txt').change(fillDocType);

    $('#process-txt').change(function()
    {
        $('#type-process-txt').val($(this).find('option:selected').data('type') || '-');
        updateInput();
        updateDocNo();
        updateMachine();
        updateModelList();
    });

    if (!$('#shift-txt').val()) {
        $('#shift-txt').val(getAutoShift()).trigger('change');
    }
    empAuto('#empid-txt','#shift-txt','#group-txt','#name-txt','empid-lbl');

    // Aktifkan Select2 pada Model Name (Bisa pilih dari daftar ATAU ketik model baru untuk Auto-Register)
    $('#model-txt').select2({
        placeholder: "-- Ketik atau Pilih Model Name --",
        allowClear: true,
        tags: true,
        width: '100%',
        createTag: function (params) {
            var term = $.trim(params.term).toUpperCase();
            if (term === '') return null;
            return {
                id: term,
                text: term,
                newTag: true
            };
        }
    });

    // Saat Operator memilih atau mengetik Model Name
    $('#model-txt').on('change', function() {
        var selectedModel = $(this).val();
        var processCode   = $('#process-txt').val();
        if (selectedModel && processCode && processCode !== '-') {
            // Auto-Register ke database jika model belum terdaftar + terapkan standar model
            $.post("<?= base_url('model/auto-register') ?>", {
                process_code: processCode,
                model_name: selectedModel
            }, function(res) {
                var stds = (res && res.data && res.data.standards) ? res.data.standards : null;
                applyDynamicModelStandards(stds, selectedModel);
            }, 'json');
        } else {
            applyDynamicModelStandards(null, '');
        }
    });
});

function applyDynamicModelStandards(stds, modelName, customContainer) {
    window.activeModelStandards = stds;
    var container = customContainer || document.getElementById($('#process-txt').val()) || document.getElementById('form-input') || document.body;

    function resolveStd(el) {
        if (!stds || typeof stds !== 'object') return null;
        var colDb     = (el.getAttribute('data-col-db') || el.id || '').trim().toLowerCase();
        var baseCol   = (el.getAttribute('data-base-col') || '').trim().toLowerCase();
        var colName   = (el.getAttribute('data-col-name') || '').trim();
        var gridPos   = (el.getAttribute('data-grid-pos') || '').trim();
        var paramName = (el.getAttribute('data-param-name') || '').trim();
        var ancList   = [];
        var ancRaw    = el.getAttribute('data-ancestor-names') || '';
        if (ancRaw) {
            try {
                var parsedAnc = JSON.parse(ancRaw);
                if (Array.isArray(parsedAnc)) {
                    ancList = parsedAnc.map(function(s) { return String(s || '').trim(); }).filter(Boolean);
                }
            } catch (e) {}
        }

        var keys = Object.keys(stds);

        // 1. Target Kolom Spesifik
        for (var i = 0; i < keys.length; i++) {
            var k = keys[i], c = stds[k];
            if (!c || typeof c !== 'object') continue;
            var t = String(c.target_type || '').toLowerCase();
            if (t === 'column' || k.indexOf('col:') === 0) {
                var targetCol = String(c.col || k.replace(/^col:/, '')).trim().toLowerCase();
                if (targetCol && (colDb === targetCol || baseCol === targetCol)) return c;
            }
        }

        // 2. Target Grup Parameter
        for (var j = 0; j < keys.length; j++) {
            var kg = keys[j], cg = stds[kg];
            if (!cg || typeof cg !== 'object') continue;
            var tg = String(cg.target_type || '').toLowerCase();
            if (tg === 'group' || kg.indexOf('grp:') === 0) {
                var gName = String(cg.group_name || cg.label || kg.replace(/^grp:/, '')).trim();
                var gPath = String(cg.label || '').trim();
                var ancPath = ancList.join(' ➔ ');
                var matchByAnc = (gName && ancList.indexOf(gName) !== -1) || (gPath && (ancPath === gPath || ancPath.indexOf(gPath + ' ➔ ') === 0));
                var matchByCol = Array.isArray(cg.cols) && cg.cols.some(function(cc) {
                    var cl = String(cc || '').trim().toLowerCase();
                    return cl && (colDb === cl || baseCol === cl);
                });
                if (matchByAnc || matchByCol) return cg;
            }
        }

        // 3. Target Baris Matriks 2D eksplisit
        for (var m = 0; m < keys.length; m++) {
            var kr = keys[m], cr = stds[kr];
            if (!cr || typeof cr !== 'object') continue;
            var tr = String(cr.target_type || '').toLowerCase();
            if (tr === 'grid_row' || kr.indexOf('grid:') === 0) {
                var targetPos = String(cr.grid_pos || kr.replace(/^grid:/, '')).trim();
                if (targetPos && gridPos && gridPos === targetPos) return cr;
            }
        }

        // 4. Mode Legacy
        for (var n = 0; n < keys.length; n++) {
            var kl = keys[n], cl = stds[kl];
            if (!cl || typeof cl !== 'object') continue;
            if (cl.target_type || kl.indexOf('col:') === 0 || kl.indexOf('grp:') === 0 || kl.indexOf('grid:') === 0) continue;
            if (
                (colName && (colName === kl || colName.indexOf(kl) === 0 || kl.indexOf(colName) === 0)) ||
                (gridPos && (gridPos === kl || gridPos.indexOf(kl) === 0 || kl.indexOf(gridPos) === 0)) ||
                (paramName && (paramName === kl || paramName.indexOf(kl) === 0 || kl.indexOf(paramName) === 0))
            ) {
                return cl;
            }
        }
        return null;
    }

    $(container).find('.dyn-number-input').each(function() {
        var el = this;
        var cfg = resolveStd(el);
        var stdLabelEl = el.parentNode ? el.parentNode.querySelector('.dyn-std-label') : null;
        var origRo = (el.getAttribute('data-orig-readonly') === '1');
        var wasModelLocked = (el.getAttribute('data-model-locked') === '1');

        if (cfg) {
            var isAct = (cfg.active === undefined || parseInt(cfg.active) === 1);
            if (!isAct) {
                el.setAttribute('data-model-locked', '1');
                el.setAttribute('type', 'text');
                el.value = '-';
                el.readOnly = true;
                el.removeAttribute('required');
                el.style.backgroundColor = '#e9ecef';
                el.dataset.hasError = "0";
                if (stdLabelEl) {
                    stdLabelEl.className = 'dyn-std-label badge bg-secondary d-block mt-1';
                    stdLabelEl.textContent = (modelName ? modelName + ': ' : '') + 'Tidak Diukur';
                }
            } else {
                if (wasModelLocked) {
                    el.removeAttribute('data-model-locked');
                    el.setAttribute('type', 'number');
                    if (el.value === '-') el.value = '';
                    el.readOnly = origRo;
                    el.style.backgroundColor = origRo ? '#e9ecef' : '';
                    if (!origRo && el.getAttribute('data-is-required') === '1') {
                        el.setAttribute('required', 'required');
                    }
                } else if (!origRo) {
                    el.readOnly = false;
                    el.style.backgroundColor = '';
                }
                if (cfg.min !== '' && cfg.min !== null && cfg.min !== undefined) {
                    el.setAttribute('data-min', cfg.min);
                } else {
                    el.removeAttribute('data-min');
                }
                if (cfg.max !== '' && cfg.max !== null && cfg.max !== undefined) {
                    el.setAttribute('data-max', cfg.max);
                } else {
                    el.removeAttribute('data-max');
                }

                var minLbl = (cfg.min !== '' && cfg.min !== null && cfg.min !== undefined) ? cfg.min : '-∞';
                var maxLbl = (cfg.max !== '' && cfg.max !== null && cfg.max !== undefined) ? cfg.max : '∞';
                if (stdLabelEl) {
                    stdLabelEl.className = 'dyn-std-label text-primary fw-semibold d-block mt-1';
                    stdLabelEl.style.fontSize = '10px';
                    stdLabelEl.textContent = ((cfg.min !== '' && cfg.min !== null && cfg.min !== undefined) || (cfg.max !== '' && cfg.max !== null && cfg.max !== undefined))
                        ? ('Std: ' + minLbl + ' ~ ' + maxLbl)
                        : '';
                }
            }
        } else {
            if (wasModelLocked) {
                el.removeAttribute('data-model-locked');
                el.setAttribute('type', 'number');
                if (el.value === '-') el.value = '';
                el.readOnly = origRo;
                el.style.backgroundColor = origRo ? '#e9ecef' : '';
                if (!origRo && el.getAttribute('data-is-required') === '1') {
                    el.setAttribute('required', 'required');
                }
            }
            var origMin = el.getAttribute('data-orig-min');
            var origMax = el.getAttribute('data-orig-max');
            if (origMin !== null && origMin !== '') el.setAttribute('data-min', origMin); else el.removeAttribute('data-min');
            if (origMax !== null && origMax !== '') el.setAttribute('data-max', origMax); else el.removeAttribute('data-max');
            if (stdLabelEl) {
                var defMin = (origMin !== null && origMin !== '') ? origMin : '-∞';
                var defMax = (origMax !== null && origMax !== '') ? origMax : '∞';
                stdLabelEl.className = 'dyn-std-label text-muted d-block mt-1';
                stdLabelEl.style.fontSize = '10px';
                stdLabelEl.textContent = ((origMin !== null && origMin !== '') || (origMax !== null && origMax !== '')) ? ('Std: ' + defMin + ' ~ ' + defMax) : '';
            }
        }

        if (typeof window.checkInputMinMax === 'function') {
            window.checkInputMinMax(el, false);
        }
    });
}

function checkSubmit() {
    if (!enforceInputDateBounds(true)) {
        $('#date').focus();
        return false;
    }

    var machno = $('#machno-txt').val();
    if (!machno || machno === "") {
        alert("GAGAL: Machine Number WAJIB dipilih atau diisi sebelum Submit!");
        return false;
    }

    var docType = $('#type-process-txt').val();
    if(docType === 'production' || docType === 'foregoing') {
        if(!$.trim($('#model-txt').val())) {
            alert("GAGAL: Model Name WAJIB diisi untuk tipe dokumen " + (docType === 'production' ? 'Production' : 'Foregoing') + "!");
            $('#model-txt').focus();
            return false;
        }
        if(!$.trim($('#lotno-txt').val())) {
            alert("GAGAL: Lot Number WAJIB diisi untuk tipe dokumen " + (docType === 'production' ? 'Production' : 'Foregoing') + "!");
            $('#lotno-txt').focus();
            return false;
        }
    }

    var specialMode = getActiveSpecialMode();
    if (specialMode) {
        var $noteInput = findNoteInput();
        if ($noteInput && (!$.trim($noteInput.val()) || $.trim($noteInput.val()) === '-')) {
            var modeLabel = (specialMode === 'libur') ? 'HARI LIBUR' : 'STAND BY';
            alert("GAGAL: Mesin dalam status " + modeLabel + ".\nKolom Catatan/Note WAJIB diisi keterangan!");
            $noteInput.focus();
            return false;
        }
        applySpecialMachineMode(specialMode);
    }

    $('input[id$="_val"]').each(function() {
        var baseId = this.id.replace(/_val$/, '');
        if (typeof combineData === 'function') {
            combineData(baseId);
        }
    });

    $('#form-input input[name="machno-txt"]').remove();
    if (!$('#shift-txt').val()) {
        $('#shift-txt').val(getAutoShift());
    }
    return confirm('Apakah kamu yakin data Shift Karyawan & Tanggal Input sudah BENAR?');
}

function getAutoShift() {
    var now = new Date();
    var h = String(now.getHours()).padStart(2, '0');
    var m = String(now.getMinutes()).padStart(2, '0');
    var hi = h + ':' + m;

    if (hi >= '07:00' && hi <= '15:40') {
        return 'A';
    }
    if (hi >= '15:41' && hi <= '23:20') {
        return 'B';
    }
    return 'C';
}
function empAuto(empIdTag, shiftTag, groupTag, nameTag, empIdlTag) {
    var empid = $.trim($(empIdTag).val());
    if (!empid) return;

    var warn = $('#' + empIdlTag);

    if (!$(shiftTag).val()) {
        $(shiftTag).val(getAutoShift());
    }

    $.getJSON("<?= base_url('home/ajaxAutofill') ?>", { 'empid-txt': empid })
        .done(function (d) {
            if (d.found) {
                if (!$(shiftTag).val()) {
                    var sh = d.shift || d.acc || '';
                    if (sh === '1') sh = 'A';
                    else if (sh === '2') sh = 'B';
                    else if (sh === '3') sh = 'C';
                    $(shiftTag).val(sh || getAutoShift()).trigger('change');
                }
                if (d.groupid && !$(groupTag).val()) $(groupTag).val(d.groupid);
                if (d.name && (!$(nameTag).val() || $(nameTag).val() === '-')) {
                    $(nameTag).val(d.name);
                }
                if (d.name) {
                    $('#name-operator').val(d.name);
                }
                var posVal = d.positionid || d.position || d.positionname || '';
                if (posVal && (!$('#position-txt').val() || $('#position-txt').val() === '-')) {
                    $('#position-txt').val(posVal);
                }

                if ($(shiftTag).val() && $(groupTag).val()) {
                    warn.removeClass('visible').addClass('invisible');
                } else {
                    warn.removeClass('invisible').addClass('visible');
                }
            } else {
                warn.removeClass('invisible').addClass('visible');
            }
        })
        .fail(function (xhr) {
            warn.removeClass('invisible').addClass('visible');
        });
}

var processRows = [];
var TYPE_ORDER = {production: 1, startup: 2, foregoing: 3};
var TYPE_LABEL = {production: 'Production', startup: 'Startup', foregoing: 'Foregoing'};

// "LD Die Bonding 1 Type GH16PSeries" -> base "LD Die Bonding 1", variant "Type GH16PSeries"
function splitName(name) {
    name = $.trim(name || '');
    var i = name.indexOf(' Type ');
    if (i === -1) return { base: name, variant: '' };
    return { base: $.trim(name.substring(0, i)), variant: $.trim(name.substring(i + 1)) };
}

// "SL-D2-002-04" -> "SL-D2-002" (revisi dibuang); docno tanpa revisi dibiarkan
function stripRevision(docno) {
    var p = (docno || '').split('-');
    return p.length >= 4 ? p.slice(0, -1).join('-') : (docno || '');
}

function updateDevice() {
    var device = $('#device-txt').val();
    processRows = [];
    $('#lotno-txt').val(null).trigger('change');
    if (device === '-') {
        populateProcessName();
        return;
    }

    $.ajax({
        url: "<?= base_url('process/list') ?>?device=" + encodeURIComponent(device),
        dataType: 'JSON',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(data) {
            processRows = data || [];
            populateProcessName();
        },
        error: function(xhr) {
            if (xhr.responseText) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data) { processRows = data; populateProcessName(); return; }
                } catch (e) {}
            }
            processRows = [];
            populateProcessName();
        }
    });
}

// Dropdown Process: nama proses unik (tanpa variasi "Type ...") untuk device terpilih
function populateProcessName() {
    var $sel = $('#process-name-txt').empty();
    var names = [];
    $.each(processRows, function(i, r) {
        var base = splitName(r.process_name || r.name).base;
        if (base && names.indexOf(base) === -1) names.push(base);
    });
    names.sort();

    if (names.length === 0) {
        $sel.append(new Option($('#device-txt').val() === '-' ? 'choose process' : '-- Data Kosong --', '-'));
    } else {
        $sel.append(new Option('choose process', '-'));
        $.each(names, function(i, n) { $sel.append(new Option(n, n)); });
    }
}

function fillDocType() {
    var chosen = $('#process-name-txt').val();
    var $sel = $('#process-txt').empty();
    $sel.append(new Option('choose type document', '-'));

    if (chosen && chosen !== '-') {
        var rows = $.grep(processRows, function(r) {
            return splitName(r.process_name || r.name).base === chosen;
        });
        rows.sort(function(a, b) {
            var ta = TYPE_ORDER[a.type] || 9, tb = TYPE_ORDER[b.type] || 9;
            if (ta !== tb) return ta - tb;
            return String(a.docno).localeCompare(String(b.docno));
        });
        $.each(rows, function(i, r) {
            var variant = splitName(r.process_name || r.name).variant;
            var label = stripRevision(r.docno) + ' (' + (TYPE_LABEL[r.type] || r.type) + ')' + (variant ? ' - ' + variant : '');
            var opt = new Option(label, r.process_code);
            $(opt).attr('data-type', r.type)
                  .attr('data-docno', r.docno)
                  .attr('data-name', r.process_name || r.name);
            $sel.append(opt);
        });
    }
    updateDocNo();
    updateInput();
    updateMachine();
    updateModelList();
    $sel.trigger('change');
}

function updateMachine() {
    var processCode = document.getElementById("process-txt").value;
    var machineSelect = $('#machno-txt');

    machineSelect.empty().append('<option value="">-- Ketik atau Pilih Machine Number --</option>');

    if(!processCode || processCode === '-' || processCode === 'null'){
        machineSelect.trigger('change');
        return;
    }

    $.ajax({
        url: "<?= base_url('machine/list') ?>?process=" + processCode,
        dataType: 'JSON',
        success: function(data) {
            populateMachine(data, machineSelect);
        },
        error: function(xhr) {
            if(xhr.responseText) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if(data) { populateMachine(data, machineSelect); return; }
                } catch(e) {}
            }
            machineSelect.empty().append('<option value="">-- Terjadi Kesalahan --</option>');
            machineSelect.trigger('change');
        }
    });
}

function populateMachine(data, machineSelect) {
    registeredMachinesMap = {};
    if(data && data.length > 0) {
        for (let i = 0; i < data.length; i++) {
            var mName = String(data[i].machine_name || '').trim();
            if (!mName) continue;
            registeredMachinesMap[mName.toUpperCase()] = true;
            var newOption = new Option(mName, mName, false, false);
            machineSelect.append(newOption);
        }
        // Jika proses ini hanya memiliki 1 mesin terdaftar, pilih otomatis agar status Estafet harian langsung termuat!
        if (data.length === 1) {
            machineSelect.val(data[0].machine_name);
        }
    } else {
         machineSelect.empty().append('<option value="">-- Mesin Belum Didaftarkan (Ketik untuk Tambah Baru) --</option>');
    }
    machineSelect.trigger('change');
}

// FUNGSI UPDATE MODEL LIST PER PROCESS (TERHUBUNG KE MASTER MODEL & AUTO-REGISTER)
function updateModelList() {
    var processCode = document.getElementById("process-txt") ? document.getElementById("process-txt").value : '';
    var typeProcess = $('#process-txt option:selected').data('type') || '';
    var modelSelect = $('#model-txt');

    modelSelect.empty().append('<option value="">-- Ketik atau Pilih Model Name --</option>');

    if (!processCode || processCode === '-' || processCode === 'null') {
        modelSelect.val('').trigger('change');
        return;
    }

    $.ajax({
        url: "<?= base_url('model/list') ?>?process=" + encodeURIComponent(processCode) + "&type=" + encodeURIComponent(typeProcess),
        dataType: 'JSON',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(data) {
            if (data && data.length > 0) {
                for (let i = 0; i < data.length; i++) {
                    var mName = data[i].model_name;
                    modelSelect.append(new Option(mName, mName, false, false));
                }
            }
            modelSelect.val('').trigger('change');
        },
        error: function(xhr) {
            console.error("Gagal memuat Model List:", xhr.responseText);
            modelSelect.val('').trigger('change');
        }
    });
}
function updateInput() {
    let typeProcess, device, process;
    process = document.getElementById("process-txt").value;

    if (!process || process === 'null' || process === '-') {
        $('#submit').hide();
        $('#standby-wrapper').hide();
        $('#is-standby, #is-libur').prop('checked', false);
        $('#standby-badge, #libur-badge').hide();
        form_input.innerHTML = "";
        document.getElementById('revisi-txt').value = "";
        
        $('#req-model, #req-lot').addClass('d-none');
        document.getElementById('model-txt').required = false;
        document.getElementById('lotno-txt').required = false;
        return;
    }

    device = process.split("-")[0];
    let revField = document.getElementById('revisi-txt');
    let selectedDocType = $('#type-process-txt').val();

    if (selectedDocType === 'production' || process.split("-")[1] == 'p') {
        document.getElementById('model-txt').disabled = false;
        document.getElementById('model-txt').required = true;
        document.getElementById('lotno-txt').disabled = false;
        document.getElementById('lotno-txt').required = true;
        $('#req-model, #req-lot').removeClass('d-none');
        
        typeProcess="production";
        $('#standby-wrapper').hide();
        $('#is-standby, #is-libur').prop('checked', false);
        $('#standby-badge, #libur-badge').hide();
    }
    else if(process.split("-")[1] == 'f'){
        document.getElementById('model-txt').disabled = false;
        document.getElementById('model-txt').required = true;
        document.getElementById('lotno-txt').disabled = false;
        document.getElementById('lotno-txt').required = true;
        $('#req-model, #req-lot').removeClass('d-none');
        
        typeProcess="foregoing";
        $('#standby-wrapper').hide();
        $('#is-standby, #is-libur').prop('checked', false);
        $('#standby-badge, #libur-badge').hide();
    }
    else{
        document.getElementById('model-txt').disabled = true;
        document.getElementById('model-txt').required = false;
        document.getElementById('lotno-txt').disabled = true;
        document.getElementById('lotno-txt').required = false;
        $('#lotno-txt').val(null).trigger('change');
        $('#req-model, #req-lot').addClass('d-none');
        
        typeProcess="startup";
        $('#standby-wrapper').slideDown();
    }

document.getElementById("form-action").action = "<?= rtrim(base_url(), '/') ?>/" + typeProcess;

    let cnt_error = document.getElementById("cnt-error-input");
    let submit_button = document.getElementById("submit");
    submit_button.disabled = false;
    cnt_error.value = 0;

    updateSetting(process);

    // 1. Panggil Endpoint Dynamic Form Builder terlebih dahulu!
    $.ajax({
        url: "<?= base_url('form-builder/render-input') ?>",
        type: "GET",
        data: {
            device: device,
            process: process,
            doc_type: typeProcess
        },
        dataType: "JSON",
        success: function(res) {
            if (res && res.status === 'success' && res.html) {
                $('#form-input').html(res.html);
                $('#submit').show();
                if (revField) {
                    revField.value = res.revisi !== undefined ? res.revisi : '0';
                }
                var machSelect = $('#machno-txt');
                if (machSelect.length && machSelect.val()) {
                    machSelect.trigger('change');
                }
                if ($('#is-standby').is(':checked')) {
                    applyStandbyMode(true);
                }
                if ($('#model-txt').val()) {
                    $('#model-txt').trigger('change');
                }
            } else {
                loadStaticFallbackForm(typeProcess, device, process);
            }
        },
        error: function() {
            loadStaticFallbackForm(typeProcess, device, process);
        }
    });
}

// Fallback ke form statis jika proses belum dikonfigurasi di Form Builder
function loadStaticFallbackForm(typeProcess, device, process) {
    $.ajax({
        url: "<?= rtrim(base_url(), '/') ?>/" + typeProcess + "/form?device=" + encodeURIComponent(device) + "&process=" + encodeURIComponent(process),
        type: "GET",
        success: function(response) {
            if (response && response.trim() !== "") {
                $('#submit').show();
                $('#form-input').html(response);
                var processValue = document.getElementById("process-txt");
                var header_modal = document.getElementById('catatan-modal-header');
                if (processValue && processValue.selectedIndex >= 0 && processValue.options[processValue.selectedIndex]) {
                    header_modal.innerHTML = processValue.options[processValue.selectedIndex].text;
                }
                var machSelect = $('#machno-txt');
                if (machSelect.length && machSelect.val()) {
                    machSelect.trigger('change');
                }
                var activeMode = getActiveSpecialMode();
                if (activeMode) {
                    applySpecialMachineMode(activeMode);
                }
                if ($('#model-txt').val()) {
                    $('#model-txt').trigger('change');
                }
            } else {
                $('#submit').hide();
                $('#form-input').empty();
            }
        },
        error: function() {
            $('#submit').hide();
            $('#form-input').empty();
        }
    });
}

function updateSetting(processCode) {
    if(!processCode || processCode === 'null' || processCode === '-'){
        $('#catatan-modal-body').html("Pilih proses terlebih dahulu.");
        return;
    }
    $.ajax({
        url: "<?= base_url('input/note-form') ?>/" + encodeURIComponent(processCode),
        type: "GET",
        success: function(response) {
            $('#catatan-modal-body').html(response);
        },
        error: function() {
            $('#catatan-modal-body').html("Catatan tidak ditemukan untuk proses ini.");
        }
    });
}

function updateDocNo() {
    // Doc. No tetap menampilkan docno lengkap (dengan revisi) dari baris yang dipilih
    $('#docno').val($('#process-txt option:selected').data('docno') || '-');
}

function findNoteInput() {
    var $explicit = $('#form-input [data-is-note="1"]').first();
    if ($explicit.length) return $explicit;

    var $trs = $('#form-input table tbody tr');
    var $targetTr = $trs.filter(function() {
        var labelText = $(this).children('td:not(:last-child)').text().toLowerCase();
        return labelText.indexOf('note') !== -1 || labelText.indexOf('catatan') !== -1;
    }).last();

    if ($targetTr.length) {
        var $inp = $targetTr.find('input[type="text"], textarea').not('.dyn-auto-judgment');
        if ($inp.length) return $inp;
    }

    var $lastTr = $trs.last();
    var $lastInp = $lastTr.find('input[type="text"], textarea').not('.dyn-auto-judgment');
    if ($lastInp.length) return $lastInp;

    return $('#form-input input[type="text"], #form-input textarea').not('.dyn-auto-judgment').last();
}

function getActiveSpecialMode() {
    if ($('#is-standby').is(':checked')) return 'standby';
    if ($('#is-libur').is(':checked')) return 'libur';
    return null;
}

function applyStandbyMode(isActive) {
    applySpecialMachineMode(isActive ? 'standby' : null);
}

function applySpecialMachineMode(mode) {
    var $form = $('#form-input');
    var isActive = (mode === 'standby' || mode === 'libur');

    if (mode === 'standby') {
        $('#libur-badge').hide();
        $('#standby-badge').fadeIn();
        $('#standby-wrapper')
            .removeClass('border-primary').addClass('border-warning')
            .css('background', 'linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%)');
    } else if (mode === 'libur') {
        $('#standby-badge').hide();
        $('#libur-badge').fadeIn();
        $('#standby-wrapper')
            .removeClass('border-warning').addClass('border-primary')
            .css('background', 'linear-gradient(135deg, #e7f1ff 0%, #cfe2ff 100%)');
    } else {
        $('#standby-badge, #libur-badge').fadeOut();
        $('#standby-wrapper')
            .removeClass('border-primary').addClass('border-warning')
            .css('background', '#fffdf5');
    }

    if (!$form.length || !$form.children().length) return;

    var $note = findNoteInput();

    if (isActive) {
        var defaultNoteText = (mode === 'libur') ? 'Hari libur' : 'Mesin Stand By';
        var noteBorderColor = (mode === 'libur') ? '#0d6efd' : '#ffc107';
        var noteBgColor     = (mode === 'libur') ? '#f0f6ff' : '#fffde7';

        $form.find('input, select, textarea').each(function() {
            var $el = $(this);

            if ($el.attr('data-estafet-past') === '1' || $el.attr('data-estafet-future') === '1') {
                return;
            }

            if ($el.attr('type') === 'hidden') {
                if ($el.attr('name') && $el.attr('name').indexOf('par') === 0) {
                    $el.val('-');
                }
                return;
            }

            if ($note && $el.is($note)) {
                $el.prop('readonly', false);
                $el.prop('required', true);
                var curNoteVal = $.trim($el.val());
                if (!curNoteVal || curNoteVal === '-' || curNoteVal === 'Mesin Stand By' || curNoteVal === 'Hari libur') {
                    $el.val(defaultNoteText);
                }
                $el.css({
                    'border': '2px solid ' + noteBorderColor,
                    'background-color': noteBgColor
                });
                return;
            }

            if ($el.is('input[type="number"], input[type="text"], input[type="time"], input[type="date"], textarea')) {
                if ($el.data('orig-readonly') === undefined) {
                    $el.data('orig-readonly', $el.prop('readonly') ? true : false);
                }
                var curType = ($el.attr('type') || '').toLowerCase();
                if (curType === 'number' || curType === 'time' || curType === 'date') {
                    if (!$el.data('orig-type')) {
                        $el.data('orig-type', curType);
                    }
                    $el.attr('type', 'text');
                }
                if ($el.prop('required')) {
                    $el.data('orig-required', true);
                    $el.prop('required', false);
                }
                $el.val('-');
                $el.prop('readonly', true);
                $el.css({
                    'background-color': '#f8f9fa',
                    'color': '#495057'
                });
                this.dataset.hasError = "0";
            } else if ($el.is('select')) {
                if ($el.prop('required')) {
                    $el.data('orig-required', true);
                    $el.prop('required', false);
                }
                if (!$el.find('option[value="-"]').length) {
                    $el.append('<option value="-" class="standby-temp-opt">-</option>');
                }
                $el.val('-');
                $el.css({
                    'pointer-events': 'none',
                    'background-color': '#f8f9fa'
                });
                this.dataset.hasError = "0";
            }
        });

        $('#cnt-error-input').val(0);
        if (typeof changeDisableSubmit === 'function') {
            changeDisableSubmit(false);
        }
        $('#submit').prop('disabled', false);

        if ($note && $note.length) {
            $note.focus();
        }
    } else {
        $form.find('input, select, textarea').each(function() {
            var $el = $(this);

            if ($el.attr('data-estafet-past') === '1' || $el.attr('data-estafet-future') === '1') {
                return;
            }

            if ($el.attr('type') === 'hidden') {
                if ($el.attr('name') && $el.attr('name').indexOf('par') === 0 && $el.val() === '-') {
                    $el.val('');
                }
                return;
            }

            if ($note && $el.is($note)) {
                if ($el.attr('data-is-required') !== '1') {
                    $el.prop('required', false);
                }
                var curNote = $.trim($el.val());
                if (curNote === 'Mesin Stand By' || curNote === 'Hari libur') {
                    $el.val('');
                }
                $el.css({
                    'border': '',
                    'background-color': ''
                });
                return;
            }

            if ($el.val() === '-' && !$el.is('select')) {
                $el.val('');
            }
            if ($el.data('orig-type')) {
                $el.attr('type', $el.data('orig-type'));
                $el.removeData('orig-type');
            }
            var wasOrigRo = ($el.data('orig-readonly') === true || $el.hasClass('dyn-auto-judgment') || $el.attr('data-formula-type'));
            $el.prop('readonly', !!wasOrigRo);
            $el.removeData('orig-readonly');
            if (!wasOrigRo && ($el.data('orig-required') || $el.attr('data-is-required') === '1')) {
                $el.prop('required', true);
                $el.removeData('orig-required');
            }
            $el.css({
                'background-color': wasOrigRo ? '#e9ecef' : '',
                'color': ''
            });

            if ($el.is('select')) {
                $el.find('.standby-temp-opt').remove();
                $el.css('pointer-events', '');
                if ($el.val() === '-' && !$el.find('option[value="-"]').length) {
                    $el.val('');
                }
                if ($el.data('orig-required') || $el.attr('data-is-required') === '1') {
                    $el.prop('required', true);
                    $el.removeData('orig-required');
                }
            }
        });

        if (typeof syncErrorCount === 'function') {
            syncErrorCount();
        }
    }
}

$(document).on('change', '#is-standby', function() {
    if ($(this).is(':checked')) {
        $('#is-libur').prop('checked', false);
    }
    applySpecialMachineMode(getActiveSpecialMode());
});

$(document).on('change', '#is-libur', function() {
    if ($(this).is(':checked')) {
        $('#is-standby').prop('checked', false);
    }
    applySpecialMachineMode(getActiveSpecialMode());
});

<?php if (!$isRegularOp): ?>
(function() {
    var lhSchedulesCache = [];
    var lhIsAdmin = <?= $isAdmin ? 'true' : 'false' ?>;
    var lhActiveTab = 'active';
    var lhTodayOp = '';
    var LH_DEFAULT_BTN_TITLE = 'Atur jadwal Libur Panjang (otomatis mengisi Mesin Libur pada semua Startup)';

    function escHtml(str) {
        return String(str === null || str === undefined ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fmtDmy(ymd) {
        if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return ymd || '-';
        var p = ymd.split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }

    function fmtRange(s, e) {
        var ds = fmtDmy(s), de = fmtDmy(e);
        return ds === de ? ds : (ds + ' - ' + de);
    }

    function fmtDateTime(dt) {
        if (!dt) return '-';
        var m = String(dt).match(/^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{2}):(\d{2}))?/);
        if (!m) return dt;
        return m[3] + '/' + m[2] + '/' + m[1] + (m[4] ? (' ' + m[4] + ':' + m[5]) : '');
    }

    function showLhAlert(type, msg) {
        var $al = $('#lh-modal-alert');
        $al.removeClass('d-none alert-success alert-danger alert-warning alert-info')
           .addClass('alert-' + type)
           .html(escHtml(msg));
    }

    function hideLhAlert() {
        $('#lh-modal-alert').addClass('d-none').empty();
    }

    function resetLhForm() {
        $('#lh-id').val('');
        $('#lh-start-date').val('');
        $('#lh-end-date').val('');
        $('#lh-form-title').html('<i class="fas fa-plus-circle me-1"></i>Tambah Jadwal Libur Panjang');
        $('#lh-btn-submit').html('<i class="fas fa-save me-1"></i>Simpan Jadwal');
        $('#lh-btn-cancel-edit').addClass('d-none');
    }

    function renderStatusNote(summary) {
        var $note = $('#long-holiday-status-note');
        if (!$note.length) return;
        var active = (summary && Array.isArray(summary.active)) ? summary.active : [];
        var upcoming = summary ? summary.upcoming : null;
        var html = '';

        if (active.length > 0) {
            active.forEach(function(item) {
                var setter = item.updated_by_empid || item.created_by_empid || '-';
                html += '<div class="text-primary fw-semibold" style="font-size: 0.76rem; line-height: 1.35;">'
                    + '<i class="fas fa-calendar-check me-1"></i>Libur Panjang aktif: '
                    + escHtml(fmtRange(item.start_date, item.end_date))
                    + ' (Disetting oleh: <strong>' + escHtml(setter) + '</strong>)</div>';
            });
        } else if (upcoming) {
            var upSetter = upcoming.updated_by_empid || upcoming.created_by_empid || '-';
            html = '<div class="text-secondary" style="font-size: 0.76rem; line-height: 1.35;">'
                + '<i class="fas fa-calendar-alt text-primary me-1"></i>Jadwal Libur Panjang: '
                + escHtml(fmtRange(upcoming.start_date, upcoming.end_date))
                + ' (Disetting oleh: <strong>' + escHtml(upSetter) + '</strong>)</div>';
        }
        $note.html(html);
    }

    function groupAndSortSchedules(schedules) {
        var groups = {
            active: [],
            upcoming: [],
            past: [],
            all: []
        };

        (Array.isArray(schedules) ? schedules : []).forEach(function(item) {
            var st = (item && item.state) ? String(item.state) : 'past';
            if (st !== 'active' && st !== 'upcoming' && st !== 'past') {
                st = 'past';
            }
            groups[st].push(item);
        });

        var cmpAsc = function(a, b) {
            var sa = String(a.start_date || ''), sb = String(b.start_date || '');
            if (sa !== sb) return sa.localeCompare(sb);
            var ea = String(a.end_date || ''), eb = String(b.end_date || '');
            if (ea !== eb) return ea.localeCompare(eb);
            return Number(a.id || 0) - Number(b.id || 0);
        };

        var cmpPastDesc = function(a, b) {
            var ea = String(a.end_date || ''), eb = String(b.end_date || '');
            if (ea !== eb) return eb.localeCompare(ea);
            var sa = String(a.start_date || ''), sb = String(b.start_date || '');
            if (sa !== sb) return sb.localeCompare(sa);
            return Number(b.id || 0) - Number(a.id || 0);
        };

        groups.active.sort(cmpAsc);
        groups.upcoming.sort(cmpAsc);
        groups.past.sort(cmpPastDesc);
        groups.all = groups.active.concat(groups.upcoming, groups.past);

        return groups;
    }

    function pickDefaultLhTab(groups) {
        if (groups.active.length > 0) return 'active';
        if (groups.upcoming.length > 0) return 'upcoming';
        if (groups.past.length > 0) return 'past';
        return 'active';
    }

    function determineStateForRange(startDate, endDate, todayOp) {
        if (!todayOp || !startDate || !endDate) return null;
        if (endDate < todayOp) return 'past';
        if (startDate <= todayOp && endDate >= todayOp) return 'active';
        return 'upcoming';
    }

    function updateLhButtonBadge(groups) {
        var $btnCount = $('#lh-btn-count');
        var $btn = $('#btn-libur-panjang');
        if (!$btnCount.length) return;

        var activeCount = groups.active.length;
        var upcomingCount = groups.upcoming.length;

        $btnCount.removeClass('d-none bg-primary bg-success bg-info text-dark text-white bg-secondary');

        if (activeCount > 0) {
            $btnCount.text(activeCount).addClass('bg-success text-white');
            if ($btn.length) {
                $btn.attr('title', activeCount + ' jadwal Libur Panjang sedang berlangsung');
            }
        } else if (upcomingCount > 0) {
            $btnCount.text(upcomingCount).addClass('bg-info text-dark');
            if ($btn.length) {
                $btn.attr('title', upcomingCount + ' jadwal Libur Panjang akan datang');
            }
        } else {
            $btnCount.text('0').addClass('bg-primary d-none');
            if ($btn.length) {
                $btn.attr('title', LH_DEFAULT_BTN_TITLE);
            }
        }
    }

    function updateLhTabHeaders(groups) {
        var tabMeta = [
            { id: '#lh-tab-count-active', count: groups.active.length, activeCls: 'bg-success text-white' },
            { id: '#lh-tab-count-upcoming', count: groups.upcoming.length, activeCls: 'bg-info text-dark' },
            { id: '#lh-tab-count-past', count: groups.past.length, activeCls: 'bg-secondary text-white' },
            { id: '#lh-tab-count-all', count: groups.all.length, activeCls: 'bg-primary text-white' }
        ];

        tabMeta.forEach(function(m) {
            var $el = $(m.id);
            if (!$el.length) return;
            $el.text(m.count)
               .removeClass('bg-success bg-info bg-secondary bg-primary bg-opacity-50 text-dark text-white');
            if (m.count > 0) {
                $el.addClass(m.activeCls);
            } else {
                $el.addClass('bg-secondary bg-opacity-50 text-white');
            }
        });

        $('.lh-tab-btn').each(function() {
            var tabKey = $(this).data('lh-tab');
            var isAct = (tabKey === lhActiveTab);
            $(this).toggleClass('active', isAct).attr('aria-selected', isAct ? 'true' : 'false');
        });
    }

    function renderLhTable(schedules, options) {
        lhSchedulesCache = Array.isArray(schedules) ? schedules : [];
        var $tbody = $('#lh-table-body');
        var groups = groupAndSortSchedules(lhSchedulesCache);

        $('#lh-total-label').text(lhSchedulesCache.length + ' Jadwal Tersimpan');
        updateLhButtonBadge(groups);

        if (options && options.forceTab && groups[options.forceTab]) {
            lhActiveTab = options.forceTab;
        } else if (options && options.autoSelectTab) {
            lhActiveTab = pickDefaultLhTab(groups);
        } else if (!groups[lhActiveTab]) {
            lhActiveTab = 'active';
        }

        updateLhTabHeaders(groups);

        if (lhSchedulesCache.length === 0) {
            $tbody.html('<tr><td colspan="5" class="text-center text-muted py-3">Belum ada jadwal Libur Panjang yang diatur.</td></tr>');
            return;
        }

        var displayRows = groups[lhActiveTab] || [];
        if (displayRows.length === 0) {
            var emptyMessages = {
                active: 'Tidak ada jadwal Libur Panjang yang sedang berlangsung saat ini.',
                upcoming: 'Belum ada jadwal Libur Panjang yang akan datang.',
                past: 'Belum ada riwayat jadwal Libur Panjang yang selesai.',
                all: 'Belum ada jadwal Libur Panjang yang diatur.'
            };
            $tbody.html('<tr><td colspan="5" class="text-center text-muted py-3">' + escHtml(emptyMessages[lhActiveTab] || 'Tidak ada data.') + '</td></tr>');
            return;
        }

        var rowsHtml = '';
        displayRows.forEach(function(row, idx) {
            var stateBadge = '';
            if (row.state === 'active') {
                stateBadge = '<span class="badge bg-success ms-1">Sedang Berlangsung</span>';
            } else if (row.state === 'upcoming') {
                stateBadge = '<span class="badge bg-info text-dark ms-1">Akan Datang</span>';
            } else {
                stateBadge = '<span class="badge bg-secondary ms-1">Selesai</span>';
            }

            var appCount = parseInt(row.approved_count || 0, 10);
            var appBadge = appCount > 0
                ? '<div class="mt-1"><span class="badge bg-light text-success border border-success">'
                    + '<i class="fas fa-lock me-1"></i>' + appCount + ' data sudah di-Approve</span></div>'
                : '';

            var creatorLine = '<div><strong>' + escHtml(row.created_by_empid || '-') + '</strong>'
                + (row.created_by_name ? (' - ' + escHtml(row.created_by_name)) : '') + '</div>'
                + '<div class="text-muted" style="font-size: 0.72rem;">Dibuat: ' + escHtml(fmtDateTime(row.created_at)) + '</div>';

            var editorLine = '';
            if (row.updated_by_empid && (row.updated_by_empid !== row.created_by_empid || (row.updated_at && row.updated_at !== row.created_at))) {
                editorLine = '<div class="text-muted mt-1" style="font-size: 0.72rem;">Diubah: <strong>'
                    + escHtml(row.updated_by_empid) + '</strong> (' + escHtml(fmtDateTime(row.updated_at)) + ')</div>';
            }

            rowsHtml += '<tr>'
                + '<td class="text-center fw-bold">' + (idx + 1) + '</td>'
                + '<td><div class="fw-bold text-dark">' + escHtml(fmtRange(row.start_date, row.end_date)) + stateBadge + '</div>' + appBadge + '</td>'
                + '<td class="text-center"><span class="badge bg-light text-dark border">' + escHtml(row.note || 'Hari libur') + '</span></td>'
                + '<td>' + creatorLine + editorLine + '</td>'
                + '<td class="text-center">'
                + '<div class="btn-group btn-group-sm">'
                + '<button type="button" class="btn btn-outline-primary btn-lh-edit" data-id="' + row.id + '" title="Edit Jadwal"><i class="fas fa-edit"></i></button>'
                + '<button type="button" class="btn btn-outline-danger btn-lh-delete" data-id="' + row.id + '" title="Hapus Jadwal"><i class="fas fa-trash"></i></button>'
                + '</div></td></tr>';
        });

        $tbody.html(rowsHtml);
    }

    function getCsrfData() {
        var csrfInput = $('#form-action input[name="<?= csrf_token() ?>"]');
        if (csrfInput.length) {
            var obj = {};
            obj[csrfInput.attr('name')] = csrfInput.val();
            return obj;
        }
        return {};
    }

    function loadLongHolidays(autoSelectTab) {
        $.getJSON("<?= base_url('long-holiday/list') ?>")
            .done(function(res) {
                if (res && res.status === 'success') {
                    lhIsAdmin = !!res.is_admin;
                    lhTodayOp = res.today_op || '';
                    renderStatusNote(res.summary);
                    renderLhTable(res.schedules, { autoSelectTab: !!autoSelectTab });
                }
            })
            .fail(function() {
                $('#lh-table-body').html('<tr><td colspan="5" class="text-center text-danger py-3">Gagal memuat jadwal Libur Panjang.</td></tr>');
            });
    }

    $(document).on('click', '.lh-tab-btn', function() {
        var selected = $(this).data('lh-tab');
        if (!selected || selected === lhActiveTab) return;
        lhActiveTab = selected;
        renderLhTable(lhSchedulesCache);
    });

    $('#modalLiburPanjang').on('show.bs.modal', function() {
        hideLhAlert();
        loadLongHolidays(true);
    });

    $('#lh-btn-cancel-edit').on('click', function() {
        hideLhAlert();
        resetLhForm();
    });

    $('#lh-start-date').on('change', function() {
        var sv = $(this).val();
        if (sv && (!$('#lh-end-date').val() || $('#lh-end-date').val() < sv)) {
            $('#lh-end-date').val(sv);
        }
    });

    $('#form-long-holiday').on('submit', function(e) {
        e.preventDefault();
        hideLhAlert();

        var id = $('#lh-id').val();
        var startDate = $('#lh-start-date').val();
        var endDate = $('#lh-end-date').val();

        if (!startDate || !endDate) {
            showLhAlert('danger', 'Tanggal Mulai dan Tanggal Selesai wajib diisi.');
            return;
        }
        if (startDate > endDate) {
            showLhAlert('danger', 'Tanggal Mulai tidak boleh lebih besar dari Tanggal Selesai.');
            return;
        }

        var $btn = $('#lh-btn-submit');
        var origHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Menyimpan...');

        var payload = $.extend(getCsrfData(), {
            id: id,
            start_date: startDate,
            end_date: endDate
        });

        $.post("<?= base_url('long-holiday/save') ?>", payload, function(res) {
            if (res && res.status === 'success') {
                lhIsAdmin = !!res.is_admin;
                lhTodayOp = res.today_op || lhTodayOp;
                showLhAlert('success', res.message || 'Jadwal Libur Panjang berhasil disimpan.');
                resetLhForm();
                renderStatusNote(res.summary);
                var targetTab = determineStateForRange(startDate, endDate, lhTodayOp);
                renderLhTable(res.schedules, targetTab ? { forceTab: targetTab } : { autoSelectTab: true });
            } else {
                showLhAlert('danger', (res && res.message) ? res.message : 'Gagal menyimpan jadwal.');
            }
        }, 'json').fail(function(xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan saat menyimpan jadwal.';
            showLhAlert('danger', msg);
        }).always(function() {
            $btn.prop('disabled', false).html(origHtml);
        });
    });

    $(document).on('click', '.btn-lh-edit', function() {
        var id = parseInt($(this).data('id'), 10);
        var item = lhSchedulesCache.find(function(x) { return parseInt(x.id, 10) === id; });
        if (!item) return;

        hideLhAlert();
        $('#lh-id').val(item.id);
        $('#lh-start-date').val(item.start_date);
        $('#lh-end-date').val(item.end_date);
        $('#lh-form-title').html('<i class="fas fa-edit me-1"></i>Edit Jadwal Libur Panjang (' + escHtml(fmtRange(item.start_date, item.end_date)) + ')');
        $('#lh-btn-submit').html('<i class="fas fa-save me-1"></i>Update Jadwal');
        $('#lh-btn-cancel-edit').removeClass('d-none');
    });

    $(document).on('click', '.btn-lh-delete', function() {
        var id = parseInt($(this).data('id'), 10);
        var item = lhSchedulesCache.find(function(x) { return parseInt(x.id, 10) === id; });
        if (!item) return;

        var appCount = parseInt(item.approved_count || 0, 10);
        var confirmMsg = 'Hapus jadwal Libur Panjang ' + fmtRange(item.start_date, item.end_date) + '?\n'
            + 'Data auto-libur yang masih Pending/Reject akan ikut terhapus (data input sungguhan tetap aman).';

        if (appCount > 0) {
            if (lhIsAdmin) {
                confirmMsg += '\n\nPERHATIAN (ADMIN): Terdapat ' + appCount + ' data auto-libur yang sudah di-Approve dan AKAN IKUT TERHAPUS.';
            } else {
                confirmMsg += '\n\nCATATAN: Terdapat ' + appCount + ' data auto-libur yang sudah di-Approve dan TIDAK akan terhapus (hanya Admin yang dapat menghapus data sudah di-Approve).';
            }
        }

        if (!confirm(confirmMsg)) {
            return;
        }

        hideLhAlert();
        $.post("<?= base_url('long-holiday/delete/') ?>" + id, getCsrfData(), function(res) {
            if (res && res.status === 'success') {
                lhIsAdmin = !!res.is_admin;
                lhTodayOp = res.today_op || lhTodayOp;
                showLhAlert('success', res.message || 'Jadwal Libur Panjang berhasil dihapus.');
                if (parseInt($('#lh-id').val(), 10) === id) {
                    resetLhForm();
                }
                renderStatusNote(res.summary);
                renderLhTable(res.schedules);
            } else {
                showLhAlert('danger', (res && res.message) ? res.message : 'Gagal menghapus jadwal.');
            }
        }, 'json').fail(function(xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Terjadi kesalahan saat menghapus jadwal.';
            showLhAlert('danger', msg);
        });
    });

    $(document).ready(function() {
        $('#modalLiburPanjang').appendTo('body');
        loadLongHolidays(true);
    });
})();
<?php endif; ?>
</script>
<?= $this->endSection(); ?>