<?php
/**
 * FORM INPUT - SL56-P-FT1 (SL-FT-007 Revisi 03)
 * Production Control Sheet Final Test (Blue Laser / Green Laser / Violet / Cyan Laser)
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
    ['col' => 'par017', 'lbl' => 'Imop <00>'],
    ['col' => 'par018', 'lbl' => 'If.LD <01>'],
    ['col' => 'par019', 'lbl' => 'LD.Ir <02>'],
    ['col' => 'par020', 'lbl' => 'Vop <03>'],
    ['col' => 'par021', 'lbl' => 'Iop <04>'],
    ['col' => 'par022', 'lbl' => 'Ith <05>'],
    ['col' => 'par023', 'lbl' => 'Eta <06>'],
    ['col' => 'par024', 'lbl' => 'L.Kink2 <07>'],
    ['col' => 'par025', 'lbl' => 'Pmax <08>'],
    ['col' => 'par026', 'lbl' => 'Imax <09>'],
    ['col' => 'par027', 'lbl' => 'Pol <0A>'],
    ['col' => 'par028', 'lbl' => 'PhPI <0B>'],
    ['col' => 'par029', 'lbl' => 'Thv <0C>'],
    ['col' => 'par030', 'lbl' => 'Thh <0D>'],
];
$row2Items = [
    ['col' => 'par017', 'lbl' => 'Phv <0E>'],
    ['col' => 'par018', 'lbl' => 'Phh <0F>'],
    ['col' => 'par019', 'lbl' => 'Rpv <10>'],
    ['col' => 'par020', 'lbl' => 'Rph <11>'],
    ['col' => 'par021', 'lbl' => 'Lp <12>'],
    ['col' => 'par022', 'lbl' => 'LD Short <13>'],
    ['col' => 'par023', 'lbl' => 'LD Open <14>'],
    ['col' => 'par024', 'lbl' => 'Iop. Err <15>'],
    ['col' => 'par025', 'lbl' => 'Kink.Err <16>'],
    ['col' => 'par026', 'lbl' => 'Pol.Err <17>'],
    ['col' => 'par027', 'lbl' => 'FFV.Err <18>'],
    ['col' => 'par028', 'lbl' => 'FFh.Err <19>'],
    ['col' => 'par029', 'lbl' => 'SP.Err <1A>'],
    ['col' => 'par030', 'lbl' => 'LDIr.Err <1B>'],
];
$row3Items = [
    ['col' => 'par017', 'lbl' => 'Im.Err/Vnr/Idark/IfPD/m.Kink/PDIr.Err <1C>'],
    ['col' => 'par018', 'lbl' => 'L.Kink3 <1D>'],
    ['col' => 'par019', 'lbl' => 'L.Kink4 <1E>'],
    ['col' => 'par020', 'lbl' => 'RdPo <1F>'],
    ['col' => 'par021', 'lbl' => 'CP(Imax) <20>'],
    ['col' => 'par022', 'lbl' => 'HPIop1 <21>'],
    ['col' => 'par023', 'lbl' => 'HPIop 2,3 <22>'],
    ['col' => 'par024', 'lbl' => 'HPEta <23>'],
    ['col' => 'par025', 'lbl' => 'L.kink1 <24>'],
    ['col' => 'par026', 'lbl' => 'HPKink 1,2 <25>'],
    ['col' => 'par027', 'lbl' => 'HPKink3 <26>'],
    ['col' => 'par028', 'lbl' => '*Thv <27>'],
    ['col' => 'par029', 'lbl' => '*Thh <28>'],
    ['col' => 'par030', 'lbl' => '*Phv <29>'],
];
$row4Items = [
    ['col' => 'par017', 'lbl' => '*Phh <2A>'],
    ['col' => 'par018', 'lbl' => 'CIop. Err <2B>'],
    ['col' => 'par019', 'lbl' => 'HPIop. Err <2C>'],
    ['col' => 'par020', 'lbl' => 'CKink. Err <2D>'],
    ['col' => 'par021', 'lbl' => 'HPkink. Err <2E>'],
    ['col' => 'par022', 'lbl' => 'CPmax <2F>'],
    ['col' => 'par023', 'lbl' => 'Others'],
    ['col' => 'par024', 'lbl' => 'RANK 2'],
    ['col' => 'par025', 'lbl' => 'RANK 3'],
    ['col' => 'par026', 'lbl' => 'RANK 4'],
    ['col' => 'par027', 'lbl' => 'RANK 5'],
    ['col' => '',       'lbl' => ''],
    ['col' => '',       'lbl' => ''],
    ['col' => '',       'lbl' => ''],
];
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl56-p-ft1">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="4">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="17" scope="col">
                    PRODUCTION CONTROL SHEET FINAL TEST (Blue Laser / Green Laser / Violet / Cyan Laser — SL-FT-007 REV. 03)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Quantity</th>
                <th class="input-form" colspan="14">Failure Item</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="4" style="min-width: 90px;">Input</th>
                <th class="input-form" rowspan="4" style="min-width: 90px;">Output</th>
                <th class="input-form" rowspan="4" style="min-width: 90px;">Reject</th>
                <?php foreach ($row1Items as $it): ?>
                    <th class="input-form"><?= esc($it['lbl']) ?></th>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($row2Items as $it): ?>
                    <th class="input-form"><?= esc($it['lbl']) ?></th>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($row3Items as $it): ?>
                    <th class="input-form"><?= esc($it['lbl']) ?></th>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($row4Items as $it): ?>
                    <th class="input-form"><?= $it['lbl'] !== '' ? esc($it['lbl']) : '&nbsp;' ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="4">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td rowspan="4">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td rowspan="4">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly placeholder="Reject">
                </td>
                <?php foreach ($row1Items as $it): $cid = $it['col'] . 'a'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $it['col'])) ?>" title="<?= esc($it['lbl']) ?>" placeholder="0">
                </td>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($row2Items as $it): $cid = $it['col'] . 'b'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 1, $it['col'])) ?>" title="<?= esc($it['lbl']) ?>" placeholder="0">
                </td>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($row3Items as $it): $cid = $it['col'] . 'c'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 2, $it['col'])) ?>" title="<?= esc($it['lbl']) ?>" placeholder="0">
                </td>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($row4Items as $it): ?>
                    <?php if ($it['col'] !== ''): $cid = $it['col'] . 'd'; ?>
                    <td>
                        <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 3, $it['col'])) ?>" title="<?= esc($it['lbl']) ?>" placeholder="0">
                    </td>
                    <?php else: ?>
                    <td class="bg-light text-muted">-</td>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>
</div>
