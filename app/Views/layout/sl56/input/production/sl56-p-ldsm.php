<div class="table-responsive" id="slcs">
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
          <table class="table table-striped-columns" <?php $selected_device = filter_input(INPUT_POST, 'device',	FILTER_SANITIZE_STRING, FILTER_REQUIRE_ARRAY
            ); if ($selected_device === "sl56"){echo "";}else{echo "";}; ?>
            >
            <thead align="center">
              <tr>
                <th colspan="2" scope="col"><?php echo nl2br("LDSM MACHINE\n(Single Laser 5.6)")?></th>
              </tr>
            </thead>
            <thead align="center">
              <tr>
                <th class="input-form" colspan="2" scope="col">Quantity</th>
              </tr>

              <tr>
                <th class="input-form"  >IN</th>
                <th class="input-form"  >OUT</th>
               </tr>
            </thead>
              
            <tbody>
              <tr>
                <td rowspan="2" >
                  <input type="number"  oninput="" step="1" class="form-control" id="par013" name="par013" onkeyup=quantityChange2() onchange=quantityChange2() <?php if(isset($alldata)){echo 'value='.$alldata[0]['par013'];} ?>>
                </td>
                <td rowspan="2" >
                  <input type="number"  oninput="" step="1" class="form-control" id="par014" name="par014" onkeyup=quantityChange2() onchange=quantityChange2() <?php if(isset($alldata)){echo 'value='.$alldata[0]['par014'];} ?>>
                  <input type="hidden" id="par016" name="par016" <?php if(isset($alldata)){echo 'value="'.htmlspecialchars((string)$alldata[0]['par016']).'"';} ?>>
                </td>
              </tr>
            </tbody>
          </table>

          <table class="table table-striped-columns">
            <thead align="center">
              <tr>
                <th class="input-form" colspan="8" scope="col">Die Bonding Position*</th>
                <th class="input-form" rowspan="3" >AuSn #</th>
                <th class="input-form" rowspan="3" >STEM #</th>
                <th class="input-form" rowspan="3" >Remark</th>
              </tr>
              <tr>
                <!-- <th class="input-form"  rowspan="1"></th> -->
                <th class="input-form"  rowspan="2">Sample</th>
                <th class="input-form"  colspan="3" scope="col">LD Chip & SM</th>

                <th class="input-form"  colspan="4" scope="col">LD Chip (COS) & Stem</th>
               </tr>
                <tr>
                    <th class="input-form" scope="col">Point 1 <br> (Θc)</th>
                    <th class="input-form" scope="col">Point 2 <br> (Xc)</th>
                    <th class="input-form" scope="col">Point 3 <br> (Zo)</th>
                    <th class="input-form" scope="col">Point 4 <br> (X) </th>
                    <th class="input-form" scope="col">Point 5 <br> (Y)</th>
                    <th class="input-form" scope="col">Point 6 <br> (Z)</th>
                    <th class="input-form" scope="col">Point 7 <br> (Θ)</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <th scope="row">Front 1</th>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par017a" name="par017a" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par017'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par018a" name="par018a" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par018'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par019a" name="par019a" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par019'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par020a" name="par020a" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par020'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par021a" name="par021a" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par021'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par022a" name="par022a" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par022'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par023a" name="par023a" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par023'];} ?>>
                    </td>
                    <td>
                        <?= renderOkNgSelect('par035a', $alldata[0]['par035'] ?? '-'); ?>
                    </td>
                    <td>
                        <?= renderOkNgSelect('par036a', $alldata[0]['par036'] ?? '-'); ?>
                    </td>
                    <td >
                        <input type="text" class="form-control" id="par002" name="par002" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par002'];} ?>>
                    </td>
                </tr>


                <tr>
                    <th scope="row">Front 2</th>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par017b" name="par017b" <?php if(isset($alldata)){echo 'value='.$alldata[1]['par017'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par018b" name="par018b" <?php if(isset($alldata)){echo 'value='.$alldata[1]['par018'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par019b" name="par019b" <?php if(isset($alldata)){echo 'value='.$alldata[1]['par019'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par020b" name="par020b" <?php if(isset($alldata)){echo 'value='.$alldata[1]['par020'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par021b" name="par021b" <?php if(isset($alldata)){echo 'value='.$alldata[1]['par021'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par022b" name="par022b" <?php if(isset($alldata)){echo 'value='.$alldata[1]['par022'];} ?>>
                    </td>
                    <td>
                        <input type="number" step="0.00000001" class="form-control" id="par023b" name="par023b" <?php if(isset($alldata)){echo 'value='.$alldata[1]['par023'];} ?>>
                    </td>
                    <td>
                        <?= renderOkNgSelect('par035b', $alldata[1]['par035'] ?? '-'); ?>
                    </td>
                    <td>
                        <?= renderOkNgSelect('par036b', $alldata[1]['par036'] ?? '-'); ?>
                    </td>
                </tr>

                <tr>
                <th scope="row">Back 1</th>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par017c" name="par017c" <?php if(isset($alldata)){echo 'value='.$alldata[2]['par017'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par018c" name="par018c" <?php if(isset($alldata)){echo 'value='.$alldata[2]['par018'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par019c" name="par019c" <?php if(isset($alldata)){echo 'value='.$alldata[2]['par019'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par020c" name="par020c" <?php if(isset($alldata)){echo 'value='.$alldata[2]['par020'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par021c" name="par021c" <?php if(isset($alldata)){echo 'value='.$alldata[2]['par021'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par022c" name="par022c" <?php if(isset($alldata)){echo 'value='.$alldata[2]['par022'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par023c" name="par023c" <?php if(isset($alldata)){echo 'value='.$alldata[2]['par023'];} ?>>
                </td>
                <td>
                    <?= renderOkNgSelect('par035c', $alldata[2]['par035'] ?? '-'); ?>
                </td>
                <td>
                    <?= renderOkNgSelect('par036c', $alldata[2]['par036'] ?? '-'); ?>
                </td>
                
                </tr>
                <tr>
                <th scope="row">Back 2</th>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par017d" name="par017d" <?php if(isset($alldata)){echo 'value='.$alldata[3]['par017'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par018d" name="par018d" <?php if(isset($alldata)){echo 'value='.$alldata[3]['par018'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par019d" name="par019d" <?php if(isset($alldata)){echo 'value='.$alldata[3]['par019'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par020d" name="par020d" <?php if(isset($alldata)){echo 'value='.$alldata[3]['par020'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par021d" name="par021d" <?php if(isset($alldata)){echo 'value='.$alldata[3]['par021'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par022d" name="par022d" <?php if(isset($alldata)){echo 'value='.$alldata[3]['par022'];} ?>>
                </td>
                <td>
                    <input type="number" step="0.00000001" class="form-control" id="par023d" name="par023d" <?php if(isset($alldata)){echo 'value='.$alldata[3]['par023'];} ?>>
                </td>
                <td>
                    <?= renderOkNgSelect('par035d', $alldata[3]['par035'] ?? '-'); ?>
                </td>
                <td>
                    <?= renderOkNgSelect('par036d', $alldata[3]['par036'] ?? '-'); ?>
                </td>
                
                </tr>
            </tbody>
         </table>

        </div>