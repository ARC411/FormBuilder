<?php
/**
 * TABEL HISTORY - SL38-S-DB1 (SM-P1-002 Revisi 01)
 * PIN Die Bonding 1 Machine Start Up Check Sheet (Single Laser Ø 3.8)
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
$isExportMode = !empty($is_export) || (isset($_SERVER['REQUEST_URI']) && (stripos($_SERVER['REQUEST_URI'], 'exportPDF') !== false || stripos($_SERVER['REQUEST_URI'], 'exportExcel') !== false));
$rows = is_array($alldata ?? null) ? $alldata : [];
$lenData = count($rows);
$dataColsSpan = max(1, $lenData);
?>
<div class="table-responsive mt-3" id="sl38-s-db1">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1" data-cols-per-day="1">
        <thead align="center">
            <tr>
                <th colspan="<?= 4 + $dataColsSpan ?>" scope="col">
                    PIN DIE BONDING 1 MACHINE START UP CHECK SHEET (Single Laser Ø 3.8 - SM-P1-002 REV. 01)
                </th>
            </tr>
            <tr>
                <th scope="col" rowspan="2">No</th>
                <th colspan="2" rowspan="2" scope="col">Start Up Check Item</th>
                <th scope="col" rowspan="2">Standard</th>
                <th scope="col" colspan="<?= $dataColsSpan ?>">Day (Date/Month/Year)</th>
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
                <td rowspan="2">@ Pressure</td>
                <td>Air Pressure</td>
                <td>0.30 ~ 0.50 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par001'] ?? '', 0.30, 0.50, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>N2 Pressure</td>
                <td>0.14 ~ 0.16 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par002'] ?? '', 0.14, 0.16, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">2</td>
                <td rowspan="2">@ Vacuum Pressure</td>
                <td>D/B Collet</td>
                <td>-80.0 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par003'] ?? '', null, -80.0, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Middle Collet</td>
                <td>-80.0 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par004'] ?? '', null, -80.0, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">3</td>
                <td colspan="2">@ Collet Load</td>
                <td>0.8 ~ 1.2 N</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par005'] ?? '', 0.8, 1.2, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">4</td>
                <td colspan="2">@ Needle Push Up Level</td>
                <td>0.4 ~ 0.6 mm</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par006'] ?? '', 0.4, 0.6, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">5</td>
                <td colspan="3">* Pengecekan posisi die bonding (Check posisi die bonding pada monitor)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par007'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">6</td>
                <td colspan="3">* Needle and collet Check the shape and dirt (Bersihkan dengan Cotton Bud)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par008'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="3" align="center">7</td>
                <td rowspan="3">@ Collet down position</td>
                <td>Chip sheet</td>
                <td>-80 ~ -120 &mu;m</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par009'] ?? '', -120, -80, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Middle stage</td>
                <td>-80 ~ -120 &mu;m</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par010'] ?? '', -120, -80, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>D/B Stage</td>
                <td>-80 ~ -120 &mu;m</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par011'] ?? '', -120, -80, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">8</td>
                <td colspan="3">* Pengecekan kondisi collet guide (Check apakah collet guide goyang)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par012'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="3" align="center">9</td>
                <td rowspan="3">@ Dispenser indication</td>
                <td>Air Pressure</td>
                <td>0.05 ~ 0.30 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par013'] ?? '', 0.05, 0.30, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Dispense Time</td>
                <td>20 ~ 100 ms</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par014'] ?? '', 20, 100, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Vacuum Pressure</td>
                <td>-0.3 ~ -0.1 kPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par015'] ?? '', -0.3, -0.1, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">10</td>
                <td rowspan="2" colspan="2">* Check kondisi Ag Paste</td>
                <td>Posisi</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par016'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Quantity</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par017'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">11</td>
                <td colspan="3">* Cleaning Machine (Bersihkan mesin dan lingkungan sekitarnya dari debu dan kotoran)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par018'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">12</td>
                <td colspan="3">* Check the dropped material (Pengecekan apakah ada material yang jatuh seperti chip, stem, dll)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par019'] ?? '-') ?></td>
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
                    <td align="center"><?= ($v = trim((string)($rows[$i]['par020'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
        </tbody>
    </table>
</div>
