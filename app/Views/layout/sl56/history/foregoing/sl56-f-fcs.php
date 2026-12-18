<?php
/**
 * TABEL HISTORY - SL56-F-FCS (SL-CS-009 Hal. 2 Revisi 05)
 * Foregoing Inspection Control Sheet Cap Seal (Single Laser 5.6t)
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
<div class="table-responsive mt-3" id="sl56-f-fcs">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="21" scope="col">
                    FOREGOING INSPECTION CONTROL SHEET CAP SEAL (Automatic Cap Seal Machine "Daito Technology Industry" — Single Laser 5.6t — SL-CS-009 REV. 05)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No</th>
                <th rowspan="3">Date</th>
                <th rowspan="3">Shift / Group</th>
                <th rowspan="3">Operator</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Model</th>
                <th rowspan="3">Lot No.</th>
                <th rowspan="3">Alasan<br>Inspeksi ①</th>
                <th rowspan="3">Item</th>
                <th colspan="4">Check Condition Visual Insp. &amp; Peel Test *</th>
                <th colspan="5">Off Center &amp; Stem Check ②<br>(r &le; 50 &mu;m, s = 5.575-5.600 mm)</th>
                <th rowspan="3">1st Lot<br>Production Use</th>
                <th rowspan="3">Checked By<br>Foreman</th>
                <th rowspan="3">Notes</th>
            </tr>
            <tr>
                <th colspan="2">Head 1 (Upper)</th>
                <th colspan="2">Head 2 (Upper)</th>
                <th rowspan="2">Axis</th>
                <th rowspan="2">ST1</th>
                <th rowspan="2">ST2</th>
                <th rowspan="2">ST3</th>
                <th rowspan="2">ST4</th>
            </tr>
            <tr>
                <th>Sample 1</th>
                <th>Sample 2</th>
                <th>Sample 1</th>
                <th>Sample 2</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) > 0): ?>
                <?php foreach ($rows as $idx => $r):
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($r, 'd/m/Y')
                        : (!empty($r['created_at']) && $r['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$r['created_at'])) : '-');
                    $opId = hcResolveEmpId(!empty($r['empid']) && $r['empid'] !== '-' ? $r['empid'] : ($r['name'] ?? '-'));
                    $sgStr = (!empty($r['shift']) && $r['shift'] !== '-') ? ($r['shift'] . ' / ' . ($r['group'] ?? '-')) : '-';
                ?>
                <tr>
                    <td rowspan="4" align="center"><?= $idx + 1 ?></td>
                    <td rowspan="4" align="center"><?= esc($dateStr) ?></td>
                    <td rowspan="4" align="center"><?= esc($sgStr) ?></td>
                    <td rowspan="4" align="center"><?= esc($opId) ?></td>
                    <td rowspan="4" align="center"><?= esc((string)($r['machno'] ?? '-')) ?></td>
                    <td rowspan="4" align="center"><?= esc((string)($r['model'] ?? '-')) ?></td>
                    <td rowspan="4" align="center"><?= esc((string)($r['lotno'] ?? '-')) ?></td>
                    <td rowspan="4"><?= ($v = trim((string)($r['par002'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <th rowspan="2" scope="row">Visual Insp</th>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par035'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par036'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par037'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par038'] ?? '-') ?></td>
                    <th scope="row">X.</th>
                    <td align="center"><?= ($v = trim((string)($r['par017'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= ($v = trim((string)($r['par018'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= ($v = trim((string)($r['par019'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= ($v = trim((string)($r['par020'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="4" align="center"><?= ($v = trim((string)($r['par003'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td rowspan="4" align="center"><?= esc(hcFormatCheckedEmpId($r)) ?></td>
                    <td rowspan="4"><?= ($v = trim((string)($r['par004'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                </tr>
                <tr>
                    <th scope="row">Y.</th>
                    <td align="center"><?= ($v = trim((string)($r['par021'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= ($v = trim((string)($r['par022'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= ($v = trim((string)($r['par023'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= ($v = trim((string)($r['par024'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                </tr>
                <tr>
                    <th rowspan="2" scope="row">Peel Test</th>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par005'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par006'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par007'] ?? '-') ?></td>
                    <td rowspan="2" align="center"><?= renderOkNg($r['par008'] ?? '-') ?></td>
                    <th scope="row">r.</th>
                    <td align="center"><?= hcFormatRange($r['par025'] ?? '', null, 50, $isExportMode) ?></td>
                    <td align="center"><?= hcFormatRange($r['par026'] ?? '', null, 50, $isExportMode) ?></td>
                    <td align="center"><?= hcFormatRange($r['par027'] ?? '', null, 50, $isExportMode) ?></td>
                    <td align="center"><?= hcFormatRange($r['par028'] ?? '', null, 50, $isExportMode) ?></td>
                </tr>
                <tr>
                    <th scope="row">s.</th>
                    <td align="center"><?= hcFormatRange($r['par029'] ?? '', 5.575, 5.600, $isExportMode) ?></td>
                    <td align="center"><?= hcFormatRange($r['par030'] ?? '', 5.575, 5.600, $isExportMode) ?></td>
                    <td align="center"><?= hcFormatRange($r['par031'] ?? '', 5.575, 5.600, $isExportMode) ?></td>
                    <td align="center"><?= hcFormatRange($r['par032'] ?? '', 5.575, 5.600, $isExportMode) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="21" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
