<?= $this->extend('layout/templ-home'); ?>

<?= $this->section('content'); ?>
<main>
<?php
  $session = \Config\Services::session();
  $isRegularOp = !(bool)$session->get('isadmin') && (stripos((string)$session->get('positionid'), 'operator') !== false);
  $canEditHeader = !$isRegularOp;
  $roAttr = $canEditHeader ? '' : 'readonly';
  $editDateVal = !empty($alldata[0]['created_at']) ? date('Y-m-d', strtotime($alldata[0]['created_at'])) : date('Y-m-d');
  $curShiftRaw = strtoupper(trim((string)($alldata[0]['shift'] ?? '')));
  if ($curShiftRaw === '1') $curShiftRaw = 'A';
  elseif ($curShiftRaw === '2') $curShiftRaw = 'B';
  elseif ($curShiftRaw === '3') $curShiftRaw = 'C';
  $shiftLockStyle = $canEditHeader ? '' : 'style="pointer-events:none; background-color:#e9ecef;"';
?>

<?= $this->include('layout/navbar'); ?>

  <section class="py-2 container">
    <div class="col">
      <h2 class="fw-light">Edit Startup</h2>
      <input type="hidden" id="process-form" name="process-form" value="<?= htmlspecialchars($alldata[0]["process"] ?? '') ?>">
      <input type="hidden" id="number-edit" name="number-edit" value="<?= htmlspecialchars($alldata[0]["number"] ?? '') ?>">
    </div>
  </section>

  <section class="container-fluid">
    <form name="checksheet" action="<?= base_url('startup/update'); ?>" method="POST" novalidate>
      <?= csrf_field(); ?>
      <input type="hidden" name="type-input" value="manual">
      <input type="hidden" name="number-edit" value="<?= htmlspecialchars($alldata[0]["number"] ?? '') ?>">

      <div class="row">
        <div class="col-md-6">
          <div class="mb-3 row">
            <label for="date" class="col-sm-2 col-form-label">Date</label>
            <div class="col-sm-6">
              <?php if ($canEditHeader): ?>
              <input type="date" class="form-control font-weight-bold" id="date" name="date" value="<?= $editDateVal ?>" required>
              <?php else: ?>
              <input type="text" class="form-control-plaintext" id="date" name="date" value="<?= $editDateVal ?>" readonly>
              <?php endif; ?>
            </div>
          </div>

          <div class="mb-3 row">
            <label for="device-txt" class="col-sm-2 col-form-label">Device</label>
            <div class="col-sm-6">
              <input type="hidden" class="form-control" id="device-txt" name="device-txt" value="<?= htmlspecialchars($alldata[0]["device"] ?? '') ?>" readonly>
              <input type="text" class="form-control" id="device-txt-name" name="device-txt-name" value="<?= htmlspecialchars($alldata[0]["device_name"] ?? $alldata[0]["device"] ?? '') ?>" readonly>
            </div>
          </div>

          <div class="mb-3 row">
            <label for="process-txt" class="col-sm-2 col-form-label">Process</label>
            <div class="col-sm-6">
              <input type="hidden" class="form-control" id="process-txt" name="process-txt" value="<?= htmlspecialchars($alldata[0]["process"] ?? '') ?>" readonly>
              <input type="text" class="form-control" id="process-txt-name" name="process-txt-name" value="<?= htmlspecialchars($alldata[0]["process_name"] ?? $alldata[0]["name"] ?? $alldata[0]["process"] ?? '') ?>" readonly>
            </div>
          </div>

          <div class="mb-3 row">
            <label for="model-txt" class="col-sm-2 col-form-label">Model Name</label>
            <div class="col-sm-6">
              <input type="hidden" class="form-control" id="model-txt" name="model-txt" value="<?= htmlspecialchars($alldata[0]["model"] ?? '') ?>">
              <input type="text" class="form-control" id="model-txt-name" name="model-txt-name" value="<?= htmlspecialchars($alldata[0]["model"] ?? '') ?>" <?= $roAttr ?> <?= $canEditHeader ? 'oninput="document.getElementById(\'model-txt\').value = this.value.toUpperCase(); this.value = this.value.toUpperCase();"' : '' ?>>
            </div>
          </div>

          <div class="mb-3 row">
            <label for="docno" class="col-sm-2 col-form-label">Doc. No</label>
            <div class="col-sm-6">
              <input type="text" class="form-control" id="docno" value="<?= htmlspecialchars($alldata[0]["docno"] ?? '-') ?>" readonly>
            </div>
          </div>
        </div>

        <div class="col-md-6">
          <div class="mb-3 row">
            <label for="lotno-txt" class="col-sm-2 col-form-label">Lot Number</label>
            <div class="col-sm-6">
              <input type="text" class="form-control" id="lotno-txt" name="lotno-txt" value="<?= htmlspecialchars($alldata[0]["lotno"] ?? '') ?>" <?= $roAttr ?> <?= $canEditHeader ? 'onkeyup="this.value = this.value.toUpperCase()"' : '' ?>>
            </div>
          </div>

          <div class="mb-3 row">
            <label for="machno-txt" class="col-sm-2 col-form-label">Machine Number</label>
            <div class="col-sm-6">
              <input type="text" class="form-control" id="machno-txt" name="machno-txt" value="<?= htmlspecialchars($alldata[0]["machno"] ?? '') ?>" <?= $roAttr ?>>
            </div>
          </div>

          <div class="mb-3 row">
            <label for="empid-txt" class="col-sm-2 col-form-label">Operator</label>
            <div class="col-sm-6">
              <div class="input-group mb-1" id="empid-div1">
                <span class="input-group-text" id="basic-addon1">Emp. ID :</span>
                <input type="text" class="form-control" id="empid-txt" value="<?= htmlspecialchars($alldata[0]["empid"] ?? '') ?>" name="empid-txt" <?= $canEditHeader ? 'onkeyup="empAuto(\'#empid-txt\',\'#shift-txt\',\'#group-txt\',\'#name-txt\',\'empid-lbl\')" onkeydown="return (event.keyCode!=13);"' : 'readonly' ?> placeholder="Masukkan ID dalam 6 digit" required>           
              </div>
              <div class="input-group mb-1">
                <span class="input-group-text" id="basic-addon3">Name--:</span>
                <input type="text" class="form-control" id="name-txt" name="name-txt" value="<?= htmlspecialchars($alldata[0]["name"] ?? '') ?>" placeholder="Masukkan nama anda" <?= $canEditHeader ? 'onkeyup="this.value = this.value.toUpperCase()"' : 'readonly' ?>>
              </div>
              <div class="input-group mb-1 border rounded" style="border-color: #dc3545 !important; border-width: 2px !important;">
                <span class="input-group-text text-danger font-weight-bold" id="basic-addon2" style="background-color: #fff5f5;">Shift----:</span>
                <select class="form-control font-weight-bold" id="shift-txt" name="shift-txt" required <?= $shiftLockStyle ?>>
                  <option value="">Pilih Shift (Wajib)</option>
                  <option value="A" <?= $curShiftRaw === 'A' ? 'selected' : '' ?>>A (Pagi)</option>
                  <option value="B" <?= $curShiftRaw === 'B' ? 'selected' : '' ?>>B (Sore)</option>
                  <option value="C" <?= $curShiftRaw === 'C' ? 'selected' : '' ?>>C (Malam)</option>
                </select>
              </div>
              <div class="input-group mb-1">
                <span class="input-group-text" id="basic-addon3">Group--:</span>
                <input type="text" class="form-control" id="group-txt" name="group-txt" value="<?= htmlspecialchars($alldata[0]["group"] ?? '') ?>" placeholder="Contoh: 1S2GW1" <?= $canEditHeader ? 'onkeyup="this.value = this.value.toUpperCase()"' : 'readonly' ?>>
              </div>
            </div>
          </div>

          <div class="form-control alert-success invisible" id="empid-lbl" name="empid-lbl">
            <span style="color:#dc143c;text-align:justify;">Perhatian!<br>Tidak ditemukan data kehadiran untuk ID karyawan di atas. Mohon ketik dengan benar. Jika jadwal Anda saat ini tidak sesuai, silakan hubungi bagian GA/P atau masukkan shift & group di atas secara manual.</span>
          </div> 
        </div>

        <?php 
          if (session()->getFlashdata('message')){ 
            echo '<p id=msgsuccess class="invisible">' . session()->getFlashdata('message').'</p>'; 
          }else{ 
            echo '<p id=msgsuccess class="invisible">Kosong</p>';
          }
        ?>

        <!-- Input Form inject using javascript -->
        <div id="modal" class=""></div>
      </div>

      <!-- Tombol Submit di Tengah -->
      <div class="w-100 text-center d-flex justify-content-center my-4" style="width: 100%; text-align: center;">
        <button type="submit" class="btn btn-lg btn-primary mx-auto" id="submit" style="display: block; margin: 0 auto; min-width: 140px;" onclick="return checkEditSubmit();">Submit</button>
      </div>
    </form>
  </section>
  
  <link rel="stylesheet" href="<?= base_url('assets/css/jquery-ui.css'); ?>">
  <link rel="stylesheet" href="<?= base_url('assets/css/global.css'); ?>">
  <script src="<?= base_url('assets/js/jquery-3.7.1.js'); ?>"></script>
  <script src="<?= base_url('assets/js/jquery-3.7.1.min.js'); ?>"></script>
  <script src="<?= base_url('assets/js/jquery-ui.js'); ?>"></script>
  <script>
    $(document).ready(function()
    {
        injectForm();

        $('#submit').hide();
        if($('#msgsuccess').html()!="Kosong"){
            alert($('#msgsuccess').html());
        }
        $('#process-txt').change(function(){
            updateDocNo();
        });
        $('#process-txt,#device-txt').change(function()
        {
            updateInput();
            updateDocNo();
        });
    });

    function empAuto(empIdTag,shiftTag,groupTag,nameTag,empIdlTag)
    {
        var empid = $.trim($(empIdTag).val());
        if (empid.length > 0)
        {
            $.ajax({
                url: "<?= base_url('home/ajaxAutofill'); ?>",
                dataType:'JSON',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                data:"empid-txt=" + empid,
                success: function(data)
                {
                    if (data.acc && !$(shiftTag).val()) {
                        var sv = data.acc.toString();
                        if (sv === '1') $(shiftTag).val('A');
                        else if (sv === '2') $(shiftTag).val('B');
                        else if (sv === '3') $(shiftTag).val('C');
                        else $(shiftTag).val(sv);
                    }
                    $(empIdTag).val(data.empid);            
                    $(groupTag).val(data.groupid);
                    $(nameTag).val(data.name);
                    const element = document.getElementById(empIdlTag);  
                    element.classList.remove("visible"); 
                    element.classList.add("invisible"); 
                },
                error: function(data)
                {
                    const element = document.getElementById(empIdlTag);  
                    element.classList.remove("invisible"); 
                    element.classList.add("visible"); 
                    $(shiftTag).val('');            
                    $(groupTag).val('');
                    $(nameTag).val('');
                },
            });
        }
        else
        {
            $(shiftTag).val('');
            $(groupTag).val('');
        }
    }

    function checkEditSubmit()
    {
        $('input[id$="_val"]').each(function() {
            var baseId = this.id.replace(/_val$/, '');
            if (typeof combineData === 'function') {
                combineData(baseId);
            }
        });
        return confirm('Apakah kamu yakin ingin menyimpan perubahan?');
    }

    function injectForm()
    {
        const xhr = new XMLHttpRequest();
        xhr.open("GET", "<?= base_url('startup/edit/form'); ?>?number=" + document.getElementById('number-edit').value, true);
        xhr.onload = (e) => {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    var modal = document.getElementById('modal');
                    modal.innerHTML = xhr.responseText;
                    $('#submit').show().css({'display': 'block', 'margin': '0 auto'});
                } else {
                    var modal = document.getElementById('modal');
                    $('#submit').hide();
                    modal.innerHTML = "";
                    console.error(xhr.statusText);
                }
            }
        };
        xhr.onerror = (e) => {
            console.error(xhr.statusText);
        };
        xhr.send(null);
    }
  </script>
  <script src="<?= base_url('assets/js/form/test.js?v=' . (file_exists(FCPATH . 'assets/js/form/test.js') ? filemtime(FCPATH . 'assets/js/form/test.js') : '20261103')); ?>"></script>
</main>
<?= $this->endSection(); ?>