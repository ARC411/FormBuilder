<?php
/**
 * TABEL HISTORY - SL38-P-WB (SM-WB-001 Revisi 01)
 * Production Control Sheet Wire Bonding (Single Laser Ø 3.8)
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
if (!function_exists('renderOkNg')) {
    function renderOkNg($val): string {
        $s = trim((string)$val);
        $u = strtoupper($s);
        if ($s === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true)) return '<strong>&#10004;</strong>';
        if ($s === '✖' || in_array($u, ['NG', 'X', 'NOT'], true)) return '<strong>&#10008;</strong>';
        return ($s !== '') ? esc($s) : '-';
    }
}
if (!function_exists('hcFormatPullVal')) {
    function hcFormatPullVal($raw, bool $isExport = false): string {
        $s = trim((string)$raw);
        if ($s === '' || $s === '-') return '-';
        if (!$isExport && is_numeric(str_replace(',', '.', $s)) && (float)str_replace(',', '.', $s) < 3.0) {
            return '<span style="color: #dc3545; font-weight: bold;">' . esc($s) . '</span>';
        }
        return esc($s);
    }
}
if (!function_exists('hcFormatPullPos')) {
    function hcFormatPullPos($raw, bool $isExport = false): string {
        $s = strtoupper(trim((string)$raw));
        if ($s === '' || $s === '-' || !in_array($s, ['A','B','C','D','E'], true)) return '-';
        if (!$isExport && in_array($s, ['A','E'], true)) {
            return '<span style="color: #dc3545; font-weight: bold;">' . esc($s) . '</span>';
        }
        return esc($s);
    }
}
$isExportMode = !empty($is_export) || (isset($_SERVER['REQUEST_URI']) && (stripos($_SERVER['REQUEST_URI'], 'exportPDF') !== false || stripos($_SERVER['REQUEST_URI'], 'exportExcel') !== false));
$rows = is_array($alldata ?? null) ? $alldata : [];
?>
<div class="table-responsive mt-3" id="sl38-p-wb">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="33" scope="col">
                    PRODUCTION CONTROL SHEET WIRE BONDING (Single Laser Ø 3.8 - SM-WB-001 REV. 01)
                </th>
            </tr>
            <tr>
                <th rowspan="4">No.</th>
                <th rowspan="4">Date</th>
                <th rowspan="4">Operator Start</th>
                <th rowspan="4">Shift/Group</th>
                <th rowspan="4">Operator Finish</th>
                <th rowspan="4">Shift/Group</th>
                <th rowspan="4">Mch. No.</th>
                <th rowspan="4">Model Name</th>
                <th rowspan="4">Lot No.</th>
                <th rowspan="4">Gold Wire<br>Lot No.</th>
                <th rowspan="4">Assy.<br>Lot No.</th>
                <th colspan="3" rowspan="2">Quantity</th>
                <th colspan="2" rowspan="2">Time</th>
                <th colspan="4" rowspan="2">Foregoing Inspection<br>(20 pcs/lot, ✔/✖)</th>
                <th colspan="12">Lakukan Wire Pull Test 2 pcs/shift *</th>
                <th rowspan="4">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th colspan="6">Sample 1</th>
                <th colspan="6">Sample 2</th>
            </tr>
            <tr>
                <th rowspan="2">Input</th>
                <th rowspan="2">Output</th>
                <th rowspan="2">NG</th>
                <th rowspan="2">In</th>
                <th rowspan="2">Out</th>
                <th rowspan="2">Ball Pos</th>
                <th colspan="2">Ball Size</th>
                <th rowspan="2">Loop Shape</th>
                <th colspan="2">Submount</th>
                <th colspan="2">LD</th>
                <th colspan="2">PD</th>
                <th colspan="2">Submount</th>
                <th colspan="2">LD</th>
                <th colspan="2">PD</th>
            </tr>
            <tr>
                <th>X</th><th>Y</th>
                <th>Val</th><th>Pos</th>
                <th>Val</th><th>Pos</th>
                <th>Val</th><th>Pos</th>
                <th>Val</th><th>Pos</th>
                <th>Val</th><th>Pos</th>
                <th>Val</th><th>Pos</th>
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
                <td align="center"><?= ($v = trim((string)($c['par002'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par003'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par013'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par014'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par015'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= esc($timeIn) ?></td>
                <td align="center"><?= esc($timeOut) ?></td>
                <td align="center"><?= renderOkNg($c['par035'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par036'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par037'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par038'] ?? '-') ?></td>
                <td align="center"><?= hcFormatPullVal($c['par017'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= hcFormatPullPos($c['par039'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= hcFormatPullVal($c['par018'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= hcFormatPullPos($c['par040'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= hcFormatPullVal($c['par019'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= hcFormatPullPos($c['par041'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= hcFormatPullVal($c['par020'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= hcFormatPullPos($c['par042'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= hcFormatPullVal($c['par021'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= hcFormatPullPos($c['par043'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= hcFormatPullVal($c['par022'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= hcFormatPullPos($c['par034'] ?? '', $isExportMode) ?></td>
                <td align="center"><?= esc(hcFormatCheckedEmpId($c)) ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="33" class="text-center text-muted">Belum ada data history.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
