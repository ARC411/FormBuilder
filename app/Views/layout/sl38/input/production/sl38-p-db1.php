<?php
/**
 * FORM INPUT - SL38-P-DB1 (SM-P1-001 Revisi 02)
 * Production Process Control Sheet PIN Die Bonding 1 Machine (Single Laser Ø 3.8)
 * Revisi 02 (20 Apr 2026): Sinkronisasi FTI & Penghapusan Kolom Yield (C/A Audit FFT)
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
if (!function_exists('renderDb1ProdOkNg')) {
    function renderDb1ProdOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el db1-prod-okng" style="min-width: 100px;" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl38-p-db1">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-P1-001 REV. 02</strong> — PIN Die Bonding 1 Machine (Single Laser Ø 3.8) — Kolom Yield dihapus (C/A Audit FFT)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38Db1SetAllOk()" title="Set Foregoing &amp; Sampling Inspection ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua Checklist ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center mb-3">
        <thead align="center">
            <tr>
                <th colspan="12" scope="col">
                    PRODUCTION PROCESS CONTROL SHEET PIN DIE BONDING 1 MACHINE — HAL. 1 (Single Laser Ø 3.8 - SM-P1-001 REV. 02)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Quantity</th>
                <th class="input-form" colspan="4">Foregoing Result * (20 pcs/lot)#</th>
                <th class="input-form" colspan="4">Sampling Inspection * (200 pcs/lot)</th>
                <th class="input-form" rowspan="3" style="min-width: 130px;">Remark</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">Input</th>
                <th class="input-form" rowspan="2">Output</th>
                <th class="input-form" rowspan="2">NG</th>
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
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center" style="min-width: 80px; background-color: #e9ecef;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly>
                </td>
                <td><?= renderDb1ProdOkNg('par035', hcGetInputVal($alldata ?? null, 0, 'par035')) ?></td>
                <td><?= renderDb1ProdOkNg('par036', hcGetInputVal($alldata ?? null, 0, 'par036')) ?></td>
                <td><?= renderDb1ProdOkNg('par037', hcGetInputVal($alldata ?? null, 0, 'par037')) ?></td>
                <td><?= renderDb1ProdOkNg('par038', hcGetInputVal($alldata ?? null, 0, 'par038')) ?></td>
                <td><?= renderDb1ProdOkNg('par039', hcGetInputVal($alldata ?? null, 0, 'par039')) ?></td>
                <td><?= renderDb1ProdOkNg('par040', hcGetInputVal($alldata ?? null, 0, 'par040')) ?></td>
                <td><?= renderDb1ProdOkNg('par041', hcGetInputVal($alldata ?? null, 0, 'par041')) ?></td>
                <td><?= renderDb1ProdOkNg('par042', hcGetInputVal($alldata ?? null, 0, 'par042')) ?></td>
                <td>
                    <input type="text" class="form-control" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="Remark">
                </td>
            </tr>
        </tbody>
    </table>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="5" scope="col">HAL. 2 — MEASURING OF DIE BONDING POSITION &amp; DIE BONDING STRENGTH (2 pcs/shift)</th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Measuring of die bonding position (2 pcs/shift)</th>
                <th class="input-form" colspan="2">Die Bonding Strength (2 pcs/shift)</th>
            </tr>
            <tr>
                <th class="input-form" width="14%">Sample</th>
                <th class="input-form" width="24%">X (mm)<br><small class="fw-normal">Std: -0.050 ~ 0.050</small></th>
                <th class="input-form" width="24%">Y (mm)<br><small class="fw-normal">Std: 0.025 ~ 0.125</small></th>
                <th class="input-form" width="14%">Sample</th>
                <th class="input-form" width="24%">Result (N)<br><small class="fw-normal">Std: &ge; 2.7 N (GH05/GH04: 3 N)</small></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <th scope="row" class="bg-light">Sample 1</th>
                <td><input type="number" step="0.001" class="form-control text-center db1-rng" id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" data-min="-0.05" data-max="0.05" placeholder="X (mm)"></td>
                <td><input type="number" step="0.001" class="form-control text-center db1-rng" id="par018" name="par018" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" data-min="0.025" data-max="0.125" placeholder="Y (mm)"></td>
                <th scope="row" class="bg-light">Sample 1</th>
                <td><input type="number" step="0.01" class="form-control text-center db1-rng" id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" data-min="2.7" placeholder="Strength (N)"></td>
            </tr>
            <tr>
                <th scope="row" class="bg-light">Sample 2</th>
                <td><input type="number" step="0.001" class="form-control text-center db1-rng" id="par020" name="par020" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>" data-min="-0.05" data-max="0.05" placeholder="X (mm)"></td>
                <td><input type="number" step="0.001" class="form-control text-center db1-rng" id="par021" name="par021" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>" data-min="0.025" data-max="0.125" placeholder="Y (mm)"></td>
                <th scope="row" class="bg-light">Sample 2</th>
                <td><input type="number" step="0.01" class="form-control text-center db1-rng" id="par022" name="par022" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par022')) ?>" data-min="2.7" placeholder="Strength (N)"></td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Keterangan (SM-P1-001 Revisi 02):</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">* : Pilih (✔) bila hasilnya OK atau (✖) bila NG.
# : Ambil 2 pcs dari masing-masing 10 belt (Total 20 pcs).</div>
    </div>
</div>

<script>
function sl38Db1SetAllOk() {
    var box = document.getElementById('sl38-p-db1');
    if (!box) return;
    box.querySelectorAll('.db1-prod-okng').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
(function() {
    var box = document.getElementById('sl38-p-db1');
    if (!box) return;
    function chk(el) {
        var raw = (el.value || '').trim();
        if (raw === '' || raw === '-') { el.style.backgroundColor = ''; return; }
        var v = parseFloat(raw.replace(',', '.'));
        var mn = el.getAttribute('data-min');
        var mx = el.getAttribute('data-max');
        var bad = !isNaN(v) && ((mn !== null && mn !== '' && v < parseFloat(mn)) || (mx !== null && mx !== '' && v > parseFloat(mx)));
        el.style.backgroundColor = bad ? '#ffcccc' : '';
    }
    box.querySelectorAll('.db1-rng').forEach(function(el) {
        el.addEventListener('input', function() { chk(el); });
        el.addEventListener('change', function() { chk(el); });
        if (el.value !== '') chk(el);
    });
})();
</script>
