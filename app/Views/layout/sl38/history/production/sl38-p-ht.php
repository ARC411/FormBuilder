<?php
/**
 * TABEL HISTORY - SL38-P-HT (SM-HT-003 Revisi 01)
 * Production Control Sheet Hot Test (Single Laser 3.8t)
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
$failCols = ['par017','par018','par019','par020','par021','par022','par023','par024','par025','par026','par027','par028','par029'];
?>
<div class="table-responsive mt-3" id="sl38-p-ht">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="3">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="26" scope="col">
                    PRODUCTION CONTROL SHEET HOT TEST (Single Laser 3.8t - SM-HT-003 REV. 01)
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
                <th colspan="13" scope="col">Failure Item</th>
                <th rowspan="4">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th rowspan="3">Input</th>
                <th rowspan="3">Output</th>
                <th rowspan="3">Reject</th>
                <th>LDs.Err<br>&lt;01&gt;</th>
                <th>LDo.Err<br>&lt;02&gt;</th>
                <th>Iop.Err/PIop.Err<br>&lt;03&gt;</th>
                <th>Kink.Err<br>&lt;04&gt;</th>
                <th>SP1.Err/SP2.Err<br>&lt;05&gt;</th>
                <th>LDIr.Err<br>&lt;06&gt;</th>
                <th>TIop.Err<br>&lt;07&gt;</th>
                <th>TKink.Err<br>&lt;08&gt;</th>
                <th>TSP1.Err/TSP2.Err<br>&lt;09&gt;</th>
                <th>If LD<br>&lt;11&gt;</th>
                <th>LD.Ir<br>&lt;12&gt;</th>
                <th>RdPo/RdI<br>&lt;13&gt;</th>
                <th>Vop1/Vop2<br>&lt;14&gt;</th>
            </tr>
            <tr>
                <th>Iop1/Iop2<br>&lt;15&gt;</th>
                <th>Ith<br>&lt;16&gt;</th>
                <th>Eta0/1/2<br>&lt;17&gt;</th>
                <th>L.Kink1-4<br>&lt;18&gt;</th>
                <th>Pmax/Ppmax<br>&lt;19&gt;</th>
                <th>Tith<br>&lt;1A&gt;</th>
                <th>TEta0/1/2<br>&lt;1B&gt;</th>
                <th>TLKink1-4<br>&lt;1C&gt;</th>
                <th>Imax/Pimax<br>&lt;20&gt;</th>
                <th>Tipnt<br>&lt;21&gt;</th>
                <th>TLp<br>&lt;22&gt;</th>
                <th>Wop1<br>&lt;26&gt;</th>
                <th>Wop2<br>&lt;27&gt;</th>
            </tr>
            <tr>
                <th>TWop1<br>&lt;28&gt;</th>
                <th>TWop2<br>&lt;29&gt;</th>
                <th>Lp<br>&lt;2A&gt;</th>
                <th>TVop1/TVop2<br>&lt;2B&gt;</th>
                <th>TIop1/TIop2<br>&lt;2C&gt;</th>
                <th>Tpmax<br>&lt;2D&gt;</th>
                <th>TImax<br>&lt;2E&gt;</th>
                <th>dLp(P1)_1<br>&lt;2F&gt;</th>
                <th>Rank 2</th>
                <th>Rank 3</th>
                <th>Other</th>
                <th>&nbsp;</th>
                <th>&nbsp;</th>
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
                    <?php foreach ($failCols as $idxCol => $fc): ?>
                        <?php if ($idxCol < 11): ?>
                        <td align="center"><?= ($v = trim((string)($r3[$fc] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                        <?php else: ?>
                        <td align="center">-</td>
                        <?php endif; ?>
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
