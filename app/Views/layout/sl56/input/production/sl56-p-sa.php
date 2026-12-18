<?php
/**
 * FORM INPUT - SL56-P-SA (SL-SA-001 Revisi 04)
 * Production Control Sheet Stem Set A & Lead Correction (Single Laser 5.6)
 * Catatan kompatibilitas DB:
 *   par027 = Material Code (VARCHAR(50), ditambahkan Rev 04)
 *   par002 = Stem Lot No. (VARCHAR(11))
 *   par013 = In, par014 = Out, par015 = NG (Yield par016 dihapus Rev 03, auto via quantityChange4())
 *   par017 = Foregoing Result (20 pcs / lot) Qty Insp., par018 = Qty NG
 *   par019 = Scratch, par020 = Dirt, par021 = Direction
 *   par028 = Note (VARCHAR(50), fallback baca legacy par003)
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
$noteVal = $isEdit ? trim(hcGetInputVal($alldata, 0, 'par028')) : '';
if ($isEdit && $noteVal === '') $noteVal = trim(hcGetInputVal($alldata, 0, 'par003'));
?>
<div class="table-responsive" id="sl56-p-sa">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="11" scope="col">
                    PRODUCTION CONTROL SHEET STEM SET A &amp; LEAD CORRECTION (Single Laser 5.6 - SL-SA-001 REV. 04)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 115px;">Material Code</th>
                <th class="input-form" rowspan="3" style="min-width: 110px;">Stem Lot No.</th>
                <th class="input-form" colspan="3" rowspan="2" scope="col">Quantity</th>
                <th class="input-form" colspan="2">Foregoing Result</th>
                <th class="input-form" colspan="3" rowspan="2">Stem NG Item</th>
                <th class="input-form" rowspan="3" style="min-width: 140px;">Note</th>
            </tr>
            <tr>
                <th class="input-form" colspan="2">20 pcs / lot</th>
            </tr>
            <tr>
                <th class="input-form">In</th>
                <th class="input-form">Out</th>
                <th class="input-form">NG</th>
                <th class="input-form">Qty Insp.</th>
                <th class="input-form">Qty NG</th>
                <th class="input-form">Scratch</th>
                <th class="input-form">Dirt</th>
                <th class="input-form">Direction</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="text" maxlength="50" class="form-control text-center" id="par027" name="par027" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par027')) ?>" placeholder="Material Code">
                </td>
                <td>
                    <input type="text" maxlength="11" class="form-control text-center" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="Stem Lot No.">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 80px;" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="In">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 80px;" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Out">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center bg-light" style="min-width: 75px;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly placeholder="NG">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 75px;" id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" placeholder="20">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 75px;" id="par018" name="par018" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 75px;" id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 75px;" id="par020" name="par020" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 75px;" id="par021" name="par021" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>" placeholder="0">
                </td>
                <td>
                    <input type="text" maxlength="50" class="form-control" id="par028" name="par028" value="<?= esc($noteVal) ?>" placeholder="Note">
                </td>
            </tr>
        </tbody>
    </table>
</div>
