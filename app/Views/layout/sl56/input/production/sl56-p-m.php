<div class="table-responsive" id="slcsm">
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
<input type="hidden" id="number-edit" name="number-edit" value=<?php if(isset($alldata)){echo $number;} ?>>
  <table class="table table-striped-columns" 
    >
    <thead align="center">
      <tr>
        <th colspan="30" scope="col"><?php echo nl2br("MARKING")?></th>
      </tr>
    </thead>
    <thead align="center">
      <tr>
        <th class="input-form" colspan="3" scope="col" >Quantity</th>
        <th class="input-form" rowspan="4" >Yield (%)</th>
        <th class="input-form" colspan="1" scope="col" >Marking Item</th>
        <th class="input-form" colspan="4" scope="col" >Foregoing Inspection <br> Visual (karakter marking) 5 pcs/lot</th>
        <th class="input-form" colspan="4" scope="col" >Sampling Inspection <br> Visual (karakter marking) 20 pcs/tray</th>
        <th class="input-form" rowspan="4" >Note</th>
      </tr>
    
      <tr>
        <th class="input-form"  rowspan="3" >Input</th>
        <th class="input-form"  rowspan="3" >Output</th>
        <th class="input-form"  rowspan="3" >Reject</th>
        <th class="input-form"  rowspan="3" >Model Code</th>
        <th class="input-form"  rowspan="4" >Pecah</th>
        <th class="input-form"  rowspan="4" >Tipis & Pecah</th>
        <th class="input-form"  rowspan="4" >Bentuk huruf</th>
        <th class="input-form"  rowspan="4" >Others</th>
        <th class="input-form"  rowspan="4" >Pecah</th>
        <th class="input-form"  rowspan="4" >Tipis & Pecah</th>
        <th class="input-form"  rowspan="4" >Bentuk huruf</th>
        <th class="input-form"  rowspan="4" >Others</th>
      </tr>
    </thead>
    <tbody>
        <td rowspan="2" >
          <input type="number"  oninput="" step="1" class="form-control" id="par013" name="par013" onkeyup="quantityChange1()" onchange="quantityChange1()" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par013'];} ?>>
        </td>
        <td rowspan="2" >
          <input type="number"  oninput="" step="1" class="form-control" id="par014" name="par014" onkeyup="quantityChange1()" onchange="quantityChange1()" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par014'];} ?>>
        </td>
        <td rowspan="2" >
          <input type="number" step="1" class="form-control" id="par015" name="par015" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par015'];} ?> readonly>
        </td>
        <td rowspan="2" >
          <input type="number" step="0.01" class="form-control" id="par016" name="par016" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par016'];} ?> readonly>
        </td>
        <td rowspan="2" >
          <input type="text" step="1" class="form-control" id="par002" name="par002" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par002'];} ?>>
        </td>
        <td rowspan="2" >
            <?= renderOkNgSelect('par036', $alldata[0]['par036'] ?? '-'); ?>
        </td>
        <td rowspan="2" >
            <?= renderOkNgSelect('par037', $alldata[0]['par037'] ?? '-'); ?>
        </td>
        <td rowspan="2" >
            <?= renderOkNgSelect('par038', $alldata[0]['par038'] ?? '-'); ?>
        </td>
        <td rowspan="2" >
            <?= renderOkNgSelect('par039', $alldata[0]['par039'] ?? '-'); ?>
        </td>
        <td rowspan="2" >
            <?= renderOkNgSelect('par040', $alldata[0]['par040'] ?? '-'); ?>
        </td>
        <td rowspan="2" >
            <?= renderOkNgSelect('par041', $alldata[0]['par041'] ?? '-'); ?>
        </td>
        <td rowspan="2" >
            <?= renderOkNgSelect('par042', $alldata[0]['par042'] ?? '-'); ?>
        </td>
        <td rowspan="2" >
            <?= renderOkNgSelect('par043', $alldata[0]['par043'] ?? '-'); ?>
        </td>
        <td rowspan="1" >
          <input type="text" step="1" class="form-control" id="par003" name="par003" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par003'];} ?>>
        </td>
    </tbody>
  </table>
</div>