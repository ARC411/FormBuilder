<div class="table-responsive" id="sl56-f-ldsm">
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
    <input type="hidden" name="cnt-proses" value="4">
    <input type="hidden" id="number-edit" name="number-edit" value=<?php if(isset($alldata)){echo $number;} ?>>
    <table class="table table-striped-columns">
        <thead align="center">
            <tr>
                <th class="input-form" colspan="6" scope="col">Die Bonding Strength*</th>
                <th class="input-form" colspan="2" scope="col">Wettability area >= 90%</th>
                <th class="input-form"  rowspan="3">Remark</th>
                </tr>
                <tr>
                <th class="input-form"  rowspan="2">Sample</th>
                <th class="input-form"  scope="col" colspan="3">LD Chip & SM</th>

                <th class="input-form"  scope="col" colspan="2">Submount & Stem</th>

                <th class="input-form"  rowspan="2">LD Chip & SM</th>
                <th class="input-form"  rowspan="2">Submount & Stem</th>

            </tr>
            <tr>
                <th class="input-form" scope="col">Result</th>
                <th class="input-form" scope="col">Remain <br> % LD</th>
                <th class="input-form" scope="col">Judge <br> (OK/NG)</th>
                <th class="input-form" scope="col">Result</th>
                <th class="input-form" scope="col">Judge <br> (OK/NG)</th>
            </tr>
        </thead>

        <tbody>
        <tr>
            <th scope="row">Front 1</th>
            <td>
                <input type="number" step="0.00000001" class="form-control" id="par024a" name="par024a" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par024'];} ?>>
            </td>
            <td>
                <input type="number" step="0.00000001" class="form-control" id="par025a" name="par025a" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par025'];} ?>>
            </td>
            <td>
                <?= renderOkNgSelect('par037a', $alldata[0]['par037'] ?? '-'); ?>
            </td>
            <td>
                <input type="number" step="0.00000001" class="form-control" id="par026a" name="par026a" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par026'];} ?>>
            </td>
            <td>
                <?= renderOkNgSelect('par038a', $alldata[0]['par038'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par041a', $alldata[0]['par041'] ?? '-'); ?>
            </td>
            <td>
                <?= renderOkNgSelect('par042a', $alldata[0]['par042'] ?? '-'); ?>
            </td>
            <td>
                <input type="text" class="form-control" id="par003" name="par003" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par003'];} ?>>
            </td>
            </tr>
            <tr>
            <th scope="row">Front 2</th>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par024b" name="par024b"  <?php if(isset($alldata)){echo 'value='.$alldata[1]['par024'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par025b" name="par025b"  <?php if(isset($alldata)){echo 'value='.$alldata[1]['par025'];} ?>>
                </td>
                <td>
                    <?= renderOkNgSelect('par037b', $alldata[1]['par037'] ?? '-'); ?>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par026b" name="par026b"  <?php if(isset($alldata)){echo 'value='.$alldata[1]['par026'];} ?>>
                </td>
                <td>
                    <?= renderOkNgSelect('par038b', $alldata[1]['par038'] ?? '-'); ?>
                </td>
                <td>
                    <?= renderOkNgSelect('par041b', $alldata[1]['par041'] ?? '-'); ?>
                </td>
                <td>
                    <?= renderOkNgSelect('par042b', $alldata[1]['par042'] ?? '-'); ?>
                </td>
    
            </tr>   
            <tr>
            <th scope="row">Back 1</th>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par024c" name="par024c"  <?php if(isset($alldata)){echo 'value='.$alldata[2]['par024'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par025c" name="par025c" <?php if(isset($alldata)){echo 'value='.$alldata[2]['par025'];} ?>>
                </td>
                <td>
                    <?= renderOkNgSelect('par037c', $alldata[2]['par037'] ?? '-'); ?>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par026c" name="par026c" <?php if(isset($alldata)){echo 'value='.$alldata[2]['par026'];} ?>>
                </td>
                <td>
                    <?= renderOkNgSelect('par038c', $alldata[2]['par038'] ?? '-'); ?>
                </td>
                <td>
                    <?= renderOkNgSelect('par041c', $alldata[2]['par041'] ?? '-'); ?>
                </td>
                <td>
                    <?= renderOkNgSelect('par042c', $alldata[2]['par042'] ?? '-'); ?>
                </td>
                
            </tr>
            <tr>
            <th scope="row">Back 2</th>
            <td>
                    <input type="number" step="0.00000001" class="form-control" id="par024d" name="par024d" <?php if(isset($alldata)){echo 'value='.$alldata[3]['par024'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par025d" name="par025d" <?php if(isset($alldata)){echo 'value='.$alldata[3]['par025'];} ?>>
                </td>
                <td>
                    <?= renderOkNgSelect('par037d', $alldata[3]['par037'] ?? '-'); ?>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par026d" name="par026d" <?php if(isset($alldata)){echo 'value='.$alldata[3]['par026'];} ?>>
                </td>
                <td>
                    <?= renderOkNgSelect('par038d', $alldata[3]['par038'] ?? '-'); ?>
                </td>
                <td>
                    <?= renderOkNgSelect('par041d', $alldata[3]['par041'] ?? '-'); ?>
                </td>
                <td>
                    <?= renderOkNgSelect('par042d', $alldata[3]['par042'] ?? '-'); ?>
                </td>

            </tr>
        </tbody>
    </table>
</div>