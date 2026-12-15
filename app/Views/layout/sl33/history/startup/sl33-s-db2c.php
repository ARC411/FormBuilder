<?php
/**
 * TABEL HISTORY - SL33-S-DB2C (NS-D2-016 Revisi 06)
 * LD Die Bonding 2 for High Speed Auto Machine Start Up Check Sheet (Single Laser Ø 3.3)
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
if (!function_exists('hcFormatDualCell')) {
    function hcFormatDualCell($raw, $min1, $max1, $min2 = null, $max2 = null, bool $isExport = false): string {
        $s = trim((string)$raw);
        if ($s === '' || $s === '-') return '-';
        $num = str_replace(',', '.', $s);
        if (!$isExport && is_numeric($num)) {
            $f = (float)$num;
            $ok1 = ($min1 === null || $f >= $min1) && ($max1 === null || $f <= $max1);
            $hasR2 = ($min2 !== null || $max2 !== null);
            $ok2 = $hasR2 && ($min2 === null || $f >= $min2) && ($max2 === null || $f <= $max2);
            if (!$ok1 && !$ok2) {
                return '<span style="color: #dc3545; font-weight: bold;">' . esc($s) . '</span>';
            }
        }
        return esc($s);
    }
}

$isExportMode = !empty($is_export) || (isset($_SERVER['REQUEST_URI']) && (stripos($_SERVER['REQUEST_URI'], 'exportPDF') !== false || stripos($_SERVER['REQUEST_URI'], 'exportExcel') !== false));
$rows = is_array($alldata ?? null) ? $alldata : [];
$lenData = count($rows);
$dataColsSpan = max(1, $lenData);
?>
<div class="table-responsive mt-3" id="sl33-s-db2c">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1" data-cols-per-day="1">
        <thead align="center">
            <tr>
                <th colspan="<?= 4 + $dataColsSpan ?>" scope="col">
                    LD DIE BONDING 2 FOR HIGH SPEED AUTO MACHINE START UP CHECK SHEET (Single Laser Ø 3.3 - NS-D2-016 REV. 06)
                </th>
            </tr>
            <tr>
                <th scope="col" rowspan="2">No.</th>
                <th colspan="2" rowspan="2" scope="col">Start Up Check Item</th>
                <th scope="col" rowspan="2">Standard</th>
                <th scope="col" colspan="<?= $dataColsSpan ?>">Hasil Start Up Check</th>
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
                <td rowspan="2" align="center">1</td>
                <td rowspan="2">@ Air Pressure</td>
                <td>Transfer</td>
                <td>0.4 ~ 0.49 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par001'] ?? '', 0.4, 0.49, null, null, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>CTBU</td>
                <td>0.08 ~ 0.12 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par002'] ?? '', 0.08, 0.12, null, null, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td rowspan="2" align="center">2</td>
                <td rowspan="2">@ Vacuum level</td>
                <td>Stem transfer</td>
                <td>-80 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par003'] ?? '', null, -80, null, null, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>CTBU</td>
                <td>-90 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par004'] ?? '', null, -90, null, null, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td rowspan="3" align="center">3</td>
                <td rowspan="3">@ Collet Vacum Level</td>
                <td>A collet</td>
                <td>-80 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par005'] ?? '', null, -80, null, null, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>B collet</td>
                <td>-80 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par006'] ?? '', null, -80, null, null, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Middle stage</td>
                <td>-80 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par007'] ?? '', null, -80, null, null, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td rowspan="3" align="center">4</td>
                <td rowspan="3" colspan="2">* Collet Cleaning</td>
                <td>Collet A</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par008'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Collet B</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par009'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Middle Collet</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par010'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td align="center">5</td>
                <td colspan="2">* Cek kondisi collet guide</td>
                <td>Cek kondisi collet guide goyang atau tidak</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par011'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td rowspan="2" align="center">6</td>
                <td rowspan="2" colspan="2">@ Collet Load</td>
                <td>Collet A : 0.49 ~ 0.88 N (49~88 gr)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par012'] ?? '', 0.49, 0.88, 49, 88, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Collet B : 0.69 ~ 1.47 N (69~147 gr)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par013'] ?? '', 0.69, 1.47, 69, 147, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td align="center">7</td>
                <td colspan="2">@ Needle Push Up Level</td>
                <td>0.20 ~ 0.60 mm / 0.40 ~ 0.80 mm</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par014'] ?? '', 0.2, 0.6, 0.4, 0.8, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td align="center">8</td>
                <td colspan="2">* Cek posisi die bonding pada monitor</td>
                <td>Pergeseran LD maksimal 2 mm dari cursor</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par015'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td rowspan="6" align="center">9</td>
                <td rowspan="6">Ag Paste Dispenser</td>
                <td rowspan="3">Digital</td>
                <td>@ Air Pressure : 0.005 ~ 0.1 MPa (5 ~ 100 kPa)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par016'] ?? '', 0.005, 0.1, 5, 100, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>@ Dispense Time : 5 ~ 100 ms (0.005 ~ 0.100 s)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par017'] ?? '', 5, 100, 0.005, 0.1, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>@ Suction force : -0.4 ~ 0 kPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par018'] ?? '', -0.4, 0, null, null, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="3">Analog</td>
                <td>@ Air Pressure : 0.01 ~ 0.10 MPa (10 ~ 100 kPa)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par019'] ?? '', 0.01, 0.1, 10, 100, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>@ Dispense Time : 10 ~ 100 ms (0.010 ~ 0.100 s)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par020'] ?? '', 10, 100, 0.01, 0.1, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>* Suction force : kurang dari 1/6 dari posisi closed (putaran berlawanan arah jarum jam)*</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par021'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td rowspan="2" align="center">10</td>
                <td rowspan="2" colspan="2">Ag Paste Condition</td>
                <td>* Posisi</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par022'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>@ Quantity</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= ($v = trim((string)($rows[$i]['par023'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td rowspan="2" align="center">11</td>
                <td rowspan="2" colspan="2">* Direction Ion Blower Fan</td>
                <td>Posisi blower</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par024'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Putaran blower</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par025'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td align="center">12</td>
                <td colspan="2">* Cek Stem Nozzle Condition</td>
                <td>Tidak ada gompal atau crack pada stem nozzle</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par026'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td rowspan="3" align="center">13</td>
                <td rowspan="3">@ Bonding Offset Parameter</td>
                <td>X</td>
                <td>-20 ~ 20 (65516 ~ 65556)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par027'] ?? '', -20, 20, 65516, 65556, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Y</td>
                <td>-20 ~ 20 (65516 ~ 65556)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par028'] ?? '', -20, 20, 65516, 65556, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>&theta;</td>
                <td>-20 ~ 20 (65516 ~ 65556)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatDualCell($rows[$i]['par029'] ?? '', -20, 20, 65516, 65556, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td align="center">14</td>
                <td colspan="2">* Cleaning Machine</td>
                <td>Bersihkan mesin dan lingkungan sekitarnya dari debu dan kotoran</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par030'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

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
                    <td align="center"><?= ($v = trim((string)($rows[$i]['par031'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
        </tbody>
    </table>
</div>
