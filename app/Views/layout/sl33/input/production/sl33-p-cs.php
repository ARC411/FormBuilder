<div class="table-responsive" id="sl33-p-cs">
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
<input type="hidden" name="cnt-proses" value="5">
<input type="hidden" id="number-edit" name="number-edit" value="<?php if(!empty($alldata) && isset($number)){echo esc($number);} ?>">
    <table class="table table-striped-columns">
    <thead align="center">
        <tr>
        <th colspan="19" scope="col"><?php echo nl2br("PRODUCTION CONTROL SHEET CAP SEAL\n(SINGLE LASER Ø 3.3)")?></th>
        </tr>
    </thead>
    <thead align="center">
        <tr>
        <th class="input-form" colspan="3" scope="col" style="width:25%;">Quantity</th>
        <th class="input-form" rowspan="3">Cap Lot Number</th>
        <th class="input-form" colspan="8" scope="col" >
          <div class="d-flex justify-content-between align-items-center">
            <span>FOR GOING MICROSCOPIC INSPECTION</span>
            <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="setAllForegoingOk()" title="Set semua ke ✔ OK">
              <i class="bi bi-check-all"></i> Semua ✔ OK
            </button>
          </div>
        </th>
        </tr>
    
        <tr> 
        <th class="input-form" rowspan="2">Input</th>
        <th class="input-form" rowspan="2">Output</th>           
        <th class="input-form" rowspan="2">Reject</th>
        <th class="input-form" colspan="8">(20 pcs/Lot)</th>
        </tr>
    
    <tr>         
        <th class="input-form" scope="col">Cap NG</th>
        <th class="input-form" scope="col">Cap Crack</th>
        <th class="input-form" scope="col">Off Center</th>
        <th class="input-form" scope="col">Glass Scratch</th>
        <th class="input-form" scope="col">Stem Scratch</th>
        <th class="input-form" scope="col">Protrution</th>
        <th class="input-form" scope="col">Glass Crack</th>
        <th class="input-form" scope="col">Burry</th>
    </tr>

    </thead>
    <tbody>
        <td rowspan="1" >
            <input type="number"  oninput="" step="1" class="form-control" id="par013" name="par013" onkeyup=quantityChange1() onchange=quantityChange1()  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par013'];} ?>>
        </td>
        <td rowspan="1" >
            <input type="number"  oninput="" step="1" class="form-control" id="par014" name="par014" onkeyup=quantityChange1() onchange=quantityChange1() <?php if(isset($alldata)){echo 'value='.$alldata[0]['par014'];} ?>>
        </td>
        <td rowspan="1" >
            <input type="number"  oninput="" step="1" class="form-control" id="par015" name="par015"  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par015'];} ?>>
        </td>
        <td rowspan="1" >
            <input type="text" step="1" class="form-control" id="par002" name="par002"  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par002'];} ?>>
        </td>
        <td><?= renderOkNgSelect('par035', $alldata[0]['par035'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td><?= renderOkNgSelect('par036', $alldata[0]['par036'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td><?= renderOkNgSelect('par037', $alldata[0]['par037'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td><?= renderOkNgSelect('par038', $alldata[0]['par038'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td><?= renderOkNgSelect('par039', $alldata[0]['par039'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td><?= renderOkNgSelect('par040', $alldata[0]['par040'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td><?= renderOkNgSelect('par041', $alldata[0]['par041'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
        <td><?= renderOkNgSelect('par042', $alldata[0]['par042'] ?? '-', 'form-select foregoing-select text-center'); ?></td>
    </tbody>
    </table>

    <table class="table table-striped-columns" 
    >
    <thead align="center">
    </thead>
    <thead align="center">
        <tr>
            <th class="input-form" scope="col" style="width:25%;">Stem Dimension</th>
            <th class="input-form" scope="col">Cap Length</th>
            <th class="input-form" scope="col">Off Center Measurement</th>
            <th class="input-form" scope="col">Peel Off Test</th>
            <th class="input-form" scope="col">Waktu Pemakaian Upper Electrode (24000 kali)</th>
            <th class="input-form" scope="col">Waktu Pemakaian Middle Electrode (2000 kali)</th>
            <th class="input-form" scope="col">Pergantian Electrode</th>
        </tr>
    </thead>
    
    <tbody>
        <td rowspan="1" >
            <input type="text" step="1" class="form-control" id="par003" name="par003"  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par003'];} ?>>
        </td>
        <td rowspan="1" >
            <input type="text" step="1" class="form-control" id="par004" name="par004"  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par004'];} ?>>
        </td>
        <td><?= renderOkNgSelect('par005', $alldata[0]['par005'] ?? '-'); ?></td>
        <td><?= renderOkNgSelect('par006', $alldata[0]['par006'] ?? '-'); ?></td>
        <td rowspan="1" >
            <input type="number" step="0.0001" class="form-control" id="par016" name="par016"  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par016'];} ?>>
        </td>
        <td rowspan="1" >
            <input type="number" step="0.0001" class="form-control" id="par017" name="par017"  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par017'];} ?>>
        </td>
        <td rowspan="1" >
            <input type="number" step="0.0001" class="form-control" id="par018" name="par018"  <?php if(isset($alldata)){echo 'value='.$alldata[0]['par018'];} ?>>
        </td>
    </tbody>
    </table>
</div>
<script>
function setAllForegoingOk() {
    var selects = document.querySelectorAll('#sl33-p-cs .foregoing-select');
    selects.forEach(function(sel) {
        sel.value = '✔';
    });
}
</script>