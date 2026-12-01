<div class="table-responsive text-nowrap" id="sldb1">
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
<input type="hidden" name="cnt-proses" value="2">
<input type="hidden" id="number-edit" name="number-edit" value=<?php if(isset($alldata)){echo $number;} ?>>
  <table class="table table-striped-columns" 
    >
    <thead align="center">
      <tr>
        <th colspan="15" scope="col"><?php echo nl2br("LD DIE BONDING 1 MACHINE")?></th>
      </tr>
    </thead>
    <thead align="center">
      <tr>
        <th class="input-form" colspan="3" scope="col">Quantity</th>
        <th class="input-form" colspan="11" scope="col">
          <div class="d-flex justify-content-between align-items-center">
            <span>Foregoing Result (Chip = 20pcs/lot & *AuSn = 1 ring(1st sheet)/lot, AuSn Ball = 5pcs/lot)</span>
            <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="setAllForegoingOk()" title="Set semua ke ✔ OK">
              <i class="bi bi-check-all"></i> Semua ✔ OK
            </button>
          </div>
        </th>
        <th class="input-form" rowspan="3" >Remark</th>
      </tr>
      <tr>
        <th class="input-form"  rowspan="2">Input</th>
        <th class="input-form"  rowspan="2">Output</th>
        <th class="input-form"  rowspan="2">Others</th>  
        <th class="input-form"  colspan="2" scope="col">SM</th>
        <th class="input-form"  colspan="4" scope="col">LD</th>
        <th class="input-form"  colspan="4" scope="col">AuSn</th>
        <th class="input-form"  rowspan="2" >AuSn Ball</th>
        
      </tr>
      <tr>      
        <th class="input-form"  >Crack</th>
        <th class="input-form"  >Chipping</th>
        <th class="input-form"  >LD Pos</th>
        <th class="input-form"  >Miss</th>
        <th class="input-form"  >Crack</th>
        <th class="input-form"  >Chipping</th>
        <th class="input-form"  >Input</th>
        <th class="input-form"  >Output</th>
        <th class="input-form"  >NG</th>
        <th class="input-form"  >%</th>
      </tr>
    </thead>
    <thead align="center">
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
          <input type="hidden" id="par016" name="par016" <?php if(isset($alldata)){echo 'value="'.htmlspecialchars((string)$alldata[0]['par016']).'"';} ?>>
        </td>
                <td rowspan="2"><?= renderOkNgSelect('par035', $alldata[0]['par035'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="2"><?= renderOkNgSelect('par036', $alldata[0]['par036'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="2"><?= renderOkNgSelect('par037', $alldata[0]['par037'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="2"><?= renderOkNgSelect('par038', $alldata[0]['par038'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="2"><?= renderOkNgSelect('par039', $alldata[0]['par039'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="2"><?= renderOkNgSelect('par040', $alldata[0]['par040'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="1" >
          <input type="number"  oninput="" step="1" class="form-control" id="par017" name="par017" onkeyup="ausnSLDB1Change()" onchange="ausnSLDB1Change()" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par017'];} ?>>
        </td>
        <td rowspan="1" >
          <input type="number"  oninput="" step="1" class="form-control" id="par018" name="par018" onkeyup="ausnSLDB1Change()" onchange="ausnSLDB1Change()"  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par018'];} ?>>
        </td>
        <td rowspan="1" >
          <input type="text" step="1" class="form-control" id="par019" name="par019"  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par019'];} ?>>
        </td>
        <td rowspan="1" >
          <input type="text" step="1" class="form-control" id="par020" name="par020"  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par020'];} ?>>
        </td>
                <td rowspan="2"><?= renderOkNgSelect('par041', $alldata[0]['par041'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td rowspan="1" >
          <input type="text" step="1" class="form-control" id="par002" name="par002"  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par002'];} ?>>
        </td>
    </tbody>
  </table>
</div>