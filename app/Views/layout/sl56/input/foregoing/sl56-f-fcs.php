<?php
/**
 * FORM INPUT - SL56-F-FCS (SL-CS-009 Hal. 2 Revisi 05)
 * Foregoing Inspection Control Sheet Cap Seal (Automatic Cap Seal Machine "Daito Technology Industry", Single Laser 5.6t)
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
    function renderOkNgSelect($id, $val = '-', $class = 'form-select text-center fcs56-ok-sel') {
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
<div class="table-responsive" id="sl56-f-fcs">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SL-CS-009 REV. 05 (Hal. 2)</strong> — Automatic Cap Seal Machine "Daito Technology Industry" (Single Laser 5.6t)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl56FcsSetAllOk()" title="Set Visual Insp &amp; Peel Test ke ✔ (OK)">
            Semua Visual &amp; Peel ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="13" scope="col">
                    FOREGOING INSPECTION CONTROL SHEET CAP SEAL<br>
                    (Automatic Cap Seal Machine "Daito Technology Industry" — Single Laser 5.6t — SL-CS-009 REV. 05)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 170px;">Alasan<br>Inspeksi ①</th>
                <th class="input-form" rowspan="3" style="min-width: 85px;">Item</th>
                <th class="input-form" colspan="4">Check Condition Visual Insp. &amp; Peel Test *</th>
                <th class="input-form" colspan="5">Off Center &amp; Stem Check ②<br><small class="fw-normal">(r &le; 50 &mu;m, StemSize (s) = 5.575 - 5.600 mm)</small></th>
                <th class="input-form" rowspan="3" style="min-width: 130px;">1st Lot<br>Production Use</th>
                <th class="input-form" rowspan="3" style="min-width: 140px;">Notes</th>
            </tr>
            <tr>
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
                <th class="input-form">Sample 1</th>
                <th class="input-form">Sample 2</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="4" class="text-start">
                    <select class="form-select form-select-sm mb-1" onchange="if(this.value){document.getElementById('par002').value=this.value;}">
                        <option value="">-- Pilih cepat alasan ① --</option>
                        <option value="1. StartUp Inspeksi">1. StartUp Inspeksi</option>
                        <option value="2. Pergantian Material Lot Cap">2. Pergantian Material Lot Cap</option>
                        <option value="3. Pergantian Electroda (Upper, Middle dan Lower Electroda)">3. Pergantian Electroda</option>
                        <option value="4. Adjust Posisi Electroda">4. Adjust Posisi Electroda</option>
                    </select>
                    <textarea class="form-control form-control-sm" id="par002" name="par002" rows="4" placeholder="Tulis alasan inspeksi ①"><?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?></textarea>
                </td>
                <th rowspan="2" scope="row" class="bg-light">Visual<br>Insp</th>
                <td rowspan="2"><?= renderOkNgSelect('par035', hcGetInputVal($alldata ?? null, 0, 'par035')); ?></td>
                <td rowspan="2"><?= renderOkNgSelect('par036', hcGetInputVal($alldata ?? null, 0, 'par036')); ?></td>
                <td rowspan="2"><?= renderOkNgSelect('par037', hcGetInputVal($alldata ?? null, 0, 'par037')); ?></td>
                <td rowspan="2"><?= renderOkNgSelect('par038', hcGetInputVal($alldata ?? null, 0, 'par038')); ?></td>
                <th scope="row" class="bg-light">X.</th>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par017" name="par017" placeholder="X." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par018" name="par018" placeholder="X." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par019" name="par019" placeholder="X." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par020" name="par020" placeholder="X." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>"></td>
                <td rowspan="4">
                    <textarea class="form-control form-control-sm" id="par003" name="par003" rows="5" placeholder="1st Lot Prod. Use"><?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?></textarea>
                </td>
                <td rowspan="4">
                    <textarea class="form-control form-control-sm" id="par004" name="par004" rows="5" placeholder="Notes"><?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?></textarea>
                </td>
            </tr>
            <tr>
                <th scope="row" class="bg-light">Y.</th>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par021" name="par021" placeholder="Y." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par022" name="par022" placeholder="Y." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par022')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par023" name="par023" placeholder="Y." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par023')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par024" name="par024" placeholder="Y." value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par024')) ?>"></td>
            </tr>
            <tr>
                <th rowspan="2" scope="row" class="bg-light">Peel<br>Test</th>
                <td rowspan="2"><?= renderOkNgSelect('par005', hcGetInputVal($alldata ?? null, 0, 'par005')); ?></td>
                <td rowspan="2"><?= renderOkNgSelect('par006', hcGetInputVal($alldata ?? null, 0, 'par006')); ?></td>
                <td rowspan="2"><?= renderOkNgSelect('par007', hcGetInputVal($alldata ?? null, 0, 'par007')); ?></td>
                <td rowspan="2"><?= renderOkNgSelect('par008', hcGetInputVal($alldata ?? null, 0, 'par008')); ?></td>
                <th scope="row" class="bg-light">r.</th>
                <td><input type="number" step="0.0001" class="form-control text-center fcs56-r-input" style="min-width: 82px;" id="par025" name="par025" placeholder="r (&le;50)" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par025')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center fcs56-r-input" style="min-width: 82px;" id="par026" name="par026" placeholder="r (&le;50)" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par026')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center fcs56-r-input" style="min-width: 82px;" id="par027" name="par027" placeholder="r (&le;50)" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par027')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center fcs56-r-input" style="min-width: 82px;" id="par028" name="par028" placeholder="r (&le;50)" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par028')) ?>"></td>
            </tr>
            <tr>
                <th scope="row" class="bg-light">s.</th>
                <td><input type="number" step="0.0001" class="form-control text-center fcs56-s-input" style="min-width: 82px;" id="par029" name="par029" placeholder="5.575~5.600" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par029')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center fcs56-s-input" style="min-width: 82px;" id="par030" name="par030" placeholder="5.575~5.600" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par030')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center fcs56-s-input" style="min-width: 82px;" id="par031" name="par031" placeholder="5.575~5.600" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par031')) ?>"></td>
                <td><input type="number" step="0.0001" class="form-control text-center fcs56-s-input" style="min-width: 82px;" id="par032" name="par032" placeholder="5.575~5.600" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par032')) ?>"></td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2">Catatan SOP (SL-CS-009 Revisi 05 — Hal. 2):</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">&#9312; Inspeksi Foregoing ini hanya dikerjakan saat:
   1. StartUp Inspeksi | 2. Pergantian Material Lot Cap | 3. Pergantian Electroda (Upper, Middle dan Lower Electroda) | 4. Adjust Posisi Electroda.
   Bila ditemukan NG, Cek dan Adjust Kondisi Seal dan Posisi Electroda.
&#9313; Tuliskan nilai dari pengukuran OffCenter (r &le; 50 &mu;m) dan StemSize (s = 5.575 - 5.600 mm).
&#9314; Isi kolom X dan Y dengan Nilai GAP antara X,Y cap dengan X,Y Stem (Best Measurement Monitor).</div>
    </div>
</div>

<script>
function sl56FcsSetAllOk() {
    var box = document.getElementById('sl56-f-fcs');
    if (!box) return;
    box.querySelectorAll('.fcs56-ok-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
(function() {
    var box = document.getElementById('sl56-f-fcs');
    if (!box) return;
    function chk(el, minV, maxV) {
        var raw = (el.value || '').trim();
        if (raw === '' || raw === '-') { el.style.backgroundColor = ''; return; }
        var v = parseFloat(raw.replace(',', '.'));
        if (isNaN(v)) { el.style.backgroundColor = ''; return; }
        var bad = (minV !== null && v < minV) || (maxV !== null && v > maxV);
        el.style.backgroundColor = bad ? '#ffcccc' : '';
    }
    box.querySelectorAll('.fcs56-r-input').forEach(function(el) {
        el.addEventListener('input', function() { chk(el, null, 50); });
        el.addEventListener('change', function() { chk(el, null, 50); });
        if (el.value !== '') chk(el, null, 50);
    });
    box.querySelectorAll('.fcs56-s-input').forEach(function(el) {
        el.addEventListener('input', function() { chk(el, 5.575, 5.600); });
        el.addEventListener('change', function() { chk(el, 5.575, 5.600); });
        if (el.value !== '') chk(el, 5.575, 5.600);
    });
})();
</script>
