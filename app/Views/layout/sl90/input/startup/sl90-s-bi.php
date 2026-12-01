<div class="table-responsive" id="sl90-s-bi">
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
<input type="hidden" id="number-edit" name="number-edit" value=<?php if(isset($alldata)){echo $number;} ?>>
    <table class="table table-striped-columns" 
    >
    <thead align="center">
        <tr>
        <th colspan="19" scope="col"><?php echo nl2br("BURN IN MACHINE START UP (Chiller Type)")?></th>
        </tr>
    </thead>
    <thead align="center">
        <tr>
            <th scope="col" >No</th>
            <th scope="col" >Start Up Check Item</th>
            <th scope="col" >Standard</th>
            <th scope="col" >Hasil Start Up</th>
        </tr>
    </thead>

    <tbody>
        <tr>
          <td>1</td>
          <td >*Checking Safety-Device <br> Memeriksa perangkat keamanan</td>
          <td >Lakukan aging dengan ACC, buka tutupnya dengan sengaja dan pastikan power suply berhenti</td>
          <td>
              <?= renderOkNgSelect('par001', $alldata[0]['par001'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td rowspan="2">2</td>
          <td rowspan="2">* Water leak confirmation <br> Konfirmasi kebocoran air</td>
          <td >Pastikan apakah tidak ada kebocoran air pada chiller </td>
          <td>
              <?= renderOkNgSelect('par002', $alldata[0]['par002'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >Pastikan tidak ada kebocoran pipa dari chiller ke heatsink</td>
          <td>
              <?= renderOkNgSelect('par003', $alldata[0]['par003'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >3</td>
          <td >* Confirmation of cooling water level (Chiller) <br> Konfirmasi ketinggian air pada chiller</td>
          <td >Pastikan apakah tidak ada kebocoran air pada chiller </td>
          <td>
              <?= renderOkNgSelect('par004', $alldata[0]['par004'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >4</td>
          <td >* Confirmation of overheating revention temperature (Chiller) <br> Konfirmasi overheat pada chiller</td>
          <td >Setting Temperature 90°C</td>
          <td>
              <?= renderOkNgSelect('par005', $alldata[0]['par005'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >5</td>
          <td >@ Chiller temperatur check <br> Memeriksa suhu chiller</td>
          <td >87°C ~ 93°C</td>
          <td >
            <input class="form-control" type="number" step=0.001 id="par006" name="par006" onchange="changeRange('par006',87,93)" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par006'];} ?>>
          </td>
        </tr>

        <tr>
          <td rowspan="3">6</td>
          <td rowspan="3">* Confirmation of the filter <br> Konfirmasi Filter</td>
          <td >Pastikan filter tidak rusak</td>
          <td>
              <?= renderOkNgSelect('par007', $alldata[0]['par007'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >Pastikan filter tidak ternoda</td>
          <td>
              <?= renderOkNgSelect('par008', $alldata[0]['par008'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >Pastikan filter tidak terlepas</td>
          <td>
              <?= renderOkNgSelect('par009', $alldata[0]['par009'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td rowspan="3">7</td>
          <td rowspan="3">* Confirmation of alumunium tape <br> Konfirmasi alumunium tape</td>
          <td >Pastikan alumunium tape tidak terlepas</td>
          <td>
              <?= renderOkNgSelect('par010', $alldata[0]['par010'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >Pastikan alumunium tape tidak sobek</td>
          <td>
              <?= renderOkNgSelect('par011', $alldata[0]['par011'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >Bersihkan kotoran pada alumunium tape dengan alcohol</td>
          <td>
              <?= renderOkNgSelect('par012', $alldata[0]['par012'] ?? '-'); ?>
            </td>
        </tr>
        
        <tr>
          <td colspan="3" >Note</td>
          <td >
            <input class="form-control" type="text" id="par013" name="par013" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par013'];} ?>>
          </td>
        </tr>
    </tbody>   
    </table>
</div>