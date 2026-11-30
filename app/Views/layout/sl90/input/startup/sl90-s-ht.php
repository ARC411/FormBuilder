<div class="table-responsive" id="sl90-s-ht">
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
        <th colspan="19" scope="col"><?php echo nl2br("HOT TEST MACHINE START UP (LD1220TE Type)")?></th>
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
            <input class="form-control" type="number" step=0.001 id="par001" name="par001" onchange="changeRange('par001',0.40,0.60)" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par001'];} ?>>
          </td>
        </tr>

        <tr>
          <td rowspan="8">2</td>
          <td rowspan="8">* Standard Sample Measurement <br> (Pengukuran Standard Sample)</td>
          <td rowspan="8">Ukur standard sample pada setiap holder</td>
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
          <td rowspan="2">4</td>
          <td rowspan="2">* Checking of Clasification <br> *(Memeriksa klasifikasi)</td>
          <td colspan="2">Good Product</td>
          <td>
              <?= renderOkNgSelect('par011', $alldata[0]['par011'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td colspan="2">NG Product</td>
          <td>
              <?= renderOkNgSelect('par012', $alldata[0]['par012'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >5</td>
          <td >* Cleaning of Machine <br> *(Membersihkan Mesin)</td>
          <td colspan="2">Bersihkan mesin dari debu atau kotoran dengan Lap dan dari device yang terjatuh.</td>
          <td>
              <?= renderOkNgSelect('par013', $alldata[0]['par013'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td rowspan="8">6</td>
          <td rowspan="8">* Cek temperature holder <br> * (Memeriksa temperatur holder)</td>
          <td rowspan="8">59° ~ 61 °C</td>
          <td >1</td>
          <td>
              <?= renderOkNgSelect('par014', $alldata[0]['par014'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >2</td>
          <td>
              <?= renderOkNgSelect('par015', $alldata[0]['par015'] ?? '-'); ?>
            </td>
        </tr>
        <tr>
          <td >3</td>
          <td>
              <?= renderOkNgSelect('par016', $alldata[0]['par016'] ?? '-'); ?>
            </td>
        </tr>
        <tr>
          <td >4</td>
          <td>
              <?= renderOkNgSelect('par017', $alldata[0]['par017'] ?? '-'); ?>
            </td>
        </tr>
        <tr>
          <td >5</td>
          <td>
              <?= renderOkNgSelect('par018', $alldata[0]['par018'] ?? '-'); ?>
            </td>
        </tr>
        <tr>
          <td >6</td>
          <td>
              <?= renderOkNgSelect('par019', $alldata[0]['par019'] ?? '-'); ?>
            </td>
        </tr>
        <tr>
          <td >7</td>
          <td>
              <?= renderOkNgSelect('par020', $alldata[0]['par020'] ?? '-'); ?>
            </td>
        </tr>
        <tr>
          <td >8</td>
          <td>
              <?= renderOkNgSelect('par021', $alldata[0]['par021'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >7</td>
          <td >* Check & Wear Safety goggles <br> *(Memeriksa & memakai kacamata pengaman)</td>
          <td colspan="2">Check kondisi kacamata pengaman <br> Ketika mengukur model High Power, harus menggunakan kacamata pengaman</td>
          <td>
              <?= renderOkNgSelect('par022', $alldata[0]['par022'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >8</td>
          <td >* Check Over Ride Setting, Cover Panel & Door Lock <br> *(Memeriksa setting over ride, panel penutup & kunci pintu)</td>
          <td colspan="2">Confirm setting Over Ride "OFF" <br> Confirm semua bagian panel penutup mesin <br> Confirm kunci pintu saat auto running</td>
          <td>
              <?= renderOkNgSelect('par023', $alldata[0]['par023'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >9</td>
          <td >* Check movement of sensor at holder unit of supply position <br> *(Memeriksa pergerakan sensor pada unit holder)</td>
          <td colspan="2">Check pergerakan sensor pada holder stage open/close <br> Ketika pressing-down device tertutup dan output sensor terbuka</td>
          <td>
              <?= renderOkNgSelect('par024', $alldata[0]['par024'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td >10</td>
          <td >* Check Hot blower temperature</td>
          <td colspan="2">Pastikan bahwa temperature (A sensor) dari hot blower berada dibawah ± 1°C dari setting temperature</td>
          <td>
              <?= renderOkNgSelect('par025', $alldata[0]['par025'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
          <td colspan="4" >Note</td>
          <td >
            <input class="form-control" type="text" id="par026" name="par026" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par026'];} ?>>
          </td>
        </tr>
    </tbody>   
    </table>
</div>