<?php
/**
 * TABEL HISTORY - SL38-S-WB (SM-WB-002 Revisi 01)
 * Wire Bond Machine Start Up Check Sheet (KAIJO MACHINE FB-910 LDW) — Single Laser Ø 3.8
 * Format 1 kolom/hari agar kompatibel penuh dengan PdfGenerator & ExcelGenerator (7 hari/halaman).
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
if (!function_exists('hcFormatPairCell')) {
    function hcFormatPairCell($r1, $min1, $max1, $r2, $min2, $max2, bool $isExport = false): string {
        $s1 = trim((string)$r1);
        $s2 = trim((string)$r2);
        if (($s1 === '' || $s1 === '-') && ($s2 === '' || $s2 === '-')) return '-';
        $p1 = ($s1 !== '' && $s1 !== '-') ? hcFormatNumberCell($s1, $min1, $max1, $isExport) : '-';
        if ($s2 === '' || $s2 === '-') return $p1;
        $p2 = hcFormatNumberCell($s2, $min2, $max2, $isExport);
        return $p1 . ' / ' . $p2;
    }
}

$isExportMode = !empty($is_export) || (isset($_SERVER['REQUEST_URI']) && (stripos($_SERVER['REQUEST_URI'], 'exportPDF') !== false || stripos($_SERVER['REQUEST_URI'], 'exportExcel') !== false));
$rows = is_array($alldata ?? null) ? $alldata : [];
$lenData = count($rows);
$dataColsSpan = max(1, $lenData);

$bondMatrix = [
    ['param' => 'SEARCH HEIGHT',        'wire' => 'LD (1st/2nd)', 'c1' => 'par018', 'mn1' => 200, 'mx1' => 500, 'c2' => 'par021', 'mn2' => 250, 'mx2' => 550],
    ['param' => 'SEARCH HEIGHT',        'wire' => 'MS (1st/2nd)', 'c1' => 'par019', 'mn1' => 200, 'mx1' => 500, 'c2' => 'par022', 'mn2' => 250, 'mx2' => 550],
    ['param' => 'SEARCH HEIGHT',        'wire' => 'PD (1st/2nd)', 'c1' => 'par020', 'mn1' => 200, 'mx1' => 500, 'c2' => 'par023', 'mn2' => 250, 'mx2' => 550],
    ['param' => 'SEARCH SPEED / LEVEL', 'wire' => 'LD (1st/2nd)', 'c1' => 'par024', 'mn1' => 1,   'mx1' => 6,   'c2' => 'par027', 'mn2' => 1,   'mx2' => 6],
    ['param' => 'SEARCH SPEED / LEVEL', 'wire' => 'MS (1st/2nd)', 'c1' => 'par025', 'mn1' => 1,   'mx1' => 6,   'c2' => 'par028', 'mn2' => 1,   'mx2' => 6],
    ['param' => 'SEARCH SPEED / LEVEL', 'wire' => 'PD (1st/2nd)', 'c1' => 'par026', 'mn1' => 1,   'mx1' => 6,   'c2' => 'par029', 'mn2' => 1,   'mx2' => 6],
    ['param' => 'POWER',                'wire' => 'LD (1st/2nd)', 'c1' => 'par008', 'mn1' => 20,  'mx1' => 30,  'c2' => 'par030', 'mn2' => 30,  'mx2' => 40],
    ['param' => 'POWER',                'wire' => 'MS (1st/2nd)', 'c1' => 'par009', 'mn1' => 20,  'mx1' => 30,  'c2' => 'par031', 'mn2' => 30,  'mx2' => 40],
    ['param' => 'POWER',                'wire' => 'PD (1st/2nd)', 'c1' => 'par010', 'mn1' => 25,  'mx1' => 35,  'c2' => 'par032', 'mn2' => 30,  'mx2' => 40],
    ['param' => 'TIME (ms)',            'wire' => 'LD (1st/2nd)', 'c1' => 'par011', 'mn1' => 10,  'mx1' => 20,  'c2' => 'par033', 'mn2' => 15,  'mx2' => 25],
    ['param' => 'TIME (ms)',            'wire' => 'MS (1st/2nd)', 'c1' => 'par012', 'mn1' => 10,  'mx1' => 20,  'c2' => 'par034', 'mn2' => 15,  'mx2' => 25],
    ['param' => 'TIME (ms)',            'wire' => 'PD (1st/2nd)', 'c1' => 'par013', 'mn1' => 10,  'mx1' => 20,  'c2' => 'par035', 'mn2' => 15,  'mx2' => 25],
    ['param' => 'PRESS (g)',            'wire' => 'LD (1st/2nd)', 'c1' => 'par014', 'mn1' => 20,  'mx1' => 35,  'c2' => 'par036', 'mn2' => 65,  'mx2' => 75],
    ['param' => 'PRESS (g)',            'wire' => 'MS (1st/2nd)', 'c1' => 'par015', 'mn1' => 20,  'mx1' => 35,  'c2' => 'par037', 'mn2' => 65,  'mx2' => 75],
    ['param' => 'PRESS (g)',            'wire' => 'PD (1st/2nd)', 'c1' => 'par016', 'mn1' => 20,  'mx1' => 35,  'c2' => 'par038', 'mn2' => 65,  'mx2' => 75],
];
?>
<div class="table-responsive mt-3" id="sl38-s-wb">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1" data-cols-per-day="1">
        <thead align="center">
            <tr>
                <th colspan="<?= 4 + $dataColsSpan ?>" scope="col">
                    WIRE BOND MACHINE START UP CHECK SHEET — KAIJO MACHINE FB-910 LDW (Single Laser Ø 3.8 - SM-WB-002 REV. 01)
                </th>
            </tr>
            <tr>
                <th scope="col" rowspan="2">No</th>
                <th scope="col" rowspan="2">Start Up Check Item</th>
                <th colspan="2" rowspan="2" scope="col">Standard</th>
                <th scope="col" colspan="<?= $dataColsSpan ?>">Hasil Start Up</th>
            </tr>
            <tr>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td><?= function_exists('getRecordWorkDate') ? getRecordWorkDate($rows[$i], 'd/m/Y') : (!empty($rows[$i]['created_at']) ? date('d/m/Y', strtotime((string)$rows[$i]['created_at'])) : '-') ?></td>
                <?php endfor; else: ?>
                    <td>-</td>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td align="center">1</td>
                <td>Cleaning of the wire course<br>(Membersihkan rute gold wire)</td>
                <td colspan="2">Lap &amp; bersihkan wire guide dan ring guide dengan bemcot beralkohol</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par001'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">2</td>
                <td>@ Confirm vacuum pressure gauge</td>
                <td colspan="2">-40 kPa or less</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par002'] ?? '', null, -40, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">3</td>
                <td>@ Confirm air pressure gauge</td>
                <td colspan="2">0.29 ~ 0.59 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par003'] ?? '', 0.29, 0.59, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">4</td>
                <td>@ Confirm of air tension</td>
                <td colspan="2">3.0 &plusmn; 0.5 l/min</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par004'] ?? '', 2.5, 3.5, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">5</td>
                <td>@ Confirm of wireFeed</td>
                <td colspan="2">20.0 &plusmn; 0.5 l/min</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par005'] ?? '', 19.5, 20.5, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">6</td>
                <td>@ Capillary usage count</td>
                <td colspan="2">100.000 wire / 200.000 point</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= ($v = trim((string)($rows[$i]['par006'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">7</td>
                <td>@ Confirm of heater temperature</td>
                <td colspan="2">200 ~ 220&deg;C</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par007'] ?? '', 200, 220, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <?php foreach ($bondMatrix as $idx => $bm): ?>
            <tr>
                <?php if ($idx === 0): ?>
                    <td rowspan="15" align="center">8</td>
                    <td rowspan="15">@ Checking of bonding parameter<br>(Memeriksa parameter bonding)<br>WI O-W-SLWB-005-xx</td>
                <?php endif; ?>
                <?php if ($idx % 3 === 0): ?>
                    <td rowspan="3" align="center"><?= esc($bm['param']) ?></td>
                <?php endif; ?>
                <td align="center"><?= esc($bm['wire']) ?></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatPairCell($rows[$i][$bm['c1']] ?? '', $bm['mn1'], $bm['mx1'], $rows[$i][$bm['c2']] ?? '', $bm['mn2'], $bm['mx2'], $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <?php endforeach; ?>

            <tr>
                <td colspan="4"><strong>Operator</strong></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= esc(hcResolveEmpId(!empty($rows[$i]['empid']) && $rows[$i]['empid'] !== '-' ? $rows[$i]['empid'] : ($rows[$i]['name'] ?? '-'))) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="4"><strong>Checked</strong></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= esc(hcFormatCheckedEmpId($rows[$i] ?? null)) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="4"><strong>Note</strong></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= ($v = trim((string)($rows[$i]['par017'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
        </tbody>
    </table>
</div>
