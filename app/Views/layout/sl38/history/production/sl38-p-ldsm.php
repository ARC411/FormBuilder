<?php
/**
 * TABEL HISTORY - SL38-P-LDSM (SM-LM-001 Hal 1 Revisi 04)
 * Production Process Control Sheet LDSM Machine (Single Laser Ø 3.8)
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

$raw = is_array($alldata ?? null) ? $alldata : [];
$groups = [];
foreach ($raw as $row) {
    $numKey = (string)($row['number'] ?? '');
    if ($numKey === '') $numKey = 'row_' . count($groups);
    if (!isset($groups[$numKey])) $groups[$numKey] = [];
    $groups[$numKey][] = $row;
}
$sampleLabels = ['Front 1', 'Front 2', 'Back 1', 'Back 2'];
?>
<div class="table-responsive mt-3" id="sl38-p-ldsm">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="26" scope="col">
                    PRODUCTION PROCESS CONTROL SHEET LDSM MACHINE (Single Laser Ø 3.8 - SM-LM-001 REV. 04)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No.</th>
                <th rowspan="3">Model Name</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Lot No.</th>
                <th rowspan="3">Operator Start</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Operator Finish</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Date</th>
                <th colspan="2">Time</th>
                <th colspan="3">Quantity</th>
                <th colspan="8">Measuring of 2x Bonding stage number (Back stage &amp; Front stage) / Lot</th>
                <th rowspan="3">AuSn *</th>
                <th rowspan="3">STEM *</th>
                <th rowspan="3">Checked By<br>Foreman</th>
                <th rowspan="3">Remark</th>
            </tr>
            <tr>
                <th rowspan="2">IN</th>
                <th rowspan="2">OUT</th>
                <th rowspan="2">IN</th>
                <th rowspan="2">OUT</th>
                <th rowspan="2">NG</th>
                <th rowspan="2">Sample</th>
                <th colspan="3">LD Chip &amp; SM</th>
                <th colspan="4">LD Chip (COS) &amp; Stem</th>
            </tr>
            <tr>
                <th>Point 1<br>(θc)</th>
                <th>Point 2<br>(Xc)</th>
                <th>Point 3<br>(Zo)</th>
                <th>Point 4<br>(X)</th>
                <th>Point 5<br>(Y)</th>
                <th>Point 6<br>(Z)</th>
                <th>Point 7<br>(θ)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($groups) > 0):
                $no = 1;
                foreach ($groups as $gRows):
                    $r0 = $gRows[0];
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($r0, 'd/m/Y')
                        : (!empty($r0['created_at']) && $r0['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$r0['created_at'])) : '-');
                    $opStart = hcResolveEmpId(!empty($r0['empid']) && $r0['empid'] !== '-' ? $r0['empid'] : ($r0['name'] ?? '-'));
                    $sgStart = (!empty($r0['shift']) && $r0['shift'] !== '-') ? ($r0['shift'] . ' / ' . ($r0['group'] ?? '-')) : '-';
                    $opFin   = hcResolveEmpId(!empty($r0['empid2']) && $r0['empid2'] !== '-' ? $r0['empid2'] : ($r0['name2'] ?? ''));
                    $sgFin   = (!empty($r0['shift2']) && $r0['shift2'] !== '-') ? ($r0['shift2'] . ' / ' . ($r0['group2'] ?? '-')) : '-';
                    $timeIn  = (!empty($r0['par008']) && $r0['par008'] !== '-') ? date('H:i', strtotime((string)$r0['par008'])) : '-';
                    $timeOut = (!empty($r0['par009']) && $r0['par009'] !== '-') ? date('H:i', strtotime((string)$r0['par009'])) : '-';
                    // Kompatibilitas data lama: par015 lama berisi Yield (%), hitung NG = IN - OUT jika par015 != IN - OUT
                    $qIn = trim((string)($r0['par013'] ?? ''));
                    $qOut = trim((string)($r0['par014'] ?? ''));
                    $q15 = trim((string)($r0['par015'] ?? ''));
                    $qNg = $q15;
                    if (is_numeric($qIn) && is_numeric($qOut)) {
                        $calcNg = max(0, (int)$qIn - (int)$qOut);
                        if ($q15 === '' || (is_numeric($q15) && (float)$q15 != (float)$calcNg)) {
                            $qNg = (string)$calcNg;
                        }
                    }
                    $remark = trim((string)($r0['par002'] ?? ''));
                    for ($sIdx = 0; $sIdx < 4; $sIdx++):
                        $rs = $gRows[$sIdx] ?? [];
            ?>
            <tr>
                <?php if ($sIdx === 0): ?>
                    <td rowspan="4" align="center"><?= $no++ ?></td>
                    <td rowspan="4" align="center"><?= esc((string)($r0['model'] ?? '-')) ?></td>
                    <td rowspan="4" align="center"><?= esc((string)($r0['machno'] ?? '-')) ?></td>
                    <td rowspan="4" align="center"><?= esc((string)($r0['lotno'] ?? '-')) ?></td>
                    <td rowspan="4" align="center"><?= esc($opStart) ?></td>
                    <td rowspan="4" align="center"><?= esc($sgStart) ?></td>
                    <td rowspan="4" align="center"><?= esc($opFin) ?></td>
                    <td rowspan="4" align="center"><?= esc($sgFin) ?></td>
                    <td rowspan="4" align="center"><?= esc($dateStr) ?></td>
                    <td rowspan="4" align="center"><?= esc($timeIn) ?></td>
                    <td rowspan="4" align="center"><?= esc($timeOut) ?></td>
                    <td rowspan="4" align="center"><?= $qIn !== '' ? esc($qIn) : '-' ?></td>
                    <td rowspan="4" align="center"><?= $qOut !== '' ? esc($qOut) : '-' ?></td>
                    <td rowspan="4" align="center"><?= $qNg !== '' ? esc($qNg) : '-' ?></td>
                <?php endif; ?>
                <td align="center"><strong><?= $sampleLabels[$sIdx] ?></strong></td>
                <td align="center"><?= ($v = trim((string)($rs['par017'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($rs['par018'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($rs['par019'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($rs['par020'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($rs['par023'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($rs['par021'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($rs['par022'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= renderOkNg($rs['par035'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($rs['par036'] ?? '-') ?></td>
                <?php if ($sIdx === 0): ?>
                    <td rowspan="4" align="center"><?= esc(hcFormatCheckedEmpId($r0)) ?></td>
                    <td rowspan="4"><?= $remark !== '' ? esc($remark) : '-' ?></td>
                <?php endif; ?>
            </tr>
            <?php endfor; endforeach; else: ?>
            <tr>
                <td colspan="26" class="text-center text-muted">Belum ada data history.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
