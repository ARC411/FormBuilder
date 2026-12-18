<?php
/**
 * TABEL HISTORY - SL56-P-LT (SL-LT-001 Revisi 03)
 * Production Control Sheet Leak Testing (Single Laser 5.6)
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
<div class="table-responsive w-auto mt-3" id="sl56-p-lt">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="23" scope="col">
                    PRODUCTION CONTROL SHEET LEAK TESTING (Single Laser 5.6 - SL-LT-001 REV. 03 | Standard 2.8 x 10^-9 ~ 3.8 x 10^-9 Pa.m3/s)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No.</th>
                <th rowspan="3">Date / Shift</th>
                <th rowspan="3">Operator Start</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Operator Finish</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Model Name</th>
                <th rowspan="3">Lot Number</th>
                <th colspan="3" rowspan="2" scope="col">Process Plan (Time)*</th>
                <th colspan="6" scope="col">khusus model GH05230H2K/BR **</th>
                <th colspan="3" rowspan="2" scope="col">Total All Qty (100%)</th>
                <th rowspan="3">Checked By<br>Foreman</th>
                <th rowspan="3">Ket.</th>
            </tr>
            <tr>
                <th colspan="3">Sampling Qty (max 200 pcs)</th>
                <th colspan="3">Remain Qty</th>
            </tr>
            <tr>
                <th>Expired</th>
                <th>Input</th>
                <th>Output</th>
                <th>Input</th>
                <th>Output</th>
                <th>NG</th>
                <th>Input</th>
                <th>Output</th>
                <th>NG</th>
                <th>Input</th>
                <th>Output</th>
                <th>NG</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) > 0):
                $no = 1;
                foreach ($rows as $c):
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($c, 'd/m/Y')
                        : (!empty($c['created_at']) && $c['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$c['created_at'])) : '-');
                    $opStart = hcResolveEmpId(!empty($c['empid']) && $c['empid'] !== '-' ? $c['empid'] : ($c['name'] ?? '-'));
                    $sgStart = (!empty($c['shift']) && $c['shift'] !== '-') ? ($c['shift'] . ' / ' . ($c['group'] ?? '-')) : '-';
                    $opFin   = hcResolveEmpId(!empty($c['empid2']) && $c['empid2'] !== '-' ? $c['empid2'] : ($c['name2'] ?? ''));
                    $sgFin   = (!empty($c['shift2']) && $c['shift2'] !== '-') ? ($c['shift2'] . ' / ' . ($c['group2'] ?? '-')) : '-';
                    $expStr  = trim((string)($c['par003'] ?? ''));
                    if ($expStr === '') $expStr = trim((string)($c['par010'] ?? ''));
                    $timeIn  = (!empty($c['par008']) && $c['par008'] !== '-') ? date('H:i', strtotime((string)$c['par008'])) : '-';
                    $timeOut = (!empty($c['par009']) && $c['par009'] !== '-') ? date('H:i', strtotime((string)$c['par009'])) : '-';
                    $ketStr  = trim((string)($c['par027'] ?? ''));
                    if ($ketStr === '') $ketStr = trim((string)($c['par002'] ?? ''));
            ?>
            <tr>
                <td align="center"><?= $no++ ?></td>
                <td align="center"><?= esc($dateStr) ?></td>
                <td align="center"><?= esc($opStart) ?></td>
                <td align="center"><?= esc($sgStart) ?></td>
                <td align="center"><?= esc($opFin) ?></td>
                <td align="center"><?= esc($sgFin) ?></td>
                <td align="center"><?= esc((string)($c['machno'] ?? '-')) ?></td>
                <td align="center"><?= esc((string)($c['model'] ?? '-')) ?></td>
                <td align="center"><?= esc((string)($c['lotno'] ?? '-')) ?></td>
                <td align="center"><?= $expStr !== '' ? esc($expStr) : '-' ?></td>
                <td align="center"><?= esc($timeIn) ?></td>
                <td align="center"><?= esc($timeOut) ?></td>
                <td align="center"><?= ($v = trim((string)($c['par017'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par018'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par019'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par020'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par021'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par022'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par013'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par014'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par015'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= esc(hcFormatCheckedEmpId($c)) ?></td>
                <td><?= $ketStr !== '' ? esc($ketStr) : '-' ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="23" class="text-center text-muted">Belum ada data history.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
