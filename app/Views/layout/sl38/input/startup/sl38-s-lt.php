<?php
/**
 * FORM INPUT - SL38-S-LT (SM-LT-002 Revisi 02)
 * Leak Testing Machine Start Up Check Sheet — Fukuda Machine SLT-02 (Single Laser Ø 3.3, Ø 3.8, & Ø 5.6)
 * Rev. 02 (25 Mei 2026): Penggabungan device SL 3.3, 3.8, & 5.6 + penambahan kolom Device (@).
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
if (!function_exists('renderSLtOkNg')) {
    function renderSLtOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el slt-okng-sel" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
$devVal = hcGetInputVal($alldata ?? null, 0, 'par009');
if ($devVal === '') $devVal = 'SL 3.8';
?>
<div class="table-responsive" id="sl38-s-lt">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-LT-002 REV. 02</strong> — Leak Testing Machine Start Up Check Sheet — Fukuda Machine SLT-02 (SL Ø3.3, Ø3.8, &amp; Ø5.6) | <em>Satu kali/hari awal shift A</em>
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38SLtSetAllOk()" title="Set semua item (✔/✖) ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle">
        <thead align="center">
            <tr>
                <th colspan="5" scope="col">
                    LEAK TESTING MACHINE START UP CHECK SHEET — Fukuda Machine SLT-02 (Single Laser Ø3.3, Ø3.8, &amp; Ø5.6 - SM-LT-002 REV. 02)
                </th>
            </tr>
            <tr>
                <th style="width: 55px;">No</th>
                <th colspan="2">Start Up Checking Item</th>
                <th style="min-width: 240px;">Standard</th>
                <th style="min-width: 190px;">Hasil Start Up</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center fw-bold">1</td>
                <td colspan="2">Checking air pressure<br><small class="text-muted">Mengecek air pressure</small></td>
                <td>0.49 MPa &plusmn; 0.05 MPa (0.44 ~ 0.54)</td>
                <td>
                    <input class="form-control text-center sl38-slt-num" data-min="0.44" data-max="0.54" type="number" step="0.001" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" oninput="sl38SLtCheckNum(this)" placeholder="0.44 ~ 0.54">
                </td>
            </tr>
            <tr>
                <td class="text-center fw-bold">2</td>
                <td colspan="2">Checking He gas level<br><small class="text-muted">Mengecek He gas level</small></td>
                <td>Kurang dari 5.0 &times; 10<sup>-10</sup> Pa&middot;m<sup>3</sup>/s</td>
                <td>
                    <input class="form-control text-center" type="text" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="< 5.0 x 10^-10">
                </td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">3</td>
                <td rowspan="2">Calibration of Machine<br><small class="text-muted">Kalibrasi mesin (3.6 &plusmn; 0.5)</small></td>
                <td>Fine Leak</td>
                <td>(3.1 ~ 4.1) &times; 10<sup>-9</sup> Pa&middot;m<sup>3</sup>/s</td>
                <td>
                    <input class="form-control text-center" type="text" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" placeholder="3.1 ~ 4.1 x 10^-9">
                </td>
            </tr>
            <tr>
                <td>Gross Leak</td>
                <td>Menggunakan 40 pcs good sample<br>Result: OK</td>
                <td><?= renderSLtOkNg('par004', hcGetInputVal($alldata ?? null, 0, 'par004')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">4</td>
                <td colspan="2">Judgment accuracy<br><small class="text-muted">Akurasi judgment</small></td>
                <td>Menggunakan masing-masing 40 pcs OK &amp; NG<br>Result: All OK &amp; All NG</td>
                <td><?= renderSLtOkNg('par005', hcGetInputVal($alldata ?? null, 0, 'par005')) ?></td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">5</td>
                <td rowspan="2">Checking Oil<br><small class="text-muted">Pengecekan Oil</small></td>
                <td>EDWARDS</td>
                <td>Level oil antara Min dan Max</td>
                <td><?= renderSLtOkNg('par006', hcGetInputVal($alldata ?? null, 0, 'par006')) ?></td>
            </tr>
            <tr>
                <td>ULVAC</td>
                <td>Level oil antara Min dan Max</td>
                <td><?= renderSLtOkNg('par007', hcGetInputVal($alldata ?? null, 0, 'par007')) ?></td>
            </tr>
            <tr>
                <td colspan="3" class="fw-bold">Device (@)</td>
                <td>Single Laser (3.3 / 3.8 / 5.6)</td>
                <td>
                    <select class="form-control form-select text-center" id="par009" name="par009">
                        <option value="SL 3.3"<?= $devVal === 'SL 3.3' ? ' selected' : '' ?>>SL 3.3</option>
                        <option value="SL 3.8"<?= $devVal === 'SL 3.8' ? ' selected' : '' ?>>SL 3.8</option>
                        <option value="SL 5.6"<?= $devVal === 'SL 5.6' ? ' selected' : '' ?>>SL 5.6</option>
                    </select>
                </td>
            </tr>
            <tr class="table-light">
                <td colspan="4" class="fw-bold text-end">Note (Catatan):</td>
                <td>
                    <input class="form-control" type="text" id="par008" name="par008" data-is-note="1" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par008')) ?>" placeholder="Catatan / Adjustment / Part">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl38SLtSetAllOk() {
    var box = document.getElementById('sl38-s-lt');
    if (!box) return;
    box.querySelectorAll('.slt-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
function sl38SLtCheckNum(el) {
    var raw = (el.value || '').trim().replace(',', '.');
    if (raw === '' || isNaN(Number(raw))) { el.style.backgroundColor = ''; el.style.color = ''; el.style.fontWeight = ''; return; }
    var v = parseFloat(raw), mn = parseFloat(el.dataset.min), mx = parseFloat(el.dataset.max);
    if (v < mn || v > mx) {
        el.style.backgroundColor = '#f8d7da'; el.style.color = '#842029'; el.style.fontWeight = 'bold';
    } else {
        el.style.backgroundColor = '#d1e7dd'; el.style.color = '#0f5132'; el.style.fontWeight = 'normal';
    }
}
(function() {
    var box = document.getElementById('sl38-s-lt');
    if (!box) return;
    box.querySelectorAll('.sl38-slt-num').forEach(sl38SLtCheckNum);
})();
</script>
