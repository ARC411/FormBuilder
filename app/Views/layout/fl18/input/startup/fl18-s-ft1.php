<div class="table-responsive" id="fl18-s-ft1">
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
<input type="hidden" id="cnt-proses" name="cnt-proses" value="3">
<input type="hidden" id="number-edit" name="number-edit" value=<?php if(isset($alldata)){echo $number;} ?>>
    <table class="table table-striped-columns" 
    >
    <thead align="center">
        <tr>
            <th colspan="9" scope="col"><?php echo nl2br("VERIFICATION START UP OF FINAL TEST MACHINE")?></th>
        </tr>
    </thead>
    <thead align="center">
        <tr>
            <th rowspan="3">No</th>
            <th rowspan="3">Start up Check Item</th>
            <th colspan="3" rowspan="3"></th>
            <th rowspan="3">Standard</th>
            <th colspan="3" scope="col">Hasil Start Up</th>
        </tr>
        <tr>
            <th colspan="3">Check</th>
        </tr>
        <tr>
            <th >Actual</th>
            <th >Adjust <br> YES / NO</th>
            <th >After Adjust</th>
        </tr>
    </thead>

    <tbody>
        <tr>
            <td >1</td>
            <td >Pemeriksaan Air Pressure</td>
            <td colspan="3"></td>
            <td >0.4 ~ 0.6 Mpa</td>
            <td >
                <input class="form-control" type="number" step="0.00000001" onchange="changeRange('par001',0.4,0.6)" id="par001" name="par001" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par001'];} ?>>
            </td>
            <td >
                <input class="form-control" type="number" step="0.00000001" onchange="changeRange('par002',0.4,0.6)" id="par002" name="par002" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par002'];} ?>>
            </td>
            <td >
                <input class="form-control" type="number" step="0.00000001" onchange="changeRange('par003',0.4,0.6)" id="par003" name="par003" placeholder="" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par003'];} ?>>
            </td>
        </tr>

        <tr>
            <td rowspan="8">2</td>
            <td rowspan="8">Start Up Sample Measurement</td>
            <td rowspan="8">Ukur start up <br> sample pada <br> setiap holder</td>
            <td rowspan="8">H <br> O <br> L <br> D <br> E <br> R </td>
            <td >1</td>
            <td></td>
            <td>
                <?= renderOkNgSelect('par004a', $alldata[0]['par004'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par004b', $alldata[1]['par004'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par004c', $alldata[2]['par004'] ?? '-'); ?>
            </td>
        </tr>

       <tr>
            <td >2</td>
            <td></td>
            <td>
                <?= renderOkNgSelect('par005a', $alldata[0]['par005'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par005b', $alldata[1]['par005'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par005c', $alldata[2]['par005'] ?? '-'); ?>
            </td>
       </tr>

       <tr>
            <td >3</td>
            <td></td>
            <td>
                <?= renderOkNgSelect('par006a', $alldata[0]['par006'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par006b', $alldata[1]['par006'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par006c', $alldata[2]['par006'] ?? '-'); ?>
            </td>
       </tr>

       <tr>
            <td >4</td>
            <td></td>
            <td>
                <?= renderOkNgSelect('par007a', $alldata[0]['par007'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par007b', $alldata[1]['par007'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par007c', $alldata[2]['par007'] ?? '-'); ?>
            </td>
       </tr>

       <tr>
            <td >5</td>
            <td></td>
            <td>
                <?= renderOkNgSelect('par008a', $alldata[0]['par008'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par008b', $alldata[1]['par008'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par008c', $alldata[2]['par008'] ?? '-'); ?>
            </td>
       </tr>

       <tr>
            <td >6</td>
            <td></td>
            <td>
                <?= renderOkNgSelect('par009a', $alldata[0]['par009'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par009b', $alldata[1]['par009'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par009c', $alldata[2]['par009'] ?? '-'); ?>
            </td>
       </tr>

       <tr>
            <td >7</td>
            <td></td>
            <td>
                <?= renderOkNgSelect('par010a', $alldata[0]['par010'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par010b', $alldata[1]['par010'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par010c', $alldata[2]['par010'] ?? '-'); ?>
            </td>
       </tr>

       <tr>
            <td >8</td>
            <td></td>
            <td>
                <?= renderOkNgSelect('par011a', $alldata[0]['par011'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par011b', $alldata[1]['par011'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par011c', $alldata[2]['par011'] ?? '-'); ?>
            </td>
       </tr>

       <tr>
            <td >3</td>
            <td >Pengukuran sample OK dan NG</td>
            <td colspan="3">Pastikan sample OK dijudgement OK <br> (masuk ke tray rank 1) dan sample NG <br> dijudgement NG (masuk ke box NG)</td>
            <td></td>
            <td>
                <?= renderOkNgSelect('par012a', $alldata[0]['par012'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par012b', $alldata[1]['par012'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par012c', $alldata[2]['par012'] ?? '-'); ?>
            </td>
       </tr>
       
       <tr>
            <td >4</td>
            <td >Pemeriksaan Contact Pin</td>
            <td colspan="3">Cek kondisi probe pin holder apakah <br> terjadi pembengkokan, patah</td>
            <td></td>
            <td>
                <?= renderOkNgSelect('par013a', $alldata[0]['par013'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par013b', $alldata[1]['par013'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par013c', $alldata[2]['par013'] ?? '-'); ?>
            </td>
       </tr>

       <tr>
            <td >5</td>
            <td >Cleaning Machine</td>
            <td colspan="3">Bersihkan mesin dari debu atau <br> kotoran dengan lap dan dari device <br> yang terjatuh</td>
            <td></td>
            <td>
                <?= renderOkNgSelect('par014a', $alldata[0]['par014'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par014b', $alldata[1]['par014'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par014c', $alldata[2]['par014'] ?? '-'); ?>
            </td>
       </tr>

       <tr>
            <td >6</td>
            <td >Cek Temperature dalam mesin Final <br> Test</td>
            <td colspan="3">Lihat temperature pada digital <br> thermometer di dalam mesin FT <br> Standard : 22 ~ 28°C</td>
            <td></td>
            <td >
                <input class="form-control" type="number" step="0.00000001" onchange="changeRange('par015',22,28)" id="par015" name="par015" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par015'];} ?>>
            </td>
            <td >
                <input class="form-control" type="number" step="0.00000001" onchange="changeRange('par016',22,28)" id="par016" name="par016" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par016'];} ?>>
            </td>
            <td >
                <input class="form-control" type="number" step="0.00000001" onchange="changeRange('par017',22,28)" id="par017" name="par017" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par017'];} ?>>
            </td>
       </tr>

       <tr>
            <td colspan="6">Confirmation Lot No.</td>
            <td colspan="3">
                <input type="text" step="1" class="form-control" id="par018" name="par018" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par018'];} ?>>
            </td>
       </tr>

       <tr>
            <td colspan="6">NOTE</td>
            <td colspan="3">
                <input type="text" step="1" class="form-control" id="par019" name="par019" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par019'];} ?>>
            </td>
       </tr>


    </tbody>
    <div class="note">
        <h3>KETERANGAN :</h3>
        <p>
            - Beri tanda (V) jika kondisi OK /Good dan beri tanda (X) jika hasil pemeriksaan NG
        </p>
        <p>
            - Tulis nilai hasil pemeriksaan sesuai dengan angka yang ditunjukkan pada masing-masing alat ukur
        </p>
        <p>
            - Apabila nilai hasil pemeriksaan tidak sesuai dengan standard, maka lakukan adjusment sampai mendapatkan nilai yang sesuai dengan standar   
        </p>
        <p>
            - Isi bagian NOTE (Catatan) pada kolom bagian bawah apabila melakukan penggantian part, adjusment, atau kondisi tidak sesuai dengan standar
        </p>
    </div>
    </table>
</div>