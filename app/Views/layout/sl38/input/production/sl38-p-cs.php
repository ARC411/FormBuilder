<?php
/**
 * FORM INPUT - SL38-P-CS (SM-CS-001 Hal 1 Revisi 03)
 * Production Control Sheet Cap Seal (Automatic Cap Seal Machine "Daito Technology Industry", Single Laser 3.8)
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
if (!function_exists('renderCsProdOkNg')) {
    function renderCsProdOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el cs-prod-okng" style="min-width: 105px;" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl38-p-cs">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-CS-001 REV. 03 (Hal. 1)</strong> — Automatic Cap Seal Machine "Daito Technology Industry" (Single Laser 3.8)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38CsProdSetAllOk()" title="Set semua Foregoing Insp ke ✔ OK">
            <i class="bi bi-check-all"></i> Foregoing Insp ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="13" scope="col">
                    PRODUCTION CONTROL SHEET CAP SEAL<br>
                    (Automatic Cap Seal Machine "Daito Technology Industry" — Single Laser 3.8 — SM-CS-001 REV. 03)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">@ Quantity</th>
                <th class="input-form" rowspan="4" style="min-width: 120px;">Cap<br>Lot No.</th>
                <th class="input-form" colspan="3">Foregoing Insp.<br>(20 pcs/Lot)*</th>
                <th class="input-form" colspan="2" rowspan="4">@ Dimension<br>Measurement<br><small class="fw-normal">(3.775 - 3.800 mm)</small></th>
                <th class="input-form" colspan="4">@ Usage Time</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3">Input</th>
                <th class="input-form" rowspan="3">Output</th>
                <th class="input-form" rowspan="3">Reject</th>
                <th class="input-form" rowspan="3">(*) Stem<br>Scratch</th>
                <th class="input-form" rowspan="3">Protrussion</th>
                <th class="input-form" rowspan="3">Bari</th>
                <th class="input-form" colspan="2">Upper Electrode</th>
                <th class="input-form" colspan="2">Middle Electrode</th>
            </tr>
            <tr>
                <th class="input-form" colspan="2">(@10000 kali)</th>
                <th class="input-form" colspan="2" rowspan="2">(@20000 kali)</th>
            </tr>
            <tr>
                <th class="input-form">1</th>
                <th class="input-form">2</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" class="form-control text-center" style="min-width: 80px; background-color: #e9ecef;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly>
                </td>
                <td rowspan="2">
                    <input type="text" class="form-control text-center" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="Cap Lot No.">
                </td>
                <td rowspan="2"><?= renderCsProdOkNg('par035', hcGetInputVal($alldata ?? null, 0, 'par035')) ?></td>
                <td rowspan="2"><?= renderCsProdOkNg('par036', hcGetInputVal($alldata ?? null, 0, 'par036')) ?></td>
                <td rowspan="2"><?= renderCsProdOkNg('par037', hcGetInputVal($alldata ?? null, 0, 'par037')) ?></td>
                <td>
                    <input type="number" step="0.001" class="form-control text-center cs-dim-inp" style="min-width: 88px;" id="par016" name="par016" placeholder="1." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>" data-min="3.775" data-max="3.8">
                </td>
                <td>
                    <input type="number" step="0.001" class="form-control text-center cs-dim-inp" style="min-width: 88px;" id="par018" name="par018" placeholder="3." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" data-min="3.775" data-max="3.8">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center cs-use-inp" style="min-width: 85px;" id="par020" name="par020" placeholder="1" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>" data-max="10000">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center cs-use-inp" style="min-width: 85px;" id="par021" name="par021" placeholder="2" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>" data-max="10000">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center cs-use-inp" style="min-width: 85px;" id="par022" name="par022" placeholder="1." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par022')) ?>" data-max="20000">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center cs-use-inp" style="min-width: 85px;" id="par024" name="par024" placeholder="3." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par024')) ?>" data-max="20000">
                </td>
            </tr>
            <tr>
                <td>
                    <input type="number" step="0.001" class="form-control text-center cs-dim-inp" style="min-width: 88px;" id="par017" name="par017" placeholder="2." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" data-min="3.775" data-max="3.8">
                </td>
                <td>
                    <input type="number" step="0.001" class="form-control text-center cs-dim-inp" style="min-width: 88px;" id="par019" name="par019" placeholder="4." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" data-min="3.775" data-max="3.8">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center cs-use-inp" style="min-width: 85px;" id="par023" name="par023" placeholder="2." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par023')) ?>" data-max="20000">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center cs-use-inp" style="min-width: 85px;" id="par025" name="par025" placeholder="4." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par025')) ?>" data-max="20000">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Keterangan (SM-CS-001 Revisi 03 — Hal. 1):</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">(*) Untuk foregoing Stem Scratch lakukan di semua posisi (Top, Side dan Bottom).
@ : Isi kolom dengan waktu pengerjaan / nilai (Value) pada alat ukur.
* : Pilih (✔) bila kondisi OK, dan (✖) bila kondisi NG.</div>
    </div>
</div>

<script>
function sl38CsProdSetAllOk() {
    var box = document.getElementById('sl38-p-cs');
    if (!box) return;
    box.querySelectorAll('.cs-prod-okng').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
(function() {
    var box = document.getElementById('sl38-p-cs');
    if (!box) return;
    function chkDim(el) {
        var raw = (el.value || '').trim();
        if (raw === '' || raw === '-') { el.style.backgroundColor = ''; return; }
        var v = parseFloat(raw.replace(',', '.'));
        var min = parseFloat(el.getAttribute('data-min'));
        var max = parseFloat(el.getAttribute('data-max'));
        el.style.backgroundColor = (!isNaN(v) && (v < min || v > max)) ? '#ffcccc' : '';
    }
    function chkUse(el) {
        var raw = (el.value || '').trim();
        if (raw === '' || raw === '-') { el.style.backgroundColor = ''; return; }
        var v = parseFloat(raw.replace(',', '.'));
        var max = parseFloat(el.getAttribute('data-max'));
        el.style.backgroundColor = (!isNaN(v) && v > max) ? '#ffcccc' : '';
    }
    box.querySelectorAll('.cs-dim-inp').forEach(function(el) {
        el.addEventListener('input', function() { chkDim(el); });
        el.addEventListener('change', function() { chkDim(el); });
        if (el.value !== '') chkDim(el);
    });
    box.querySelectorAll('.cs-use-inp').forEach(function(el) {
        el.addEventListener('input', function() { chkUse(el); });
        el.addEventListener('change', function() { chkUse(el); });
        if (el.value !== '') chkUse(el);
    });
})();
</script>
