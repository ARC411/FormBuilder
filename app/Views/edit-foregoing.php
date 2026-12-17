<?= $this->extend('layout/templ-home'); ?>

<?= $this->section('content'); ?>
<main>
<link rel="stylesheet" href="<?= base_url('assets/css/jquery-ui.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/global.css') ?>">
<!-- CSS Select2 -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<script src="<?= base_url('assets/js/jquery-3.7.1.min.js') ?>"></script>
<script src="<?= base_url('assets/js/jquery-ui.js') ?>"></script>
<script src="<?= base_url('assets/js/form/test.js') ?>"></script>
<!-- JS Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<?php
  $session       = \Config\Services::session();
  $isAdmin       = (bool)$session->get('isadmin');
  $isRegularOp   = !$isAdmin && (stripos((string)$session->get('positionid'), 'operator') !== false);
  $canEditHeader = !$isRegularOp;
  $canEditDate   = $isAdmin;
  $roAttr        = $canEditHeader ? '' : 'readonly';
  $editDateVal   = !empty($alldata[0]['created_at']) ? date('Y-m-d', strtotime($alldata[0]['created_at'])) : date('Y-m-d');
  $curShiftRaw   = strtoupper(trim((string)($alldata[0]['shift'] ?? '')));
  if ($curShiftRaw === '1') $curShiftRaw = 'A';
  elseif ($curShiftRaw === '2') $curShiftRaw = 'B';
  elseif ($curShiftRaw === '3') $curShiftRaw = 'C';
  $shiftLockStyle = $canEditHeader ? '' : 'style="pointer-events:none; background-color:#e9ecef;"';
?>

