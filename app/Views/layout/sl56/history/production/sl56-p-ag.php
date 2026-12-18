<?php
/**
 * TABEL HISTORY - SL56-P-AG (SL-D2-005 Revisi 06)
 * Production Process Control Sheet AG Paste Hardening (All Ag Paste Type - DB2 Process)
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
?>
<div class="table-responsive w-auto mt-3" id="sl56-p-ag">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="19" scope="col">
                    PRODUCTION PROCESS CONTROL SHEET AG PASTE HARDENING (All Ag Paste Type — DB2 Process — SL-D2-005 REV. 06)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No.</th>
                <th rowspan="3">Date<br>(dd/mm/yyyy)</th>
                <th rowspan="3">Shift / Group</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Model Name</th>
                <th rowspan="3">Type*</th>
                <th rowspan="3">Lot No.</th>
                <th colspan="2" scope="col">Quantity</th>
                <th colspan="2" scope="col">Operator</th>
                <th rowspan="3">Shift / Group (Finish)</th>
                <th colspan="3" scope="col">Temperatur &deg;C</th>
                <th colspan="3" scope="col">Time</th>
                <th rowspan="3">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th rowspan="2">Input</th>
                <th rowspan="2">Output</th>
                <th rowspan="2">Input to Oven (Start)</th>
                <th rowspan="2">Take Out from Oven (Finish)</th>
                <th rowspan="2">Setting</th>
                <th rowspan="2">At Input</th>
                <th rowspan="2">At take out</th>
                <th rowspan="2">Input</th>
                <th colspan="2" scope="col">At Take Out</th>
            </tr>
            <tr>
                <th scope="col">Plan</th>
                <th scope="col">Actual</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) > 0): ?>
                <?php foreach ($rows as $idx => $r):
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($r, 'd/m/Y')
                        : (!empty($r['created_at']) && $r['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$r['created_at'])) : '-');
                    $op1 = hcResolveEmpId(!empty($r['empid']) && $r['empid'] !== '-' ? $r['empid'] : ($r['name'] ?? '-'));
                    $sg1 = (!empty($r['shift']) && $r['shift'] !== '-') ? ($r['shift'] . ' / ' . ($r['group'] ?? '-')) : '-';
                    $op2Raw = !empty($r['empid2']) && $r['empid2'] !== '-' ? $r['empid2'] : ($r['name2'] ?? '');
                    $hasOp2 = ($op2Raw !== '' && $op2Raw !== '-');
                    $op2 = $hasOp2 ? hcResolveEmpId($op2Raw) : '-';
                    $sg2 = ($hasOp2 && !empty($r['shift2']) && $r['shift2'] !== '-') ? ($r['shift2'] . ' / ' . ($r['group2'] ?? '-')) : '-';
                    $tInRaw = trim((string)($r['par008'] ?? ''));
                    $tIn = ($tInRaw !== '' && $tInRaw !== '-' && strtotime($tInRaw)) ? date('H:i', strtotime($tInRaw)) : '-';
                    $tPlanRaw = trim((string)($r['par003'] ?? ''));
                    $tPlan = ($tPlanRaw !== '' && $tPlanRaw !== '-') ? (strtotime($tPlanRaw) ? date('H:i', strtotime($tPlanRaw)) : $tPlanRaw) : '-';
                    $tActRaw = trim((string)($r['par009'] ?? ''));
                    $tAct = ($hasOp2 && $tActRaw !== '' && $tActRaw !== '-' && strtotime($tActRaw)) ? date('H:i', strtotime($tActRaw)) : '-';
                ?>
                <tr>
                    <td align="center"><?= $idx + 1 ?></td>
                    <td align="center"><?= esc($dateStr) ?></td>
                    <td align="center"><?= esc($sg1) ?></td>
                    <td align="center"><?= esc((string)($r['machno'] ?? '-')) ?></td>
                    <td align="center"><?= esc((string)($r['model'] ?? '-')) ?></td>
                    <td align="center"><?= ($v = trim((string)($r['par002'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= esc((string)($r['lotno'] ?? '-')) ?></td>
                    <td align="center"><?= esc((string)($r['par013'] ?? '-')) ?></td>
                    <td align="center"><?= esc((string)($r['par014'] ?? '-')) ?></td>
                    <td align="center"><?= esc($op1) ?></td>
                    <td align="center"><?= esc($op2) ?></td>
                    <td align="center"><?= esc($sg2) ?></td>
                    <td align="center"><?= ($v = trim((string)($r['par015'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= ($v = trim((string)($r['par016'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= ($v = trim((string)($r['par017'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= esc($tIn) ?></td>
                    <td align="center"><?= esc($tPlan) ?></td>
                    <td align="center"><?= esc($tAct) ?></td>
                    <td align="center"><?= esc(hcFormatCheckedEmpId($r)) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="19" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
