<?php
/**
 * FORM INPUT - SL56-P-WBH (SL-WB-008 Revisi 08)
 * Production Control Sheet Wire Bonding - Single Laser Ø 5.6 (All model type)
 * Catatan kompatibilitas DB:
 *   par002=Gold Wire Lot No. (VARCHAR(11)), par003=Assy. Lot No. (VARCHAR(11))
 *   par013=In, par014=Out, par015=NG (Yield par016 dihapus Rev 07, auto via quantityChange4())
 *   par004=Ball Pos., par005=Ball Size X, par006=Ball Size Y, par007=Loop Shape (✔ / ✖)
 *   par027=Ket: ✔ = HP (High Power) @ ('✔' atau '-')
 *   Pull Test (Sample 1=row[0], Sample 2=row[1]):
 *     LD1..4: par017/par035 .. par020/par038 | SM1..4: par021/par039 .. par024/par042 | PD: par025/par043 (baru Rev 08)
 */
if (!function_exists('hcGetInputVal')) {
    function hcGetInputVal($alldata, int $rowIdx, string $colDb): string {
        if (!is_array($alldata) || $colDb === '') return '';
        $baseCol = preg_replace('/[a-z]$/i', '', $colDb);
        if (isset($alldata[$rowIdx][$colDb])) return (string)$alldata[$rowIdx][$colDb];
        if (isset($alldata[$rowIdx][$baseCol])) return (string)$alldata[$rowIdx][$baseCol];
        if ($rowIdx === 0 && isset($alldata[0][$colDb])) return (string)$alldata[0][$colDb];
        return '';
    }
}
if (!function_exists('renderOkNgSelect')) {
    function renderOkNgSelect($id, $val = '-', $class = 'form-select text-center wbh-okng-sel') {
        $valU = strtoupper(trim((string)$val));
        $selOk   = ($val === '✔' || in_array($valU, ['OK', 'GO', 'PASS', '✔', 'V', 'CHECK'], true)) ? ' selected' : '';
        $selNg   = ($val === '✖' || in_array($valU, ['NG', 'NOT', '✖', 'X'], true)) ? ' selected' : '';
        $selDash = (!$selOk && !$selNg) ? ' selected' : '';
        return '<select id="' . $id . '" name="' . $id . '" class="' . $class . '" style="min-width: 92px;">
            <option value="-"' . $selDash . '>-</option>
            <option value="✔"' . $selOk . '>✔ (OK)</option>
            <option value="✖"' . $selNg . '>✖ (NG)</option>
        </select>';
    }
}
if (!function_exists('renderPullPosSelect')) {
    function renderPullPosSelect(string $id, string $val = '-'): string {
        $v = strtoupper(trim($val));
        $opts = ['-', 'A', 'B', 'C', 'D', 'E'];
        if (!in_array($v, $opts, true)) $v = '-';
        $html = '<select id="' . $id . '" name="' . $id . '" class="form-select text-center" style="min-width: 66px;">';
        foreach ($opts as $o) {
            $html .= '<option value="' . $o . '"' . ($v === $o ? ' selected' : '') . '>' . $o . '</option>';
        }
        return $html . '</select>';
    }
}
$isEdit = !empty($alldata);
$hpRaw  = trim(hcGetInputVal($alldata ?? null, 0, 'par027'));
$hpIsCheck = ($hpRaw === '✔' || in_array(strtoupper($hpRaw), ['OK', 'V', 'HP', 'YES'], true));
$pullFields = [
    ['val' => 'par017', 'pos' => 'par035'], // LD1
    ['val' => 'par018', 'pos' => 'par036'], // LD2
    ['val' => 'par019', 'pos' => 'par037'], // LD3
    ['val' => 'par020', 'pos' => 'par038'], // LD4
    ['val' => 'par021', 'pos' => 'par039'], // SM1
    ['val' => 'par022', 'pos' => 'par040'], // SM2
    ['val' => 'par023', 'pos' => 'par041'], // SM3
    ['val' => 'par024', 'pos' => 'par042'], // SM4
    ['val' => 'par025', 'pos' => 'par043'], // PD
];
?>
<div class="table-responsive" id="sl56-p-wbh">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="2">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SL-WB-008 REV. 08</strong> — Wire Bonding Single Laser Ø 5.6 (All model type)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl56WbhSetAllOk()" title="Set semua Foregoing Inspection ke ✔ OK">
            Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center mb-3">
        <thead align="center">
            <tr>
                <th colspan="10" scope="col">
                    PRODUCTION CONTROL SHEET WIRE BONDING — Single Laser Ø 5.6 All Model Type (SL-WB-008 REV. 08)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 120px;">Gold Wire Lot No.</th>
                <th class="input-form" rowspan="3" style="min-width: 120px;">Assy. Lot No.</th>
                <th class="input-form" colspan="3" scope="col">Quantity</th>
                <th class="input-form" colspan="4" scope="col">Foregoing Inspection (40 pcs/lot) (✔ / ✖)</th>
                <th class="input-form" rowspan="3" style="min-width: 115px;">Ket:<br>✔ = HP (High Power) @</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">In</th>
                <th class="input-form" rowspan="2">Out</th>
                <th class="input-form" rowspan="2">NG</th>
                <th class="input-form" rowspan="2">Ball Pos.</th>
                <th class="input-form" colspan="2" scope="col">Ball Size</th>
                <th class="input-form" rowspan="2">Loop Shape</th>
            </tr>
            <tr>
                <th class="input-form">X</th>
                <th class="input-form">Y</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="text" maxlength="11" class="form-control text-center" id="par002" name="par002" placeholder="Gold Wire Lot No." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>">
                </td>
                <td>
                    <input type="text" maxlength="11" class="form-control text-center" id="par003" name="par003" placeholder="Assy. Lot No." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 80px;" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="In">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 80px;" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Out">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center bg-light" style="min-width: 75px;" id="par015" name="par015" readonly value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" placeholder="NG">
                </td>
                <td><?= renderOkNgSelect('par004', hcGetInputVal($alldata ?? null, 0, 'par004')); ?></td>
                <td><?= renderOkNgSelect('par005', hcGetInputVal($alldata ?? null, 0, 'par005')); ?></td>
                <td><?= renderOkNgSelect('par006', hcGetInputVal($alldata ?? null, 0, 'par006')); ?></td>
                <td><?= renderOkNgSelect('par007', hcGetInputVal($alldata ?? null, 0, 'par007')); ?></td>
                <td>
                    <select id="par027" name="par027" class="form-select text-center">
                        <option value="-" <?= !$hpIsCheck ? 'selected' : '' ?>>- (Common)</option>
                        <option value="✔" <?= $hpIsCheck ? 'selected' : '' ?>>✔ (High Power)</option>
                    </select>
                </td>
            </tr>
        </tbody>
    </table>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="19" scope="col">Lakukan wire pull test 2pcs/shift*</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 90px;">Sample</th>
                <th class="input-form" scope="col" colspan="8">LD</th>
                <th class="input-form" scope="col" colspan="8">SM</th>
                <th class="input-form" scope="col" colspan="2" rowspan="2">PD</th>
            </tr>
            <tr>
                <th class="input-form" scope="col" colspan="2">LD1</th>
                <th class="input-form" scope="col" colspan="2">LD2</th>
                <th class="input-form" scope="col" colspan="2">LD3</th>
                <th class="input-form" scope="col" colspan="2">LD4</th>
                <th class="input-form" scope="col" colspan="2">SM1</th>
                <th class="input-form" scope="col" colspan="2">SM2</th>
                <th class="input-form" scope="col" colspan="2">SM3</th>
                <th class="input-form" scope="col" colspan="2">SM4</th>
            </tr>
            <tr>
                <?php for ($k = 0; $k < 9; $k++): ?>
                <th class="input-form" scope="col">Val</th>
                <th class="input-form" scope="col">Pos</th>
                <?php endfor; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ([['idx' => 0, 'sfx' => 'a', 'lbl' => 'Sample 1'], ['idx' => 1, 'sfx' => 'b', 'lbl' => 'Sample 2']] as $sRow): ?>
            <tr>
                <th scope="row"><?= $sRow['lbl'] ?></th>
                <?php foreach ($pullFields as $pf):
                    $vid = $pf['val'] . $sRow['sfx'];
                    $pid = $pf['pos'] . $sRow['sfx'];
                ?>
                <td>
                    <input type="number" step="0.01" min="0" class="form-control text-center" style="min-width: 68px;" id="<?= $vid ?>" name="<?= $vid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, $sRow['idx'], $pf['val'])) ?>" placeholder="0">
                </td>
                <td>
                    <?= renderPullPosSelect($pid, hcGetInputVal($alldata ?? null, $sRow['idx'], $pf['pos'])); ?>
                </td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
function sl56WbhSetAllOk() {
    var box = document.getElementById('sl56-p-wbh');
    if (!box) return;
    box.querySelectorAll('.wbh-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
</script>
