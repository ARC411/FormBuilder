<div class="table-responsive text-nowrap" id="sl33-p-db1b">
<?= csrf_field(); ?>
<?php
if (!function_exists('renderOkNgSelect')) {
    function renderOkNgSelect($id, $val = '-') {
        $val = strtoupper(trim((string)$val));
        $selDash = ($val === '' || $val === '-') ? ' selected' : '';
        $selOk   = ($val === 'OK' || $val === '✔' || $val === 'V' || $val === '0' || $val === '0.0' || $val === '0.00') ? ' selected' : '';
        $selNg   = ($val === 'NG' || $val === '✖' || $val === 'X') ? ' selected' : '';
        if (!$selDash && !$selOk && !$selNg) $selDash = ' selected';
        return '<select id="' . $id . '" name="' . $id . '" class="form-select foregoing-select text-center" style="min-width: 80px;">
            <option value="-"' . $selDash . '>-</option>
            <option value="✔"' . $selOk . '>✔ (OK)</option>
            <option value="✖"' . $selNg . '>✖ (NG)</option>
        </select>';
    }
}
?>
<input type="hidden" name="cnt-proses" value="1">
<input type="hidden" id="number-edit" name="number-edit" value="<?php if(!empty($alldata) && isset($number)){echo esc($number);} ?>">
  <table class="table table-striped-columns">
    <thead align="center">
      <tr>
        <th colspan="9" scope="col"><?php echo nl2br("PRODUCTION PROCESS CONTROL SHEET LD DIE BONDING 1 (GH06510F4A, GH06510F4AK & GH07P28F4C)\n(SINGLE LASER 3.3)")?></th>
      </tr>
    </thead>
    <thead align="center">
      <tr>
        <th class="input-form" colspan="6" scope="col">
          <div class="d-flex justify-content-between align-items-center">
            <span>Foregoing Result (20 pcs/lot)</span>
            <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="setAllForegoingOk()" title="Set semua Foregoing ke ✔ OK">
              <i class="bi bi-check-all"></i> Semua ✔ OK
            </button>
          </div>
        </th>
        <th class="input-form" colspan="3" scope="col">Quantity</th>
      </tr>
      <tr>
        <th class="input-form" colspan="2">SM Chip</th>
        <th class="input-form" colspan="4">LD Chip</th>
        <th class="input-form" rowspan="2">Input</th>
        <th class="input-form" rowspan="2">Output</th>
        <th class="input-form" rowspan="2">NG</th>
      </tr>
      <tr>      
        <th class="input-form">Crack</th>
        <th class="input-form">Chipping</th>
        <th class="input-form">LD position</th>
        <th class="input-form">Miss LD Chip</th>
        <th class="input-form">Crack</th>
        <th class="input-form">Chipping</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td style="min-width: 90px;">
          <?= renderOkNgSelect('par027', $alldata[0]['par027'] ?? '-'); ?>
        </td>
        <td style="min-width: 90px;">
          <?= renderOkNgSelect('par028', $alldata[0]['par028'] ?? '-'); ?>
        </td>
        <td style="min-width: 90px;">
          <?= renderOkNgSelect('par029', $alldata[0]['par029'] ?? '-'); ?>
        </td>
        <td style="min-width: 90px;">
          <?= renderOkNgSelect('par030', $alldata[0]['par030'] ?? '-'); ?>
        </td>
        <td style="min-width: 90px;">
          <?= renderOkNgSelect('par031', $alldata[0]['par031'] ?? '-'); ?>
        </td>
        <td style="min-width: 90px;">
          <?= renderOkNgSelect('par032', $alldata[0]['par032'] ?? '-'); ?>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" placeholder="Input" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par013'].'" readonly';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" placeholder="Output" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par014'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par015" name="par015" placeholder="NG" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par015'].'"';} ?> readonly>
        </td>
      </tr>
    </tbody>
  </table>

  <table class="table table-striped-columns">
    <thead align="center">
      <tr>
        <th class="input-form" colspan="10" scope="col">Reject Item</th>
      </tr>
      <tr>
        <th class="input-form">LD X Diff</th>  
        <th class="input-form">LD Y Diff</th>
        <th class="input-form">LD Slant</th>
        <th class="input-form">LD Crack</th>
        <th class="input-form">LD Chipping</th>
        <th class="input-form">LD Scratch</th>
        <th class="input-form">LD Dirt</th>
        <th class="input-form">LD Nothing</th>
        <th class="input-form">AuSn NG</th>
        <th class="input-form">Others</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>
          <input type="number" step="1" class="form-control" id="par033" name="par033" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par033'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par034" name="par034" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par034'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par035" name="par035" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par035'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par036" name="par036" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par036'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par037" name="par037" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par037'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par038" name="par038" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par038'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par039" name="par039" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par039'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par040" name="par040" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par040'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par041" name="par041" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par041'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par042" name="par042" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par042'].'"';} ?>>
        </td>
      </tr>
    </tbody>
  </table>

  <table class="table table-striped-columns">
    <thead align="center">
      <tr>
        <th class="input-form" colspan="3">Back side <br><small>(standard: 80% area good colour)</small></th>
        <th class="input-form" colspan="3">Die Share <br><small>(≥49g GH06510F4A, ≥50g GH07P28F4C)</small></th>
        <th class="input-form" colspan="2">LD Collet Pick Up Record</th>
        <th class="input-form" rowspan="2">Remark</th>
      </tr>
      <tr>
        <th class="input-form">Sample 1</th>
        <th class="input-form">Sample 2</th>
        <th class="input-form">Sample 3</th>
        <th class="input-form">Sample 1</th>
        <th class="input-form">Sample 2</th>
        <th class="input-form">Sample 3</th>
        <th class="input-form">Total Counter</th>
        <th class="input-form">Total Collet Pick Up</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>
          <input type="number" step="0.01" class="form-control" id="par017" name="par017" placeholder="Sample 1" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par017'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="0.01" class="form-control" id="par018" name="par018" placeholder="Sample 2" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par018'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="0.01" class="form-control" id="par019" name="par019" placeholder="Sample 3" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par019'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="0.01" class="form-control" id="par020" name="par020" placeholder="Sample 1" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par020'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="0.01" class="form-control" id="par021" name="par021" placeholder="Sample 2" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par021'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="0.01" class="form-control" id="par022" name="par022" placeholder="Sample 3" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par022'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par023" name="par023" placeholder="Counter" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par023'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par024" name="par024" placeholder="Collet" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par024'].'"';} ?>>
        </td>
        <td>
          <input type="text" class="form-control" id="par002" name="par002" placeholder="Remark" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par002'].'"';} ?>>
        </td>
      </tr>
    </tbody>
  </table>
</div>
<script>
function setAllForegoingOk() {
    var selects = document.querySelectorAll('#sl33-p-db1b .foregoing-select');
    selects.forEach(function(sel) {
        sel.value = '✔';
    });
}
</script>
