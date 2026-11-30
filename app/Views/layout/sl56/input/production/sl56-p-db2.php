<div class="table-responsive" id="sldb1">
<?= csrf_field(); ?>
<?php
if (!function_exists('renderOkNgSelect')) {
    function renderOkNgSelect($id, $val = '-') {
        $val = strtoupper(trim((string)$val));
        $selDash = ($val === '' || $val === '-') ? ' selected' : '';
        $selOk   = ($val === 'OK' || $val === '✔' || $val === 'V' || $val === '0' || $val === '0.0' || $val === '0.00') ? ' selected' : '';
        $selNg   = ($val === 'NG' || $val === '✖' || $val === 'X') ? ' selected' : '';
        if (!$selDash && !$selOk && !$selNg) $selDash = ' selected';
        return '<select id="' . $id . '" name="' . $id . '" class="form-select foregoing-select text-center" style="min-width: 80px;">
            <option value="-"' . $selDash . '>-</option>
            <option value="✔"' . $selOk . '>✔ (OK)</option>
            <option value="✖"' . $selNg . '>✖ (NG)</option>
        </select>';
    }
}
?>
<input type="hidden" name="cnt-proses" value="1">
<input type="hidden" id="number-edit" name="number-edit" value=<?php if(isset($alldata)){echo $number;} ?>>
<input type="hidden" id="par016" name="par016" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par016'].'"';} ?>>
          <table class="table table-striped-columns">
            <thead align="center">
              <tr>
                <th colspan="20" scope="col"><?php echo nl2br("LD DIE BONDING 2 MACHINE")?></th>
              </tr>
            </thead>
            <thead align="center">
            <tr>
                <th class="input-form" colspan="3" scope="col">Quantity</th>
                <th class="input-form" colspan="4" scope="col">
                  <div class="d-flex justify-content-between align-items-center">
                    <span>Foregoing (5 pcs/head/lot)</span>
                    <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="setAllForegoingOk()" title="Set semua ke ✔ OK">
                      <i class="bi bi-check-all"></i> Semua ✔ OK
                    </button>
                  </div>
                </th>
                <th class="input-form" colspan="4" scope="col">Vis Insp (10%/lot)</th>
                <th class="input-form" colspan="8" rowspan="2" scope="col">Die Bonding Strength (1 pcs/head/shift) <br> Standard >= 500g (4.9 N) <br> Standart Model GH04Series & GH05Series* <br> GH0523AD2G >= 6.0 N</th>
                <th class="input-form" rowspan="3">Judge</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">Input</th>
                <th class="input-form" rowspan="2">Output</th>
                <th class="input-form" rowspan="2">NG</th>
                <th class="input-form" colspan="2" scope="col">MSP Chip</th>
                <th class="input-form" colspan="2" scope="col">LD Chip</th>
                <th class="input-form" colspan="2" scope="col">MSP Chip</th>
                <th class="input-form" colspan="2" scope="col">LD Chip</th>
            </tr>
            <tr>
                <th class="input-form" scope="col">Crack</th>
                <th class="input-form" scope="col">Chipping</th>
                <th class="input-form" scope="col">LD Pos</th>
                <th class="input-form" scope="col">Miss</th>
                <th class="input-form" scope="col">Crack</th>
                <th class="input-form" scope="col">Chipping</th>
                <th class="input-form" scope="col">LD Pos</th>
                <th class="input-form" scope="col">Miss</th>
                <th class="input-form" scope="col">1</th>
                <th class="input-form" scope="col">2</th>
                <th class="input-form" scope="col">3</th>
                <th class="input-form" scope="col">4</th>
                <th class="input-form" scope="col">5</th>
                <th class="input-form" scope="col">6</th>
                <th class="input-form" scope="col">7</th>
                <th class="input-form" scope="col">8</th>
            </tr>
        </thead>
            <tbody>
              <tr>
                <td width="120px">
                  <input type="number" step="1" class="form-control" id="par013" name="par013" onkeyup="quantityChange1()" onchange="quantityChange1()" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par013'];} ?>>
                </td>
                <td width="120px">
                  <input type="number" step="1" class="form-control" id="par014" name="par014" onkeyup="quantityChange1()" onchange="quantityChange1()" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par014'];} ?>>
                </td>
                <td width="120px">
                  <input type="number" step="1" class="form-control" id="par015" name="par015" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par015'];} ?> readonly>
                </td>
                                <td style="min-width: 90px;"><?= renderOkNgSelect('par035', $alldata[0]['par035'] ?? '-'); ?></td>
                <td style="min-width: 90px;"><?= renderOkNgSelect('par036', $alldata[0]['par036'] ?? '-'); ?></td>
                <td style="min-width: 90px;"><?= renderOkNgSelect('par037', $alldata[0]['par037'] ?? '-'); ?></td>
                <td style="min-width: 90px;"><?= renderOkNgSelect('par038', $alldata[0]['par038'] ?? '-'); ?></td>
                <td style="min-width: 90px;"><?= renderOkNgSelect('par039', $alldata[0]['par039'] ?? '-'); ?></td>
                <td style="min-width: 90px;"><?= renderOkNgSelect('par040', $alldata[0]['par040'] ?? '-'); ?></td>
                <td style="min-width: 90px;"><?= renderOkNgSelect('par041', $alldata[0]['par041'] ?? '-'); ?></td>
                <td style="min-width: 90px;"><?= renderOkNgSelect('par042', $alldata[0]['par042'] ?? '-'); ?></td>
                
                <td width="100px">
                  <input type="number" step="0.00000001" class="form-control" id="par017" name="par017" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par017'];} ?>>
                </td>
                <td width="100px">
                  <input type="number" step="0.00000001" class="form-control" id="par018" name="par018" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par018'];} ?>>
                </td>
                <td width="100px">
                  <input type="number" step="0.00000001" class="form-control" id="par019" name="par019" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par019'];} ?>>
                </td>
                <td width="100px">
                  <input type="number" step="0.00000001" class="form-control" id="par020" name="par020" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par020'];} ?>>
                </td>
                <td width="100px">
                  <input type="number" step="0.00000001" class="form-control" id="par021" name="par021" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par021'];} ?>>
                </td>
                <td width="100px">
                  <input type="number" step="0.00000001" class="form-control" id="par022" name="par022" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par022'];} ?>>
                </td>
                <td width="100px">
                  <input type="number" step="0.00000001" class="form-control" id="par023" name="par023" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par023'];} ?>>
                </td>
                <td width="100px">
                  <input type="number" step="0.00000001" class="form-control" id="par024" name="par024" <?php if(isset($alldata)){echo 'value='.$alldata[0]['par024'];} ?>>
                </td>
                                <td style="min-width: 90px;"><?= renderOkNgSelect('par043', $alldata[0]['par043'] ?? '-'); ?></td>
              </tr>
            </tbody>
          </table>
        </div>
<script>
function setAllForegoingOk() {
    var selects = document.querySelectorAll('#sldb1 .foregoing-select');
    selects.forEach(function(sel) {
        sel.value = '✔';
    });
}
</script>