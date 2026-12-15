<?php
/**
 * FORM INPUT - SL38-P-MP (SM-P1-005 Revisi 01)
 * Production Process Control Sheet Metal Paste Hardening (Single Laser Ø 3.8)
 * Catatan: par013=Input, par014=Output, par015=Temp Setting, par016=Temp At Input,
 *          par017=Temp At Take Out (200~220°C), par003=Plan Take Out Time (90~120 menit).
 *          Time Input (par008) & Actual Take Out (par009) diisi otomatis oleh controller.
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
<div class="table-responsive" id="sl38-p-mp">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="alert alert-info py-2 px-3 mb-2 small d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <strong>SM-P1-005 REV. 01 — Applicable Model: PIN D/B (YSLVRZYP133HP)</strong><br>
            Hardening Time: <strong>90 ~ 120 Menit</strong> &nbsp;|&nbsp;
            Setting Temp: <strong>200 ~ 220°C</strong> &nbsp;|&nbsp;
            Hardening Temp: <strong>200 ~ 220°C</strong>
        </div>
        <div class="d-flex gap-1">
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="sl38MpSetPlan(90)" title="Set Plan Take Out = sekarang + 90 menit">+90m Plan</button>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="sl38MpSetPlan(120)" title="Set Plan Take Out = sekarang + 120 menit">+120m Plan</button>
        </div>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="6" scope="col">
                    PRODUCTION PROCESS CONTROL SHEET METAL PASTE HARDENING (Single Laser Ø 3.8 - SM-P1-005 REV. 01)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="2">Quantity</th>
                <th class="input-form" colspan="3">Temperature (200 ~ 220°C)</th>
                <th class="input-form" rowspan="2" style="min-width: 130px;">Time At Take Out<br>Plan (90~120m)</th>
            </tr>
            <tr>
                <th class="input-form">Input</th>
                <th class="input-form">Output</th>
                <th class="input-form">Setting</th>
                <th class="input-form">At Input</th>
                <th class="input-form">At Take Out</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="number" step="1" class="form-control text-center" id="par013" name="par013" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center" id="par014" name="par014" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td>
                    <input type="number" step="0.1" class="form-control text-center sl38-mp-temp" data-min="200" data-max="220" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" oninput="sl38MpCheckTemp(this)" placeholder="200~220">
                </td>
                <td>
                    <input type="number" step="0.1" class="form-control text-center sl38-mp-temp" data-min="200" data-max="220" id="par016" name="par016" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>" oninput="sl38MpCheckTemp(this)" placeholder="200~220">
                </td>
                <td>
                    <input type="number" step="0.1" class="form-control text-center sl38-mp-temp" data-min="200" data-max="220" id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" oninput="sl38MpCheckTemp(this)" placeholder="200~220">
                </td>
                <td>
                    <input type="time" class="form-control text-center" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl38MpSetPlan(mins) {
    var el = document.getElementById('par003');
    if (!el) return;
    var d = new Date(Date.now() + mins * 60000);
    el.value = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
}
function sl38MpCheckTemp(el) {
    var raw = (el.value || '').trim().replace(',', '.');
    if (raw === '' || isNaN(Number(raw))) {
        el.style.backgroundColor = ''; el.style.color = ''; el.style.fontWeight = '';
        return;
    }
    var v = parseFloat(raw), mn = parseFloat(el.dataset.min), mx = parseFloat(el.dataset.max);
    if (v < mn || v > mx) {
        el.style.backgroundColor = '#f8d7da'; el.style.color = '#842029'; el.style.fontWeight = 'bold';
    } else {
        el.style.backgroundColor = '#d1e7dd'; el.style.color = '#0f5132'; el.style.fontWeight = 'normal';
    }
}
(function() {
    var box = document.getElementById('sl38-p-mp');
    if (!box) return;
    box.querySelectorAll('.sl38-mp-temp').forEach(sl38MpCheckTemp);
})();
</script>
