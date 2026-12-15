<?php
/**
 * TABEL HISTORY - SL38-P-DBQC (SM-P1-004 Revisi 01)
 * Inspection PIN D/B Control Check Sheet (Single Laser Ø 3.8)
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
$rows = is_array($alldata ?? null) ? $alldata : [];
$rejectCols = ['par017','par018','par019','par020','par021','par022','par023','par024','par025','par026','par027','par028','par029','par030','par031'];
?>
<div class="table-responsive mt-3" id="sl38-p-dbqc">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="28" scope="col">
                    INSPECTION PIN D/B CONTROL CHECK SHEET (Single Laser Ø 3.8 - SM-P1-004 REV. 01)
                </th>
            </tr>
            <tr>
                <th rowspan="2">No</th>
                <th rowspan="2">Operator Start</th>
                <th rowspan="2">Shift/Group</th>
                <th rowspan="2">Operator Finish</th>
                <th rowspan="2">Shift/Group</th>
                <th rowspan="2">Mch. No.</th>
                <th rowspan="2">Lot No</th>
                <th rowspan="2">Model Name</th>
                <th rowspan="2">Date</th>
                <th colspan="3">Quantity</th>
                <th colspan="15">Reject Item</th>
                <th rowspan="2">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th>Input</th>
                <th>Output</th>
                <th>Reject</th>
                <th>PD Lack</th>
                <th>PD Dirt</th>
                <th>BadMark</th>
                <th>PD Ag Few</th>
                <th>PD Ag Much</th>
                <th>PD Float</th>
                <th>PD Y Diff</th>
                <th>PD Nothing</th>
                <th>Missing</th>
                <th>PD Slant</th>
                <th>Only Paste</th>
                <th>No Paste</th>
                <th>OTHER</th>
                <th>Lead Bend</th>
                <th>Ag Adhesion</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) > 0): ?>
                <?php foreach ($rows as $idx => $r):
                    $op1 = hcResolveEmpId(!empty($r['empid']) && $r['empid'] !== '-' ? $r['empid'] : ($r['name'] ?? '-'));
                    $sg1 = (!empty($r['shift']) && $r['shift'] !== '-') ? ($r['shift'] . ' / ' . ($r['group'] ?? '-')) : '-';
                    $op2Raw = !empty($r['empid2']) && $r['empid2'] !== '-' ? $r['empid2'] : ($r['name2'] ?? '');
                    $hasOp2 = ($op2Raw !== '' && $op2Raw !== '-');
                    $op2 = $hasOp2 ? hcResolveEmpId($op2Raw) : '-';
                    $sg2 = ($hasOp2 && !empty($r['shift2']) && $r['shift2'] !== '-') ? ($r['shift2'] . ' / ' . ($r['group2'] ?? '-')) : '-';
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($r, 'd/m/Y')
                        : (!empty($r['created_at']) && $r['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$r['created_at'])) : '-');
                ?>
                <tr>
                    <td align="center"><?= $idx + 1 ?></td>
                    <td align="center"><?= esc($op1) ?></td>
                    <td align="center"><?= esc($sg1) ?></td>
                    <td align="center"><?= esc($op2) ?></td>
                    <td align="center"><?= esc($sg2) ?></td>
                    <td align="center"><?= esc((string)($r['machno'] ?? '-')) ?></td>
                    <td align="center"><?= esc((string)($r['lotno'] ?? '-')) ?></td>
                    <td align="center"><?= esc((string)($r['model'] ?? '-')) ?></td>
                    <td align="center"><?= esc($dateStr) ?></td>
                    <td align="center"><?= esc((string)($r['par013'] ?? '-')) ?></td>
                    <td align="center"><?= esc((string)($r['par014'] ?? '-')) ?></td>
                    <td align="center"><?= esc((string)($r['par015'] ?? '-')) ?></td>
                    <?php foreach ($rejectCols as $rc): ?>
                        <td align="center"><?= ($v = trim((string)($r[$rc] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endforeach; ?>
                    <td align="center"><?= esc(hcFormatCheckedEmpId($r)) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="28" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
