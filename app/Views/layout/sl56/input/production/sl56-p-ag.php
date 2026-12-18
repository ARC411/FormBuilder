<?php
/**
 * FORM INPUT - SL56-P-AG (SL-D2-005 Revisi 06)
 * Production Process Control Sheet AG Paste Hardening (All Ag Paste Type - DB2 Process)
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
$isEdit = !empty($alldata);
$typeVal = trim(hcGetInputVal($alldata ?? null, 0, 'par002'));
$normType = $typeVal;
if ($typeVal === '1' || stripos($typeVal, 'TS-1850') !== false) $normType = '1:TS-1850A';
elseif ($typeVal === '2' || stripos($typeVal, 'MAX-102') !== false) $normType = '2:MAX-102';
elseif ($typeVal === '3' || stripos($typeVal, 'TS-9853') !== false) $normType = '3:TS-9853G';
?>
<div class="table-responsive" id="sl56-p-ag">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="7" scope="col">
                    PRODUCTION PROCESS CONTROL SHEET AG PASTE HARDENING (All Ag Paste Type — DB2 Process — SL-D2-005 REV. 06)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2" style="min-width: 170px;">Type*<br><small class="fw-normal">(Nomor Urut AG Paste)</small></th>
                <th class="input-form" colspan="2">Quantity</th>
                <th class="input-form" colspan="3">Temperatur (&deg;C)</th>
                <th class="input-form" rowspan="2" style="min-width: 165px;">Time At Take Out<br>(Plan)</th>
            </tr>
            <tr>
                <th class="input-form" style="min-width: 95px;">Input</th>
                <th class="input-form" style="min-width: 95px;">Output</th>
                <th class="input-form" style="min-width: 95px;">Setting</th>
                <th class="input-form" style="min-width: 95px;">At Input</th>
                <th class="input-form" style="min-width: 95px;">At take out</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <select class="form-select text-center" id="par002" name="par002">
                        <option value="-"<?= ($normType === '' || $normType === '-') ? ' selected' : '' ?>>-</option>
                        <option value="1:TS-1850A"<?= ($normType === '1:TS-1850A') ? ' selected' : '' ?>>(1) TS-1850A</option>
                        <option value="2:MAX-102"<?= ($normType === '2:MAX-102') ? ' selected' : '' ?>>(2) MAX-102</option>
                        <option value="3:TS-9853G"<?= ($normType === '3:TS-9853G') ? ' selected' : '' ?>>(3) TS-9853G</option>
                    </select>
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" id="par013" name="par013" onkeyup="quantityChange3()" onchange="quantityChange3()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" id="par014" name="par014" onkeyup="quantityChange3()" onchange="quantityChange3()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td>
                    <input type="number" step="0.01" class="form-control text-center" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" placeholder="Setting">
                </td>
                <td>
                    <input type="number" step="0.01" class="form-control text-center" id="par016" name="par016" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>" placeholder="At Input">
                </td>
                <td>
                    <input type="number" step="0.01" class="form-control text-center" id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" placeholder="At take out">
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="time" class="form-control text-center" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>">
                        <button type="button" class="btn btn-outline-primary" onclick="sl56AgCalcPlan()" title="Hitung Plan Take Out sesuai Type AG Paste">+Plan</button>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2">Keterangan &amp; Reference Standard (SL-D2-005 Revisi 06 — Berlaku 27 November 2026):</h6>
        <div class="row g-2 small">
            <div class="col-md-5">
                <table class="table table-sm table-bordered text-center mb-0 bg-white">
                    <thead class="table-light">
                        <tr>
                            <th>Control Item</th>
                            <th>TS-1850A</th>
                            <th>MAX-102</th>
                            <th>TS-9853G</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Setting Temperature</td><td>155 &deg;C</td><td>210 &deg;C</td><td>200 &deg;C</td></tr>
                        <tr><td>Temperature at Input</td><td>N/A</td><td>N/A</td><td>N/A</td></tr>
                        <tr><td>Temperature at Take Out</td><td>N/A</td><td>70 &deg;C or Less</td><td>70 &deg;C or Less</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="col-md-7">
                <table class="table table-sm table-bordered text-center mb-0 bg-white">
                    <thead class="table-light">
                        <tr>
                            <th>Reference Standard</th>
                            <th>TS-1850A</th>
                            <th>MAX-102</th>
                            <th>TS-9853G</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Hardening Temperature</td><td>150 - 160 &deg;C</td><td>200 - 220 &deg;C</td><td>195 - 205 &deg;C</td></tr>
                        <tr><td>Hardening Time</td><td>120 - 150 Menit</td><td>70 - 100 Menit</td><td>120 - 130 Menit</td></tr>
                        <tr><td>Setting buka tutup damper</td><td>PH 201 / 201M: 25 - 35%</td><td>PH 201 / 201M: 25 - 35%</td><td>PH 201 / 201M: 25 - 35%</td></tr>
                        <tr><td>Setting pencegah over heat</td><td>165 &deg;C</td><td>230 &deg;C</td><td>215 &deg;C</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function sl56AgCalcPlan() {
    var typeEl = document.getElementById('par002');
    var planEl = document.getElementById('par003');
    if (!planEl) return;
    var mins = 120;
    if (typeEl && typeEl.value.indexOf('MAX-102') !== -1) mins = 70;
    var now = new Date();
    now.setMinutes(now.getMinutes() + mins);
    var hh = String(now.getHours()).padStart(2, '0');
    var mm = String(now.getMinutes()).padStart(2, '0');
    planEl.value = hh + ':' + mm;
}
</script>
