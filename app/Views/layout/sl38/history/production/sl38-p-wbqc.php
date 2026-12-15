<?php
/**
 * TABEL HISTORY - SL38-P-WBQC (SM-WB-003 Revisi 02)
 * Inspection Wire Bonding Control Check Sheet (Single Laser Ø 3.8)
 */
if (!function_exists('hcResolveEmpId')) {
    function hcResolveEmpId($val): string {
        $clean = trim((string)$val);
        if ($clean === '' || $clean === '-') return '-';
        if (class_exists('\App\Models\EmpModel') && method_exists('\App\Models\EmpModel', 'resolveNameToEmpId')) {
            return \App\Models\EmpModel::resolveNameToEmpId($clean);
        }
        return $clean;
    }
}
if (!function_exists('hcFormatCheckedEmpId')) {
    function hcFormatCheckedEmpId($row): string {
        if (!is_array($row)) return '-';
        $st = strtolower(trim((string)($row['status'] ?? '')));
        if ($st === '' || $st === '-' || (strpos($st, 'approve') === false && strpos($st, 'bypass') === false && strpos($st, 'check') === false)) {
            return '-';
        }
        if (!empty($row['supervisor']) && $row['supervisor'] !== '-') return hcResolveEmpId($row['supervisor']) . ' (Supervisor)';
        if (!empty($row['leader']) && $row['leader'] !== '-') return hcResolveEmpId($row['leader']) . ' (Leader)';
        if (!empty($row['foreman']) && $row['foreman'] !== '-') return hcResolveEmpId($row['foreman']) . ' (Foreman)';
        return '-';
    }
}

$raw = is_array($alldata ?? null) ? $alldata : [];
$groups = [];
foreach ($raw as $row) {
    $numKey = (string)($row['number'] ?? '');
    if ($numKey === '') $numKey = 'row_' . count($groups);
    if (!isset($groups[$numKey])) $groups[$numKey] = [];
    $groups[$numKey][] = $row;
}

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
<div class="table-responsive mt-3" id="sl38-p-wbqc">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="34" scope="col">
                    INSPECTION WIRE BONDING CONTROL CHECK SHEET (Single Laser Ø 3.8 - SM-WB-003 REV. 02)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No.</th>
                <th rowspan="3">Date</th>
                <th rowspan="3">Operator Start</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Operator Finish</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Lot No.</th>
                <th rowspan="3">Model Name</th>
                <th colspan="3">Quantity</th>
                <th colspan="20">Reject Item</th>
                <th rowspan="3">Checked By<br>Foreman</th>
                <th rowspan="3">Remark</th>
            </tr>
            <tr>
                <th rowspan="2">Input</th>
                <th rowspan="2">Output</th>
                <th rowspan="2">Reject<br>(NG)</th>
                <?php foreach ($cols as $c): ?>
                    <th><?= esc($c['top']) ?></th>
                <?php endforeach; ?>
            </tr>
            <tr>
                <?php foreach ($cols as $c): ?>
                    <th><?= esc($c['bot']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (count($groups) > 0):
                $no = 1;
                foreach ($groups as $gRows):
                    $r0 = $gRows[0];
                    $r1 = $gRows[1] ?? [];
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($r0, 'd/m/Y')
                        : (!empty($r0['created_at']) && $r0['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$r0['created_at'])) : '-');
                    $opStart = hcResolveEmpId(!empty($r0['empid']) && $r0['empid'] !== '-' ? $r0['empid'] : ($r0['name'] ?? '-'));
                    $sgStart = (!empty($r0['shift']) && $r0['shift'] !== '-') ? ($r0['shift'] . ' / ' . ($r0['group'] ?? '-')) : '-';
                    $opFin   = hcResolveEmpId(!empty($r0['empid2']) && $r0['empid2'] !== '-' ? $r0['empid2'] : ($r0['name2'] ?? ''));
                    $sgFin   = (!empty($r0['shift2']) && $r0['shift2'] !== '-') ? ($r0['shift2'] . ' / ' . ($r0['group2'] ?? '-')) : '-';
                    $remark  = trim((string)($r0['par002'] ?? ''));
            ?>
            <tr>
                <td rowspan="2" align="center"><?= $no++ ?></td>
                <td rowspan="2" align="center"><?= esc($dateStr) ?></td>
                <td rowspan="2" align="center"><?= esc($opStart) ?></td>
                <td rowspan="2" align="center"><?= esc($sgStart) ?></td>
                <td rowspan="2" align="center"><?= esc($opFin) ?></td>
                <td rowspan="2" align="center"><?= esc($sgFin) ?></td>
                <td rowspan="2" align="center"><?= esc((string)($r0['machno'] ?? '-')) ?></td>
                <td rowspan="2" align="center"><?= esc((string)($r0['lotno'] ?? '-')) ?></td>
                <td rowspan="2" align="center"><?= esc((string)($r0['model'] ?? '-')) ?></td>
                <td rowspan="2" align="center"><?= ($v = trim((string)($r0['par013'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td rowspan="2" align="center"><?= ($v = trim((string)($r0['par014'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td rowspan="2" align="center"><?= ($v = trim((string)($r0['par015'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php foreach ($cols as $c): ?>
                    <td align="center"><?= ($v = trim((string)($r0[$c['col']] ?? ''))) !== '' ? esc($v) : '0' ?></td>
                <?php endforeach; ?>
                <td rowspan="2" align="center"><?= esc(hcFormatCheckedEmpId($r0)) ?></td>
                <td rowspan="2"><?= $remark !== '' ? esc($remark) : '-' ?></td>
            </tr>
            <tr>
                <?php foreach ($cols as $c): ?>
                    <td align="center"><?= ($v = trim((string)($r1[$c['col']] ?? ''))) !== '' ? esc($v) : '0' ?></td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="34" class="text-center text-muted">Belum ada data history.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
