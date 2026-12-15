<?php
/**
 * FORM INPUT - SL38-P-FT (SM-FT-001 Revisi 01)
 * Production Control Sheet Final Test (Single Laser 3.8t)
 * Revisi 01 (24 Apr 2026): Sinkronisasi FTI & Penghapusan Kolom Yield (C/A Audit FFT)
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
    ['col' => 'par017', 'lbl' => 'If.PD/RdPo Idark1/ Imop/m.Kink <00>'],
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
];
$row2Fail = [
    ['col' => 'par017', 'lbl' => 'Thv <0C>'],
    ['col' => 'par018', 'lbl' => 'Thh <0D>'],
    ['col' => 'par019', 'lbl' => 'Phv <0E>'],
    ['col' => 'par020', 'lbl' => 'Phh <0F>'],
    ['col' => 'par021', 'lbl' => 'Rpv <10>'],
    ['col' => 'par022', 'lbl' => 'Rph <11>'],
    ['col' => 'par023', 'lbl' => 'Lp <12>'],
    ['col' => 'par024', 'lbl' => 'LD Short <13>'],
    ['col' => 'par025', 'lbl' => 'LD Open <14>'],
    ['col' => 'par026', 'lbl' => 'Iop.Err <15>'],
    ['col' => 'par027', 'lbl' => 'Kink.Err <16>'],
    ['col' => 'par028', 'lbl' => 'Pol.Err <17>'],
];
$row3Fail = [
    ['col' => 'par017', 'lbl' => 'FFV.Err <18>'],
    ['col' => 'par018', 'lbl' => 'FFh.Err <19>'],
    ['col' => 'par019', 'lbl' => 'SP.Err <1A>'],
    ['col' => 'par020', 'lbl' => 'LDIr.Err <1B>'],
    ['col' => 'par021', 'lbl' => 'Im.Err/ PDIr.Err <1C>'],
    ['col' => 'par022', 'lbl' => 'L.Kink3 <1D>'],
    ['col' => 'par023', 'lbl' => 'L.Kink4 <1E>'],
    ['col' => 'par024', 'lbl' => 'Others'],
    ['col' => 'par025', 'lbl' => 'RANK 2'],
    ['col' => 'par026', 'lbl' => 'RANK 3'],
    ['col' => 'par027', 'lbl' => 'RANK 4'],
    ['col' => 'par028', 'lbl' => 'Lead Bend'],
];
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl38-p-ft">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="3">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="15" scope="col">
                    PRODUCTION CONTROL SHEET FINAL TEST (Single Laser 3.8t - SM-FT-001 REV. 01)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Quantity</th>
                <th class="input-form" colspan="12">Failure Item</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3">Input</th>
                <th class="input-form" rowspan="3">Output</th>
                <th class="input-form" rowspan="3">Reject</th>
                <th class="input-form">If.PD/RdPo<br>Idark1/Imop/<br>m.Kink<br>&lt;00&gt;</th>
                <th class="input-form">If.LD<br>&lt;01&gt;</th>
                <th class="input-form">LD.Ir<br>&lt;02&gt;</th>
                <th class="input-form">Vop<br>&lt;03&gt;</th>
                <th class="input-form">Iop<br>&lt;04&gt;</th>
                <th class="input-form">Ith<br>&lt;05&gt;</th>
                <th class="input-form">Eta<br>&lt;06&gt;</th>
                <th class="input-form">L.Kink2<br>&lt;07&gt;</th>
                <th class="input-form">Pmax<br>&lt;08&gt;</th>
                <th class="input-form">Imax<br>&lt;09&gt;</th>
                <th class="input-form">Pol<br>&lt;0A&gt;</th>
                <th class="input-form">PhPI<br>&lt;0B&gt;</th>
            </tr>
            <tr>
                <th class="input-form">Thv<br>&lt;0C&gt;</th>
                <th class="input-form">Thh<br>&lt;0D&gt;</th>
                <th class="input-form">Phv<br>&lt;0E&gt;</th>
                <th class="input-form">Phh<br>&lt;0F&gt;</th>
                <th class="input-form">Rpv<br>&lt;10&gt;</th>
                <th class="input-form">Rph<br>&lt;11&gt;</th>
                <th class="input-form">Lp<br>&lt;12&gt;</th>
                <th class="input-form">LD Short<br>&lt;13&gt;</th>
                <th class="input-form">LD Open<br>&lt;14&gt;</th>
                <th class="input-form">Iop.Err<br>&lt;15&gt;</th>
                <th class="input-form">Kink.Err<br>&lt;16&gt;</th>
                <th class="input-form">Pol.Err<br>&lt;17&gt;</th>
            </tr>
            <tr>
                <th class="input-form">FFV.Err<br>&lt;18&gt;</th>
                <th class="input-form">FFh.Err<br>&lt;19&gt;</th>
                <th class="input-form">SP.Err<br>&lt;1A&gt;</th>
                <th class="input-form">LDIr.Err<br>&lt;1B&gt;</th>
                <th class="input-form">Im.Err/<br>PDIr.Err<br>&lt;1C&gt;</th>
                <th class="input-form">L.Kink3<br>&lt;1D&gt;</th>
                <th class="input-form">L.Kink4<br>&lt;1E&gt;</th>
                <th class="input-form">Others</th>
                <th class="input-form">RANK 2</th>
                <th class="input-form">RANK 3</th>
                <th class="input-form">RANK 4</th>
                <th class="input-form">Lead Bend</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="3">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td rowspan="3">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 85px;" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td rowspan="3">
                    <input type="number" step="1" class="form-control text-center" style="min-width: 80px; background-color: #e9ecef;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly>
                </td>
                <?php foreach ($row1Fail as $f): $cid = $f['col'] . 'a'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $f['col'])) ?>" title="<?= esc($f['lbl']) ?>">
                </td>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($row2Fail as $f): $cid = $f['col'] . 'b'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 1, $f['col'])) ?>" title="<?= esc($f['lbl']) ?>">
                </td>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($row3Fail as $f): $cid = $f['col'] . 'c'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 2, $f['col'])) ?>" title="<?= esc($f['lbl']) ?>">
                </td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-1"><i class="fas fa-info-circle text-primary me-1"></i> Pedoman SM-FT-001 Revisi 01 (Berlaku 24 April 2026):</h6>
        <div class="small text-secondary">
            Nilai <strong>Reject</strong> (= Input &minus; Output) terhitung otomatis. Kolom <strong>Yield (%)</strong> telah dihapus sesuai C/A Audit FFT Revisi 01. Baris 1–3 Failure Item mencatat kode <code>&lt;00&gt;</code> s.d. <code>&lt;1E&gt;</code>, Others, RANK 2–4, dan Lead Bend.
        </div>
    </div>
</div>
