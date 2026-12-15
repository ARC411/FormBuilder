<?php
/**
 * FORM INPUT - SL38-P-WBQC (SM-WB-003 Revisi 02)
 * Inspection Wire Bonding Control Check Sheet (Single Laser Ø 3.8)
 * Catatan kompatibilitas DB (414 record eksisting):
 *   cnt-proses = 2 (Row 1 = a, Row 2 = b)
 *   par013=Input, par014=Output, par015=Reject (NG) (Yield & NG dobel dihapus sesuai Rev 01-02 -> quantityChange4())
 *   40 Reject Item: par017..par034, par004, par005 x (a, b); par002 = Remark.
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
$rowsEdit = isset($alldata) && is_array($alldata) ? array_values($alldata) : [];
$isEdit = count($rowsEdit) > 0;
$cols = [
    ['col' => 'par017', 'top' => 'GD 1st Diff',     'bot' => 'W Det Miss'],
    ['col' => 'par018', 'top' => 'GD 2nd Diff',     'bot' => 'LD Lack'],
    ['col' => 'par019', 'top' => 'GD 2nd Miss',     'bot' => 'LD Dirt'],
    ['col' => 'par020', 'top' => 'GD Loop NG',      'bot' => 'LD Peel'],
    ['col' => 'par021', 'top' => 'GD No Wire',      'bot' => 'Sic Peel'],
    ['col' => 'par022', 'top' => 'LD 1st Diff',     'bot' => 'Stem NG'],
    ['col' => 'par023', 'top' => 'LD 2nd Diff',     'bot' => 'Wire Touch'],
    ['col' => 'par024', 'top' => 'LD 1st Miss',     'bot' => 'Pull Test'],
    ['col' => 'par025', 'top' => 'LD 2nd Miss',     'bot' => 'A Failure'],
    ['col' => 'par026', 'top' => 'LD Loop NG',      'bot' => 'B Point NG'],
    ['col' => 'par027', 'top' => 'PD 2nd Diff',     'bot' => 'Gold Thick'],
    ['col' => 'par028', 'top' => 'PD 1st Diff',     'bot' => 'Pos. Gold'],
    ['col' => 'par029', 'top' => 'PD Lack',         'bot' => 'Sic Float'],
    ['col' => 'par030', 'top' => 'PD Peel',         'bot' => 'LD No Wire'],
    ['col' => 'par031', 'top' => 'PD No Wire',      'bot' => 'Tail NG'],
    ['col' => 'par032', 'top' => 'Sic Float',       'bot' => 'LD Float'],
    ['col' => 'par033', 'top' => 'Diameter G Ball', 'bot' => 'Sic Crack'],
    ['col' => 'par034', 'top' => '2nd Bond Pos',    'bot' => 'PD Loop NG'],
    ['col' => 'par004', 'top' => 'Loop Shape',      'bot' => 'GD 1st Miss'],
    ['col' => 'par005', 'top' => 'PD Dirt',         'bot' => 'Others'],
];
?>
<div class="table-responsive" id="sl38-p-wbqc">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="2">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="small text-muted mb-2">
        <strong>SM-WB-003 REV. 02</strong> — Inspection Wire Bonding Control Check Sheet (Single Laser Ø 3.8)
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="24" scope="col">
                    INSPECTION WIRE BONDING CONTROL CHECK SHEET (Single Laser Ø 3.8 - SM-WB-003 REV. 02)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3">Quantity</th>
                <th class="input-form" colspan="20">Reject Item</th>
                <th class="input-form" rowspan="3" style="min-width: 130px;">Remark</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">Input</th>
                <th class="input-form" rowspan="2">Output</th>
                <th class="input-form" rowspan="2">Reject<br>(NG)</th>
                <?php foreach ($cols as $c): ?>
                    <th class="input-form small"><?= esc($c['top']) ?></th>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($cols as $c): ?>
                    <th class="input-form small"><?= esc($c['bot']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2">
                    <input type="number" step="1" class="form-control text-center" style="min-width: 78px;" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($rowsEdit, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" class="form-control text-center" style="min-width: 78px;" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($rowsEdit, 0, 'par014')) ?>" placeholder="Output">
                </td>
                <td rowspan="2">
                    <input type="number" step="1" class="form-control text-center bg-light" style="min-width: 78px;" id="par015" name="par015" value="<?= esc(hcGetInputVal($rowsEdit, 0, 'par015')) ?>" readonly placeholder="Reject">
                </td>
                <?php foreach ($cols as $c): ?>
                <td>
                    <input type="number" step="1" class="form-control text-center" style="min-width: 66px;" id="<?= $c['col'] ?>a" name="<?= $c['col'] ?>a" value="<?= esc(hcGetInputVal($rowsEdit, 0, $c['col'])) ?>" placeholder="0" title="<?= esc($c['top']) ?>">
                </td>
                <?php endforeach; ?>
                <td rowspan="2">
                    <input type="text" class="form-control" id="par002" name="par002" value="<?= esc(hcGetInputVal($rowsEdit, 0, 'par002')) ?>" placeholder="Remark">
                </td>
            </tr>
            <tr>
                <?php foreach ($cols as $c): ?>
                <td>
                    <input type="number" step="1" class="form-control text-center" style="min-width: 66px;" id="<?= $c['col'] ?>b" name="<?= $c['col'] ?>b" value="<?= esc(hcGetInputVal($rowsEdit, 1, $c['col'])) ?>" placeholder="0" title="<?= esc($c['bot']) ?>">
                </td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>
</div>
