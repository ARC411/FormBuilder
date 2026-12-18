<?php
/**
 * TABEL HISTORY - SL56-P-FT2 (SL-FT-001 Revisi 04)
 * Production Control Sheet Final Test (Single Laser 5.6t)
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
    if ($bNo < 1 || $bNo > 3) $bNo = 1;
    if (!isset($idxMap[$numKey])) {
        $idxMap[$numKey] = count($groupedLots);
        $groupedLots[] = [1 => null, 2 => null, 3 => null];
    }
    $gIdx = $idxMap[$numKey];
    if ($groupedLots[$gIdx][$bNo] === null) {
        $groupedLots[$gIdx][$bNo] = $r;
    } else {
        for ($k = 1; $k <= 3; $k++) {
            if ($groupedLots[$gIdx][$k] === null) {
                $groupedLots[$gIdx][$k] = $r;
                break;
            }
        }
    }
}
$failCols = ['par017','par018','par019','par020','par021','par022','par023','par024','par025','par026','par027','par028'];
?>
<div class="table-responsive w-auto mt-3" id="sl56-p-ft2">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="3">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="25" scope="col">
                    PRODUCTION CONTROL SHEET FINAL TEST (Single Laser 5.6t — SL-FT-001 REV. 04)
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
                <th colspan="3" scope="col">Quantity</th>
                <th colspan="12" scope="col">Failure Item</th>
                <th rowspan="4">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th rowspan="3">Input</th>
                <th rowspan="3">Output</th>
                <th rowspan="3">Reject</th>
                <th>LD.Ir/LDIr.Err<br>&lt;00&gt;</th>
                <th>Iop.Err<br>&lt;01&gt;</th>
                <th>Iop/PIop<br>&lt;02&gt;</th>
                <th>Ith<br>&lt;03&gt;</th>
                <th>Kink<br>&lt;04&gt;</th>
                <th>Vop<br>&lt;05&gt;</th>
                <th>Open<br>&lt;06&gt;</th>
                <th>Imop<br>&lt;07&gt;</th>
                <th>Rph2<br>&lt;08&gt;</th>
                <th>Lp<br>&lt;09&gt;</th>
                <th>Thh<br>&lt;0A&gt;</th>
                <th>Thv<br>&lt;0B&gt;</th>
            </tr>
            <tr>
                <th>Phh<br>&lt;0C&gt;</th>
                <th>Phv<br>&lt;0D&gt;</th>
                <th>Ripple<br>&lt;0E&gt;</th>
                <th>LDs.Err<br>&lt;0F&gt;</th>
                <th>Axis_diff<br>&lt;10&gt;</th>
                <th>Eta/PEta<br>&lt;11&gt;</th>
                <th>PIop.Err<br>&lt;12&gt;</th>
                <th>Vnr1/Vnr2<br>&lt;13&gt;</th>
                <th>If.LD<br>&lt;14&gt;</th>
                <th>Vim<br>&lt;15&gt;</th>
                <th>Pulse<br>&lt;16&gt;</th>
                <th>RdI/RdPo<br>&lt;17&gt;</th>
            </tr>
            <tr>
                <th>LD Leak<br>&lt;18&gt;</th>
                <th>Pol/PhPI<br>&lt;19&gt;</th>
                <th>Ub/FPH.Err/FPV.Err<br>&lt;1A&gt;</th>
                <th>&lambda;.Err<br>&lt;1B&gt;</th>
                <th>Pol.Err<br>&lt;1C&gt;</th>
                <th>Kink3<br>&lt;1D&gt;</th>
                <th>mKink/Im.Er/Idk/PI.E/IPD<br>&lt;1E&gt;</th>
                <th>Pth<br>&lt;1F&gt;</th>
                <th>Others</th>
                <th>RANK 2</th>
                <th>RANK 3</th>
                <th>Sampling</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($groupedLots) > 0): ?>
                <?php foreach ($groupedLots as $lotIdx => $blk):
                    $r1 = $blk[1] ?? $blk[2] ?? $blk[3] ?? [];
                    $r2 = $blk[2] ?? [];
                    $r3 = $blk[3] ?? [];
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
                    <td rowspan="3" align="center"><?= $lotIdx + 1 ?></td>
                    <td rowspan="3" align="center"><?= esc($op1) ?></td>
                    <td rowspan="3" align="center"><?= esc($sg1) ?></td>
                    <td rowspan="3" align="center"><?= esc($op2) ?></td>
                    <td rowspan="3" align="center"><?= esc($sg2) ?></td>
                    <td rowspan="3" align="center"><?= esc((string)($r1['machno'] ?? '-')) ?></td>
                    <td rowspan="3" align="center"><?= esc((string)($r1['model'] ?? '-')) ?></td>
                    <td rowspan="3" align="center"><?= esc((string)($r1['lotno'] ?? '-')) ?></td>
                    <td rowspan="3" align="center"><?= esc($dateStr) ?></td>
                    <td rowspan="3" align="center"><?= esc((string)($r1['par013'] ?? '-')) ?></td>
                    <td rowspan="3" align="center"><?= esc((string)($r1['par014'] ?? '-')) ?></td>
                    <td rowspan="3" align="center"><?= esc((string)($r1['par015'] ?? '-')) ?></td>
                    <?php foreach ($failCols as $fc): ?>
                        <td align="center"><?= ($v = trim((string)($r1[$fc] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endforeach; ?>
                    <td rowspan="3" align="center"><?= esc(hcFormatCheckedEmpId($r1)) ?></td>
                </tr>
                <tr>
                    <?php foreach ($failCols as $fc): ?>
                        <td align="center"><?= ($v = trim((string)($r2[$fc] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <?php foreach ($failCols as $fc): ?>
                        <td align="center"><?= ($v = trim((string)($r3[$fc] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="25" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
