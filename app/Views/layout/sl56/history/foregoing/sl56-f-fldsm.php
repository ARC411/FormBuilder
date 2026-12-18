<?php
/**
 * TABEL HISTORY - SL56-F-FLDSM (SL-LM-001 Hal. 2 Revisi 12)
 * Foregoing Inspection Control Sheet LDSM Machine (Single Laser Ø 5.6)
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

$rawRows = is_array($alldata ?? null) ? $alldata : [];
$groupedLots = [];
$idxMap = [];
foreach ($rawRows as $r) {
    $numKey = isset($r['number']) && $r['number'] !== '' ? (string)$r['number'] : ('row_' . count($groupedLots));
    $bNo = (int)($r['par000'] ?? 1);
    if ($bNo < 1 || $bNo > 4) $bNo = 1;
    if (!isset($idxMap[$numKey])) {
        $idxMap[$numKey] = count($groupedLots);
        $groupedLots[] = [1 => null, 2 => null, 3 => null, 4 => null];
    }
    $gIdx = $idxMap[$numKey];
    if ($groupedLots[$gIdx][$bNo] === null) {
        $groupedLots[$gIdx][$bNo] = $r;
    } else {
        for ($k = 1; $k <= 4; $k++) {
            if ($groupedLots[$gIdx][$k] === null) {
                $groupedLots[$gIdx][$k] = $r;
                break;
            }
        }
    }
}
$sampleLabels = [1 => 'Front 1', 2 => 'Front 2', 3 => 'Back 1', 4 => 'Back 2'];
?>
<div class="table-responsive mt-3" id="sl56-f-fldsm">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="4">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="18" scope="col">
                    FOREGOING INSPECTION CONTROL SHEET LDSM MACHINE (Single Laser Ø 5.6 - SL-LM-001 REV. 12)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No.</th>
                <th rowspan="3">Model Name</th>
                <th rowspan="3">Lot No.</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Operator</th>
                <th rowspan="3">Date</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">SM Chip Lot no.</th>
                <th colspan="6">Die Bonding Strength*</th>
                <th colspan="2">Wettability area &ge; 90% *</th>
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
                <th>Remain % LD</th>
                <th>Judge</th>
                <th>Result</th>
                <th>Judge</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($groupedLots) > 0): ?>
                <?php foreach ($groupedLots as $lotIdx => $blk):
                    $rHead = $blk[1] ?? $blk[2] ?? $blk[3] ?? $blk[4] ?? [];
                    $opId = hcResolveEmpId(!empty($rHead['empid']) && $rHead['empid'] !== '-' ? $rHead['empid'] : ($rHead['name'] ?? '-'));
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($rHead, 'd/m/Y')
                        : (!empty($rHead['created_at']) && $rHead['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$rHead['created_at'])) : '-');
                    $sgStr = (!empty($rHead['shift']) && $rHead['shift'] !== '-') ? ($rHead['shift'] . ' / ' . ($rHead['group'] ?? '-')) : '-';
                    $remarkStr = trim((string)($rHead['par003'] ?? ''));
                ?>
                <?php for ($k = 1; $k <= 4; $k++):
                    $rk = $blk[$k] ?? [];
                    $smLot = trim((string)($rk['par002'] ?? ''));
                    $smWettRaw = trim((string)($rk['par039'] ?? ''));
                    $smWettDisp = ($smWettRaw !== '' && $smWettRaw !== '0') ? renderOkNg($smWettRaw) : '-';
                ?>
                <tr>
                    <?php if ($k === 1): ?>
                    <td rowspan="4" align="center"><?= $lotIdx + 1 ?></td>
                    <td rowspan="4" align="center"><?= esc((string)($rHead['model'] ?? '-')) ?></td>
                    <td rowspan="4" align="center"><?= esc((string)($rHead['lotno'] ?? '-')) ?></td>
                    <td rowspan="4" align="center"><?= esc((string)($rHead['machno'] ?? '-')) ?></td>
                    <td rowspan="4" align="center"><?= esc($opId) ?></td>
                    <td rowspan="4" align="center"><?= esc($dateStr) ?></td>
                    <td rowspan="4" align="center"><?= esc($sgStr) ?></td>
                    <?php endif; ?>
                    <td align="center"><?= $smLot !== '' ? esc($smLot) : '-' ?></td>
                    <td align="center"><b><?= esc($sampleLabels[$k]) ?></b></td>
                    <td align="center"><?= ($v = trim((string)($rk['par024'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= ($v = trim((string)($rk['par025'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= renderOkNg($rk['par037'] ?? '-') ?></td>
                    <td align="center"><?= ($v = trim((string)($rk['par026'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <td align="center"><?= renderOkNg($rk['par038'] ?? '-') ?></td>
                    <td align="center"><?= renderOkNg($rk['par041'] ?? '-') ?></td>
                    <td align="center"><?= $smWettDisp ?></td>
                    <?php if ($k === 1): ?>
                    <td rowspan="4" align="center"><?= esc(hcFormatCheckedEmpId($rHead)) ?></td>
                    <td rowspan="4"><?= $remarkStr !== '' ? esc($remarkStr) : '-' ?></td>
                    <?php endif; ?>
                </tr>
                <?php endfor; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="18" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
