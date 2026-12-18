<?php
/**
 * FORM INPUT - SL38-P-LDSMQC (SM-LM-003 Revisi 02)
 * Inspection LDSM Control Check Sheet (Single Laser Ø 3.8)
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
    ['col' => 'par017', 'lbl' => 'Sic Slant'],
    ['col' => 'par018', 'lbl' => 'Sic X Diff'],
    ['col' => 'par019', 'lbl' => 'Sic Y Diff'],
    ['col' => 'par020', 'lbl' => 'Sic Crack'],
    ['col' => 'par021', 'lbl' => 'Sic Dirt'],
    ['col' => 'par022', 'lbl' => 'Sic Nothing'],
    ['col' => 'par023', 'lbl' => 'LD X Diff'],
    ['col' => 'par024', 'lbl' => 'LD Y Diff'],
    ['col' => 'par025', 'lbl' => 'LD TH Slant'],
    ['col' => 'par026', 'lbl' => 'LD Crack'],
    ['col' => 'par027', 'lbl' => 'LD Dirt'],
    ['col' => 'par028', 'lbl' => 'LD Nothing'],
    ['col' => 'par029', 'lbl' => 'Ag Much'],
];
$row2Items = [
    ['col' => 'par017', 'lbl' => 'Ag Few'],
    ['col' => 'par018', 'lbl' => 'Ag NG'],
    ['col' => 'par019', 'lbl' => 'Pin NG'],
    ['col' => 'par020', 'lbl' => 'Stem NG'],
    ['col' => 'par021', 'lbl' => 'Sic Float'],
    ['col' => 'par022', 'lbl' => 'Stem Discolour'],
    ['col' => 'par023', 'lbl' => 'Only Paste'],
    ['col' => 'par024', 'lbl' => 'No Paste'],
    ['col' => 'par025', 'lbl' => 'Others'],
    ['col' => 'par026', 'lbl' => 'Sampling'],
    ['col' => 'par027', 'lbl' => 'Lead Bend'],
    ['col' => 'par028', 'lbl' => 'LD Chipping'],
    ['col' => '',       'lbl' => ''],
];
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl38-p-ldsmqc">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="2">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="16" scope="col">
                    INSPECTION LDSM CONTROL CHECK SHEET (Single Laser Ø 3.8 - SM-LM-003 REV. 02)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Quantity</th>
                <th class="input-form" colspan="13">Reject Item</th>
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
                    <input type="number" step="1" min="0" class="form-control text-center" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly placeholder="Reject">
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
