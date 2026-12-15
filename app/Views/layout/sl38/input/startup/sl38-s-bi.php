<?php
/**
 * FORM INPUT - SL38-S-BI (SM-BI-002 Revisi 00)
 * Burn In Machine Start Up Check Sheet — Daitoh Machine DSLD-4000H-HV (Single Laser 3.8)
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
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
?>
<div class="table-responsive" id="sl38-s-bi">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="small text-muted mb-2">
        <strong>SM-BI-002 REV. 00</strong> — Burn In Machine Start Up Check Sheet — Daitoh Machine DSLD-4000H-HV (Single Laser 3.8) | <em>Satu kali/hari pada awal shift A</em>
    </div>

    <table class="table table-striped-columns table-bordered align-middle">
        <thead align="center">
            <tr>
                <th colspan="5" scope="col">
                    BURN IN MACHINE START UP CHECK SHEET — Daitoh Machine DSLD-4000H-HV (Single Laser 3.8 - SM-BI-002 REV. 00)
                </th>
            </tr>
            <tr>
                <th style="width: 55px;">No</th>
                <th colspan="2">Start Up Check Item</th>
                <th style="min-width: 200px;">Standard</th>
                <th style="min-width: 190px;">Hasil Start Up</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center fw-bold">1</td>
                <td colspan="2">Checking Temperature of Burn In Chamber<br><small class="text-muted">Memeriksa temperatur chamber Burn In</small></td>
                <td>Temperature setting &plusmn; 0.5&deg;C</td>
                <td>
                    <input class="form-control text-center" type="text" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" placeholder="Temp (°C)">
                </td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">2</td>
                <td rowspan="2">Checking Cooling Gas Pressure<br><small class="text-muted">Memeriksa tekanan cooling gas</small></td>
                <td>High Pressure Side</td>
                <td>1.0 ~ 2.2 MPa</td>
                <td>
                    <input class="form-control text-center sl38-bi-num" data-min="1.0" data-max="2.2" type="number" step="0.001" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" oninput="sl38BiCheckRange(this)" placeholder="1.0 ~ 2.2">
                </td>
            </tr>
            <tr>
                <td>Low Pressure Side</td>
                <td>0.3 ~ 0.50 MPa</td>
                <td>
                    <input class="form-control text-center sl38-bi-num" data-min="0.3" data-max="0.5" type="number" step="0.001" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" oninput="sl38BiCheckRange(this)" placeholder="0.3 ~ 0.50">
                </td>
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
function sl38BiCheckRange(el) {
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
    var box = document.getElementById('sl38-s-bi');
    if (!box) return;
    box.querySelectorAll('.sl38-bi-num').forEach(sl38BiCheckRange);
})();
</script>
