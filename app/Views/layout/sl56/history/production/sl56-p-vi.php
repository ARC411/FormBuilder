<?php
/**
 * TABEL HISTORY - SL56-P-VI (SL-VI-001 Revisi 04)
 * Visual Inspection Control Sheet (Single Laser 5.6)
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
$failCols = ['par018','par019','par020','par021','par022','par023','par024','par025','par026','par027'];
?>
<div class="table-responsive w-auto mt-3" id="sl56-p-vi">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="2">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="23" scope="col">
                    VISUAL INSPECTION CONTROL SHEET (Single Laser 5.6 - SL-VI-001 REV. 04)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No.</th>
                <th rowspan="3">Operator Start</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Operator Finish</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Model Name</th>
                <th rowspan="3">Lot No.</th>
                <th rowspan="3">Date (dd/mm/yyyy)</th>
                <th colspan="3" scope="col" data-f-bold="true">Quantity</th>
                <th colspan="10" scope="col" data-f-bold="true">Reject Item</th>
                <th rowspan="3">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th rowspan="2" data-f-bold="true">Input</th>
                <th rowspan="2" data-f-bold="true">Output</th>
                <th rowspan="2" data-f-bold="true">Reject</th>
                <th data-f-bold="true">Dust</th>
                <th data-f-bold="true">Glass Dirt</th>
                <th data-f-bold="true">Cap Crack</th>
                <th data-f-bold="true">Stem Scratch</th>
                <th data-f-bold="true">Glass Scratch</th>
                <th data-f-bold="true">LD Crack/<br>Lack</th>
                <th data-f-bold="true">LD Scratch</th>
                <th data-f-bold="true">Gold Wire NG</th>
                <th data-f-bold="true">Marking NG</th>
                <th data-f-bold="true">Lead<br>Bend</th>
            </tr>
            <tr>
                <th scope="col" data-f-bold="true">Pin Dirt</th>
                <th scope="col" data-f-bold="true">Pin Slant</th>
                <th scope="col" data-f-bold="true">Pin Lack</th>
                <th scope="col" data-f-bold="true">Cap NG</th>
                <th scope="col" data-f-bold="true">No Glass</th>
                <th scope="col" data-f-bold="true">Cap Mix</th>
                <th scope="col" data-f-bold="true">LD Dirt</th>
                <th scope="col" data-f-bold="true">Ag Paste<br>NG</th>
                <th scope="col" data-f-bold="true">Off Center<br>NG</th>
                <th scope="col" data-f-bold="true">Others</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($groupedLots) > 0): ?>
                <?php foreach ($groupedLots as $lotIdx => $blk):
                    $r1 = $blk[1] ?? $blk[2] ?? [];
                    $r2 = $blk[2] ?? [];
                    $op1 = hcResolveEmpId(!empty($r1['empid']) && $r1['empid'] !== '-' ? $r1['empid'] : ($r1['name'] ?? '-'));
                    $sg1 = (!empty($r1['shift']) && $r1['shift'] !== '-') ? ($r1['shift'] . ' / ' . ($r1['group'] ?? '-')) : '-';
                    $op2Raw = !empty($r1['empid2']) && $r1['empid2'] !== '-' ? $r1['empid2'] : ($r1['name2'] ?? '');
                    $hasOp2 = ($op2Raw !== '' && $op2Raw !== '-');
                    $op2 = $hasOp2 ? hcResolveEmpId($op2Raw) : '-';
                    $sg2 = ($hasOp2 && !empty($r1['shift2']) && $r1['shift2'] !== '-') ? ($r1['shift2'] . ' / ' . ($r1['group2'] ?? '-')) : '-';
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($r1, 'd/m/Y')
                        : (!empty($r1['created_at']) && $r1['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$r1['created_at'])) : '-');
                ?>
                <tr>
                    <td rowspan="2" align="center" data-t="n"><?= $lotIdx + 1 ?></td>
                    <td rowspan="2" align="center"><?= esc($op1) ?></td>
                    <td rowspan="2" align="center"><?= esc($sg1) ?></td>
                    <td rowspan="2" align="center"><?= esc($op2) ?></td>
                    <td rowspan="2" align="center"><?= esc($sg2) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['machno'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['model'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['lotno'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc($dateStr) ?></td>
                    <td rowspan="2" align="center" data-t="n"><?= ($v = trim((string)($r1['par013'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="2" align="center" data-t="n"><?= ($v = trim((string)($r1['par014'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="2" align="center" data-t="n"><?= ($v = trim((string)($r1['par015'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php foreach ($failCols as $fc): ?>
                        <td align="center" data-t="n"><?= ($v = trim((string)($r1[$fc] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endforeach; ?>
                    <td rowspan="2" align="center"><?= esc(hcFormatCheckedEmpId($r1)) ?></td>
                </tr>
                <tr>
                    <?php foreach ($failCols as $fc): ?>
                        <td align="center" data-t="n"><?= ($v = trim((string)($r2[$fc] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="23" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
