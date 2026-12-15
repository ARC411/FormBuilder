<?php
/**
 * FORM INPUT - SL38-P-LT (SM-LT-001 Revisi 01)
 * Production Control Sheet Leak Testing (Single Laser 3.8)
 * Catatan: par003 = Expired Time (menghindari par010 yang otomatis di-overwrite jika berformat jam),
 *          par013=Input, par014=Output, par015=NG (Yield dihapus sesuai Rev 01 C/A Audit FFT),
 *          par017=Gross, par018=Leak, par019=Other, par002=Remark.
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
?>
<div class="table-responsive" id="sl38-p-lt">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="alert alert-info py-2 px-3 mb-2 small d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <strong>SM-LT-001 REV. 01</strong> — Expired Time untuk Process Leak Test: <strong>90 menit</strong> setelah selesai Helium Press. Ulangi Helium Press bila sudah melewati waktu berlakunya.
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="sl38LtSetExpired90()" title="Isi otomatis jam sekarang + 90 menit">
            +90m Expired
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="8" scope="col">
                    PRODUCTION CONTROL SHEET LEAK TESTING (Single Laser 3.8 - SM-LT-001 REV. 01)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2" style="min-width: 120px;">Process Plan<br>Expired Time *</th>
                <th class="input-form" colspan="3" scope="col">Quantity</th>
                <th class="input-form" colspan="3" scope="col">Item NG</th>
                <th class="input-form" rowspan="2" style="min-width: 150px;">Remark</th>
            </tr>
            <tr>
                <th class="input-form">Input</th>
                <th class="input-form">Output</th>
                <th class="input-form">NG</th>
                <th class="input-form">Gross</th>
                <th class="input-form">Leak</th>
                <th class="input-form">Other</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="time" class="form-control text-center" id="par003" name="par003" value="<?= esc($expVal) ?>">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center bg-light" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly placeholder="Auto NG">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center" id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center" id="par018" name="par018" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center" id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="text" class="form-control" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="Remark">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl38LtSetExpired90() {
    var el = document.getElementById('par003');
    if (!el) return;
    var d = new Date(Date.now() + 90 * 60000);
    el.value = String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
}
</script>
