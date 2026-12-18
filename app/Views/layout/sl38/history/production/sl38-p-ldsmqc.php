<?php
/**
 * TABEL HISTORY - SL38-P-LDSMQC (SM-LM-003 Revisi 02)
 * Inspection LDSM Control Check Sheet (Single Laser Ø 3.8)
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
$failCols = ['par017','par018','par019','par020','par021','par022','par023','par024','par025','par026','par027','par028','par029'];
?>
<div class="table-responsive mt-3" id="sl38-p-ldsmqc">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="2">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="26" scope="col">
                    INSPECTION LDSM CONTROL CHECK SHEET (Single Laser Ø 3.8 - SM-LM-003 REV. 02)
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
                <th colspan="3" scope="col">Quantity</th>
                <th colspan="13" scope="col">Reject Item</th>
                <th rowspan="3">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th rowspan="2">Input</th>
                <th rowspan="2">Output</th>
                <th rowspan="2">Reject</th>
                <th>Sic<br>Slant</th>
                <th>Sic X<br>Diff</th>
                <th>Sic Y<br>Diff</th>
                <th>Sic<br>Crack</th>
                <th>Sic<br>Dirt</th>
                <th>Sic<br>Nothing</th>
                <th>LD X<br>Diff</th>
                <th>LD Y<br>Diff</th>
                <th>LD TH<br>Slant</th>
                <th>LD Crack</th>
                <th>LD Dirt</th>
                <th>LD Nothing</th>
                <th>Ag Much</th>
            </tr>
            <tr>
                <th>Ag Few</th>
                <th>Ag NG</th>
                <th>Pin NG</th>
                <th>Stem NG</th>
                <th>Sic Float</th>
                <th>Stem Discolour</th>
                <th>Only Paste</th>
                <th>No Paste</th>
                <th>Others</th>
                <th>Sampling</th>
                <th>Lead Bend</th>
                <th>LD Chipping</th>
                <th>&nbsp;</th>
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
                    <td rowspan="2" align="center"><?= $lotIdx + 1 ?></td>
                    <td rowspan="2" align="center"><?= esc($op1) ?></td>
                    <td rowspan="2" align="center"><?= esc($sg1) ?></td>
                    <td rowspan="2" align="center"><?= esc($op2) ?></td>
                    <td rowspan="2" align="center"><?= esc($sg2) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['machno'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['model'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['lotno'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc($dateStr) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['par013'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['par014'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r1['par015'] ?? '-')) ?></td>
                    <?php foreach ($failCols as $fc): ?>
                        <td align="center"><?= ($v = trim((string)($r1[$fc] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endforeach; ?>
                    <td rowspan="2" align="center"><?= esc(hcFormatCheckedEmpId($r1)) ?></td>
                </tr>
                <tr>
                    <?php foreach ($failCols as $idxCol => $fc): ?>
                        <?php if ($idxCol < 12): ?>
                        <td align="center"><?= ($v = trim((string)($r2[$fc] ?? ''))) !== '' ? esc($v) : '-' ?></td>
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
