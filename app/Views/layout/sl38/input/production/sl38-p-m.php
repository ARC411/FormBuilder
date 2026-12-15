<?php
/**
 * FORM INPUT - SL38-P-M (SM-MK-001 Revisi 01)
 * Production Control Sheet Marking (Single Laser 3.8)
 * Catatan kompatibilitas DB:
 *   par013=Input, par014=Output, par015=Reject (auto via quantityChange4())
 *   par004=Year & Month, par005=Date (Marking), par002=Model Code (fixed bug readonly sebelumnya)
 *   par035=Posisi pada Cap, par036=Tipis & Pecah, par037=Bentuk, par038=Others (✔/✖)
 *   par003=Remark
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
if (!function_exists('renderMkOkNg')) {
    function renderMkOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el mk-okng-sel" style="min-width: 96px;" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
$modelCodeVal = hcGetInputVal($alldata ?? null, 0, 'par002');
if (strtolower(trim($modelCodeVal)) === 'readonly') $modelCodeVal = '';
?>
<div class="table-responsive" id="sl38-p-m">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-MK-001 REV. 01</strong> — Production Control Sheet Marking (Single Laser 3.8)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38MkSetAllOk()" title="Set semua Foregoing Inspection ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="11" scope="col">
                    PRODUCTION CONTROL SHEET MARKING (Single Laser 3.8 - SM-MK-001 REV. 01)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3" scope="col">Quantity</th>
                <th class="input-form" colspan="3" scope="col">Marking Item</th>
                <th class="input-form" colspan="4" scope="col">Foregoing Inspection<br><small class="fw-normal">Visual (karakter marking) 20 pcs/lot (✔ / ✖)</small></th>
                <th class="input-form" rowspan="2" style="min-width: 140px;">Remark</th>
            </tr>
            <tr>
                <th class="input-form">Input</th>
                <th class="input-form">Output</th>
                <th class="input-form">Reject</th>
                <th class="input-form">Year &amp; Month</th>
                <th class="input-form">Date</th>
                <th class="input-form">Model Code</th>
                <th class="input-form">Posisi pada Cap</th>
                <th class="input-form">Tipis &amp; Pecah</th>
                <th class="input-form">Bentuk</th>
                <th class="input-form">Others</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="number" step="1" class="form-control text-center" style="min-width: 80px;" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center" style="min-width: 80px;" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center bg-light" style="min-width: 80px;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly placeholder="Reject">
                </td>
                <td>
                    <input type="text" class="form-control text-center" style="min-width: 88px;" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" placeholder="YYMM">
                </td>
                <td>
                    <input type="text" class="form-control text-center" style="min-width: 78px;" id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" placeholder="DD">
                </td>
                <td>
                    <input type="text" class="form-control text-center" style="min-width: 100px;" id="par002" name="par002" value="<?= esc($modelCodeVal) ?>" placeholder="Model Code">
                </td>
                <td><?= renderMkOkNg('par035', hcGetInputVal($alldata ?? null, 0, 'par035')) ?></td>
                <td><?= renderMkOkNg('par036', hcGetInputVal($alldata ?? null, 0, 'par036')) ?></td>
                <td><?= renderMkOkNg('par037', hcGetInputVal($alldata ?? null, 0, 'par037')) ?></td>
                <td><?= renderMkOkNg('par038', hcGetInputVal($alldata ?? null, 0, 'par038')) ?></td>
                <td>
                    <input type="text" class="form-control" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" placeholder="Remark">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl38MkSetAllOk() {
    var box = document.getElementById('sl38-p-m');
    if (!box) return;
    box.querySelectorAll('.mk-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
</script>
