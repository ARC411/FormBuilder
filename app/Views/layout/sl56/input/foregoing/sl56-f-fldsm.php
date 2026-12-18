<?php
/**
 * FORM INPUT - SL56-F-FLDSM (SL-LM-001 Hal. 2 Revisi 12)
 * Foregoing Inspection Control Sheet LDSM Machine (Single Laser Ø 5.6)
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
if (!function_exists('renderOkNgSelect')) {
    function renderOkNgSelect($id, $val = '-', $class = 'form-select text-center fldsm56-ok-sel') {
        $s = trim((string)$val);
        $u = strtoupper($s);
        $selOk = ($s === '✔' || in_array($u, ['OK', 'GO', 'PASS', 'V', 'CHECK'], true)) ? ' selected' : '';
        $selNg = ($s === '✖' || in_array($u, ['NG', 'NOT', 'X'], true)) ? ' selected' : '';
        $selDash = (!$selOk && !$selNg) ? ' selected' : '';
        return '<select id="' . $id . '" name="' . $id . '" class="' . $class . '" style="min-width: 95px;">
            <option value="-"' . $selDash . '>-</option>
            <option value="✔"' . $selOk . '>✔ (OK)</option>
            <option value="✖"' . $selNg . '>✖ (NG)</option>
        </select>';
    }
}
$samples = [
    ['idx' => 0, 'sfx' => 'a', 'lbl' => 'Front 1'],
    ['idx' => 1, 'sfx' => 'b', 'lbl' => 'Front 2'],
    ['idx' => 2, 'sfx' => 'c', 'lbl' => 'Back 1'],
    ['idx' => 3, 'sfx' => 'd', 'lbl' => 'Back 2'],
];
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl56-f-fldsm">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="4">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SL-LM-001 REV. 12 (Hal. 2)</strong> — Foregoing Inspection Control Sheet LDSM Machine (Single Laser Ø 5.6)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl56FldsmSetAllOk()" title="Set semua Judge &amp; Wettability ke ✔ (OK)">
            Semua Judge &amp; Wettability ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="10" scope="col">
                    FOREGOING INSPECTION CONTROL SHEET LDSM MACHINE (Single Laser Ø 5.6 - SL-LM-001 REV. 12)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 120px;">SM Chip<br>Lot no.</th>
                <th class="input-form" colspan="6">Die Bonding Strength*</th>
                <th class="input-form" colspan="2">Wettability area &ge; 90% *</th>
                <th class="input-form" rowspan="3" style="min-width: 140px;">Remark</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2" style="min-width: 85px;">Sample</th>
                <th class="input-form" colspan="3">LD Chip &amp; SM</th>
                <th class="input-form" colspan="2">Submount &amp; Stem</th>
                <th class="input-form" rowspan="2">LD Chip &amp; SM</th>
                <th class="input-form" rowspan="2">Submount &amp; Stem</th>
            </tr>
            <tr>
                <th class="input-form">Result</th>
                <th class="input-form">Remain<br>% LD</th>
                <th class="input-form">Judge<br>(✔/✖)</th>
                <th class="input-form">Result</th>
                <th class="input-form">Judge<br>(✔/✖)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($samples as $k => $sp):
                $idx = $sp['idx'];
                $sfx = $sp['sfx'];
                $smWettVal = hcGetInputVal($alldata ?? null, $idx, 'par039' . $sfx);
            ?>
            <tr>
                <td>
                    <input type="text" class="form-control text-center" style="min-width: 110px;" id="par002<?= $sfx ?>" name="par002<?= $sfx ?>" value="<?= esc(hcGetInputVal($alldata ?? null, $idx, 'par002' . $sfx)) ?>" placeholder="SM Lot No.">
                </td>
                <th scope="row" class="bg-light"><?= esc($sp['lbl']) ?></th>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par024<?= $sfx ?>" name="par024<?= $sfx ?>" value="<?= esc(hcGetInputVal($alldata ?? null, $idx, 'par024' . $sfx)) ?>" placeholder="N">
                </td>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par025<?= $sfx ?>" name="par025<?= $sfx ?>" value="<?= esc(hcGetInputVal($alldata ?? null, $idx, 'par025' . $sfx)) ?>" placeholder="%">
                </td>
                <td><?= renderOkNgSelect('par037' . $sfx, hcGetInputVal($alldata ?? null, $idx, 'par037' . $sfx)); ?></td>
                <td>
                    <input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par026<?= $sfx ?>" name="par026<?= $sfx ?>" value="<?= esc(hcGetInputVal($alldata ?? null, $idx, 'par026' . $sfx)) ?>" placeholder="N">
                </td>
                <td><?= renderOkNgSelect('par038' . $sfx, hcGetInputVal($alldata ?? null, $idx, 'par038' . $sfx)); ?></td>
                <td><?= renderOkNgSelect('par041' . $sfx, hcGetInputVal($alldata ?? null, $idx, 'par041' . $sfx)); ?></td>
                <td><?= renderOkNgSelect('par039' . $sfx, $smWettVal); ?></td>
                <?php if ($k === 0): ?>
                <td rowspan="4">
                    <textarea class="form-control form-control-sm" id="par003" name="par003" rows="6" placeholder="Remark"><?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?></textarea>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-1">Catatan SOP (SL-LM-001 Revisi 12 — Berlaku 17 Juli 2026):</h6>
        <div class="small text-secondary" style="line-height: 1.55;">
            <strong>1. GH0637AA2G &amp; GH05Series:</strong> DB Position, DB Strength, Wettability dilakukan 2 pcs/bonding stage/Lot (Tension Gauge).<br>
            <strong>2. GH04Wseries, GH0406series, GH0382/GH0393series, GH04Cseries, GH04V01series:</strong> 1 pcs/bonding stage saat Awal Shift A, Pergantian Model, Repair/Adjust mesin, Pergantian lot SM chip (LD Chip: Bond Tester; SM: Tension Gauge &ge; 3N).<br>
            <strong>3.</strong> Jika foregoing NG terkait lot material SM chip, pisahkan SM chip NG tersebut, ganti lot SM chip baru, lalu lakukan foregoing ulang.
        </div>
    </div>
</div>

<script>
function sl56FldsmSetAllOk() {
    var box = document.getElementById('sl56-f-fldsm');
    if (!box) return;
    box.querySelectorAll('.fldsm56-ok-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
</script>
