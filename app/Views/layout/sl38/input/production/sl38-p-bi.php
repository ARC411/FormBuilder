<?php
/**
 * FORM INPUT - SL38-P-BI (SM-BI-001 Revisi 01)
 * Production Control Sheet Burn In (Single Laser 3.8)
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
$row1Fail = [
    ['col' => 'par018', 'lbl' => 'A1'],
    ['col' => 'par019', 'lbl' => 'A3'],
    ['col' => 'par020', 'lbl' => 'E1'],
    ['col' => 'par021', 'lbl' => 'E3'],
    ['col' => 'par022', 'lbl' => 'E6'],
    ['col' => 'par023', 'lbl' => 'Cap'],
    ['col' => 'par024', 'lbl' => 'Lead Bend'],
];
$row2Fail = [
    ['col' => 'par018', 'lbl' => 'A4-A5'],
    ['col' => 'par019', 'lbl' => 'B1-B5'],
    ['col' => 'par020', 'lbl' => 'E2'],
    ['col' => 'par021', 'lbl' => 'E4'],
    ['col' => 'par022', 'lbl' => 'E7'],
    ['col' => 'par023', 'lbl' => 'Stem'],
    ['col' => 'par024', 'lbl' => 'Others'],
];
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl38-p-bi">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="2">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="15" scope="col">
                    PRODUCTION CONTROL SHEET BURN IN (Single Laser 3.8 - SM-BI-001 REV. 01)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Setting Machine</th>
                <th class="input-form" rowspan="3" style="min-width: 120px;">Test File<br>Name</th>
                <th class="input-form" rowspan="3" style="min-width: 120px;">Cassette /<br>Chamber No.</th>
                <th class="input-form" colspan="2">Resetting Machine</th>
                <th class="input-form" colspan="7">Failure (NG)</th>
                <th class="input-form" rowspan="3" style="min-width: 130px;">Remark</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">Time<br>Aging</th>
                <th class="input-form" colspan="2">Quantity</th>
                <th class="input-form" colspan="2">Quantity</th>
                <?php foreach ($row1Fail as $f): ?>
                    <th class="input-form"><?= esc($f['lbl']) ?></th>
                <?php endforeach; ?>
            </tr>
            <tr>
                <th class="input-form">Input</th>
                <th class="input-form">Setting</th>
                <th class="input-form">Pass</th>
                <th class="input-form">Reject</th>
                <?php foreach ($row2Fail as $f): ?>
                    <th class="input-form"><?= esc($f['lbl']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2">
                    <input type="time" class="form-control text-center" style="min-width: 105px;" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" title="Waktu Aging">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par013" name="par013" oninput="sl38BiCalc('input')" onchange="sl38BiCalc('input')" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par014" name="par014" oninput="sl38BiCalc('setting')" onchange="sl38BiCalc('setting')" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Setting">
                </td>
                <td rowspan="2">
                    <input type="text" class="form-control text-center" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="Test File">
                </td>
                <td rowspan="2">
                    <input type="text" class="form-control text-center" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" placeholder="Cassette/Ch">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par015" name="par015" oninput="sl38BiCalc('pass')" onchange="sl38BiCalc('pass')" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" placeholder="Pass">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par016" name="par016" oninput="sl38BiCalc('reject')" onchange="sl38BiCalc('reject')" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>" placeholder="Reject">
                </td>
                <?php foreach ($row1Fail as $f): $cid = $f['col'] . 'a'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $f['col'])) ?>" title="<?= esc($f['lbl']) ?>" placeholder="<?= esc($f['lbl']) ?>">
                </td>
                <?php endforeach; ?>
                <td rowspan="2">
                    <input type="text" class="form-control" id="par035" name="par035" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par035')) ?>" placeholder="Remark">
                </td>
            </tr>
            <tr>
                <?php foreach ($row2Fail as $f): $cid = $f['col'] . 'b'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 1, $f['col'])) ?>" title="<?= esc($f['lbl']) ?>" placeholder="<?= esc($f['lbl']) ?>">
                </td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-1"><i class="fas fa-info-circle text-primary me-1"></i> Pedoman SM-BI-001 Revisi 01 (Berlaku 20 April 2026):</h6>
        <div class="small text-secondary">
            <strong>Make a lot</strong> tercatat otomatis saat Start proses; isi kolom <strong>Time Aging</strong> sesuai waktu mulai aging. Baris 1 Failure (NG) mencatat <code>A1, A3, E1, E3, E6, Cap, Lead Bend</code> dan Baris 2 mencatat <code>A4-A5, B1-B5, E2, E4, E7, Stem, Others</code>.
        </div>
    </div>
</div>

<script>
function sl38BiCalc(src) {
    var inpEl = document.getElementById('par013');
    var setEl = document.getElementById('par014');
    var passEl = document.getElementById('par015');
    var rejEl = document.getElementById('par016');
    if (!inpEl || !setEl || !passEl || !rejEl) return;

    var inp = parseInt(inpEl.value, 10);
    var setv = parseInt(setEl.value, 10);
    if (!isNaN(inp) && !isNaN(setv) && setv > inp) {
        setEl.value = inp;
        setv = inp;
    }
    var base = !isNaN(setv) ? setv : inp;
    if (isNaN(base)) return;

    if (src === 'pass') {
        var p = parseInt(passEl.value, 10);
        if (!isNaN(p)) {
            if (p > base) { p = base; passEl.value = p; }
            rejEl.value = Math.max(0, base - p);
        }
    } else if (src === 'reject') {
        var r = parseInt(rejEl.value, 10);
        if (!isNaN(r)) {
            if (r > base) { r = base; rejEl.value = r; }
            passEl.value = Math.max(0, base - r);
        }
    } else {
        if (passEl.value !== '') {
            var p2 = parseInt(passEl.value, 10);
            if (!isNaN(p2)) {
                if (p2 > base) { p2 = base; passEl.value = p2; }
                rejEl.value = Math.max(0, base - p2);
            }
        }
    }
}
</script>
