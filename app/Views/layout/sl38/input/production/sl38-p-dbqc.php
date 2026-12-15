<?php
/**
 * FORM INPUT - SL38-P-DBQC (SM-P1-004 Revisi 01)
 * Inspection PIN D/B Control Check Sheet (Single Laser Ø 3.8)
 * Revisi 01 (20 Apr 2026): Sinkronisasi FTI & Penghapusan Kolom Yield (C/A Audit FFT)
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
$rejectItems = [
    ['col' => 'par017', 'lbl' => 'PD Lack'],
    ['col' => 'par018', 'lbl' => 'PD Dirt'],
    ['col' => 'par019', 'lbl' => 'BadMark'],
    ['col' => 'par020', 'lbl' => 'PD Ag Few'],
    ['col' => 'par021', 'lbl' => 'PD Ag Much'],
    ['col' => 'par022', 'lbl' => 'PD Float'],
    ['col' => 'par023', 'lbl' => 'PD Y Diff'],
    ['col' => 'par024', 'lbl' => 'PD Nothing'],
    ['col' => 'par025', 'lbl' => 'Missing'],
    ['col' => 'par026', 'lbl' => 'PD Slant'],
    ['col' => 'par027', 'lbl' => 'Only Paste'],
    ['col' => 'par028', 'lbl' => 'No Paste'],
    ['col' => 'par029', 'lbl' => 'OTHER'],
    ['col' => 'par030', 'lbl' => 'Lead Bend'],
    ['col' => 'par031', 'lbl' => 'Ag Adhesion'],
];
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl38-p-dbqc">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="18" scope="col">
                    INSPECTION PIN D/B CONTROL CHECK SHEET (Single Laser Ø 3.8 - SM-P1-004 REV. 01)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Quantity</th>
                <th class="input-form" colspan="15">Reject Item</th>
            </tr>
            <tr>
                <th class="input-form">Input</th>
                <th class="input-form">Output</th>
                <th class="input-form">Reject</th>
                <?php foreach ($rejectItems as $ri): ?>
                    <th class="input-form"><?= esc($ri['lbl']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center" style="min-width: 80px; background-color: #e9ecef;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly>
                </td>
                <?php foreach ($rejectItems as $ri): ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $ri['col'] ?>" name="<?= $ri['col'] ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $ri['col'])) ?>" title="<?= esc($ri['lbl']) ?>">
                </td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-1"><i class="fas fa-info-circle text-primary me-1"></i> Pedoman SM-P1-004 Revisi 01 (Berlaku 20 April 2026):</h6>
        <div class="small text-secondary">
            Nilai <strong>Reject</strong> (= Input &minus; Output) dihitung otomatis. Kolom <strong>Yield</strong> telah dihapus sesuai C/A Audit FFT Revisi 01.
        </div>
    </div>
</div>
