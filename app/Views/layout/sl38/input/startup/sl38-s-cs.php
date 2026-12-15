<?php
/**
 * FORM INPUT - SL38-S-CS (SM-CS-002 Revisi 02)
 * Cap Seal Machine Start Up Check Sheet "Daitoh with Baking Machine" (Single Laser 3.8)
 * Rev. 02 (15 Juni 2026): Kop FTI, Dew Point disederhanakan (hapus Main/L/R -> 1 item < -36°C),
 *   Item 1 dilengkapi Super dry air (0.20 ± 0.05 MPa), Item 6 = Peel off & Off Center Confirmation.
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
if (!function_exists('renderCsOkNg')) {
    function renderCsOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el cs-okng-sel" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
?>
<div class="table-responsive" id="sl38-s-cs">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-CS-002 REV. 02</strong> — Cap Seal Machine Start Up Check Sheet "Daitoh with Baking Machine" (Single Laser 3.8) | <em>Satu kali/hari awal shift A</em>
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38CsSetAllOk()" title="Set semua item ✔/✖ ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle">
        <thead align="center">
            <tr>
                <th colspan="5" scope="col">
                    CAP SEAL MACHINE START UP CHECK SHEET "Daitoh with Baking Machine" (Single Laser 3.8 - SM-CS-002 REV. 02)
                </th>
            </tr>
            <tr>
                <th style="width: 55px;">No</th>
                <th colspan="2">Start Up Check Item</th>
                <th style="min-width: 210px;">Standard</th>
                <th style="min-width: 190px;">Hasil Start Up</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2" class="text-center fw-bold">1</td>
                <td rowspan="2">Checking of air pressure<br><small class="text-muted">Memeriksa tekanan air pressure</small></td>
                <td>Air Pressure (root)</td>
                <td>0.49 &plusmn; 0.05 MPa (0.44 ~ 0.54)</td>
                <td><input class="form-control text-center sl38-cs-num" data-min="0.44" data-max="0.54" type="number" step="0.001" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" oninput="sl38CsCheckNum(this)" placeholder="0.44 ~ 0.54"></td>
            </tr>
            <tr>
                <td>Super dry air</td>
                <td>0.20 &plusmn; 0.05 MPa (0.15 ~ 0.25)</td>
                <td><input class="form-control text-center sl38-cs-num" data-min="0.15" data-max="0.25" type="number" step="0.001" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" oninput="sl38CsCheckNum(this)" placeholder="0.15 ~ 0.25"></td>
            </tr>
            <tr>
                <td rowspan="3" class="text-center fw-bold">2</td>
                <td rowspan="3">Checking Seal Condition<br><small class="text-muted">Memeriksa seal condition</small></td>
                <td>Pressure</td>
                <td>450 ~ 550 N</td>
                <td><input class="form-control text-center sl38-cs-num" data-min="450" data-max="550" type="number" step="0.1" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" oninput="sl38CsCheckNum(this)" placeholder="450 ~ 550"></td>
            </tr>
            <tr>
                <td>Current</td>
                <td>3.5 ~ 4.5 kA</td>
                <td><input class="form-control text-center sl38-cs-num" data-min="3.5" data-max="4.5" type="number" step="0.01" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" oninput="sl38CsCheckNum(this)" placeholder="3.5 ~ 4.5"></td>
            </tr>
            <tr>
                <td>Welding Time</td>
                <td>4.5 ms</td>
                <td><input class="form-control text-center" type="text" id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" placeholder="4.5 ms"></td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">3</td>
                <td rowspan="2">Checking of electrode use time<br><small class="text-muted">Memeriksa pemakaian electrode</small></td>
                <td>Upper</td>
                <td>Max 10000</td>
                <td><input class="form-control text-center sl38-cs-num" data-min="0" data-max="10000" type="number" step="1" id="par006" name="par006" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>" oninput="sl38CsCheckNum(this)" placeholder="&le; 10000"></td>
            </tr>
            <tr>
                <td>Middle</td>
                <td>Max 20000</td>
                <td><input class="form-control text-center sl38-cs-num" data-min="0" data-max="20000" type="number" step="1" id="par007" name="par007" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par007')) ?>" oninput="sl38CsCheckNum(this)" placeholder="&le; 20000"></td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">4</td>
                <td rowspan="2">Checking Baking Condition for Stem &amp; Cap<br><small class="text-muted">Memeriksa kondisi baking untuk stem &amp; cap</small></td>
                <td>Temperature</td>
                <td>290&deg;C</td>
                <td><input class="form-control text-center" type="text" id="par008" name="par008" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par008')) ?>" placeholder="290°C"></td>
            </tr>
            <tr>
                <td>Keep Time</td>
                <td>1 ~ 3 hours</td>
                <td><input class="form-control text-center sl38-cs-num" data-min="1" data-max="3" type="number" step="0.1" id="par009" name="par009" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par009')) ?>" oninput="sl38CsCheckNum(this)" placeholder="1 ~ 3"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">5</td>
                <td colspan="2">Checking Dew Point<br><small class="text-muted">Memeriksa Dew Point</small></td>
                <td>Kurang dari -36&deg;C</td>
                <td><input class="form-control text-center sl38-cs-num" data-max="-36" type="number" step="0.1" id="par010" name="par010" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par010')) ?>" oninput="sl38CsCheckNum(this)" placeholder="&le; -36"></td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">6</td>
                <td rowspan="2">Peel off &amp; Off Center Confirmation of baking condition<br><small class="text-muted">Peel off &amp; Off Center konfirmasi kondisi baking</small></td>
                <td>Off Center</td>
                <td>* Off Center 2pcs/head, r &le; 50&mu;m</td>
                <td><?= renderCsOkNg('par011', hcGetInputVal($alldata ?? null, 0, 'par011')) ?></td>
            </tr>
            <tr>
                <td>Peel Off</td>
                <td>* Peel Off (Mengacu pada peel test criteria)</td>
                <td><?= renderCsOkNg('par012', hcGetInputVal($alldata ?? null, 0, 'par012')) ?></td>
            </tr>
            <tr class="table-light">
                <td colspan="4" class="fw-bold text-end">Note (Catatan):</td>
                <td>
                    <input class="form-control" type="text" id="par013" name="par013" data-is-note="1" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" placeholder="Catatan / Adjustment / Part">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl38CsSetAllOk() {
    var box = document.getElementById('sl38-s-cs');
    if (!box) return;
    box.querySelectorAll('.cs-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
function sl38CsCheckNum(el) {
    var raw = (el.value || '').trim().replace(',', '.');
    if (raw === '' || isNaN(Number(raw))) { el.style.backgroundColor = ''; el.style.color = ''; el.style.fontWeight = ''; return; }
    var v = parseFloat(raw);
    var bad = false;
    if (el.dataset.min !== undefined && el.dataset.min !== '' && v < parseFloat(el.dataset.min)) bad = true;
    if (el.dataset.max !== undefined && el.dataset.max !== '' && v > parseFloat(el.dataset.max)) bad = true;
    if (bad) {
        el.style.backgroundColor = '#f8d7da'; el.style.color = '#842029'; el.style.fontWeight = 'bold';
    } else {
        el.style.backgroundColor = '#d1e7dd'; el.style.color = '#0f5132'; el.style.fontWeight = 'normal';
    }
}
(function() {
    var box = document.getElementById('sl38-s-cs');
    if (!box) return;
    box.querySelectorAll('.sl38-cs-num').forEach(sl38CsCheckNum);
})();
</script>
