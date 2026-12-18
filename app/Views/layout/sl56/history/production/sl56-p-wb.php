<?php
/**
 * TABEL HISTORY - SL56-P-WB (SL-WB-001 Revisi 08)
 * Production Control Sheet Wire Bonding (Single Laser Ø 5.6)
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
$rows = is_array($alldata ?? null) ? $alldata : [];
?>
<div class="table-responsive w-auto mt-3" id="sl56-p-wb">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="37" scope="col">
                    PRODUCTION CONTROL SHEET WIRE BONDING (Single Laser Ø 5.6 - SL-WB-001 REV. 08)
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
                <th rowspan="4">Gold Wire Lot No.</th>
                <th rowspan="4">Assy. Lot No.</th>
                <th colspan="4" rowspan="2" scope="col">Quantity</th>
                <th colspan="2" rowspan="2" scope="col">Time</th>
                <th colspan="3" rowspan="2" scope="col">Foregoing Inspection (40 pcs/lot)</th>
                <th colspan="16" scope="col">Lakukan wire pull test 2pcs/shift*</th>
                <th rowspan="4">Checked By<br>Foreman</th>
            </tr>
            <tr>
                <th scope="col" colspan="8">Sample 1</th>
                <th scope="col" colspan="8">Sample 2</th>
            </tr>
            <tr>
                <th rowspan="2">Input</th>
                <th rowspan="2">Output</th>
                <th rowspan="2">NG</th>
                <th rowspan="2">Yield</th>
                <th rowspan="2">In</th>
                <th rowspan="2">Out</th>
                <th rowspan="2">Ball Pos.</th>
                <th rowspan="2">Ball Size</th>
                <th rowspan="2">Loop Shape</th>
                <th scope="col" colspan="2">MS 1</th>
                <th scope="col" colspan="2">MS 2</th>
                <th scope="col" colspan="2">LD</th>
                <th scope="col" colspan="2">PD</th>
                <th scope="col" colspan="2">MS 1</th>
                <th scope="col" colspan="2">MS 2</th>
                <th scope="col" colspan="2">LD</th>
                <th scope="col" colspan="2">PD</th>
            </tr>
            <tr>
                <?php for ($k = 0; $k < 8; $k++): ?>
                <th scope="col">Val</th>
                <th scope="col">Pos</th>
                <?php endfor; ?>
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
                <td align="center"><?= esc($opStart) ?></td>
                <td align="center"><?= esc($sgStart) ?></td>
                <td align="center"><?= esc($opFin) ?></td>
                <td align="center"><?= esc($sgFin) ?></td>
                <td align="center"><?= esc((string)($c['machno'] ?? '-')) ?></td>
                <td align="center"><?= esc((string)($c['model'] ?? '-')) ?></td>
                <td align="center"><?= esc((string)($c['lotno'] ?? '-')) ?></td>
                <td align="center"><?= esc($dateStr) ?></td>
                <td align="center"><?= ($v = trim((string)($c['par002'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par003'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par013'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par014'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par015'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par016'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= esc($timeIn) ?></td>
                <td align="center"><?= esc($timeOut) ?></td>
                <td align="center"><?= renderOkNg($c['par035'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par036'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par037'] ?? '-') ?></td>
                <td align="center"><?= ($v = trim((string)($c['par017'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par004'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par018'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par005'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par019'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par006'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par020'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par007'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par021'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par038'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par022'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par039'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par023'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par040'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par024'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par041'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= esc(hcFormatCheckedEmpId($c)) ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="37" class="text-center text-muted">Belum ada data history.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
