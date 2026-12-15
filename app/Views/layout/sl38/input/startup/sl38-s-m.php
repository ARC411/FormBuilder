<?php
/**
 * FORM INPUT - SL38-S-M (SM-MK-002 Revisi 01)
 * Marking Machine Start Up Check Sheet — Daitoh Machine Single Laser 3.8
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
if (!function_exists('renderSMkOkNg')) {
    function renderSMkOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el smk-okng-sel" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
?>
<div class="table-responsive" id="sl38-s-m">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-MK-002 REV. 01</strong> — Marking Machine Start Up Check Sheet — Daitoh Machine Single Laser 3.8 | <em>Satu kali/hari awal shift A</em>
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38SMkSetAllOk()" title="Set konfirmasi parameter ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle">
        <thead align="center">
            <tr>
                <th colspan="5" scope="col">
                    MARKING MACHINE START UP CHECK SHEET — Daitoh Machine (Single Laser 3.8 - SM-MK-002 REV. 01)
                </th>
            </tr>
            <tr>
                <th style="width: 55px;">No</th>
                <th colspan="2">Start Up Check Item</th>
                <th style="min-width: 240px;">Standard</th>
                <th style="min-width: 190px;">Hasil Start Up</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center fw-bold">1</td>
                <td colspan="2">Checking of air pressure for air cylinder work<br><small class="text-muted">Memeriksa tekanan air pressure untuk air cylinder</small></td>
                <td>0.49 &plusmn; 0.1 MPa (0.39 ~ 0.59)</td>
                <td>
                    <input class="form-control text-center sl38-smk-num" data-min="0.39" data-max="0.59" type="number" step="0.001" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" oninput="sl38SMkCheckNum(this)" placeholder="0.39 ~ 0.59">
                </td>
            </tr>
            <tr>
                <td class="text-center fw-bold">2</td>
                <td colspan="2">Checking of air pressure for vacuum pressure gauge<br><small class="text-muted">Memeriksa tekanan air pressure untuk vacuum pressure</small></td>
                <td>0.49 &plusmn; 0.1 MPa (0.39 ~ 0.59)</td>
                <td>
                    <input class="form-control text-center sl38-smk-num" data-min="0.39" data-max="0.59" type="number" step="0.001" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" oninput="sl38SMkCheckNum(this)" placeholder="0.39 ~ 0.59">
                </td>
            </tr>
            <tr>
                <td class="text-center fw-bold">3</td>
                <td colspan="2">Confirm laser mark parameters<br><small class="text-muted">Konfirmasi parameter marking laser</small></td>
                <td>Pastikan sesuai dengan yang ada di list parameter dan cek kode markingnya</td>
                <td><?= renderSMkOkNg('par003', hcGetInputVal($alldata ?? null, 0, 'par003')) ?></td>
            </tr>
            <tr class="table-light">
                <td colspan="4" class="fw-bold text-end">Note (Catatan):</td>
                <td>
                    <input class="form-control" type="text" id="par004" name="par004" data-is-note="1" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" placeholder="Catatan / Adjustment / Part">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl38SMkSetAllOk() {
    var box = document.getElementById('sl38-s-m');
    if (!box) return;
    box.querySelectorAll('.smk-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
function sl38SMkCheckNum(el) {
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
    var box = document.getElementById('sl38-s-m');
    if (!box) return;
    box.querySelectorAll('.sl38-smk-num').forEach(sl38SMkCheckNum);
})();
</script>
