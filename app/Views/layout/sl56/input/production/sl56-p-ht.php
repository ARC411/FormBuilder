<?php
/**
 * FORM INPUT - SL56-P-HT (SL-HT-002 Revisi 01)
 * Production Control Sheet Hot Test (Single Laser 5.6t)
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
$row1Items = [
    ['col' => 'par017', 'lbl' => 'LDs.Err <01>'],
    ['col' => 'par018', 'lbl' => 'LDo.Err <02>'],
    ['col' => 'par019', 'lbl' => 'Iop.Err <03>'],
    ['col' => 'par020', 'lbl' => 'Kink.Err <04>'],
    ['col' => 'par021', 'lbl' => 'SP1.Err <05>'],
    ['col' => 'par022', 'lbl' => 'LDIr.Err <06>'],
    ['col' => 'par023', 'lbl' => 'TIop.Err <07>'],
    ['col' => 'par024', 'lbl' => 'If LD <11>'],
    ['col' => 'par025', 'lbl' => 'LD.Ir <12>'],
    ['col' => 'par026', 'lbl' => 'Vop2 <14>'],
    ['col' => 'par027', 'lbl' => 'Iop2 <15>'],
    ['col' => 'par028', 'lbl' => 'Ith <16>'],
    ['col' => 'par029', 'lbl' => 'Eta2 <17>'],
];
$row2Items = [
    ['col' => 'par017', 'lbl' => 'L.Kink2 <18>'],
    ['col' => 'par018', 'lbl' => 'Pmax <19>'],
    ['col' => 'par019', 'lbl' => 'Imax <20>'],
    ['col' => 'par020', 'lbl' => 'Wop2 <27>'],
    ['col' => 'par021', 'lbl' => 'Lp <2A>'],
    ['col' => 'par022', 'lbl' => 'TVop2 <2B>'],
    ['col' => 'par023', 'lbl' => 'TIop2 <2C>'],
    ['col' => 'par024', 'lbl' => 'TPmax <2D>'],
    ['col' => 'par025', 'lbl' => 'TImax <2E>'],
    ['col' => 'par026', 'lbl' => 'Rank 2'],
    ['col' => 'par027', 'lbl' => 'Rank 3'],
    ['col' => 'par028', 'lbl' => 'Others'],
    ['col' => '',       'lbl' => ''],
];
$isEdit = !empty($alldata);
$htVal = trim(hcGetInputVal($alldata ?? null, 0, 'par002'));
?>
<div class="table-responsive" id="sl56-p-ht">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="2">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="17" scope="col">
                    PRODUCTION CONTROL SHEET HOT TEST (Single Laser 5.6t - SL-HT-002 REV. 01)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 95px;">HT1 / HT2</th>
                <th class="input-form" colspan="3" scope="col">Quantity</th>
                <th class="input-form" colspan="13" scope="col">Failure Item</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2" style="min-width: 90px;">Input</th>
                <th class="input-form" rowspan="2" style="min-width: 90px;">Output</th>
                <th class="input-form" rowspan="2" style="min-width: 90px;">Reject</th>
                <?php foreach ($row1Items as $it): ?>
                    <th class="input-form"><?= esc($it['lbl']) ?></th>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($row2Items as $it): ?>
                    <th class="input-form"><?= $it['lbl'] !== '' ? esc($it['lbl']) : '&nbsp;' ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2">
                    <select id="par002" name="par002" class="form-select text-center" style="min-width: 85px;">
                        <option value="-" <?= ($htVal === '' || $htVal === '-') ? 'selected' : '' ?>>-</option>
                        <option value="HT" <?= ($htVal === 'HT') ? 'selected' : '' ?>>HT</option>
                        <option value="HT1" <?= ($htVal === 'HT1') ? 'selected' : '' ?>>HT1</option>
                        <option value="HT2" <?= ($htVal === 'HT2') ? 'selected' : '' ?>>HT2</option>
                    </select>
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center bg-light" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly placeholder="Reject">
                </td>
                <?php foreach ($row1Items as $it): $cid = $it['col'] . 'a'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $it['col'])) ?>" title="<?= esc($it['lbl']) ?>" placeholder="0">
                </td>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($row2Items as $it): ?>
                    <?php if ($it['col'] !== ''): $cid = $it['col'] . 'b'; ?>
                    <td>
                        <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 1, $it['col'])) ?>" title="<?= esc($it['lbl']) ?>" placeholder="0">
                    </td>
                    <?php else: ?>
                    <td class="bg-light text-muted">-</td>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>
</div>
