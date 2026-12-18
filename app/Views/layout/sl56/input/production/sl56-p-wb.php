<?php
/**
 * FORM INPUT - SL56-P-WB (SL-WB-001 Revisi 08)
 * Production Control Sheet Wire Bonding (Single Laser Ø 5.6)
 * Catatan kompatibilitas DB:
 *   par002=Gold Wire Lot No. (VARCHAR(11)), par003=Assy. Lot No. (VARCHAR(11))
 *   par013=Input, par014=Output, par015=NG, par016=Yield (tetap sesuai SL-WB-001 Rev 08 via quantityChange1())
 *   par035=Ball Pos., par036=Ball Size, par037=Loop Shape (✔ / ✖)
 *   Sample 1: par017/par004 (MS1), par018/par005 (MS2), par019/par006 (LD), par020/par007 (PD)
 *   Sample 2: par021/par038 (MS1), par022/par039 (MS2), par023/par040 (LD), par024/par041 (PD)
 */
if (!function_exists('hcGetInputVal')) {
    function hcGetInputVal($alldata, int $rowIdx, string $colDb): string {
        if (!is_array($alldata) || $colDb === '') return '';
        $baseCol = preg_replace('/[a-z]$/i', '', $colDb);
        if (isset($alldata[$rowIdx][$colDb])) return (string)$alldata[$rowIdx][$colDb];
        if (isset($alldata[$rowIdx][$baseCol])) return (string)$alldata[$rowIdx][$baseCol];
        if (isset($alldata[0][$colDb])) return (string)$alldata[0][$colDb];
        return '';
    }
}
if (!function_exists('renderOkNgSelect')) {
    function renderOkNgSelect($id, $val = '-', $class = 'form-select text-center wb-okng-sel') {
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
        $html = '<select id="' . $id . '" name="' . $id . '" class="form-select text-center" style="min-width: 68px;">';
        foreach ($opts as $o) {
            $html .= '<option value="' . $o . '"' . ($v === $o ? ' selected' : '') . '>' . $o . '</option>';
        }
        return $html . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
?>
<div class="table-responsive" id="sl56-p-wb">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SL-WB-001 REV. 08</strong> — Production Control Sheet Wire Bonding (Single Laser Ø 5.6)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl56WbSetAllOk()" title="Set semua Foregoing Inspection ke ✔ OK">
            Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center mb-3">
        <thead align="center">
            <tr>
                <th colspan="9" scope="col">
                    PRODUCTION CONTROL SHEET WIRE BONDING (Single Laser Ø 5.6 - SL-WB-001 REV. 08)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2" style="min-width: 120px;">Gold Wire Lot No.</th>
                <th class="input-form" rowspan="2" style="min-width: 120px;">Assy. Lot No.</th>
                <th class="input-form" colspan="4" scope="col">Quantity</th>
                <th class="input-form" colspan="3" scope="col">Foregoing Inspection (40 pcs/lot) (✔ / ✖)</th>
            </tr>
            <tr>
                <th class="input-form">Input</th>
                <th class="input-form">Output</th>
                <th class="input-form">NG</th>
                <th class="input-form">Yield</th>
                <th class="input-form">Ball Pos.</th>
                <th class="input-form">Ball Size</th>
                <th class="input-form">Loop Shape</th>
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
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par013" name="par013" onkeyup="quantityChange1()" onchange="quantityChange1()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par014" name="par014" onkeyup="quantityChange1()" onchange="quantityChange1()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center bg-light" style="min-width: 75px;" id="par015" name="par015" readonly value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" placeholder="NG">
                </td>
                <td>
                    <input type="number" step="0.01" class="form-control text-center bg-light" style="min-width: 80px;" id="par016" name="par016" readonly value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>" placeholder="Yield">
                </td>
                <td><?= renderOkNgSelect('par035', hcGetInputVal($alldata ?? null, 0, 'par035')); ?></td>
                <td><?= renderOkNgSelect('par036', hcGetInputVal($alldata ?? null, 0, 'par036')); ?></td>
                <td><?= renderOkNgSelect('par037', hcGetInputVal($alldata ?? null, 0, 'par037')); ?></td>
            </tr>
        </tbody>
    </table>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="16" scope="col">Lakukan wire pull test 2pcs/shift*</th>
            </tr>
            <tr>
                <th class="input-form" scope="col" colspan="8">Sample 1</th>
                <th class="input-form" scope="col" colspan="8">Sample 2</th>
            </tr>
            <tr>
                <th class="input-form" scope="col" colspan="2">MS 1</th>
                <th class="input-form" scope="col" colspan="2">MS 2</th>
                <th class="input-form" scope="col" colspan="2">LD</th>
                <th class="input-form" scope="col" colspan="2">PD</th>
                <th class="input-form" scope="col" colspan="2">MS 1</th>
                <th class="input-form" scope="col" colspan="2">MS 2</th>
                <th class="input-form" scope="col" colspan="2">LD</th>
                <th class="input-form" scope="col" colspan="2">PD</th>
            </tr>
            <tr>
                <?php for ($k = 0; $k < 8; $k++): ?>
                <th class="input-form" scope="col">Val</th>
                <th class="input-form" scope="col">Pos</th>
                <?php endfor; ?>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><input type="number" step="0.01" min="0" class="form-control text-center" style="min-width: 70px;" id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" placeholder="0"></td>
                <td><?= renderPullPosSelect('par004', hcGetInputVal($alldata ?? null, 0, 'par004')); ?></td>
                <td><input type="number" step="0.01" min="0" class="form-control text-center" style="min-width: 70px;" id="par018" name="par018" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" placeholder="0"></td>
                <td><?= renderPullPosSelect('par005', hcGetInputVal($alldata ?? null, 0, 'par005')); ?></td>
                <td><input type="number" step="0.01" min="0" class="form-control text-center" style="min-width: 70px;" id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" placeholder="0"></td>
                <td><?= renderPullPosSelect('par006', hcGetInputVal($alldata ?? null, 0, 'par006')); ?></td>
                <td><input type="number" step="0.01" min="0" class="form-control text-center" style="min-width: 70px;" id="par020" name="par020" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>" placeholder="0"></td>
                <td><?= renderPullPosSelect('par007', hcGetInputVal($alldata ?? null, 0, 'par007')); ?></td>
                <td><input type="number" step="0.01" min="0" class="form-control text-center" style="min-width: 70px;" id="par021" name="par021" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>" placeholder="0"></td>
                <td><?= renderPullPosSelect('par038', hcGetInputVal($alldata ?? null, 0, 'par038')); ?></td>
                <td><input type="number" step="0.01" min="0" class="form-control text-center" style="min-width: 70px;" id="par022" name="par022" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par022')) ?>" placeholder="0"></td>
                <td><?= renderPullPosSelect('par039', hcGetInputVal($alldata ?? null, 0, 'par039')); ?></td>
                <td><input type="number" step="0.01" min="0" class="form-control text-center" style="min-width: 70px;" id="par023" name="par023" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par023')) ?>" placeholder="0"></td>
                <td><?= renderPullPosSelect('par040', hcGetInputVal($alldata ?? null, 0, 'par040')); ?></td>
                <td><input type="number" step="0.01" min="0" class="form-control text-center" style="min-width: 70px;" id="par024" name="par024" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par024')) ?>" placeholder="0"></td>
                <td><?= renderPullPosSelect('par041', hcGetInputVal($alldata ?? null, 0, 'par041')); ?></td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl56WbSetAllOk() {
    var box = document.getElementById('sl56-p-wb');
    if (!box) return;
    box.querySelectorAll('.wb-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
</script>
