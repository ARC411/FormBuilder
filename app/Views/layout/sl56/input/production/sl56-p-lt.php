<?php
/**
 * FORM INPUT - SL56-P-LT (SL-LT-001 Revisi 03)
 * Production Control Sheet Leak Testing (Single Laser 5.6)
 * Catatan kompatibilitas DB:
 *   par003 = Expired Time (menghindari par010 yang otomatis di-overwrite jika berformat jam; fallback baca par010)
 *   par017, par018, par019 = Sampling Qty (max 200 pcs) Input / Output / NG (khusus model GH05230H2K/BR **)
 *   par020, par021, par022 = Remain Qty Input / Output / NG
 *   par013, par014, par015 = Total All Qty (100%) Input / Output / NG
 *   par027 = Ket. (VARCHAR(50), fallback baca legacy par002)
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
$expVal = $isEdit ? trim(hcGetInputVal($alldata, 0, 'par003')) : '';
if ($isEdit && $expVal === '') $expVal = trim(hcGetInputVal($alldata, 0, 'par010'));
$ketVal = $isEdit ? trim(hcGetInputVal($alldata, 0, 'par027')) : '';
if ($isEdit && $ketVal === '') $ketVal = trim(hcGetInputVal($alldata, 0, 'par002'));
?>
<div class="table-responsive" id="sl56-p-lt">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="alert alert-info py-2 px-3 mb-2 small d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <strong>SL-LT-001 REV. 03</strong> — Standard: <strong>2.8 &times; 10<sup>-9</sup> ~ 3.8 &times; 10<sup>-9</sup> Pa&middot;m&sup3;/s</strong> | * Expired Time: <strong>90 menit</strong> setelah Helium Press.<br>
            <span class="text-muted">** Khusus model <code>GH05230H2BR</code> &amp; <code>GH05230H2K</code>: Qty &gt; 200 pcs dapat sampling 200 pcs/lot; jika ketemu NG maka semua Remain Qty wajib Leak Test.</span>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="sl56LtSetExpired90()" title="Isi otomatis jam sekarang + 90 menit">
            +90m Expired
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="11" scope="col">
                    PRODUCTION CONTROL SHEET LEAK TESTING (Single Laser 5.6 - SL-LT-001 REV. 03)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 115px;">Process Plan<br>(Time) *<br><small class="fw-normal">Expired</small></th>
                <th class="input-form" colspan="6" scope="col">khusus model GH05230H2K/BR **</th>
                <th class="input-form" colspan="3" rowspan="2" scope="col">Total All Qty (100%)</th>
                <th class="input-form" rowspan="3" style="min-width: 140px;">Ket.</th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Sampling Qty (max 200 pcs)</th>
                <th class="input-form" colspan="3">Remain Qty</th>
            </tr>
            <tr>
                <th class="input-form">Input</th>
                <th class="input-form">Output</th>
                <th class="input-form">NG</th>
                <th class="input-form">Input</th>
                <th class="input-form">Output</th>
                <th class="input-form">NG</th>
                <th class="input-form">Input</th>
                <th class="input-form">Output</th>
                <th class="input-form">NG</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="time" class="form-control text-center" id="par003" name="par003" value="<?= esc($expVal) ?>">
                </td>
                <td>
                    <input type="number" step="1" min="0" max="200" class="form-control text-center" style="min-width: 75px;" id="par017" name="par017" onkeyup="sl56LtCalcSub('par017','par018','par019')" onchange="sl56LtCalcSub('par017','par018','par019')" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="number" step="1" min="0" max="200" class="form-control text-center" style="min-width: 75px;" id="par018" name="par018" onkeyup="sl56LtCalcSub('par017','par018','par019')" onchange="sl56LtCalcSub('par017','par018','par019')" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center bg-light" style="min-width: 70px;" id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" readonly placeholder="Auto">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 75px;" id="par020" name="par020" onkeyup="sl56LtCalcSub('par020','par021','par022')" onchange="sl56LtCalcSub('par020','par021','par022')" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 75px;" id="par021" name="par021" onkeyup="sl56LtCalcSub('par020','par021','par022')" onchange="sl56LtCalcSub('par020','par021','par022')" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center bg-light" style="min-width: 70px;" id="par022" name="par022" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par022')) ?>" readonly placeholder="Auto">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 80px;" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 80px;" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center bg-light" style="min-width: 75px;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly placeholder="Auto">
                </td>
                <td>
                    <input type="text" maxlength="50" class="form-control" id="par027" name="par027" value="<?= esc($ketVal) ?>" placeholder="Keterangan">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl56LtSetExpired90() {
    var el = document.getElementById('par003');
    if (!el) return;
    var d = new Date(Date.now() + 90 * 60000);
    el.value = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
}
function sl56LtCalcSub(inId, outId, ngId) {
    var inEl = document.getElementById(inId);
    var outEl = document.getElementById(outId);
    var ngEl = document.getElementById(ngId);
    if (!inEl || !outEl || !ngEl) return;
    if (inEl.value === '' && outEl.value === '') {
        ngEl.value = '';
        return;
    }
    var iVal = parseInt(inEl.value || '0', 10);
    var oVal = parseInt(outEl.value || '0', 10);
    if (!isNaN(iVal) && !isNaN(oVal)) {
        ngEl.value = iVal - oVal;
    }
}
</script>
