<?php
/**
 * FORM INPUT - SL38-P-HT (SM-HT-003 Revisi 01)
 * Production Control Sheet Hot Test (Single Laser 3.8t)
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
    ['col' => 'par019', 'lbl' => 'Iop.Err/PIop.Err <03>'],
    ['col' => 'par020', 'lbl' => 'Kink.Err <04>'],
    ['col' => 'par021', 'lbl' => 'SP1.Err/SP2.Err <05>'],
    ['col' => 'par022', 'lbl' => 'LDIr.Err <06>'],
    ['col' => 'par023', 'lbl' => 'TIop.Err <07>'],
    ['col' => 'par024', 'lbl' => 'TKink.Err <08>'],
    ['col' => 'par025', 'lbl' => 'TSP1.Err/TSP2.Err <09>'],
    ['col' => 'par026', 'lbl' => 'If LD <11>'],
    ['col' => 'par027', 'lbl' => 'LD.Ir <12>'],
    ['col' => 'par028', 'lbl' => 'RdPo/RdI <13>'],
    ['col' => 'par029', 'lbl' => 'Vop1/Vop2 <14>'],
];
$row2Items = [
    ['col' => 'par017', 'lbl' => 'Iop1/Iop2 <15>'],
    ['col' => 'par018', 'lbl' => 'Ith <16>'],
    ['col' => 'par019', 'lbl' => 'Eta0/1/2 <17>'],
    ['col' => 'par020', 'lbl' => 'L.Kink1-4 <18>'],
    ['col' => 'par021', 'lbl' => 'Pmax/Ppmax <19>'],
    ['col' => 'par022', 'lbl' => 'Tith <1A>'],
    ['col' => 'par023', 'lbl' => 'TEta0/1/2 <1B>'],
    ['col' => 'par024', 'lbl' => 'TLKink1-4 <1C>'],
    ['col' => 'par025', 'lbl' => 'Imax/Pimax <20>'],
    ['col' => 'par026', 'lbl' => 'Tipnt <21>'],
    ['col' => 'par027', 'lbl' => 'TLp <22>'],
    ['col' => 'par028', 'lbl' => 'Wop1 <26>'],
    ['col' => 'par029', 'lbl' => 'Wop2 <27>'],
];
$row3Items = [
    ['col' => 'par017', 'lbl' => 'TWop1 <28>'],
    ['col' => 'par018', 'lbl' => 'TWop2 <29>'],
    ['col' => 'par019', 'lbl' => 'Lp <2A>'],
    ['col' => 'par020', 'lbl' => 'TVop1/TVop2 <2B>'],
    ['col' => 'par021', 'lbl' => 'TIop1/TIop2 <2C>'],
    ['col' => 'par022', 'lbl' => 'Tpmax <2D>'],
    ['col' => 'par023', 'lbl' => 'TImax <2E>'],
    ['col' => 'par024', 'lbl' => 'dLp(P1)_1 <2F>'],
    ['col' => 'par025', 'lbl' => 'Rank 2'],
    ['col' => 'par026', 'lbl' => 'Rank 3'],
    ['col' => 'par027', 'lbl' => 'Other'],
    ['col' => '',       'lbl' => ''],
    ['col' => '',       'lbl' => ''],
];
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl38-p-ht">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="3">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="16" scope="col">
                    PRODUCTION CONTROL SHEET HOT TEST (Single Laser 3.8t - SM-HT-003 REV. 01)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Quantity</th>
                <th class="input-form" colspan="13">Failure Item</th>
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
                    <th class="input-form"><?= $it['lbl'] !== '' ? esc($it['lbl']) : '&nbsp;' ?></th>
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
                <?php foreach ($row3Items as $it): ?>
                    <?php if ($it['col'] !== ''): $cid = $it['col'] . 'c'; ?>
                    <td>
                        <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 2, $it['col'])) ?>" title="<?= esc($it['lbl']) ?>" placeholder="0">
                    </td>
                    <?php else: ?>
                    <td class="bg-light text-muted">-</td>
                    <?php endif; ?>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>
</div>
