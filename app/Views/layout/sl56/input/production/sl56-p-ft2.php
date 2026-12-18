<?php
/**
 * FORM INPUT - SL56-P-FT2 (SL-FT-001 Revisi 04)
 * Production Control Sheet Final Test (Single Laser 5.6t)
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
    ['col' => 'par017', 'lbl' => 'LD.Ir/LDIr.Err <00>'],
    ['col' => 'par018', 'lbl' => 'Iop.Err <01>'],
    ['col' => 'par019', 'lbl' => 'Iop/PIop <02>'],
    ['col' => 'par020', 'lbl' => 'Ith <03>'],
    ['col' => 'par021', 'lbl' => 'Kink <04>'],
    ['col' => 'par022', 'lbl' => 'Vop <05>'],
    ['col' => 'par023', 'lbl' => 'Open <06>'],
    ['col' => 'par024', 'lbl' => 'Imop <07>'],
    ['col' => 'par025', 'lbl' => 'Rph2 <08>'],
    ['col' => 'par026', 'lbl' => 'Lp <09>'],
    ['col' => 'par027', 'lbl' => 'Thh <0A>'],
    ['col' => 'par028', 'lbl' => 'Thv <0B>'],
];
$row2Items = [
    ['col' => 'par017', 'lbl' => 'Phh <0C>'],
    ['col' => 'par018', 'lbl' => 'Phv <0D>'],
    ['col' => 'par019', 'lbl' => 'Ripple <0E>'],
    ['col' => 'par020', 'lbl' => 'LDs.Err <0F>'],
    ['col' => 'par021', 'lbl' => 'Axis_diff <10>'],
    ['col' => 'par022', 'lbl' => 'Eta/PEta <11>'],
    ['col' => 'par023', 'lbl' => 'PIop.Err <12>'],
    ['col' => 'par024', 'lbl' => 'Vnr1/Vnr2 <13>'],
    ['col' => 'par025', 'lbl' => 'If.LD <14>'],
    ['col' => 'par026', 'lbl' => 'Vim <15>'],
    ['col' => 'par027', 'lbl' => 'Pulse <16>'],
    ['col' => 'par028', 'lbl' => 'RdI/RdPo <17>'],
];
$row3Items = [
    ['col' => 'par017', 'lbl' => 'LD Leak <18>'],
    ['col' => 'par018', 'lbl' => 'Pol/PhPI <19>'],
    ['col' => 'par019', 'lbl' => 'Ub/FPH.Err/FPV.Err <1A>'],
    ['col' => 'par020', 'lbl' => 'λ.Err <1B>'],
    ['col' => 'par021', 'lbl' => 'Pol.Err <1C>'],
    ['col' => 'par022', 'lbl' => 'Kink3 <1D>'],
    ['col' => 'par023', 'lbl' => 'mKink/Im.Er/Idk/PI.E/IPD <1E>'],
    ['col' => 'par024', 'lbl' => 'Pth <1F>'],
    ['col' => 'par025', 'lbl' => 'Others'],
    ['col' => 'par026', 'lbl' => 'RANK 2'],
    ['col' => 'par027', 'lbl' => 'RANK 3'],
    ['col' => 'par028', 'lbl' => 'Sampling'],
];
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl56-p-ft2">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="3">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="15" scope="col">
                    PRODUCTION CONTROL SHEET FINAL TEST (Single Laser 5.6t — SL-FT-001 REV. 04)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Quantity</th>
                <th class="input-form" colspan="12">Failure Item</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 90px;">Input</th>
                <th class="input-form" rowspan="3" style="min-width: 90px;">Output</th>
                <th class="input-form" rowspan="3" style="min-width: 90px;">Reject</th>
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
        </thead>
        <tbody>
            <tr>
                <td rowspan="3">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td rowspan="3">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td rowspan="3">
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
        </tbody>
    </table>
</div>