<?= $this->include('layout/navbar'); ?>

  <section class="py-2 container">
    <div class="col">
      <h2 class="fw-light m-0 font-weight-bold">Edit Foregoing</h2>
    </div>
  </section>

  <section class="container-fluid">
    <form name="checksheet" action="<?= base_url('foregoing/update'); ?>" method="POST">
      <?= csrf_field(); ?>
      <input type="hidden" name="type-input" value="manual">
      <input type="hidden" id="number-edit" name="number-edit" value="<?= esc($alldata[0]["number"] ?? '') ?>">
      <input type="hidden" id="process-form" name="process-form" value="<?= esc($alldata[0]["process"] ?? '') ?>">

      <div class="card shadow mb-5">
        <div class="card-body">
          <div class="row">
            <div class="col-md-6">
              <div class="mb-3 row">
                <label class="col-sm-2 col-form-label">Date</label>
                <div class="col-sm-6">
                  <?php if ($canEditDate): ?>
                    <input type="date" class="form-control font-weight-bold" id="date" name="date" value="<?= esc($editDateVal) ?>" required>
                    <small class="form-text text-muted d-block mt-1">Mode Admin: tanggal dapat diubah bebas.</small>
                  <?php else: ?>
                    <input type="text" class="form-control" id="date" name="date" value="<?= esc($editDateVal) ?>" readonly tabindex="-1" style="background-color: #e9ecef; pointer-events: none;">
                    <small class="form-text text-muted d-block mt-1">Tanggal tidak dapat diubah pada halaman Edit (khusus Admin).</small>
                  <?php endif; ?>
                </div>
              </div>

              <div class="mb-3 row">
                <label class="col-sm-2 col-form-label">Device</label>
                <div class="col-sm-6">
                  <input type="hidden" id="device-txt" name="device-txt" value="<?= esc($alldata[0]["device"] ?? '') ?>">
                  <input type="text" class="form-control" value="<?= esc($alldata[0]["device_name"] ?? $alldata[0]["device"] ?? '') ?>" readonly>
                </div>
              </div>

              <div class="mb-3 row">
                <label class="col-sm-2 col-form-label">Process</label>
                <div class="col-sm-6">
                  <input type="hidden" id="process-txt" name="process-txt" value="<?= esc($alldata[0]["process"] ?? '') ?>">
                  <input type="text" class="form-control" value="<?= esc($alldata[0]["process_name"] ?? $alldata[0]["name"] ?? $alldata[0]["process"] ?? '') ?>" readonly>
                </div>
              </div>

              <div class="mb-3 row">
                <label class="col-sm-2 col-form-label">Model Name</label>
                <div class="col-sm-6">
                  <?php if ($canEditHeader): ?>
                    <select class="form-control" id="model-txt" name="model-txt">
                      <option value="<?= esc($alldata[0]["model"] ?? '') ?>" selected><?= esc($alldata[0]["model"] ?? '') ?></option>
                    </select>
                  <?php else: ?>
                    <input type="text" class="form-control" id="model-txt" name="model-txt" value="<?= esc($alldata[0]["model"] ?? '') ?>" readonly>
                  <?php endif; ?>
                </div>
              </div>

              <div class="mb-3 row">
                <label class="col-sm-2 col-form-label">Doc. No</label>
                <div class="col-sm-6">
                  <input type="text" class="form-control-plaintext" id="docno" name="docno" value="<?= esc($alldata[0]["docno"] ?? '-') ?>" readonly>
                </div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="mb-3 row">
                <label class="col-sm-2 col-form-label">Lot Number</label>
                <div class="col-sm-6">
                  <input type="text" class="form-control" id="lotno-txt" name="lotno-txt" value="<?= esc($alldata[0]["lotno"] ?? '') ?>" <?= $roAttr ?> <?= $canEditHeader ? 'onkeyup="this.value = this.value.toUpperCase()"' : '' ?>>
                </div>
              </div>

              <div class="mb-3 row">
                <label class="col-sm-2 col-form-label">Machine Number <span style="color:red;">*</span></label>
                <div class="col-sm-6">
                  <?php if ($canEditHeader): ?>
                    <select class="form-control" id="machno-txt" name="machno-txt" required>
                      <option value="<?= esc($alldata[0]["machno"] ?? '') ?>" selected><?= esc($alldata[0]["machno"] ?? '') ?></option>
                    </select>
                  <?php else: ?>
                    <input type="text" class="form-control" id="machno-txt" name="machno-txt" value="<?= esc($alldata[0]["machno"] ?? '') ?>" readonly>
                  <?php endif; ?>
                </div>
              </div>

              <div class="mb-3 row">
                <label class="col-sm-2 col-form-label">Revisi</label>
                <div class="col-sm-6">
                  <input type="text" class="form-control" id="revisi-txt" name="revisi-txt" value="<?= esc($alldata[0]["revisi"] ?? '0') ?>" readonly>
                </div>
              </div>

              <div class="mb-3 row">
                <label class="col-sm-2 col-form-label">Operator</label>
                <div class="col-sm-6">
                  <div class="input-group mb-1">
                    <span class="input-group-text">Emp. ID :</span>
                    <input type="text" class="form-control" id="empid-txt" name="empid-txt" value="<?= esc($alldata[0]["empid"] ?? '') ?>" <?= $canEditHeader ? 'onkeyup="empAuto(\'#empid-txt\',\'#shift-txt\',\'#group-txt\',\'#name-txt\',\'empid-lbl\')" onkeydown="return (event.keyCode!=13);"' : 'readonly' ?> required>
                  </div>
                  <div class="input-group mb-1">
                    <span class="input-group-text">Name--:</span>
                    <input type="text" class="form-control" id="name-txt" name="name-txt" value="<?= esc($alldata[0]["name"] ?? '') ?>" <?= $canEditHeader ? 'onkeyup="this.value = this.value.toUpperCase()"' : 'readonly' ?>>
                  </div>
                  <div class="input-group mb-1">
                    <span class="input-group-text">Position:</span>
                    <?php
                      $docEmpId = trim((string)($alldata[0]['empid'] ?? ''));
                      $sesEmpId = trim((string)$session->get('empid'));
                      $initPos  = ($docEmpId !== '' && strcasecmp($docEmpId, $sesEmpId) === 0)
                        ? (string)($session->get('positionid') ?? '')
                        : '';
                    ?>
                    <input type="text" class="form-control" id="position-txt" name="position-txt" value="<?= esc($initPos) ?>" readonly>
                  </div>
                  <div class="input-group mb-1 border rounded" style="border-color: #dc3545 !important; border-width: 2px !important;">
                    <span class="input-group-text text-danger font-weight-bold" style="background-color: #fff5f5;">Shift----:</span>
                    <select class="form-control font-weight-bold" id="shift-txt" name="shift-txt" required <?= $shiftLockStyle ?>>
                      <option value="">Pilih Shift (Wajib)</option>
                      <option value="A" <?= $curShiftRaw === 'A' ? 'selected' : '' ?>>A (Pagi)</option>
                      <option value="B" <?= $curShiftRaw === 'B' ? 'selected' : '' ?>>B (Sore)</option>
                      <option value="C" <?= $curShiftRaw === 'C' ? 'selected' : '' ?>>C (Malam)</option>
                    </select>
                  </div>
                  <div class="input-group mb-1">
                    <span class="input-group-text">Group--:</span>
                    <input type="text" class="form-control" id="group-txt" name="group-txt" value="<?= esc($alldata[0]["group"] ?? '') ?>" <?= $canEditHeader ? 'onkeyup="this.value = this.value.toUpperCase()"' : 'readonly' ?>>
                  </div>
                </div>
              </div>

              <div class="form-control alert-success invisible" id="empid-lbl" name="empid-lbl">
                <span style="color:#dc143c;text-align:justify;">Perhatian!<br>Tidak ditemukan data kehadiran untuk ID karyawan di atas. Mohon ketik dengan benar. Jika jadwal Anda saat ini tidak sesuai, silakan hubungi bagian GA/P atau masukkan shift &amp; group di atas secara manual.</span>
              </div>
            </div>
          </div>

          <?php
            if (session()->getFlashdata('message')) {
              echo '<p id="msgsuccess" class="invisible">' . esc(session()->getFlashdata('message')) . '</p>';
            } else {
              echo '<p id="msgsuccess" class="invisible">Kosong</p>';
            }
          ?>

          <div id="modal" class="mt-3"></div>

          <div class="d-flex justify-content-center mt-3">
            <button type="submit" class="btn btn-lg btn-primary mx-auto" id="submit" onclick="return confirm('Simpan perubahan?');">Submit</button>
          </div>
        </div>
      </div>
    </form>
  </section>

  <script>
    var CAN_EDIT_HEADER = <?= $canEditHeader ? 'true' : 'false' ?>;
    $(document).ready(function() {
        var flashMsg = $.trim($('#msgsuccess').text());
        if (flashMsg && flashMsg !== 'Kosong') {
            alert(flashMsg);
        }

        if (CAN_EDIT_HEADER) {
            $('#model-txt').select2({ tags: true, width: '100%' });
            $('#model-txt').on('change', function() {
                var selModel = $(this).val();
                var procCode = $('#process-txt').val();
                if (selModel && procCode && procCode !== '-') {
                    $.post("<?= base_url('model/auto-register') ?>", {
                        process_code: procCode,
                        model_name: selModel
                    }, function(res) {
                        var stds = (res && res.data && res.data.standards) ? res.data.standards : null;
                        if (typeof window.applyDynamicModelStandards === 'function') {
                            window.applyDynamicModelStandards(stds, selModel);
                        }
                    }, 'json');
                } else if (typeof window.applyDynamicModelStandards === 'function') {
                    window.applyDynamicModelStandards(null, '');
                }
            });
            $('#machno-txt').select2({ width: '100%' });
            updateMachineList();
        }

        var curEmp = $.trim($('#empid-txt').val());
        if (curEmp !== '') {
            $.getJSON("<?= base_url('home/ajaxAutofill'); ?>", { 'empid-txt': curEmp })
                .done(function(d) {
                    if (d && d.found) {
                        var posVal = d.positionid || d.position || d.positionname || '';
                        if (posVal) $('#position-txt').val(posVal);
                        if (d.name && (!$('#name-txt').val() || $('#name-txt').val() === '-')) $('#name-txt').val(d.name);
                        if (d.groupid && !$('#group-txt').val()) $('#group-txt').val(d.groupid);
                    }
                });
        }

        var num = $('#number-edit').val();
        if (num) {
            $.ajax({
                url: "<?= base_url('foregoing/edit/form'); ?>",
                type: "GET",
                data: { number: num },
                dataType: "html",
                success: function(responseHtml) {
                    $('#modal').html(responseHtml);
                    $('#submit').show();
                }
            });
        }
    });

    function empAuto(empIdTag, shiftTag, groupTag, nameTag, empIdlTag) {
        var empid = $.trim($(empIdTag).val());
        if (!empid) return;

        $.ajax({
            url: "<?= base_url('home/ajaxAutofill'); ?>",
            dataType: 'JSON',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            data: "empid-txt=" + encodeURIComponent(empid),
            success: function(data) {
                if (!data || data.found === false) {
                    const el = document.getElementById(empIdlTag);
                    if (el) { el.classList.remove("invisible"); el.classList.add("visible"); }
                    return;
                }
                var sv = (data.shift || data.acc || '').toString().toUpperCase();
                if (sv && !$(shiftTag).val()) {
                    if (sv === '1') $(shiftTag).val('A');
                    else if (sv === '2') $(shiftTag).val('B');
                    else if (sv === '3') $(shiftTag).val('C');
                    else if (['A', 'B', 'C'].indexOf(sv) !== -1) $(shiftTag).val(sv);
                }
                if (data.empid) $(empIdTag).val(data.empid);
                if (data.groupid) $(groupTag).val(data.groupid);
                if (data.name) $(nameTag).val(data.name);
                var posVal = data.positionid || data.position || data.positionname || '';
                if (posVal) $('#position-txt').val(posVal);
                const el = document.getElementById(empIdlTag);
                if (el) { el.classList.remove("visible"); el.classList.add("invisible"); }
            },
            error: function() {
                const el = document.getElementById(empIdlTag);
                if (el) { el.classList.remove("invisible"); el.classList.add("visible"); }
            }
        });
    }

    function updateMachineList() {
        var processCode = $('#process-txt').val();
        if (!processCode) return;
        var mSel = $('#machno-txt');
        if (!mSel.is('select')) return;
        $.getJSON("<?= base_url('machine/list') ?>?process=" + processCode, function(data) {
            var curVal = mSel.val();
            mSel.empty().append('<option value="">-- Pilih Mesin --</option>');
            if (data && data.length > 0) {
                $.each(data, function(i, item) {
                    var isSel = (item.machine_name === curVal);
                    mSel.append(new Option(item.machine_name, item.machine_name, isSel, isSel));
                });
            }
            if (curVal && mSel.find("option[value='" + curVal + "']").length === 0) {
                mSel.append(new Option(curVal, curVal, true, true));
            }
        });
    }
  </script>
</main>
<?= $this->endSection(); ?>
