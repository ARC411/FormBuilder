<?php
/**
 * TABEL HISTORY - SL38-S-LDSM (SM-LM-002 Revisi 02)
 * LDSM Machine Start Up Check Sheet (Single Laser Ø 3.8, Ø 5.6, Ø 9.0)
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
<div class="table-responsive mt-3" id="sl38-s-ldsm">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1" data-cols-per-day="1">
        <thead align="center">
            <tr>
                <th colspan="<?= 4 + $dataColsSpan ?>" scope="col">
                    LDSM MACHINE START UP CHECK SHEET (Single Laser Ø 3.8, Ø 5.6, Ø 9.0 - SM-LM-002 REV. 02)
                </th>
            </tr>
            <tr>
                <th scope="col" rowspan="2">No</th>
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
                <td rowspan="3" align="center">1</td>
                <td rowspan="2">@ Air Pressure</td>
                <td>Drive Air</td>
                <td rowspan="2">0.4 ~ 0.6 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par001'] ?? '', 0.4, 0.6, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Blow Air</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par002'] ?? '', 0.4, 0.6, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="2">N2 Pressure</td>
                <td>0.20 ~ 0.30 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par003'] ?? '', 0.20, 0.30, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="12" align="center">2</td>
                <td rowspan="3">@ Vacuum Source Pressure</td>
                <td>Source Vacuum 1</td>
                <td>-70 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par004'] ?? '', null, -70, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Source Vacuum 2</td>
                <td rowspan="2">-80 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par005'] ?? '', null, -80, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Source Vacuum 3</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par006'] ?? '', null, -80, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="9">@ Vacuum Pressure</td>
                <td>Stem Loader PP1</td>
                <td rowspan="3">-70 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par007'] ?? '', null, -70, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Stem Loader PP2</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par008'] ?? '', null, -70, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Stem Loader PP3</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par009'] ?? '', null, -70, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Submount Chip Ring</td>
                <td rowspan="2">-50 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par010'] ?? '', null, -50, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Laser Chip Push-Up Ring</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par011'] ?? '', null, -50, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Stem Unloader PP1</td>
                <td rowspan="3">-70 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par012'] ?? '', null, -70, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Stem Unloader PP2</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par013'] ?? '', null, -70, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Stem Unloader PP3</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par014'] ?? '', null, -70, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>SM Loader PP</td>
                <td>-80 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par015'] ?? '', null, -80, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="4" align="center">3</td>
                <td rowspan="4">@ Collet Load</td>
                <td>LD Pick Up Collet</td>
                <td rowspan="2">0.2 ~ 0.4 N</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par016'] ?? '', 0.2, 0.4, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>LD DB Collet</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par017'] ?? '', 0.2, 0.4, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>SM Pick Up Collet</td>
                <td rowspan="2">0.6 ~ 0.8 N</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par018'] ?? '', 0.6, 0.8, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>SM DB Collet</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par019'] ?? '', 0.6, 0.8, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">4</td>
                <td rowspan="2">@ Needle Push Up Level</td>
                <td>LD</td>
                <td rowspan="2">0.2 ~ 0.6 mm</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par020'] ?? '', 0.2, 0.6, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>SM</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= hcFormatNumberCell($rows[$i]['par021'] ?? '', 0.2, 0.6, $isExportMode) ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">5</td>
                <td>* Cleaning</td>
                <td>LD collet, SM collet, Stem collet &amp; stage</td>
                <td>Bersihkan dengan cotton bud &amp; alkohol</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= renderOkNg($rows[$i]['par022'] ?? '-') ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">6</td>
                <td colspan="2">* Check the collet guide</td>
                <td>Check apakah collet guide smooth &amp; stabil</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= renderOkNg($rows[$i]['par023'] ?? '-') ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">7</td>
                <td rowspan="2" colspan="2">* Check arah Ion Blower Fan</td>
                <td>Posisi blower</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= renderOkNg($rows[$i]['par024'] ?? '-') ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Putaran blower</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= renderOkNg($rows[$i]['par025'] ?? '-') ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">8</td>
                <td colspan="2">* Check die bonding position</td>
                <td>Periksa posisi die bonding dengan melihat monitor</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= renderOkNg($rows[$i]['par026'] ?? '-') ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">9</td>
                <td colspan="2">* Check the electromagnetic lock</td>
                <td>Periksa the lock "ON" pada saat pengoperasian auto</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= renderOkNg($rows[$i]['par027'] ?? '-') ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">10</td>
                <td colspan="2">* Cleaning Machine</td>
                <td>Bersihkan mesin &amp; sekitarnya dari debu/kotoran</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= renderOkNg($rows[$i]['par028'] ?? '-') ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">11</td>
                <td colspan="2">* Check the die bonding setting</td>
                <td>Periksa pengaturan heater &amp; parameter sudah benar</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= renderOkNg($rows[$i]['par029'] ?? '-') ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">12</td>
                <td rowspan="2">@ N2 (Nitrogen)</td>
                <td>Bonding Stage F</td>
                <td rowspan="2">3 L/min</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= ($v = trim((string)($rows[$i]['par031'] ?? ''))) !== '' ? esc($v) : '-' ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Bonding Stage B</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= ($v = trim((string)($rows[$i]['par032'] ?? ''))) !== '' ? esc($v) : '-' ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">13</td>
                <td colspan="2">* Check penutup mesin</td>
                <td>Pastikan penutup mesin sudah benar</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= renderOkNg($rows[$i]['par033'] ?? '-') ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">14</td>
                <td colspan="2">* Check collet condition</td>
                <td>Visual LD &amp; SM collet (no foreign object/chipping/tersumbat)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= renderOkNg($rows[$i]['par034'] ?? '-') ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">15</td>
                <td colspan="3">Device (SL 3.8 / SL 5.6 / SL 9.0)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= ($v = trim((string)($rows[$i]['par035'] ?? ''))) !== '' ? esc($v) : '-' ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">16</td>
                <td colspan="3">* Model</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?><td align="center"><?= ($v = trim((string)($rows[$i]['par036'] ?? ''))) !== '' ? esc($v) : '-' ?></td><?php endfor; else: ?><td align="center">-</td><?php endif; ?>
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
                    <td align="center"><?= ($v = trim((string)($rows[$i]['par030'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
        </tbody>
    </table>
</div>
