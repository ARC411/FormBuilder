<?php
/**
 * FORM INPUT - SL38-P-HET (SM-HT-001 Revisi 00)
 * Production Control Sheet Helium Gas (Single Laser 3.8)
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
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl38-p-het">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="alert alert-secondary py-2 px-3 mb-2 d-flex flex-wrap justify-content-between gap-2 small">
        <span><strong>Standard Condition:</strong> 0.45 &plusmn; 0.05 MPa</span>
        <span><strong>Time Process:</strong> 2.0 h or more</span>
        <span><strong>Expired Time:</strong> Max 90 minutes</span>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="4" scope="col">
                    PRODUCTION CONTROL SHEET HELIUM GAS (Single Laser 3.8 - SM-HT-001 REV. 00)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2" style="min-width: 120px;">Chamber No</th>
                <th class="input-form">Input / Set</th>
                <th class="input-form">Output / Reset</th>
                <th class="input-form" rowspan="2" style="min-width: 165px;">Expired Time<br><small class="fw-normal">(Max 90 minutes)</small></th>
            </tr>
            <tr>
                <th class="input-form" style="min-width: 120px;">Quantity</th>
                <th class="input-form" style="min-width: 165px;">Plan Time<br><small class="fw-normal">(+2.0 h or more)</small></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="text" class="form-control text-center" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="Chamber No">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" id="par013" name="par013" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" placeholder="Quantity">
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="time" class="form-control text-center" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>">
                        <button type="button" class="btn btn-outline-primary" onclick="sl38HetSetOffset('par003', 120)" title="Set Plan Time = Sekarang + 2 Jam">+2j</button>
                    </div>
                </td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="time" class="form-control text-center" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>">
                        <button type="button" class="btn btn-outline-primary" onclick="sl38HetSetOffset('par004', 90)" title="Set Expired Time = Sekarang + 90 Menit">+90m</button>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-1"><i class="fas fa-info-circle text-primary me-1"></i> Pedoman SM-HT-001 Revisi 00:</h6>
        <div class="small text-secondary">
            Waktu <strong>Input/Set Time</strong> tercatat otomatis saat Start proses, dan <strong>Reset Time</strong> tercatat otomatis saat Operator Finish menyelesaikan lot. Gunakan tombol <code>+2j</code> (Plan Time) dan <code>+90m</code> (Expired Time) untuk pengisian cepat.
        </div>
    </div>
</div>

<script>
function sl38HetSetOffset(targetId, minutes) {
    var el = document.getElementById(targetId);
    if (!el) return;
    var d = new Date(Date.now() + minutes * 60000);
    var hh = String(d.getHours()).padStart(2, '0');
    var mm = String(d.getMinutes()).padStart(2, '0');
    el.value = hh + ':' + mm;
}
</script>
