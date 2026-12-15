<?php
/**
 * TABEL HISTORY - SL38-P-DB1 (SM-P1-001 Revisi 02)
 * Production Process Control Sheet PIN Die Bonding 1 Machine (Single Laser Ø 3.8)
 * Disatukan dalam #table1 agar Hal. 1 & Hal. 2 ter-export lengkap pada PDF & Excel.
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
if (!function_exists('renderOkNg')) {
    function renderOkNg($val): string {
        $s = trim((string)$val);
        $u = strtoupper($s);
        if ($s === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true)) return '<strong>&#10004;</strong>';
        if ($s === '✖' || in_array($u, ['NG', 'X', 'NOT'], true)) return '<strong>&#10008;</strong>';
        return ($s !== '') ? esc($s) : '-';
    }
}
if (!function_exists('hcFormatRange')) {
    function hcFormatRange($raw, $min, $max, bool $isExport = false): string {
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
<div class="table-responsive mt-3" id="sl38-p-db1">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="28" scope="col">
                    PRODUCTION PROCESS CONTROL SHEET PIN DIE BONDING 1 MACHINE (Single Laser Ø 3.8 - SM-P1-001 REV. 02)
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
                <th colspan="2">Time</th>
                <th colspan="3">Quantity</th>
                <th colspan="4">Foregoing Result *<br>(20 pcs/lot)#</th>
                <th colspan="4">Sampling Inspection *<br>(200 pcs/lot)</th>
                <th colspan="3">Measuring Die Bonding<br>Position (2 pcs/shift)</th>
                <th rowspan="2">Die Bonding<br>Strength<br>(2 pcs/shift)</th>
                <th rowspan="3">Checked By<br>Foreman</th>
                <th rowspan="3">Remark</th>
            </tr>
            <tr>
                <th rowspan="2">IN</th>
                <th rowspan="2">OUT</th>
                <th rowspan="2">Input</th>
                <th rowspan="2">Output</th>
                <th rowspan="2">NG</th>
                <th colspan="3">Chip Condition</th>
                <th rowspan="2">Ag paste<br>Condition</th>
                <th colspan="3">Chip Condition</th>
                <th rowspan="2">Ag paste<br>Condition</th>
                <th rowspan="2">Sample</th>
                <th rowspan="2">X</th>
                <th rowspan="2">Y</th>
            </tr>
            <tr>
                <th>LD Pos</th>
                <th>Crack</th>
                <th>Chipping</th>
                <th>LD Pos</th>
                <th>Crack</th>
                <th>Chipping</th>
                <th>Result (N)</th>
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
                    $tInRaw = trim((string)($r['par008'] ?? ''));
                    $tIn = ($tInRaw !== '' && $tInRaw !== '-' && strtotime($tInRaw)) ? date('H:i', strtotime($tInRaw)) : '-';
                    $tOutRaw = trim((string)($r['par009'] ?? ''));
                    $tOut = ($hasOp2 && $tOutRaw !== '' && $tOutRaw !== '-' && strtotime($tOutRaw)) ? date('H:i', strtotime($tOutRaw)) : '-';
                ?>
                <tr>
                    <td rowspan="2" align="center"><?= $idx + 1 ?></td>
                    <td rowspan="2" align="center"><?= esc($op1) ?></td>
                    <td rowspan="2" align="center"><?= esc($sg1) ?></td>
                    <td rowspan="2" align="center"><?= esc($op2) ?></td>
                    <td rowspan="2" align="center"><?= esc($sg2) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r['machno'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r['model'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r['lotno'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc($dateStr) ?></td>
                    <td rowspan="2" align="center"><?= esc($tIn) ?></td>
                    <td rowspan="2" align="center"><?= esc($tOut) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r['par013'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r['par014'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= esc((string)($r['par015'] ?? '-')) ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par035'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par036'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par037'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par038'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par039'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par040'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par041'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par042'] ?? '-') ?></td>
                    <td align="center"><strong>1</strong></td>
                    <td align="center"><?= hcFormatRange($r['par017'] ?? '', -0.05, 0.05, $isExportMode) ?></td>
                    <td align="center"><?= hcFormatRange($r['par018'] ?? '', 0.025, 0.125, $isExportMode) ?></td>
                    <td align="center"><?= hcFormatRange($r['par019'] ?? '', 2.7, null, $isExportMode) ?></td>
                    <td rowspan="2" align="center"><?= esc(hcFormatCheckedEmpId($r)) ?></td>
                    <td rowspan="2"><?= ($v = trim((string)($r['par002'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                </tr>
                <tr>
                    <td align="center"><strong>2</strong></td>
                    <td align="center"><?= hcFormatRange($r['par020'] ?? '', -0.05, 0.05, $isExportMode) ?></td>
                    <td align="center"><?= hcFormatRange($r['par021'] ?? '', 0.025, 0.125, $isExportMode) ?></td>
                    <td align="center"><?= hcFormatRange($r['par022'] ?? '', 2.7, null, $isExportMode) ?></td>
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
