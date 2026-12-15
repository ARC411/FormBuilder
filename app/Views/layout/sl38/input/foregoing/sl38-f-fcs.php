<?php
/**
 * FORM INPUT - SL38-F-FCS (SM-CS-001 Hal 2 Revisi 03)
 * Foregoing Inspection Control Sheet Cap Seal (Automatic Cap Seal Machine "Daito Technology Industry", Single Laser 3.8)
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
if (!function_exists('renderFcsOkNg')) {
    function renderFcsOkNg(string $id, string $val = '', string $extraClass = 'fcs-daily-sel'): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el ' . $extraClass . '" style="min-width: 100px;" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
?>
<div class="table-responsive" id="sl38-f-fcs">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= (isset($alldata) && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-CS-001 REV. 03 (Hal. 2)</strong> — Automatic Cap Seal Machine "Daito Technology Industry" (Single Laser 3.8)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38FcsSetAllOk()" title="Set Visual Insp &amp; Peel Test ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua Visual &amp; Peel ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="15" scope="col">
                    FOREGOING INSPECTION CONTROL SHEET CAP SEAL<br>
                    (Automatic Cap Seal Machine "Daito Technology Industry" — Single Laser 3.8 — SM-CS-001 REV. 03)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 170px;">Alasan Inspeksi ①</th>
                <th class="input-form" colspan="2">Check visual cap dent,<br>cap scratch, stem scratch<br>(1 tray)</th>
                <th class="input-form" rowspan="3">Item</th>
                <th class="input-form" colspan="4">Check Condition Visual Insp.<br>&amp; Peel Test Check *</th>
                <th class="input-form" colspan="5">Off Center &amp; Stem Check ②<br><small class="fw-normal">(r &le; 70 &mu;m)</small></th>
                <th class="input-form" rowspan="3" style="min-width: 110px;">1st Lot<br>Production Use</th>
                <th class="input-form" rowspan="3" style="min-width: 130px;">Notes</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">Before<br>Machine<br>Trouble</th>
                <th class="input-form" rowspan="2">After<br>Repairing<br>Machine</th>
                <th class="input-form" colspan="2">Head 1 (Upper)</th>
                <th class="input-form" colspan="2">Head 2 (Upper)</th>
                <th class="input-form" rowspan="2">Axis</th>
                <th class="input-form" rowspan="2">ST1</th>
                <th class="input-form" rowspan="2">ST2</th>
                <th class="input-form" rowspan="2">ST3</th>
                <th class="input-form" rowspan="2">ST4</th>
            </tr>
            <tr>
                <th class="input-form">Sample 1</th>
                <th class="input-form">Sample 2</th>
                <th class="input-form">Sample 3</th>
                <th class="input-form">Sample 4</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="4" class="text-start">
                    <select class="form-select form-select-sm mb-1" onchange="if(this.value){document.getElementById('par001').value=this.value;}">
                        <option value="">-- Pilih cepat alasan ① --</option>
                        <option value="1. StartUp Inspeksi">1. StartUp Inspeksi</option>
                        <option value="2. Pergantian Material Lot Cap">2. Pergantian Material Lot Cap</option>
                        <option value="3. Pergantian Electroda (Upper, Middle & Lower)">3. Pergantian Electroda</option>
                        <option value="4. Adjust Posisi Electroda">4. Adjust Posisi Electroda</option>
                        <option value="5. Mesin trouble di welding area / lepas pasang electrode">5. Mesin trouble welding area</option>
                    </select>
                    <textarea class="form-control form-control-sm" id="par001" name="par001" rows="4" placeholder="Tulis alasan inspeksi ①"><?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?></textarea>
                </td>
                <td rowspan="4"><?= renderFcsOkNg('par024', hcGetInputVal($alldata ?? null, 0, 'par024'), 'fcs-tray-sel') ?></td>
                <td rowspan="4"><?= renderFcsOkNg('par025', hcGetInputVal($alldata ?? null, 0, 'par025'), 'fcs-tray-sel') ?></td>
                <th rowspan="2" scope="row" class="bg-light">Visual<br>Insp</th>
                <td rowspan="2"><?= renderFcsOkNg('par002', hcGetInputVal($alldata ?? null, 0, 'par002'), 'fcs-daily-sel') ?></td>
                <td rowspan="2"><?= renderFcsOkNg('par003', hcGetInputVal($alldata ?? null, 0, 'par003'), 'fcs-daily-sel') ?></td>
                <td rowspan="2"><?= renderFcsOkNg('par004', hcGetInputVal($alldata ?? null, 0, 'par004'), 'fcs-daily-sel') ?></td>
                <td rowspan="2"><?= renderFcsOkNg('par005', hcGetInputVal($alldata ?? null, 0, 'par005'), 'fcs-daily-sel') ?></td>
                <th scope="row" class="bg-light">X.</th>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par006" name="par006" placeholder="X." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par007" name="par007" placeholder="X." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par007')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par008" name="par008" placeholder="X." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par008')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par009" name="par009" placeholder="X." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par009')) ?>"></td>
                <td rowspan="4"><input type="text" class="form-control text-center" id="par010" name="par010" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par010')) ?>" placeholder="Lot No."></td>
                <td rowspan="4"><input type="text" class="form-control" id="par011" name="par011" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par011')) ?>" placeholder="Notes"></td>
            </tr>
            <tr>
                <th scope="row" class="bg-light">Y.</th>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par012" name="par012" placeholder="Y." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par012')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par013" name="par013" placeholder="Y." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par014" name="par014" placeholder="Y." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par015" name="par015" placeholder="Y." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>"></td>
            </tr>
            <tr>
                <th rowspan="2" scope="row" class="bg-light">Peel<br>Test</th>
                <td rowspan="2"><?= renderFcsOkNg('par026', hcGetInputVal($alldata ?? null, 0, 'par026'), 'fcs-daily-sel') ?></td>
                <td rowspan="2"><?= renderFcsOkNg('par027', hcGetInputVal($alldata ?? null, 0, 'par027'), 'fcs-daily-sel') ?></td>
                <td rowspan="2"><?= renderFcsOkNg('par028', hcGetInputVal($alldata ?? null, 0, 'par028'), 'fcs-daily-sel') ?></td>
                <td rowspan="2"><?= renderFcsOkNg('par029', hcGetInputVal($alldata ?? null, 0, 'par029'), 'fcs-daily-sel') ?></td>
                <th scope="row" class="bg-light">r.</th>
                <td><input type="number" step="0.0001" class="form-control text-center fcs-r-input" style="min-width: 78px;" id="par016" name="par016" placeholder="r (&le;70)" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center fcs-r-input" style="min-width: 78px;" id="par017" name="par017" placeholder="r (&le;70)" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center fcs-r-input" style="min-width: 78px;" id="par018" name="par018" placeholder="r (&le;70)" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center fcs-r-input" style="min-width: 78px;" id="par019" name="par019" placeholder="r (&le;70)" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>"></td>
            </tr>
            <tr>
                <th scope="row" class="bg-light">s.</th>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par020" name="par020" placeholder="s." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par021" name="par021" placeholder="s." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par022" name="par022" placeholder="s." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par022')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 78px;" id="par023" name="par023" placeholder="s." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par023')) ?>"></td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SOP (SM-CS-001 Revisi 03 — Hal. 2):</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">① Inspeksi Foregoing ini hanya dikerjakan saat:
   1. StartUp Inspeksi | 2. Pergantian Material Lot Cap | 3. Pergantian Electroda (Upper, Middle &amp; Lower) | 4. Adjust Posisi Electroda | 5. Mesin trouble di welding area &amp; ada lepas pasang electrode.
   Bila ditemukan NG, Cek dan Adjust Kondisi Seal dan Posisi Electroda.
② Tuliskan nilai dari pengukuran OffCenter (r &le; 70 &mu;m).
③ Isi kolom X dan Y dengan Nilai GAP antara X,Y cap dengan X,Y Stem (Best Measurement Monitor).</div>
    </div>
</div>

<script>
function sl38FcsSetAllOk() {
    var box = document.getElementById('sl38-f-fcs');
    if (!box) return;
    box.querySelectorAll('.fcs-daily-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
(function() {
    var box = document.getElementById('sl38-f-fcs');
    if (!box) return;
    function checkR(el) {
        var raw = (el.value || '').trim();
        if (raw === '' || raw === '-') { el.style.backgroundColor = ''; return; }
        var v = parseFloat(raw.replace(',', '.'));
        el.style.backgroundColor = (!isNaN(v) && v > 70) ? '#ffcccc' : '';
    }
    box.querySelectorAll('.fcs-r-input').forEach(function(el) {
        el.addEventListener('input', function() { checkR(el); });
        el.addEventListener('change', function() { checkR(el); });
        if (el.value !== '') checkR(el);
    });
})();
</script>
