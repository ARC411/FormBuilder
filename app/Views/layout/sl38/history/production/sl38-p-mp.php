<?php
/**
 * TABEL HISTORY - SL38-P-MP (SM-P1-005 Revisi 01)
 * Production Process Control Sheet Metal Paste Hardening (Single Laser Ø 3.8)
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
        $st = strtolower(trim((string)($row['status'] ?? '')));
        if ($st === '' || $st === '-' || (strpos($st, 'approve') === false && strpos($st, 'bypass') === false && strpos($st, 'check') === false)) {
            return '-';
        }
        if (!empty($row['supervisor']) && $row['supervisor'] !== '-') return hcResolveEmpId($row['supervisor']) . ' (Supervisor)';
        if (!empty($row['leader']) && $row['leader'] !== '-') return hcResolveEmpId($row['leader']) . ' (Leader)';
        if (!empty($row['foreman']) && $row['foreman'] !== '-') return hcResolveEmpId($row['foreman']) . ' (Foreman)';
        return '-';
    }
}
if (!function_exists('hcFormatNumberCell')) {
    function hcFormatNumberCell($raw, $min, $max, bool $isExport = false): string {
        $s = trim((string)$raw);
        if ($s === '' || $s === '-') return '-';
        if (!$isExport && is_numeric(str_replace(',', '.', $s))) {
            $f = (float)str_replace(',', '.', $s);
            if (($min !== null && $f < $min) || ($max !== null && $f > $max)) {
                return '<span style="color: #dc3545; font-weight: bold;">' . esc($s) . '</span>';
            }
        }
        return esc($s);
    }
}
$isExportMode = !empty($is_export) || (isset($_SERVER['REQUEST_URI']) && (stripos($_SERVER['REQUEST_URI'], 'exportPDF') !== false || stripos($_SERVER['REQUEST_URI'], 'exportExcel') !== false));
$rows = is_array($alldata ?? null) ? $alldata : [];
?>
<div class="table-responsive mt-3" id="sl38-p-mp">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-table" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="17" scope="col">
                    PRODUCTION PROCESS CONTROL SHEET METAL PASTE HARDENING (Single Laser Ø 3.8 - SM-P1-005 REV. 01)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No.</th>
                <th rowspan="3">Date</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Oven No.</th>
                <th rowspan="3">Model Name</th>
                <th rowspan="3">Lot No.</th>
                <th colspan="2">Quantity</th>
                <th colspan="2">Operator Name</th>
                <th colspan="3">Temperature (200~220°C)</th>
                <th colspan="3">Time</th>
                <th rowspan="3">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th rowspan="2">Input</th>
                <th rowspan="2">Output</th>
                <th rowspan="2">Input to Oven<br>(Start)</th>
                <th rowspan="2">Take Out from Oven<br>(Finish)</th>
                <th rowspan="2">Setting</th>
                <th rowspan="2">At Input</th>
                <th rowspan="2">At Take Out</th>
                <th rowspan="2">Input</th>
                <th colspan="2">At Take Out</th>
            </tr>
            <tr>
                <th>Plan</th>
                <th>Actual</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) > 0):
                $no = 1;
                foreach ($rows as $r):
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($r, 'd/m/Y')
                        : (!empty($r['created_at']) && $r['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$r['created_at'])) : '-');
                    $sgStr   = (!empty($r['shift']) && $r['shift'] !== '-') ? ($r['shift'] . ' / ' . ($r['group'] ?? '-')) : '-';
                    $opStart = hcResolveEmpId(!empty($r['empid']) && $r['empid'] !== '-' ? $r['empid'] : ($r['name'] ?? '-'));
                    $opFin   = hcResolveEmpId(!empty($r['empid2']) && $r['empid2'] !== '-' ? $r['empid2'] : ($r['name2'] ?? ''));
                    if ($opFin !== '-' && !empty($r['shift2']) && $r['shift2'] !== '-') $opFin .= ' (' . $r['shift2'] . ')';
                    $timeIn  = (!empty($r['par008']) && $r['par008'] !== '-') ? date('H:i', strtotime((string)$r['par008'])) : '-';
                    $timeOut = (!empty($r['par009']) && $r['par009'] !== '-') ? date('H:i', strtotime((string)$r['par009'])) : '-';
                    $planOut = trim((string)($r['par003'] ?? ''));
            ?>
            <tr>
                <td align="center"><?= $no++ ?></td>
                <td align="center"><?= esc($dateStr) ?></td>
                <td align="center"><?= esc($sgStr) ?></td>
                <td align="center"><?= esc((string)($r['machno'] ?? '-')) ?></td>
                <td align="center"><?= esc((string)($r['model'] ?? '-')) ?></td>
                <td align="center"><?= esc((string)($r['lotno'] ?? '-')) ?></td>
                <td align="center"><?= ($v = trim((string)($r['par013'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($r['par014'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= esc($opStart) ?></td>
                <td align="center"><?= esc($opFin) ?></td>
                <td align="center"><?= hcFormatNumberCell($r['par015'] ?? '', 200, 220, $isExportMode) ?></td>
                <td align="center"><?= hcFormatNumberCell($r['par016'] ?? '', 200, 220, $isExportMode) ?></td>
                <td align="center"><?= hcFormatNumberCell($r['par017'] ?? '', 200, 220, $isExportMode) ?></td>
                <td align="center"><?= esc($timeIn) ?></td>
                <td align="center"><?= $planOut !== '' ? esc($planOut) : '-' ?></td>
                <td align="center"><?= esc($timeOut) ?></td>
                <td align="center"><?= esc(hcFormatCheckedEmpId($r)) ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="17" class="text-center text-muted">Belum ada data history.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
