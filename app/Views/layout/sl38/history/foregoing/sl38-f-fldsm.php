<?php
/**
 * TABEL HISTORY - SL38-F-FLDSM (SM-LM-001 Hal 2 Revisi 04)
 * Foregoing LDSM Machine — Die Bonding Strength & Wettability (Single Laser Ø 3.8)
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

$rows = is_array($alldata ?? null) ? $alldata : [];
$samples = [
    ['lbl' => 'Front 1', 'ldRes' => 'par004', 'rem' => 'par005', 'ldJ' => 'par006', 'smRes' => 'par007', 'smJ' => 'par008', 'wLd' => 'par009', 'wSm' => 'par010'],
    ['lbl' => 'Front 2', 'ldRes' => 'par011', 'rem' => 'par012', 'ldJ' => 'par013', 'smRes' => 'par014', 'smJ' => 'par015', 'wLd' => 'par016', 'wSm' => 'par017'],
    ['lbl' => 'Back 1',  'ldRes' => 'par018', 'rem' => 'par019', 'ldJ' => 'par020', 'smRes' => 'par021', 'smJ' => 'par022', 'wLd' => 'par023', 'wSm' => 'par024'],
    ['lbl' => 'Back 2',  'ldRes' => 'par025', 'rem' => 'par026', 'ldJ' => 'par027', 'smRes' => 'par028', 'smJ' => 'par029', 'wLd' => 'par030', 'wSm' => 'par031'],
];
$legacySamples = [
    ['lbl' => 'Front 1', 'ldRes' => 'par017', 'rem' => 'par018', 'ldJ' => 'par035', 'smRes' => 'par019', 'smJ' => 'par036', 'wLd' => 'par037', 'wSm' => 'par038'],
    ['lbl' => 'Front 2', 'ldRes' => 'par020', 'rem' => 'par021', 'ldJ' => '',       'smRes' => 'par022', 'smJ' => '',       'wLd' => '',       'wSm' => ''],
    ['lbl' => 'Back 1',  'ldRes' => 'par023', 'rem' => 'par024', 'ldJ' => '',       'smRes' => 'par025', 'smJ' => '',       'wLd' => '',       'wSm' => ''],
    ['lbl' => 'Back 2',  'ldRes' => 'par026', 'rem' => 'par027', 'ldJ' => '',       'smRes' => 'par028', 'smJ' => '',       'wLd' => '',       'wSm' => ''],
];
?>
<div class="table-responsive mt-3" id="sl38-f-fldsm">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="18" scope="col">
                    FOREGOING LDSM MACHINE — DIE BONDING STRENGTH &amp; WETTABILITY (Single Laser Ø 3.8 - SM-LM-001 REV. 04)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Model Name</th>
                <th rowspan="3">Lot No.</th>
                <th rowspan="3">Operator Name</th>
                <th rowspan="3">Date</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">SM Chip Lot No.</th>
                <th colspan="6">Die Bonding Strength (2x Bonding stage / Lot)</th>
                <th colspan="2">Wettability area &ge; 90%</th>
                <th rowspan="3">Checked By<br>Foreman</th>
                <th rowspan="3">Remark</th>
            </tr>
            <tr>
                <th rowspan="2">Sample</th>
                <th colspan="3">LD Chip &amp; SM</th>
                <th colspan="2">Submount &amp; Stem</th>
                <th rowspan="2">LD Chip &amp; SM</th>
                <th rowspan="2">Submount &amp; Stem</th>
            </tr>
            <tr>
                <th>Result</th>
                <th>Remain<br>% LD</th>
                <th>Judge<br>(OK/NG)</th>
                <th>Result</th>
                <th>Judge<br>(OK/NG)</th>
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
                    $isLegacyRow = trim((string)($r['par004'] ?? '')) === ''
                        && trim((string)($r['par005'] ?? '')) === ''
                        && trim((string)($r['par006'] ?? '')) === ''
                        && (trim((string)($r['par035'] ?? '')) !== '' || trim((string)($r['par036'] ?? '')) !== '' || trim((string)($r['par017'] ?? '')) !== '');
                    $rowSamples = $isLegacyRow ? $legacySamples : $samples;
                    foreach ($rowSamples as $sIdx => $s):
                ?>
                <tr>
                    <?php if ($sIdx === 0): ?>
                        <td rowspan="4" align="center"><?= $idx + 1 ?></td>
                        <td rowspan="4" align="center"><?= esc((string)($r['machno'] ?? '-')) ?></td>
                        <td rowspan="4" align="center"><?= esc((string)($r['model'] ?? '-')) ?></td>
                        <td rowspan="4" align="center"><?= esc((string)($r['lotno'] ?? '-')) ?></td>
                        <td rowspan="4" align="center"><?= esc($opId) ?></td>
                        <td rowspan="4" align="center"><?= esc($dateStr) ?></td>
                        <td rowspan="4" align="center"><?= esc($sgStr) ?></td>
                        <td rowspan="4" align="center"><?= ($v = trim((string)($r['par002'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endif; ?>
                    <td align="center"><strong><?= esc($s['lbl']) ?></strong></td>
                    <td align="center"><?= ($s['ldRes'] !== '' && ($v = trim((string)($r[$s['ldRes']] ?? ''))) !== '') ? esc($v) : '-' ?></td>
                    <td align="center"><?= ($s['rem'] !== '' && ($v = trim((string)($r[$s['rem']] ?? ''))) !== '') ? esc($v) : '-' ?></td>
                    <td align="center"><?= $s['ldJ'] !== '' ? renderOkNg($r[$s['ldJ']] ?? '-') : '-' ?></td>
                    <td align="center"><?= ($s['smRes'] !== '' && ($v = trim((string)($r[$s['smRes']] ?? ''))) !== '') ? esc($v) : '-' ?></td>
                    <td align="center"><?= $s['smJ'] !== '' ? renderOkNg($r[$s['smJ']] ?? '-') : '-' ?></td>
                    <td align="center"><?= $s['wLd'] !== '' ? renderOkNg($r[$s['wLd']] ?? '-') : '-' ?></td>
                    <td align="center"><?= $s['wSm'] !== '' ? renderOkNg($r[$s['wSm']] ?? '-') : '-' ?></td>
                    <?php if ($sIdx === 0): ?>
                        <td rowspan="4" align="center"><?= esc(hcFormatCheckedEmpId($r)) ?></td>
                        <td rowspan="4"><?= ($v = trim((string)($r['par003'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="18" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
