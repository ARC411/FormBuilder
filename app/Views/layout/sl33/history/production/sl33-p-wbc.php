<?php
/**
 * TABEL HISTORY - SL33-P-WBC (EG-LS-008 Revisi 05)
 * Capillary Change Record Sheet (Single Laser Ø 3.3)
 */
if (!function_exists('renderOkNg')) {
    function renderOkNg($val) {
        $valStr = strtoupper(trim((string)$val));
        if ($valStr === 'OK' || $val === '✔' || $valStr === '✔' || $valStr === 'V' || $valStr === 'GO' || $valStr === 'PASS' || $valStr === 'CHECK') return '<strong>&#10004;</strong>';
        if ($valStr === 'NG' || $val === '✖' || $valStr === '✖' || $valStr === 'X' || $valStr === 'NOT') return '<strong>&#10008;</strong>';
        return ($val !== '' && $val !== null) ? esc((string)$val) : '-';
    }
}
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
if (!function_exists('renderWbcYesNo')) {
    function renderWbcYesNo($val): string {
        $s = strtoupper(trim((string)$val));
        if ($s === '' || $s === '-') return '-';
        if ($s === 'YES' || $s === 'Y' || $s === '✔' || $s === 'V' || $s === 'OK') return 'Yes';
        if ($s === 'NO' || $s === 'N' || $s === '✖' || $s === 'X' || $s === 'NG') return 'No';
        return esc((string)$val);
    }
}
$rows = is_array($alldata ?? null) ? $alldata : [];
?>
<div class="table-responsive mt-3" id="sl33-p-wbc">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="30" scope="col">CAPILLARY CHANGE RECORD SHEET (EG-LS-008 REV. 05)</th>
            </tr>
            <tr>
                <th rowspan="3">No</th>
                <th rowspan="3">Operator Start</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Operator Finish</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Model</th>
                <th rowspan="3">Lot No.</th>
                <th rowspan="3">Date (dd/mm/yyyy)</th>
                <th rowspan="3">Equipment No</th>
                <th rowspan="3">Product</th>
                <th rowspan="3">Process</th>
                <th colspan="3" scope="col">CAPILLARY USAGE QTY</th>
                <th rowspan="3">3) Setting<br>Capillary<br>Limit<br>at<br>Machine</th>
                <th rowspan="3">4) Setting<br>Value<br>of Torque<br>Screw<br>Driver</th>
                <th colspan="8">5) TOOL HEIGHT RENEW</th>
                <th rowspan="3">6) Centering<br>Gold Ball<br>(CTD)<br>RENEW</th>
                <th rowspan="3">7) US<br>Calibration</th>
                <th rowspan="3">PIC</th>
                <th rowspan="3">CHECK<br>by</th>
                <th rowspan="3">REMARK</th>
            </tr>
            <tr>
                <th colspan="2" rowspan="2">1) Usage Qty</th>
                <th rowspan="2">2) Change<br>Yes/No</th>
                <th colspan="2">LD</th>
                <th colspan="2">MS1</th>
                <th colspan="2">MS1</th>
                <th colspan="2">PD</th>
            </tr>
            <tr>
                <th>1st</th>
                <th>2nd</th>
                <th>1st</th>
                <th>2nd</th>
                <th>1st</th>
                <th>2nd</th>
                <th>1st</th>
                <th>2nd</th>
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
                    <td><?= $idx + 1 ?></td>
                    <td><?= esc($op1) ?></td>
                    <td><?= esc($sg1) ?></td>
                    <td><?= esc($op2) ?></td>
                    <td><?= esc($sg2) ?></td>
                    <td><?= esc((string)($r['machno'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['model'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['lotno'] ?? '-')) ?></td>
                    <td><?= esc($dateStr) ?></td>
                    <td><?= esc((string)($r['par002'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['par003'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['par004'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['par017'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['par035'] ?? '-')) ?></td>
                    <td><?= renderWbcYesNo($r['par036'] ?? '-') ?></td>
                    <td><?= esc((string)($r['par018'] ?? '-')) ?></td>
                    <td><?= renderOkNg($r['par037'] ?? '-') ?></td>
                    <td><?= esc((string)($r['par019'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['par020'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['par021'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['par022'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['par023'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['par024'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['par025'] ?? '-')) ?></td>
                    <td><?= esc((string)($r['par026'] ?? '-')) ?></td>
                    <td><?= renderOkNg($r['par038'] ?? '-') ?></td>
                    <td><?= renderWbcYesNo($r['par039'] ?? '-') ?></td>
                    <td><?= esc((string)($r['par005'] ?? '-')) ?></td>
                    <td><?= esc(hcFormatCheckedEmpId($r)) ?></td>
                    <td><?= esc((string)($r['par006'] ?? '-')) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="30" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
