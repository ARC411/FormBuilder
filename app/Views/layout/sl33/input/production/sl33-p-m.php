<div class="table-responsive" id="sl33-p-m">
<?= csrf_field(); ?>
<?php
if (!function_exists('renderForegoingSelectM')) {
    function renderForegoingSelectM($id, $currentVal = '') {
        $clean = trim((string)$currentVal);
        $isOk = in_array($clean, ['✔', 'V', 'OK', 'v', 'ok', 'O', 'o']);
        $isNg = in_array($clean, ['✖', 'X', 'NG', 'x', 'ng']);
        return '<select class="form-select form-select-sm text-center foregoing-select" id="' . $id . '" name="' . $id . '" style="padding: 0.25rem 0.4rem; min-width: 65px;">
            <option value="">-</option>
            <option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (Good)</option>
            <option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>
        </select>';
    }
}
?>
<input type="hidden" name="cnt-proses" value="1">
<input type="hidden" id="number-edit" name="number-edit" value="<?php if(!empty($alldata) && isset($number)){echo esc($number);} ?>">
  <table class="table table-striped-columns">
    <thead align="center">
      <tr>
        <th colspan="12" scope="col"><?php echo nl2br("PRODUCTION PROCESS CONTROL SHEET MARKING\n(SINGLE LASER 3.3)")?></th>
      </tr>
    </thead>
    <thead align="center">
      <tr>
        <th class="input-form" colspan="3" scope="col">Quantity</th>
        <th class="input-form" colspan="3" scope="col">Marking Item</th>
        <th class="input-form" colspan="6" scope="col">
          <div class="d-flex justify-content-between align-items-center">
            <span>Foregoing Inspection (✔=Good, ✖=NG)</span>
            <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="setAllForegoingOkM()" title="Set semua Foregoing Inspection ke ✔ Good">
              <i class="bi bi-check-all"></i> Semua ✔ Good
            </button>
          </div>
        </th>
      </tr>
      <tr>
        <th class="input-form" rowspan="2">Input</th>
        <th class="input-form" rowspan="2">Output</th>
        <th class="input-form" rowspan="2">Reject</th>
        <th class="input-form" rowspan="2">ID No by model</th>
        <th class="input-form" rowspan="2">ID No by user</th>
        <th class="input-form" rowspan="2">SSI (9)</th>
        <th class="input-form" colspan="3">Visual check 5 pcs/lot</th>
        <th class="input-form" colspan="3">Visual samping inspection 20 pcs</th>
      </tr>
      <tr>
        <th class="input-form" scope="col">Pecah</th>
        <th class="input-form" scope="col">Tipis dan Pecah</th>
        <th class="input-form" scope="col">Bentuk</th>
        <th class="input-form" scope="col">Pecah</th>
        <th class="input-form" scope="col">Tipis</th>
        <th class="input-form" scope="col">Bentuk</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>
          <input type="number" step="1" class="form-control" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" placeholder="Input" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par013'].'" readonly';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" placeholder="Output" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par014'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par015" name="par015" placeholder="Reject" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par015'].'"';} ?> readonly>
        </td>
        <td>
          <input type="text" class="form-control" id="par002" name="par002" placeholder="ID No model" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par002'].'"';} ?>>
        </td>
        <td>
          <input type="text" class="form-control" id="par003" name="par003" placeholder="ID No user" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par003'].'"';} ?>>
        </td>
        <td>
          <input type="text" class="form-control" id="par004" name="par004" placeholder="SSI (9)" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par004'].'"';} ?>>
        </td>
        <td>
          <?= renderForegoingSelectM('par017', $alldata[0]['par017'] ?? ''); ?>
        </td>
        <td>
          <?= renderForegoingSelectM('par018', $alldata[0]['par018'] ?? ''); ?>
        </td>
        <td>
          <?= renderForegoingSelectM('par019', $alldata[0]['par019'] ?? ''); ?>
        </td>
        <td>
          <?= renderForegoingSelectM('par020', $alldata[0]['par020'] ?? ''); ?>
        </td>
        <td>
          <?= renderForegoingSelectM('par021', $alldata[0]['par021'] ?? ''); ?>
        </td>
        <td>
          <?= renderForegoingSelectM('par022', $alldata[0]['par022'] ?? ''); ?>
        </td>
      </tr>
    </tbody>
  </table>
</div>

<script>
function setAllForegoingOkM() {
    var selects = document.querySelectorAll('#sl33-p-m .foregoing-select');
    selects.forEach(function(sel) {
        sel.value = '✔';
    });
}
</script>
