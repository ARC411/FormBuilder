<?php
/**
 * FORM INPUT - SL56-P-M (SL-MK-001 Revisi 02)
 * Production Control Sheet Marking (Single Laser Ø 5.6)
 * Catatan kompatibilitas DB:
 *   par013=Input, par014=Output, par015=Reject (auto via quantityChange4(), Yield par016 dihapus Rev 02)
 *   par004=Year & Month, par005=Date, par002=Model Code
 *   par036..039=Foregoing Inspection 5 pcs/lot (Pecah, Tipis & Pecah, Bentuk huruf, Others)
 *   par040..043=Sampling Inspection 20 pcs/tray (Pecah, Tipis & Pecah, Bentuk huruf, Others)
 *   par027=Note (VARCHAR(50), fallback baca legacy par003)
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
    function renderOkNgSelect($id, $val = '-', $class = 'form-select text-center mk-okng-sel') {
        $valU = strtoupper(trim((string)$val));
        $selOk = ($val === '✔' || in_array($valU, ['OK', 'GO', 'PASS', '✔', 'V', 'CHECK'], true)) ? ' selected' : '';
        $selNg = ($val === '✖' || in_array($valU, ['NG', 'NOT', '✖', 'X'], true)) ? ' selected' : '';
        $selDash = (!$selOk && !$selNg) ? ' selected' : '';
        return '<select id="' . $id . '" name="' . $id . '" class="' . $class . '" style="min-width: 92px;">
            <option value="-"' . $selDash . '>-</option>
            <option value="✔"' . $selOk . '>✔ (OK)</option>
            <option value="✖"' . $selNg . '>✖ (NG)</option>
        </select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
$noteVal = $isEdit ? trim(hcGetInputVal($alldata, 0, 'par027')) : '';
if ($isEdit && $noteVal === '') $noteVal = trim(hcGetInputVal($alldata, 0, 'par003'));
?>
<div class="table-responsive" id="sl56-p-m">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SL-MK-001 REV. 02</strong> — Production Control Sheet Marking (Single Laser Ø 5.6)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl56MkSetAllOk()" title="Set semua Foregoing & Sampling Inspection ke ✔ OK">
            Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="15" scope="col">
                    PRODUCTION CONTROL SHEET MARKING (Single Laser Ø 5.6 - SL-MK-001 REV. 02)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3" scope="col">Quantity</th>
                <th class="input-form" colspan="3" scope="col">Marking Item</th>
                <th class="input-form" colspan="4" scope="col">Foregoing Inspection <sup>1</sup><br><small class="fw-normal">Visual (karakter marking) 5 pcs/lot (✔ / ✖)</small></th>
                <th class="input-form" colspan="4" scope="col">Sampling Inspection <sup>1</sup><br><small class="fw-normal">Visual (karakter marking) 20 pcs/tray (✔ / ✖)</small></th>
                <th class="input-form" rowspan="2" style="min-width: 130px;">Note</th>
            </tr>
            <tr>
                <th class="input-form">Input</th>
                <th class="input-form">Output</th>
                <th class="input-form">Reject</th>
                <th class="input-form">Year &amp; Month</th>
                <th class="input-form">Date</th>
                <th class="input-form">Model Code</th>
                <th class="input-form">Pecah</th>
                <th class="input-form">Tipis &amp; Pecah</th>
                <th class="input-form">Bentuk huruf</th>
                <th class="input-form">Others</th>
                <th class="input-form">Pecah</th>
                <th class="input-form">Tipis &amp; Pecah</th>
                <th class="input-form">Bentuk huruf</th>
                <th class="input-form">Others</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 80px;" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 80px;" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center bg-light" style="min-width: 80px;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly placeholder="Reject">
                </td>
                <td>
                    <input type="text" maxlength="11" class="form-control text-center" style="min-width: 88px;" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" placeholder="YYMM">
                </td>
                <td>
                    <input type="text" maxlength="11" class="form-control text-center" style="min-width: 78px;" id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" placeholder="DD">
                </td>
                <td>
                    <input type="text" maxlength="11" class="form-control text-center" style="min-width: 105px;" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="Model Code">
                </td>
                <td><?= renderOkNgSelect('par036', hcGetInputVal($alldata ?? null, 0, 'par036')); ?></td>
                <td><?= renderOkNgSelect('par037', hcGetInputVal($alldata ?? null, 0, 'par037')); ?></td>
                <td><?= renderOkNgSelect('par038', hcGetInputVal($alldata ?? null, 0, 'par038')); ?></td>
                <td><?= renderOkNgSelect('par039', hcGetInputVal($alldata ?? null, 0, 'par039')); ?></td>
                <td><?= renderOkNgSelect('par040', hcGetInputVal($alldata ?? null, 0, 'par040')); ?></td>
                <td><?= renderOkNgSelect('par041', hcGetInputVal($alldata ?? null, 0, 'par041')); ?></td>
                <td><?= renderOkNgSelect('par042', hcGetInputVal($alldata ?? null, 0, 'par042')); ?></td>
                <td><?= renderOkNgSelect('par043', hcGetInputVal($alldata ?? null, 0, 'par043')); ?></td>
                <td>
                    <input type="text" maxlength="50" class="form-control" id="par027" name="par027" value="<?= esc($noteVal) ?>" placeholder="Note">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl56MkSetAllOk() {
    var box = document.getElementById('sl56-p-m');
    if (!box) return;
    box.querySelectorAll('.mk-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
</script>
