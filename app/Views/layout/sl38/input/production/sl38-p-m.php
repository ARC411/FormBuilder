<div class="table-responsive" id="sl38-p-m">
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
        <th colspan="29" scope="col"><?php echo nl2br("PRODUCTION PROCESS CONTROL SHEET MARKING")?></th>
      </tr>
    </thead>
    <thead align="center">
      <tr>
        <th class="input-form" colspan="3" scope="col" >Quantity</th>
        <th class="input-form" colspan="1" scope="col" >Marking Item</th>
        <th class="input-form" colspan="4" scope="col" >Foregoing Inspection</th>
        <th class="input-form" rowspan="2" scope="col" >Remark</th>
      </tr>
      <tr>
        <th class="input-form" >Input</th>
        <th class="input-form" >Output</th>
        <th class="input-form" >Reject</th>
        <th class="input-form" >Model Code</th>
        <th class="input-form" >Posisi pada Cap</th>
        <th class="input-form" >Tipis & Pecah</th>
        <th class="input-form" >Bentuk</th>
        <th class="input-form" >Others</th>
      </tr>
    </thead>
    <tbody>
        <td >
          <input type="number" step="1" class="form-control" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par013']." readonly";} ?>>
        </td>
        <td >
          <input type="number" step="1" class="form-control" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par014'];} ?>>
        </td>
        <td >
          <input type="number" step="0.00000001" class="form-control" id="par015" name="par015" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par015']." ";} ?> readonly>
        </td>
        <td >
          <input type="text" step="0.00000001" class="form-control" id="par002" name="par002" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par002'];} ?> readonly>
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
        <td >
          <input type="text" class="form-control" id="par003" name="par003" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par003'];} ?>>
        </td>

    </tbody>
  </table>
</div>