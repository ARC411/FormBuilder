<?php
/**
 * FORM INPUT - SL56-P-DBM (SL-P1-001 Hal. 1 & Hal. 2 Revisi 14)
 * Production Process Control Sheet PIN Die Bonding Machine (Single Laser Ø 5.6)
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
    function renderOkNgSelect($id, $val = '-', $class = 'form-select text-center dbm56-ok-sel') {
        $s = trim((string)$val);
        $u = strtoupper($s);
        $selOk = ($s === '✔' || in_array($u, ['OK', 'GO', 'PASS', 'V', 'CHECK'], true)) ? ' selected' : '';
        $selNg = ($s === '✖' || in_array($u, ['NG', 'NOT', 'X'], true)) ? ' selected' : '';
        $selDash = (!$selOk && !$selNg) ? ' selected' : '';
        return '<select id="' . $id . '" name="' . $id . '" class="' . $class . '" style="min-width: 92px;">
            <option value="-"' . $selDash . '>-</option>
            <option value="✔"' . $selOk . '>✔ (OK)</option>
            <option value="✖"' . $selNg . '>✖ (NG)</option>
        </select>';
    }
}
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl56-p-dbm">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SL-P1-001 REV. 14 (Hal. 1 &amp; Hal. 2)</strong> — PIN Die Bonding Machine (Single Laser &Oslash; 5.6)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl56DbmSetAllOk()" title="Set seluruh Foregoing Result ke ✔ (OK)">
            Semua Foregoing ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center mb-3">
        <thead align="center">
            <tr>
                <th colspan="13" scope="col">
                    PRODUCTION PROCESS CONTROL SHEET PIN DIE BONDING MACHINE (Single Laser &Oslash; 5.6 - SL-P1-001 REV. 14)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Quantity</th>
                <th class="input-form" colspan="4">Foregoing Result* (20 pcs/lot)</th>
                <th class="input-form" colspan="4">Sampling Inspection@ (200 pcs/lot)</th>
                <th class="input-form" rowspan="3" style="min-width: 98px;">Judge</th>
                <th class="input-form" rowspan="3" style="min-width: 105px;">M/C MTN#</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2" style="min-width: 85px;">Input</th>
                <th class="input-form" rowspan="2" style="min-width: 85px;">Output</th>
                <th class="input-form" rowspan="2" style="min-width: 85px;">NG</th>
                <th class="input-form" colspan="3">Chip Condition</th>
                <th class="input-form" rowspan="2">Ag paste<br>Condition</th>
                <th class="input-form" colspan="3">Chip Condition</th>
                <th class="input-form" rowspan="2">Ag paste<br>Condition</th>
            </tr>
            <tr>
                <th class="input-form">LD Pos</th>
                <th class="input-form">Crack</th>
                <th class="input-form">Chipping</th>
                <th class="input-form">LD Pos</th>
                <th class="input-form">Crack</th>
                <th class="input-form">Chipping</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly placeholder="NG">
                </td>
                <td><?= renderOkNgSelect('par035', hcGetInputVal($alldata ?? null, 0, 'par035')); ?></td>
                <td><?= renderOkNgSelect('par036', hcGetInputVal($alldata ?? null, 0, 'par036')); ?></td>
                <td><?= renderOkNgSelect('par037', hcGetInputVal($alldata ?? null, 0, 'par037')); ?></td>
                <td><?= renderOkNgSelect('par038', hcGetInputVal($alldata ?? null, 0, 'par038')); ?></td>
                <td>
                    <input type="text" inputmode="numeric" class="form-control text-center" style="min-width: 72px;" id="par039" name="par039" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par039')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="text" inputmode="numeric" class="form-control text-center" style="min-width: 72px;" id="par040" name="par040" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par040')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="text" inputmode="numeric" class="form-control text-center" style="min-width: 72px;" id="par041" name="par041" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par041')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="text" inputmode="numeric" class="form-control text-center" style="min-width: 72px;" id="par042" name="par042" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par042')) ?>" placeholder="0">
                </td>
                <td><?= renderOkNgSelect('par003', hcGetInputVal($alldata ?? null, 0, 'par003'), 'form-select text-center'); ?></td>
                <td>
                    <input type="text" class="form-control text-center" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" placeholder="MTN">
                </td>
            </tr>
        </tbody>
    </table>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th class="input-form" rowspan="2" style="width: 90px;">Sample</th>
                <th class="input-form" colspan="2">Measuring of die bonding position (2 pcs/shift)</th>
                <th class="input-form">Die Bonding Strength (2 pcs/shift)</th>
                <th class="input-form" rowspan="2" style="min-width: 180px;">Remark</th>
            </tr>
            <tr>
                <th class="input-form">X (mm)</th>
                <th class="input-form">Y (mm)</th>
                <th class="input-form">Result (N)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th scope="row" class="bg-light">Sample 1</th>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center" id="par021" name="par021" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>" placeholder="X1 (mm)">
                </td>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center" id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" placeholder="Y1 (mm)">
                </td>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center" id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" placeholder="Strength 1 (N)">
                </td>
                <td rowspan="2">
                    <textarea class="form-control form-control-sm" id="par002" name="par002" rows="3" placeholder="Remark"><?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?></textarea>
                </td>
            </tr>
            <tr>
                <th scope="row" class="bg-light">Sample 2</th>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center" id="par022" name="par022" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par022')) ?>" placeholder="X2 (mm)">
                </td>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center" id="par018" name="par018" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" placeholder="Y2 (mm)">
                </td>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center" id="par020" name="par020" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>" placeholder="Strength 2 (N)">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-2 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-1">Keterangan (SL-P1-001 Revisi 14 — Berlaku 27 April 2026):</h6>
        <div class="small text-secondary">
            <strong>* :</strong> Isi dengan checklist (&#10004;) bila OK atau cross (&#10008;) bila NG. &nbsp;|&nbsp;
            <strong>@ :</strong> Isi kolom Sampling Inspection dengan jumlah item NG (angka). &nbsp;|&nbsp;
            <strong># :</strong> Isi kolom M/C MTN bila MTN melakukan adjustment pada mesin. Kolom Yield (%) dihapus sesuai C/A Audit FFT.
        </div>
    </div>
</div>

<script>
function sl56DbmSetAllOk() {
    var box = document.getElementById('sl56-p-dbm');
    if (!box) return;
    box.querySelectorAll('.dbm56-ok-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
</script>
