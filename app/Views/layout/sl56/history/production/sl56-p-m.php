<?php
/**
 * TABEL HISTORY - SL56-P-M (SL-MK-001 Revisi 02)
 * Production Control Sheet Marking (Single Laser Ø 5.6)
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
<div class="table-responsive w-auto mt-3" id="sl56-p-m">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="27" scope="col">
                    PRODUCTION CONTROL SHEET MARKING (Single Laser Ø 5.6 - SL-MK-001 REV. 02)
                </th>
            </tr>
            <tr>
                <th rowspan="3">No.</th>
                <th rowspan="3">Date (dd/mm/yyyy)</th>
                <th rowspan="3">Operator Start</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Operator Finish</th>
                <th rowspan="3">Shift/Group</th>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Model Name</th>
                <th rowspan="3">Lot No.</th>
                <th colspan="3" scope="col">Quantity</th>
                <th colspan="2" scope="col">Time</th>
                <th colspan="3" scope="col">Marking Item</th>
                <th colspan="4" scope="col">Foregoing Inspection 1</th>
                <th colspan="4" scope="col">Sampling Inspection 1</th>
                <th rowspan="3">Checked By<br>Foreman</th>
                <th rowspan="3">Note</th>
            </tr>
            <tr>
                <th rowspan="2">Input</th>
                <th rowspan="2">Output</th>
                <th rowspan="2">Reject</th>
                <th rowspan="2">In</th>
                <th rowspan="2">Out</th>
                <th rowspan="2">Year &amp; Month</th>
                <th rowspan="2">Date</th>
                <th rowspan="2">Model Code</th>
                <th colspan="4">Visual (karakter marking) 5 pcs/lot</th>
                <th colspan="4">Visual (karakter marking) 20 pcs/tray</th>
            </tr>
            <tr>
                <th>Pecah</th>
                <th>Tipis &amp; Pecah</th>
                <th>Bentuk huruf</th>
                <th>Others</th>
                <th>Pecah</th>
                <th>Tipis &amp; Pecah</th>
                <th>Bentuk huruf</th>
                <th>Others</th>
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
                    $mkYm    = trim((string)($c['par004'] ?? ''));
                    $mkDate  = trim((string)($c['par005'] ?? ''));
                    $mkCode  = trim((string)($c['par002'] ?? ''));
                    $noteStr = trim((string)($c['par027'] ?? ''));
                    if ($noteStr === '') $noteStr = trim((string)($c['par003'] ?? ''));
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
                <td align="center"><?= ($v = trim((string)($c['par013'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par014'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par015'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= esc($timeIn) ?></td>
                <td align="center"><?= esc($timeOut) ?></td>
                <td align="center"><?= $mkYm !== '' ? esc($mkYm) : '-' ?></td>
                <td align="center"><?= $mkDate !== '' ? esc($mkDate) : '-' ?></td>
                <td align="center"><?= $mkCode !== '' ? esc($mkCode) : '-' ?></td>
                <td align="center"><?= renderOkNg($c['par036'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par037'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par038'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par039'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par040'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par041'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par042'] ?? '-') ?></td>
                <td align="center"><?= renderOkNg($c['par043'] ?? '-') ?></td>
                <td align="center"><?= esc(hcFormatCheckedEmpId($c)) ?></td>
                <td><?= $noteStr !== '' ? esc($noteStr) : '-' ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="27" class="text-center text-muted">Belum ada data history.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
