<?php
/**
 * TABEL HISTORY - SL56-P-WBH (SL-WB-008 Revisi 08)
 * Production Control Sheet Wire Bonding - Single Laser Ø 5.6 (All model type)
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
if (!function_exists('renderOkNg')) {
    function renderOkNg($val): string {
        $s = trim((string)$val);
        $u = strtoupper($s);
        if ($s === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true)) return '<strong>&#10004;</strong>';
        if ($s === '✖' || in_array($u, ['NG', 'X', 'NOT'], true)) return '<strong>&#10008;</strong>';
        return ($s !== '') ? esc($s) : '-';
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
$pullPairs = [
    ['val' => 'par017', 'pos' => 'par035'], // LD1
    ['val' => 'par018', 'pos' => 'par036'], // LD2
    ['val' => 'par019', 'pos' => 'par037'], // LD3
    ['val' => 'par020', 'pos' => 'par038'], // LD4
    ['val' => 'par021', 'pos' => 'par039'], // SM1
    ['val' => 'par022', 'pos' => 'par040'], // SM2
    ['val' => 'par023', 'pos' => 'par041'], // SM3
    ['val' => 'par024', 'pos' => 'par042'], // SM4
    ['val' => 'par025', 'pos' => 'par043'], // PD
];
?>
<div class="table-responsive w-auto mt-3" id="sl56-p-wbh">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="2">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="41" scope="col">
                    PRODUCTION CONTROL SHEET WIRE BONDING — Single Laser Ø 5.6 All Model Type (SL-WB-008 REV. 08)
                </th>
            </tr>
            <tr>
                <th rowspan="4">No.</th>
                <th rowspan="4">Operator Start</th>
                <th rowspan="4">Shift/Group</th>
                <th rowspan="4">Operator Finish</th>
                <th rowspan="4">Shift/Group</th>
                <th rowspan="4">Mch. No.</th>
                <th rowspan="4">Model Name</th>
                <th rowspan="4">Lot No.</th>
                <th rowspan="4">Date (dd/mm/yyyy)</th>
                <th rowspan="4">Gold Wire Lot No.</th>
                <th rowspan="4">Assy. Lot No.</th>
                <th colspan="3" rowspan="2" scope="col">Quantity</th>
                <th colspan="2" rowspan="2" scope="col">Time</th>
                <th colspan="4" rowspan="2" scope="col">Foregoing Inspection (40 pcs/lot)</th>
                <th colspan="19" scope="col">Lakukan wire pull test 2pcs/shift*</th>
                <th rowspan="4">Ket:<br>&#10004; = HP (High Power) @</th>
                <th rowspan="4">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th rowspan="3">Sample</th>
                <th scope="col" colspan="8">LD</th>
                <th scope="col" colspan="8">SM</th>
                <th scope="col" colspan="2" rowspan="2">PD</th>
            </tr>
            <tr>
                <th rowspan="2">In</th>
                <th rowspan="2">Out</th>
                <th rowspan="2">NG</th>
                <th rowspan="2">In</th>
                <th rowspan="2">Out</th>
                <th rowspan="2">Ball Pos.</th>
                <th colspan="2" scope="col">Ball Size</th>
                <th rowspan="2">Loop Shape</th>
                <th scope="col" colspan="2">LD1</th>
                <th scope="col" colspan="2">LD2</th>
                <th scope="col" colspan="2">LD3</th>
                <th scope="col" colspan="2">LD4</th>
                <th scope="col" colspan="2">SM1</th>
                <th scope="col" colspan="2">SM2</th>
                <th scope="col" colspan="2">SM3</th>
                <th scope="col" colspan="2">SM4</th>
            </tr>
            <tr>
                <th>X</th>
                <th>Y</th>
                <?php for ($k = 0; $k < 9; $k++): ?>
                <th scope="col">Val</th>
                <th scope="col">Pos</th>
                <?php endfor; ?>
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
                    $timeIn  = (!empty($r1['par008']) && $r1['par008'] !== '-') ? date('H:i', strtotime((string)$r1['par008'])) : '-';
                    $timeOut = (!empty($r1['par009']) && $r1['par009'] !== '-') ? date('H:i', strtotime((string)$r1['par009'])) : '-';
                ?>
                <tr>
                    <td rowspan="2" align="center"><?= $lotIdx + 1 ?></td>
                    <td rowspan="2" align="center"><?= esc($op1) ?></td>
                    <td rowspan="2" align="center"><?= esc($sg1) ?></td>
                    <td rowspan="2" align="center"><?= esc($op2) ?></td>
                    <td rowspan="2" align="center"><?= esc($sg2) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['machno'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['model'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['lotno'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc($dateStr) ?></td>
                    <td rowspan="2" align="center"><?= ($v = trim((string)($r1['par002'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="2" align="center"><?= ($v = trim((string)($r1['par003'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="2" align="center"><?= ($v = trim((string)($r1['par013'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="2" align="center"><?= ($v = trim((string)($r1['par014'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="2" align="center"><?= ($v = trim((string)($r1['par015'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="2" align="center"><?= esc($timeIn) ?></td>
                    <td rowspan="2" align="center"><?= esc($timeOut) ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r1['par004'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r1['par005'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r1['par006'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r1['par007'] ?? '-') ?></td>
                    <td align="center"><b>1</b></td>
                    <?php foreach ($pullPairs as $pp): ?>
                        <td align="center"><?= ($v = trim((string)($r1[$pp['val']] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                        <td align="center"><?= ($v = trim((string)($r1[$pp['pos']] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endforeach; ?>
                    <td rowspan="2" align="center"><?= renderOkNg($r1['par027'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= esc(hcFormatCheckedEmpId($r1)) ?></td>
                </tr>
                <tr>
                    <td align="center"><b>2</b></td>
                    <?php foreach ($pullPairs as $pp): ?>
                        <td align="center"><?= ($v = trim((string)($r2[$pp['val']] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                        <td align="center"><?= ($v = trim((string)($r2[$pp['pos']] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="41" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
