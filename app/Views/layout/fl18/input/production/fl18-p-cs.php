<div class="table-responsive" id="fl18-p-cs">
<?= csrf_field(); ?>
<?php
if (!function_exists('renderOkNgSelect')) {
    function renderOkNgSelect($id, $val = '-', $class = 'form-select text-center') {
        $val = strtoupper(trim((string)$val));
        $selDash = ($val === '' || $val === '-') ? ' selected' : '';
        $selOk   = ($val === 'OK' || $val === 'GO' || $val === 'PASS' || $val === '✔' || $val === 'V' || $val === 'CHECK' || $val === '0' || $val === '0.0' || $val === '0.00') ? ' selected' : '';
        $selNg   = ($val === 'NG' || $val === 'NOT' || $val === '✖' || $val === 'X') ? ' selected' : '';
        if (!$selDash && !$selOk && !$selNg) $selDash = ' selected';
        return '<select id="' . $id . '" name="' . $id . '" class="' . $class . '">
            <option value="-"' . $selDash . '>-</option>
            <option value="✔"' . $selOk . '>✔ (OK)</option>
            <option value="✖"' . $selNg . '>✖ (NG)</option>
        </select>';
    }
}
?>
<input type="hidden" name="cnt-proses" value="1">
<input type="hidden" id="number-edit" name="number-edit" value="<?php if(isset($alldata)){echo $number;} ?>">
  <table class="table table-striped-columns">
    <thead align="center">
      <tr>
        <th colspan="13" scope="col"><?php echo nl2br("PRODUCTION CONTROL SHEET CAP SET AUTO\n(FRAME LASER 1.8t)")?></th>
      </tr>
      <tr>
        <th class="input-form" colspan="3" scope="col">Quantity</th>
        <th class="input-form" colspan="7" scope="col">Foregoing Check (2 frame/lot)</th>
        <th class="input-form" colspan="2" scope="col">@ Cap Strength</th>
      </tr>
      <tr>
        <th class="input-form" rowspan="2">Input</th>
        <th class="input-form" rowspan="2">Output</th>
        <th class="input-form" rowspan="2">NG</th>
        <th class="input-form" rowspan="2">*Float</th>
        <th class="input-form" rowspan="2">*Direction Surface</th>
        <th class="input-form" rowspan="2">*Direction 180&deg;</th>
        <th class="input-form" rowspan="2">*Scratch Cap</th>
        <th class="input-form" rowspan="2">*Scratch Frame</th>
        <th class="input-form" rowspan="2">*No Cap</th>
        <th class="input-form" rowspan="2">*Burr</th>
        <th class="input-form" colspan="2" scope="col">0.6 N atau lebih (2pcs/hari)</th>
      </tr>
      <tr>
        <th class="input-form" scope="col">A</th>
        <th class="input-form" scope="col">B</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>
          <input type="number" step="1" class="form-control" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par013'].'" readonly';} ?> required>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par014'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par015" name="par015" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par015'].'"';} ?> readonly>
        </td>
        <td>
          <?= renderOkNgSelect('par035', $alldata[0]['par035'] ?? '-'); ?>
        </td>
        <td>
          <?= renderOkNgSelect('par036', $alldata[0]['par036'] ?? '-'); ?>
        </td>
        <td>
          <?= renderOkNgSelect('par037', $alldata[0]['par037'] ?? '-'); ?>
        </td>
        <td>
          <?= renderOkNgSelect('par038', $alldata[0]['par038'] ?? '-'); ?>
        </td>
        <td>
          <?= renderOkNgSelect('par039', $alldata[0]['par039'] ?? '-'); ?>
        </td>
        <td>
          <?= renderOkNgSelect('par040', $alldata[0]['par040'] ?? '-'); ?>
        </td>
        <td>
          <?= renderOkNgSelect('par041', $alldata[0]['par041'] ?? '-'); ?>
        </td>
        <td>
          <input type="number" step="0.00000001" class="form-control" id="par017" name="par017" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par017'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="0.00000001" class="form-control" id="par018" name="par018" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par018'].'"';} ?>>
        </td>
      </tr>
    </tbody>
  </table>
</div>
