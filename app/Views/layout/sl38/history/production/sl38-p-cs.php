<?php
/**
 * TABEL HISTORY - SL38-P-CS (SM-CS-001 Hal 1 Revisi 03)
 * Production Control Sheet Cap Seal (Single Laser 3.8)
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
<div class="table-responsive mt-3" id="sl38-p-cs">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="25" scope="col">
                    PRODUCTION CONTROL SHEET CAP SEAL (Automatic Cap Seal Machine "Daito Technology Industry" — Single Laser 3.8 — SM-CS-001 REV. 03)
                </th>
            </tr>
            <tr>
                <th rowspan="4">No.</th>
                <th rowspan="4">Operator Start</th>
                <th rowspan="4">Shift/Group</th>
                <th rowspan="4">Operator Finish</th>
                <th rowspan="4">Shift/Group</th>
                <th rowspan="4">Mch. No.</th>
                <th rowspan="4">Model Name</th>
                <th rowspan="4">Lot No.</th>
                <th rowspan="4">Date (dd/mm/yyyy)</th>
                <th colspan="2">@ Time</th>
                <th colspan="3">@ Quantity</th>
                <th rowspan="4">Cap<br>Lot No.</th>
                <th colspan="3">Foregoing Insp.<br>(20 pcs/Lot)*</th>
                <th colspan="2" rowspan="4">@ Dimension<br>Measurement<br>(3.775 - 3.800 mm)</th>
                <th colspan="4">@ Usage Time</th>
                <th rowspan="4">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th rowspan="3">In</th>
                <th rowspan="3">Out</th>
                <th rowspan="3">Input</th>
                <th rowspan="3">Output</th>
                <th rowspan="3">Reject</th>
                <th rowspan="3">(*) Stem<br>Scratch</th>
                <th rowspan="3">Protrussion</th>
                <th rowspan="3">Bari</th>
                <th colspan="2">Upper Electrode</th>
                <th colspan="2">Middle Electrode</th>
            </tr>
            <tr>
                <th colspan="2">(@10000 kali)</th>
                <th colspan="2" rowspan="2">(@20000 kali)</th>
            </tr>
            <tr>
                <th>1</th>
                <th>2</th>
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
                    <td rowspan="2" align="center"><?= ($v = trim((string)($r['par002'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par035'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par036'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par037'] ?? '-') ?></td>
                    <td align="center">1. <?= hcFormatRange($r['par016'] ?? '', 3.775, 3.8, $isExportMode) ?></td>
                    <td align="center">3. <?= hcFormatRange($r['par018'] ?? '', 3.775, 3.8, $isExportMode) ?></td>
                    <td rowspan="2" align="center"><?= hcFormatRange($r['par020'] ?? '', 0, 10000, $isExportMode) ?></td>
                    <td rowspan="2" align="center"><?= hcFormatRange($r['par021'] ?? '', 0, 10000, $isExportMode) ?></td>
                    <td align="center">1. <?= hcFormatRange($r['par022'] ?? '', 0, 20000, $isExportMode) ?></td>
                    <td align="center">3. <?= hcFormatRange($r['par024'] ?? '', 0, 20000, $isExportMode) ?></td>
                    <td rowspan="2" align="center"><?= esc(hcFormatCheckedEmpId($r)) ?></td>
                </tr>
                <tr>
                    <td align="center">2. <?= hcFormatRange($r['par017'] ?? '', 3.775, 3.8, $isExportMode) ?></td>
                    <td align="center">4. <?= hcFormatRange($r['par019'] ?? '', 3.775, 3.8, $isExportMode) ?></td>
                    <td align="center">2. <?= hcFormatRange($r['par023'] ?? '', 0, 20000, $isExportMode) ?></td>
                    <td align="center">4. <?= hcFormatRange($r['par025'] ?? '', 0, 20000, $isExportMode) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="25" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
