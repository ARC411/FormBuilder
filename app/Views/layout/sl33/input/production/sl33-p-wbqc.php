<?php
/**
 * FORM INPUT - SL33-P-WBQC (NS-WB-005 Revisi 05)
 * Inspection Wire Bonding Control Check Sheet (Single Laser 3.3)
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
$row1Rejects = [
    ['col' => 'par017', 'lbl' => 'GD 1st Diff'],
    ['col' => 'par018', 'lbl' => 'GD 2nd Diff'],
    ['col' => 'par019', 'lbl' => 'GD 2nd Miss'],
    ['col' => 'par020', 'lbl' => 'GD Loop NG'],
    ['col' => 'par021', 'lbl' => 'GD NG Wire'],
    ['col' => 'par022', 'lbl' => 'G. Ball For 2nd GND Diff'],
    ['col' => 'par023', 'lbl' => 'No Gold Ball For 2nd GND'],
    ['col' => 'par024', 'lbl' => 'LD 1st Diff'],
    ['col' => 'par025', 'lbl' => 'LD 2nd Diff'],
    ['col' => 'par026', 'lbl' => 'LD 1st Miss'],
    ['col' => 'par027', 'lbl' => 'LD 2nd Miss'],
    ['col' => 'par028', 'lbl' => 'LD Loop NG'],
    ['col' => 'par029', 'lbl' => 'G. Ball Pusher Miss'],
    ['col' => 'par030', 'lbl' => 'G. Ball Pusher 1st Diff'],
    ['col' => 'par031', 'lbl' => 'G. Ball Pusher 2nd Diff'],
    ['col' => 'par032', 'lbl' => 'W dest Miss'],
    ['col' => 'par033', 'lbl' => 'LD Lack'],
    ['col' => 'par034', 'lbl' => 'LD Dirt'],
    ['col' => 'par035', 'lbl' => 'SM 1st Diff'],
    ['col' => 'par036', 'lbl' => 'SM 2nd Diff'],
    ['col' => 'par037', 'lbl' => 'SM 2nd Miss'],
    ['col' => 'par038', 'lbl' => 'SM Loop NG'],
    ['col' => 'par039', 'lbl' => 'SM No Wire'],
    ['col' => 'par040', 'lbl' => 'G. Ball For 2nd SM Diff'],
    ['col' => 'par041', 'lbl' => 'No Gold Ball For 2nd SM'],
];
$row2Rejects = [
    ['col' => 'par017', 'lbl' => 'LD Peel'],
    ['col' => 'par018', 'lbl' => 'Sic Peel'],
    ['col' => 'par019', 'lbl' => 'Stem NG'],
    ['col' => 'par020', 'lbl' => 'LD nothing'],
    ['col' => 'par021', 'lbl' => 'Pull Test'],
    ['col' => 'par022', 'lbl' => 'AG Paste NG'],
    ['col' => 'par023', 'lbl' => 'B. Point NG'],
    ['col' => 'par024', 'lbl' => 'Gold Thick'],
    ['col' => 'par025', 'lbl' => 'Pos. Gold'],
    ['col' => 'par026', 'lbl' => 'Tail NG'],
    ['col' => 'par027', 'lbl' => 'PD 1st Diff'],
    ['col' => 'par028', 'lbl' => 'PD 2nd Diff'],
    ['col' => 'par029', 'lbl' => 'PD 2nd Miss'],
    ['col' => 'par030', 'lbl' => 'PD Loop NG'],
    ['col' => 'par031', 'lbl' => 'PD No Wire'],
    ['col' => 'par032', 'lbl' => 'G. Ball For 2nd PD Diff'],
    ['col' => 'par033', 'lbl' => 'No Gold Ball For 2nd PD'],
    ['col' => 'par034', 'lbl' => 'LD Chip Float'],
    ['col' => 'par035', 'lbl' => 'Sic Float'],
    ['col' => 'par036', 'lbl' => "A' Failure"],
    ['col' => 'par037', 'lbl' => 'Diameter gold Ball'],
    ['col' => 'par038', 'lbl' => '2nd bond position'],
    ['col' => 'par039', 'lbl' => '2nd stich'],
    ['col' => 'par040', 'lbl' => 'Loop Shape'],
    ['col' => 'par041', 'lbl' => 'Others'],
];
$isEdit = !empty($alldata);
?>
<div class="table-responsive" id="sl33-p-wbqc">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="2">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="30" scope="col"><?= nl2br("INSPECTION WIRE BONDING CONTROL CHECK SHEET\n(Single Laser 3.3 - NS-WB-005 REV. 05)") ?></th>
            </tr>
            <tr>
                <th class="input-form" rowspan="4">Machine<br>WB</th>
                <th class="input-form" colspan="4" scope="col">Quantity</th>
                <th class="input-form" colspan="25" scope="col">Reject Item</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3">Input</th>
                <th class="input-form" rowspan="3">Output</th>
                <th class="input-form" rowspan="3">Reject</th>
                <th class="input-form" rowspan="3">Yield (%)</th>
                <th class="input-form">GD 1st<br>Diff</th>
                <th class="input-form">GD 2nd<br>Diff</th>
                <th class="input-form">GD 2nd<br>Miss</th>
                <th class="input-form">GD Loop<br>NG</th>
                <th class="input-form">GD NG<br>Wire</th>
                <th class="input-form">G. Ball<br>For 2nd<br>GND Diff</th>
                <th class="input-form">No Gold<br>Ball For<br>2nd GND</th>
                <th class="input-form">LD 1st<br>Diff</th>
                <th class="input-form">LD 2nd<br>Diff</th>
                <th class="input-form">LD 1st<br>Miss</th>
                <th class="input-form">LD 2nd<br>Miss</th>
                <th class="input-form">LD<br>Loop<br>NG</th>
                <th class="input-form">G. Ball<br>Pusher<br>Miss</th>
                <th class="input-form">G. Ball<br>Pusher<br>1st Diff</th>
                <th class="input-form">G. Ball<br>Pusher<br>2nd Diff</th>
                <th class="input-form">W dest<br>Miss</th>
                <th class="input-form">LD<br>Lack</th>
                <th class="input-form">LD Dirt</th>
                <th class="input-form">SM 1st<br>Diff</th>
                <th class="input-form">SM 2nd<br>Diff</th>
                <th class="input-form">SM 2nd<br>Miss</th>
                <th class="input-form">SM Loop<br>NG</th>
                <th class="input-form">SM No<br>Wire</th>
                <th class="input-form">G. Ball<br>For 2nd<br>SM Diff</th>
                <th class="input-form">No Gold<br>Ball For<br>2nd SM</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">LD<br>Peel</th>
                <th class="input-form" rowspan="2">Sic<br>Peel</th>
                <th class="input-form" rowspan="2">Stem<br>NG</th>
                <th class="input-form" rowspan="2">LD<br>nothing</th>
                <th class="input-form" rowspan="2">Pull<br>Test</th>
                <th class="input-form" rowspan="2">AG Paste<br>NG</th>
                <th class="input-form" rowspan="2">B. Point<br>NG</th>
                <th class="input-form" rowspan="2">Gold<br>Thick</th>
                <th class="input-form" rowspan="2">Pos. Gold</th>
                <th class="input-form" rowspan="2">Tail<br>NG</th>
                <th class="input-form" rowspan="2">PD 1st<br>Diff</th>
                <th class="input-form" rowspan="2">PD 2nd<br>Diff</th>
                <th class="input-form" rowspan="2">PD 2nd<br>Miss</th>
                <th class="input-form" rowspan="2">PD Loop<br>NG</th>
                <th class="input-form" rowspan="2">PD No<br>Wire</th>
                <th class="input-form" rowspan="2">G. Ball<br>For 2nd<br>PD Diff</th>
                <th class="input-form" rowspan="2">No Gold<br>Ball For<br>2nd PD</th>
                <th class="input-form" colspan="8">Others</th>
            </tr>
            <tr>
                <th class="input-form">LD Chip Float</th>
                <th class="input-form">Sic Float</th>
                <th class="input-form">A' Failure</th>
                <th class="input-form">Diameter gold Ball</th>
                <th class="input-form">2nd bond position</th>
                <th class="input-form">2nd stich</th>
                <th class="input-form">Loop Shape</th>
                <th class="input-form">Others</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2">
                    <input type="text" class="form-control text-center" style="min-width: 100px;" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="Mch WB">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 90px;" id="par013" name="par013" onkeyup="quantityChange1()" onchange="quantityChange1()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 90px;" id="par014" name="par014" onkeyup="quantityChange1()" onchange="quantityChange1()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" class="form-control text-center" style="min-width: 85px; background-color: #e9ecef;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly>
                </td>
                <td rowspan="2">
                    <input type="number" step="0.01" class="form-control text-center" style="min-width: 85px; background-color: #e9ecef;" id="par016" name="par016" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>" readonly>
                </td>
                <?php foreach ($row1Rejects as $item): $cid = $item['col'] . 'a'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $item['col'])) ?>" title="<?= esc($item['lbl']) ?>">
                </td>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($row2Rejects as $item): $cid = $item['col'] . 'b'; ?>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 72px;" id="<?= $cid ?>" name="<?= $cid ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 1, $item['col'])) ?>" title="<?= esc($item['lbl']) ?>">
                </td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-1"><i class="fas fa-info-circle text-primary me-1"></i> Pedoman NS-WB-005 Revisi 05 (Efektif 18 Mei 2026):</h6>
        <div class="small text-secondary">
            Baris 1 Reject Item mencatat cacat <strong>GND / LD / SM</strong>, sedangkan Baris 2 mencatat cacat <strong>Peel / Pull Test / Gold / PD / Others</strong>. Nilai <strong>Reject</strong> (= Input - Output) dan <strong>Yield (%)</strong> (= Output / Input × 100%) terhitung otomatis.
        </div>
    </div>
</div>
