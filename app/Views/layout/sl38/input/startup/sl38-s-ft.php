<div class="table-responsive" id="sl38-s-ft">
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
        <th colspan="19" scope="col"><?php echo nl2br("FINAL TEST MACHINE START UP\n Alphax (LD1360AHP) Single Laser 3.8")?></th>
        </tr>
    </thead>
    <thead align="center">
        <tr>
            <th scope="col" >No</th>
            <th scope="col" >Start Up Check Item</th>
            <th colspan="2" scope="col" >Standard</th>
            <th scope="col" >Hasil Start Up</th>
        </tr>
    </thead>

    <tbody>
        <tr>
          <td>1</td>
          <td >@ Air Pressure</td>
          <td colspan="2">0.4 ~ 0.6 MPa</td>
          <td >
            <input class="form-control" type="number" step=0.001 id="par001" name="par001" onchange="changeRange('par001',0.4,0.6)" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par001'];} ?>>
          </td>
        </tr>

        <tr>
          <td rowspan="9">2</td>
          <td rowspan="9">* Standard Sample Measurement <br> (Pengukuran Standard Sample)</td>
          <td rowspan="9">Ukur standard sample pada setiap holder</td>
          <td >Holder</td>
          <td ></td>
        </tr>

        <tr>
          <td >1</td>
          <td>
            <?= renderOkNgSelect('par002', $alldata[0]['par002'] ?? '-'); ?>
        </td>
        </tr>
        <tr>
          <td >2</td>
          <td>
            <?= renderOkNgSelect('par003', $alldata[0]['par003'] ?? '-'); ?>
        </td>
        </tr>
        <tr>
          <td >3</td>
          <td>
            <?= renderOkNgSelect('par004', $alldata[0]['par004'] ?? '-'); ?>
        </td>
        </tr>
        <tr>
          <td >4</td>
          <td>
            <?= renderOkNgSelect('par005', $alldata[0]['par005'] ?? '-'); ?>
        </td>
        </tr>
        <tr>
          <td >5</td>
          <td>
            <?= renderOkNgSelect('par006', $alldata[0]['par006'] ?? '-'); ?>
        </td>
        </tr>
        <tr>
          <td >6</td>
          <td>
            <?= renderOkNgSelect('par007', $alldata[0]['par007'] ?? '-'); ?>
        </td>
        </tr>
        <tr>
          <td >7</td>
          <td>
            <?= renderOkNgSelect('par008', $alldata[0]['par008'] ?? '-'); ?>
        </td>
        </tr>
        <tr>
          <td >8</td>
          <td>
            <?= renderOkNgSelect('par009', $alldata[0]['par009'] ?? '-'); ?>
        </td>
        </tr>

        <tr>
          <td >3</td>
          <td >* Checking of Contact pin <br> (Memeriksa Contact Pin)</td>
          <td colspan="2">Check kondisi probe pin holder apakah terjadi pembengkokan, patah.</td>
          <td>
            <?= renderOkNgSelect('par010', $alldata[0]['par010'] ?? '-'); ?>
        </td>
        </tr>

        <tr>
          <td rowspan="9">4</td>
          <td rowspan="9">@ Check temperature <br> (Memeriksa temperature)</td>
          <td rowspan="9">Check temperatur pada setiap holder <br> 25°C ± 1°C</td>
          <td >Holder</td>
          <td ></td>
        </tr>

        <tr>
          <td >1</td>
          <td >
            <input class="form-control" type="number" step=0.001 id="par011" name="par011" onchange="changeRange('par011',24,26)" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par011'];} ?>>
          </td>
        </tr>
        <tr>
          <td >2</td>
          <td >
            <input class="form-control" type="number" step=0.001 id="par012" name="par012" onchange="changeRange('par012',24,26)" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par012'];} ?>>
          </td>
        </tr>
        <tr>
          <td >3</td>
          <td >
            <input class="form-control" type="number" step=0.001 id="par013" name="par013" onchange="changeRange('par013',24,26)" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par013'];} ?>>
          </td>
        </tr>
        <tr>
          <td >4</td>
          <td >
            <input class="form-control" type="number" step=0.001 id="par014" name="par014" onchange="changeRange('par014',24,26)" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par014'];} ?>>
          </td>
        </tr>
        <tr>
          <td >5</td>
          <td >
            <input class="form-control" type="number" step=0.001 id="par015" name="par015" onchange="changeRange('par015',24,26)" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par015'];} ?>>
          </td>
        </tr>
        <tr>
          <td >6</td>
          <td >
            <input class="form-control" type="number" step=0.001 id="par016" name="par016" onchange="changeRange('par016',24,26)" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par016'];} ?>>
          </td>
        </tr>
        <tr>
          <td >7</td>
          <td >
            <input class="form-control" type="number" step=0.001 id="par017" name="par017" onchange="changeRange('par017',24,26)" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par017'];} ?>>
          </td>
        </tr>
        <tr>
          <td >8</td>
          <td >
            <input class="form-control" type="number" step=0.001 id="par018" name="par018" onchange="changeRange('par018',24,26)" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par018'];} ?>>
          </td>
        </tr>

        <tr>
          <td >5</td>
          <td >* Check Over ride Setting <br> *(Memeriksa pengaturan over ride)</td>
          <td colspan="2">Konfirmasi pengaturan over ride ke "OFF"</td>
          <td>
            <?= renderOkNgSelect('par019', $alldata[0]['par019'] ?? '-'); ?>
        </td>
        </tr>

        <tr>
          <td >6</td>
          <td >* Cleaning of Machine <br> *(Membersihkan Mesin)</td>
          <td colspan="2">Bersihkan mesin dari debu atau kotoran dengan Lap dan dari device yang terjatuh.</td>
          <td>
            <?= renderOkNgSelect('par020', $alldata[0]['par020'] ?? '-'); ?>
        </td>
        </tr>

        <tr>
          <td colspan="4" >Note</td>
          <td >
            <input class="form-control" type="text" id="par021" name="par021" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par021'];} ?>>
          </td>
        </tr>
    </tbody>   
    </table>
</div>