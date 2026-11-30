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
        <th colspan="5" scope="col">Start Up Check item</th>
        <th rowspan="2">Note</th>
      </tr>
      <tr>
        <th scope="col">A*</th>
        <th scope="col">B*</th>
        <th scope="col">C*</th>
        <th scope="col">D*</th>
        <th scope="col">E*</th>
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
          <td>
            <?= renderOkNgSelect('par003', $alldata[0]['par003'] ?? '-'); ?>
        </td>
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
        <th scope="row">B</th>
        <td>
            <?= renderOkNgSelect('par007', $alldata[0]['par007'] ?? '-'); ?>
        </td>
        <td>
            <?= renderOkNgSelect('par008', $alldata[0]['par008'] ?? '-'); ?>
        </td>
        <td>
            <?= renderOkNgSelect('par009', $alldata[0]['par009'] ?? '-'); ?>
        </td>
        <td>
            <?= renderOkNgSelect('par010', $alldata[0]['par010'] ?? '-'); ?>
        </td>
        <td>
            <?= renderOkNgSelect('par011', $alldata[0]['par011'] ?? '-'); ?>
        </td>
        <td>
            <input class="form-control" id="par012" name="par012" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par012'];} ?>>
        </td>
      </tr>

      <tr>
        <th scope="row">C</th>
        <td>
            <?= renderOkNgSelect('par013', $alldata[0]['par013'] ?? '-'); ?>
        </td>
        <td>
            <?= renderOkNgSelect('par014', $alldata[0]['par014'] ?? '-'); ?>
        </td>
        <td>
            <?= renderOkNgSelect('par015', $alldata[0]['par015'] ?? '-'); ?>
        </td>
        <td>
            <?= renderOkNgSelect('par016', $alldata[0]['par016'] ?? '-'); ?>
        </td>
        <td>
            <?= renderOkNgSelect('par017', $alldata[0]['par017'] ?? '-'); ?>
        </td>
        <td>
            <input class="form-control" id="par018" name="par018" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par018'];} ?>>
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
    <h3>Start up check item :</h3>
    <p>
        A. Cleaning of Cap Set Jigs
        <br>
        Standard : Bersihkan jig Cap Set menggunakan alkohol
    </p>
    <p>
        B. Cleaning of strength measurement machine
        <br>
        Standard : Bersihkan mesin pengukur kekuatan Cap menggunakan alkohol
    </p>
    <p>
        C. Check Ionizer
        <br>
        Standard : Pastikan udara berhembus dari ionizer dan mengarah ke frame yang sedang dikerjakan
    </p>
    <p>
        D. Confirmation of strength measurement machine
        <br>
        Standard : Pastikan mesin bisa dipakai untuk mengukur kekuatan Cap
    </p>
    <p>
        E. Pemeriksaan grounding (Baut pengunci di conductive mat, banana plug, koneksi kabel grounding)
        <br>
        Standard : Terpasang bagus/tidak longgar, lepas, putus.
    </p>
</div>