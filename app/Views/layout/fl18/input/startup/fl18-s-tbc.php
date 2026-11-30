<div class="table-responsive">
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
  <table class="table table-striped-columns">
    <thead align="center">
      <tr>
        <th colspan="10" scope="col"><?php echo nl2br("TIE BAR CUT MACHINE START UP")?></th>
      </tr>
      <tr>
        <th rowspan="2" >Shift</th>
        <th colspan="2" scope="col" >Check item</th>
        <th rowspan="2">Note</th>
      </tr>
      <tr>
        <th scope="col">A*</th>
        <th scope="col">B*</th>
      </tr>
    </thead>

    <tbody>
      <tr>
        <th scope="row">A</th>
        <td>
            <?= renderOkNgSelect('par001', $alldata[0]['par001'] ?? '-'); ?>
        </td>
        <td>
            <?= renderOkNgSelect('par002', $alldata[0]['par002'] ?? '-'); ?>
          </td>
          <td >
            <input class="form-control" id="par003" name="par003" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par003'];} ?>>
          </td>
      </tr>

      <tr>
        <th scope="row">B</th>
        <td>
            <?= renderOkNgSelect('par004', $alldata[0]['par004'] ?? '-'); ?>
        </td>
        <td>
            <?= renderOkNgSelect('par005', $alldata[0]['par005'] ?? '-'); ?>
        </td>
        <td>
            <input class="form-control" id="par006" name="par006" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par006'];} ?>>
        </td>
      </tr>

      <tr>
        <th scope="row">C</th>
        <td>
            <?= renderOkNgSelect('par007', $alldata[0]['par007'] ?? '-'); ?>
        </td>
        <td>
            <?= renderOkNgSelect('par008', $alldata[0]['par008'] ?? '-'); ?>
        </td>
        <td>
            <input class="form-control" id="par009" name="par009" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par009'];} ?>>
        </td>
      </tr>
    </tbody>
  </table>
  <div class="note">
    <h3>Note :</h3>
    <p>
        * : Beri tanda (V) jika kondisi OK/Good atau sudah dilakukan dan beri tanda (X) jika No Good pada hasil start up check
    </p>
    <p>
        Isi bagian note (catatan) apabila melakukan penggantian part, melakukan adjusment, atau terjadi kondisi yang tidak sesuai dengan standart
    </p>
    <h3>Contents :</h3>
    <p>
        A. Cleaning Machine And Working Area
        <br>
        Standard : Bersihkan mesin dan sekitar tempat kerja dari debu atau kotoran menggunakan lap dan dari device yang terjatuh
    </p>
    <p>
        B. Pemeriksaan grounding (Baut pengunci di conductive mat, banana plug, koneksi kabel grounding)
        <br>
        Standard : Terpasang bagus/tidak longgar, lepas, putus
    </p>
</div>