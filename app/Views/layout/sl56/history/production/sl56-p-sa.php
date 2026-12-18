<?php
/**
 * TABEL HISTORY - SL56-P-SA (SL-SA-001 Revisi 04)
 * Production Control Sheet Stem Set A & Lead Correction (Single Laser 5.6)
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
<div class="table-responsive w-auto mt-3" id="sl56-p-sa">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="23" scope="col">
                    PRODUCTION CONTROL SHEET STEM SET A &amp; LEAD CORRECTION (Single Laser 5.6 - SL-SA-001 REV. 04)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No.</th>
                <th rowspan="3">Operator Start</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Operator Finish</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Date (dd/mm/yyyy)</th>
                <th colspan="2" rowspan="2">Time</th>
                <th rowspan="3">Material Code</th>
                <th rowspan="3">Stem Lot No.</th>
                <th rowspan="3">Model</th>
                <th rowspan="3">Production Lot No.</th>
                <th colspan="3" rowspan="2" scope="col">Quantity</th>
                <th colspan="2">Foregoing Result</th>
                <th colspan="3" rowspan="2">Stem NG Item</th>
                <th rowspan="3">Checked By<br>Foreman</th>
                <th rowspan="3">Note</th>
            </tr>
            <tr>
                <th colspan="2">20 pcs / lot</th>
            </tr>
            <tr>
                <th>In</th>
                <th>Out</th>
                <th>In</th>
                <th>Out</th>
                <th>NG</th>
                <th>Qty Insp.</th>
                <th>Qty NG</th>
                <th>Scratch</th>
                <th>Dirt</th>
                <th>Direction</th>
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
                    $timeIn  = (!empty($c['par008']) && $c['par008'] !== '-') ? date('H:i', strtotime((string)$c['par008'])) : '-';
                    $timeOut = (!empty($c['par009']) && $c['par009'] !== '-') ? date('H:i', strtotime((string)$c['par009'])) : '-';
                    $noteStr = trim((string)($c['par028'] ?? ''));
                    if ($noteStr === '') $noteStr = trim((string)($c['par003'] ?? ''));
            ?>
            <tr>
                <td align="center"><?= $no++ ?></td>
                <td align="center"><?= esc($opStart) ?></td>
                <td align="center"><?= esc($sgStart) ?></td>
                <td align="center"><?= esc($opFin) ?></td>
                <td align="center"><?= esc($sgFin) ?></td>
                <td align="center"><?= esc((string)($c['machno'] ?? '-')) ?></td>
                <td align="center"><?= esc($dateStr) ?></td>
                <td align="center"><?= esc($timeIn) ?></td>
                <td align="center"><?= esc($timeOut) ?></td>
                <td align="center"><?= ($v = trim((string)($c['par027'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par002'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= esc((string)($c['model'] ?? '-')) ?></td>
                <td align="center"><?= esc((string)($c['lotno'] ?? '-')) ?></td>
                <td align="center"><?= ($v = trim((string)($c['par013'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par014'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par015'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par017'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par018'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par019'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par020'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par021'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= esc(hcFormatCheckedEmpId($c)) ?></td>
                <td><?= $noteStr !== '' ? esc($noteStr) : '-' ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="23" class="text-center text-muted">Belum ada data history.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
