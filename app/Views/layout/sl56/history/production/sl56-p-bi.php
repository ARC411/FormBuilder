<?php
/**
 * TABEL HISTORY - SL56-P-BI (SL-BI-001 Revisi 04)
 * Production Control Sheet Burn In (Single Laser 5.6)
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
        if (!empty($row['supervisor']) && $row['supervisor'] !== '-') return hcResolveEmpId($row['supervisor']) . ' (Supervisor)';
        if (!empty($row['leader']) && $row['leader'] !== '-') return hcResolveEmpId($row['leader']) . ' (Leader)';
        if (!empty($row['foreman']) && $row['foreman'] !== '-') return hcResolveEmpId($row['foreman']) . ' (Foreman)';
        return '-';
    }
}

$rawRows = is_array($alldata ?? null) ? $alldata : [];
$groupedLots = [];
$idxMap = [];
foreach ($rawRows as $r) {
    $numKey = isset($r['number']) && $r['number'] !== '' ? (string)$r['number'] : ('row_' . count($groupedLots));
    $bNo = (int)($r['par001'] ?? 1);
    if ($bNo !== 2) $bNo = 1;
    if (!isset($idxMap[$numKey])) {
        $idxMap[$numKey] = count($groupedLots);
        $groupedLots[] = [1 => null, 2 => null];
    }
    $gIdx = $idxMap[$numKey];
    if ($groupedLots[$gIdx][$bNo] === null) {
        $groupedLots[$gIdx][$bNo] = $r;
    } else {
        $other = ($bNo === 1) ? 2 : 1;
        if ($groupedLots[$gIdx][$other] === null) $groupedLots[$gIdx][$other] = $r;
    }
}
$failCols = ['par018', 'par019', 'par020', 'par021', 'par022', 'par023', 'par024'];
?>
<div class="table-responsive w-auto mt-3" id="sl56-p-bi">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="2">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="26" scope="col">
                    PRODUCTION CONTROL SHEET BURN IN (Single Laser 5.6 - SL-BI-001 REV. 04)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No.</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Lot No.</th>
                <th rowspan="3">Model Name</th>
                <th colspan="6">Setting Machine</th>
                <th rowspan="3">Test File<br>Name</th>
                <th rowspan="3">Cassette /<br>Chamber No.</th>
                <th colspan="5">Resetting Machine</th>
                <th colspan="7">Failure (NG)</th>
                <th rowspan="3">Ket<br>(OK/AGL)</th>
                <th rowspan="3">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th rowspan="2">Date</th>
                <th rowspan="2">Operator Start /<br>Shift</th>
                <th colspan="2">Time</th>
                <th colspan="2">Quantity</th>
                <th rowspan="2">Date</th>
                <th rowspan="2">Operator Finish /<br>Shift</th>
                <th rowspan="2">Time</th>
                <th colspan="2">Quantity</th>
                <th>A1</th>
                <th>B1,<br>B3-B5</th>
                <th>E1</th>
                <th>E3</th>
                <th>E6</th>
                <th>Cap</th>
                <th>Lead<br>Bent</th>
            </tr>
            <tr>
                <th>Make a lot</th>
                <th>Aging</th>
                <th>Input</th>
                <th>Setting</th>
                <th>Pass</th>
                <th>Reject</th>
                <th>A3-A5</th>
                <th>B2</th>
                <th>E2</th>
                <th>E4</th>
                <th>E7</th>
                <th>Stem</th>
                <th>Others</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($groupedLots) > 0): ?>
                <?php foreach ($groupedLots as $lotIdx => $pair):
                    $r1 = $pair[1] ?? $pair[2] ?? [];
                    $r2 = $pair[2] ?? [];
                    $op1 = hcResolveEmpId(!empty($r1['empid']) && $r1['empid'] !== '-' ? $r1['empid'] : ($r1['name'] ?? '-'));
                    $s1  = trim((string)($r1['shift'] ?? ''));
                    $op1Disp = ($s1 !== '' && $s1 !== '-') ? ($op1 . ' / ' . $s1) : $op1;

                    $op2Raw = !empty($r1['empid2']) && $r1['empid2'] !== '-' ? $r1['empid2'] : ($r1['name2'] ?? '');
                    $hasOp2 = ($op2Raw !== '' && $op2Raw !== '-');
                    $op2Disp = '-';
                    if ($hasOp2) {
                        $op2 = hcResolveEmpId($op2Raw);
                        $s2 = trim((string)($r1['shift2'] ?? ''));
                        $op2Disp = ($s2 !== '' && $s2 !== '-') ? ($op2 . ' / ' . $s2) : $op2;
                    }
                    $dateSet = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($r1, 'd/m/Y')
                        : (!empty($r1['created_at']) && $r1['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$r1['created_at'])) : '-');
                    $tMakeRaw = trim((string)($r1['par008'] ?? ''));
                    $tMake = ($tMakeRaw !== '' && $tMakeRaw !== '-' && strtotime($tMakeRaw)) ? date('H:i', strtotime($tMakeRaw)) : '-';
                    $tAgingRaw = trim((string)($r1['par004'] ?? ''));
                    $tAging = ($tAgingRaw !== '' && $tAgingRaw !== '-') ? (strtotime($tAgingRaw) ? date('H:i', strtotime($tAgingRaw)) : $tAgingRaw) : '-';

                    $tResetRaw = trim((string)($r1['par009'] ?? ''));
                    $dateReset = ($hasOp2 && $tResetRaw !== '' && $tResetRaw !== '-' && strtotime($tResetRaw)) ? date('d/m/Y', strtotime($tResetRaw)) : '-';
                    $tReset = ($hasOp2 && $tResetRaw !== '' && $tResetRaw !== '-' && strtotime($tResetRaw)) ? date('H:i', strtotime($tResetRaw)) : '-';
                ?>
                <tr>
                    <td rowspan="2" align="center"><?= $lotIdx + 1 ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['machno'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['lotno'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['model'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc($dateSet) ?></td>
                    <td rowspan="2" align="center"><?= esc($op1Disp) ?></td>
                    <td rowspan="2" align="center"><?= esc($tMake) ?></td>
                    <td rowspan="2" align="center"><?= esc($tAging) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['par013'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['par014'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= ($v = trim((string)($r1['par002'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="2" align="center"><?= ($v = trim((string)($r1['par003'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="2" align="center"><?= esc($dateReset) ?></td>
                    <td rowspan="2" align="center"><?= esc($op2Disp) ?></td>
                    <td rowspan="2" align="center"><?= esc($tReset) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['par015'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['par016'] ?? '-')) ?></td>
                    <?php foreach ($failCols as $fc): ?>
                        <td align="center"><?= ($v = trim((string)($r1[$fc] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endforeach; ?>
                    <td rowspan="2" align="center"><?= ($v = trim((string)($r1['par035'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="2" align="center"><?= esc(hcFormatCheckedEmpId($r1)) ?></td>
                </tr>
                <tr>
                    <?php foreach ($failCols as $fc): ?>
                        <td align="center"><?= ($v = trim((string)($r2[$fc] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="26" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
