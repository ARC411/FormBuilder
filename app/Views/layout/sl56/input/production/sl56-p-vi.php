<?php
/**
 * FORM INPUT - SL56-P-VI (SL-VI-001 Revisi 04)
 * Visual Inspection Control Sheet (Single Laser 5.6)
 * Catatan kompatibilitas DB:
 *   par013=Input, par014=Output, par015=Reject (%FR par016 & Yield par017 dihapus Rev 04, auto via quantityChange4())
 *   par018..027 (a/b) = 20 Reject Items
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
    ['col' => 'par018', 'lbl' => 'Dust'],
    ['col' => 'par019', 'lbl' => 'Glass Dirt'],
    ['col' => 'par020', 'lbl' => 'Cap Crack'],
    ['col' => 'par021', 'lbl' => 'Stem Scratch'],
    ['col' => 'par022', 'lbl' => 'Glass Scratch'],
    ['col' => 'par023', 'lbl' => 'LD Crack/ Lack'],
    ['col' => 'par024', 'lbl' => 'LD Scratch'],
    ['col' => 'par025', 'lbl' => 'Gold Wire NG'],
    ['col' => 'par026', 'lbl' => 'Marking NG'],
    ['col' => 'par027', 'lbl' => 'Lead Bend'],
];
$row2Items = [
    ['col' => 'par018', 'lbl' => 'Pin Dirt'],
    ['col' => 'par019', 'lbl' => 'Pin Slant'],
    ['col' => 'par020', 'lbl' => 'Pin Lack'],
    ['col' => 'par021', 'lbl' => 'Cap NG'],
    ['col' => 'par022', 'lbl' => 'No Glass'],
    ['col' => 'par023', 'lbl' => 'Cap Mix'],
    ['col' => 'par024', 'lbl' => 'LD Dirt'],
    ['col' => 'par025', 'lbl' => 'Ag Paste NG'],
    ['col' => 'par026', 'lbl' => 'Off Center NG'],
    ['col' => 'par027', 'lbl' => 'Others'],
];
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl56-p-vi">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="2">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="13" scope="col">
                    VISUAL INSPECTION CONTROL SHEET (Single Laser 5.6 - SL-VI-001 REV. 04)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3" scope="col">Quantity</th>
                <th class="input-form" colspan="10" scope="col">Reject Item</th>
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
                    <th class="input-form"><?= esc($it['lbl']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <tr>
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
                <?php foreach ($row2Items as $it): $cid = $it['col'] . 'b'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 1, $it['col'])) ?>" title="<?= esc($it['lbl']) ?>" placeholder="0">
                </td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>
</div>
