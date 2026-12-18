<?php
/**
 * FORM INPUT - SL56-P-CS (SL-CS-009 Hal. 1 Revisi 05)
 * Production Control Sheet Cap Seal (Automatic Cap Seal Machine "Daito Technology Industry", Single Laser 5.6t)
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
    function renderOkNgSelect($id, $val = '-', $class = 'form-select text-center cs56-ok-sel') {
        $s = trim((string)$val);
        $u = strtoupper($s);
        $selOk = ($s === '✔' || in_array($u, ['OK', 'GO', 'PASS', 'V', 'CHECK'], true)) ? ' selected' : '';
        $selNg = ($s === '✖' || in_array($u, ['NG', 'NOT', 'X'], true)) ? ' selected' : '';
        $selDash = (!$selOk && !$selNg) ? ' selected' : '';
        return '<select id="' . $id . '" name="' . $id . '" class="' . $class . '" style="min-width: 95px;">
            <option value="-"' . $selDash . '>-</option>
            <option value="✔"' . $selOk . '>✔ (OK)</option>
            <option value="✖"' . $selNg . '>✖ (NG)</option>
        </select>';
    }
}
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl56-p-cs">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SL-CS-009 REV. 05 (Hal. 1)</strong> — Automatic Cap Seal Machine "Daito Technology Industry" (Single Laser 5.6t)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl56CsSetAllOk()" title="Set seluruh Foregoing Insp ke ✔ (OK)">
            Semua Foregoing ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="13" scope="col">
                    PRODUCTION CONTROL SHEET CAP SEAL (Automatic Cap Seal Machine "Daito Technology Industry" — SL-CS-009 REV. 05)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Quantity</th>
                <th class="input-form" rowspan="4" style="min-width: 110px;">Cap<br>Lot No.</th>
                <th class="input-form" colspan="3">Foregoing Insp.<br>(20 pcs/Lot) *</th>
                <th class="input-form" colspan="2" rowspan="2">Stem Dimension<br>(5.575 - 5.600 mm)</th>
                <th class="input-form" colspan="4">Usage Time</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 85px;">Input</th>
                <th class="input-form" rowspan="3" style="min-width: 85px;">Output</th>
                <th class="input-form" rowspan="3" style="min-width: 85px;">Reject</th>
                <th class="input-form" rowspan="3">(&#9679;) Stem<br>Scratch</th>
                <th class="input-form" rowspan="3">Protrussion</th>
                <th class="input-form" rowspan="3">Bari</th>
                <th class="input-form" colspan="2">Upper Electrode</th>
                <th class="input-form" colspan="2">Middle Electrode</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">1. / 2.</th>
                <th class="input-form" rowspan="2">3. / 4.</th>
                <th class="input-form" colspan="2">(@10000 kali)</th>
                <th class="input-form" colspan="2">(@20000 kali)</th>
            </tr>
            <tr>
                <th class="input-form">1</th>
                <th class="input-form">2</th>
                <th class="input-form">1. / 2.</th>
                <th class="input-form">3. / 4.</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly placeholder="Reject">
                </td>
                <td rowspan="2">
                    <input type="text" class="form-control text-center" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="Cap Lot">
                </td>
                <td rowspan="2"><?= renderOkNgSelect('par035', hcGetInputVal($alldata ?? null, 0, 'par035')); ?></td>
                <td rowspan="2"><?= renderOkNgSelect('par036', hcGetInputVal($alldata ?? null, 0, 'par036')); ?></td>
                <td rowspan="2"><?= renderOkNgSelect('par037', hcGetInputVal($alldata ?? null, 0, 'par037')); ?></td>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center cs56-stem-input" style="min-width: 90px;" id="par016" name="par016" placeholder="1." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>">
                </td>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center cs56-stem-input" style="min-width: 90px;" id="par018" name="par018" placeholder="3." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 82px;" id="par020" name="par020" placeholder="1" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 82px;" id="par021" name="par021" placeholder="2" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 82px;" id="par022" name="par022" placeholder="1." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par022')) ?>">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 82px;" id="par024" name="par024" placeholder="3." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par024')) ?>">
                </td>
            </tr>
            <tr>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center cs56-stem-input" style="min-width: 90px;" id="par017" name="par017" placeholder="2." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>">
                </td>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center cs56-stem-input" style="min-width: 90px;" id="par019" name="par019" placeholder="4." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 82px;" id="par023" name="par023" placeholder="2." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par023')) ?>">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 82px;" id="par025" name="par025" placeholder="4." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par025')) ?>">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-1">Keterangan (SL-CS-009 Revisi 05 — Hal. 1):</h6>
        <div class="small text-secondary">
            * (OK = &#10004; ; NG = &#10008;) &nbsp;|&nbsp; (&#9679;) Untuk foregoing Stem Scratch lakukan di semua posisi (Top, Side dan Bottom). Standar Stem Dimension = <code>5.575 - 5.600 mm</code>.
        </div>
    </div>
</div>

<script>
function sl56CsSetAllOk() {
    var box = document.getElementById('sl56-p-cs');
    if (!box) return;
    box.querySelectorAll('.cs56-ok-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
(function() {
    var box = document.getElementById('sl56-p-cs');
    if (!box) return;
    function chkStem(el) {
        var raw = (el.value || '').trim();
        if (raw === '' || raw === '-') { el.style.backgroundColor = ''; return; }
        var v = parseFloat(raw.replace(',', '.'));
        el.style.backgroundColor = (!isNaN(v) && (v < 5.575 || v > 5.600)) ? '#ffcccc' : '';
    }
    box.querySelectorAll('.cs56-stem-input').forEach(function(el) {
        el.addEventListener('input', function() { chkStem(el); });
        el.addEventListener('change', function() { chkStem(el); });
        if (el.value !== '') chkStem(el);
    });
})();
</script>
