<?php
/**
 * TABEL HISTORY - SL38-P-HET (SM-HT-001 Revisi 00)
 * Production Control Sheet Helium Gas (Single Laser 3.8)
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
<div class="table-responsive mt-3" id="sl38-p-het">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="14" scope="col">
                    PRODUCTION CONTROL SHEET HELIUM GAS (Single Laser 3.8 - SM-HT-001 REV. 00)<br>
                    <small>Standard Condition : 0.45 &plusmn; 0.05 MPa &nbsp;|&nbsp; Time process : 2.0h or more &nbsp;|&nbsp; Expired Time : Max 90 minutes</small>
                </th>
            </tr>
            <tr>
                <th rowspan="2">No</th>
                <th rowspan="2">Date / Shift</th>
                <th rowspan="2">Mch. No.</th>
                <th rowspan="2">Chamber No</th>
                <th rowspan="2">Model Name</th>
                <th rowspan="2">Lot Number</th>
                <th colspan="3">Input / Set</th>
                <th colspan="3">Output / Reset</th>
                <th rowspan="2">Expired Time</th>
                <th rowspan="2">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th>Operator</th>
                <th>Quantity</th>
                <th>Time</th>
                <th>Plan Time</th>
                <th>Reset Time</th>
                <th>Operator (Finish)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) > 0): ?>
                <?php foreach ($rows as $idx => $r):
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($r, 'd/m/Y')
                        : (!empty($r['created_at']) && $r['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$r['created_at'])) : '-');
                    $sh1 = trim((string)($r['shift'] ?? ''));
                    $dateShift = ($sh1 !== '' && $sh1 !== '-') ? ($dateStr . ' / ' . $sh1) : $dateStr;
                    $op1 = hcResolveEmpId(!empty($r['empid']) && $r['empid'] !== '-' ? $r['empid'] : ($r['name'] ?? '-'));
                    $op2Raw = !empty($r['empid2']) && $r['empid2'] !== '-' ? $r['empid2'] : ($r['name2'] ?? '');
                    $hasOp2 = ($op2Raw !== '' && $op2Raw !== '-');
                    $op2 = $hasOp2 ? hcResolveEmpId($op2Raw) : '-';
                    $tSetRaw = trim((string)($r['par008'] ?? ''));
                    $tSet = ($tSetRaw !== '' && $tSetRaw !== '-' && strtotime($tSetRaw)) ? date('H:i', strtotime($tSetRaw)) : '-';
                    $tPlanRaw = trim((string)($r['par003'] ?? ''));
                    $tPlan = ($tPlanRaw !== '' && $tPlanRaw !== '-') ? (strtotime($tPlanRaw) ? date('H:i', strtotime($tPlanRaw)) : $tPlanRaw) : '-';
                    $tResetRaw = trim((string)($r['par009'] ?? ''));
                    $tReset = ($hasOp2 && $tResetRaw !== '' && $tResetRaw !== '-' && strtotime($tResetRaw)) ? date('H:i', strtotime($tResetRaw)) : '-';
                    $tExpRaw = trim((string)($r['par004'] ?? ''));
                    $tExp = ($tExpRaw !== '' && $tExpRaw !== '-') ? (strtotime($tExpRaw) ? date('H:i', strtotime($tExpRaw)) : $tExpRaw) : '-';
                ?>
                <tr>
                    <td align="center"><?= $idx + 1 ?></td>
                    <td align="center"><?= esc($dateShift) ?></td>
                    <td align="center"><?= esc((string)($r['machno'] ?? '-')) ?></td>
                    <td align="center"><?= ($v = trim((string)($r['par002'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= esc((string)($r['model'] ?? '-')) ?></td>
                    <td align="center"><?= esc((string)($r['lotno'] ?? '-')) ?></td>
                    <td align="center"><?= esc($op1) ?></td>
                    <td align="center"><?= esc((string)($r['par013'] ?? '-')) ?></td>
                    <td align="center"><?= esc($tSet) ?></td>
                    <td align="center"><?= esc($tPlan) ?></td>
                    <td align="center"><?= esc($tReset) ?></td>
                    <td align="center"><?= esc($op2) ?></td>
                    <td align="center"><?= esc($tExp) ?></td>
                    <td align="center"><?= esc(hcFormatCheckedEmpId($r)) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="14" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
