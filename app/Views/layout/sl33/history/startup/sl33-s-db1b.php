<?php
/**
 * TABEL HISTORY - SL33-S-DB1B (NS-D1-014 Revisi 01)
 * LD Die Bonding 1 Machine Start Up Check Sheet (Type : GH07P28F4C2) (Single Laser Ø 3.3)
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
<div class="table-responsive mt-3" id="sl33-s-db1b">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1" data-cols-per-day="1">
        <thead align="center">
            <tr>
                <th colspan="<?= 4 + $dataColsSpan ?>" scope="col">
                    LD DIE BONDING 1 MACHINE START UP CHECK SHEET (Type : GH07P28F4C2) (Single Laser Ø 3.3 - NS-D1-014 REV. 01)
                </th>
            </tr>
            <tr>
                <th scope="col" rowspan="2">No</th>
                <th colspan="2" rowspan="2" scope="col">Start up check item</th>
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
                <td align="center">1</td>
                <td colspan="2">@ Air Pressure 1</td>
                <td>0.05 - 0.25 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par001'] ?? '', 0.05, 0.25, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">2</td>
                <td colspan="2">@ Air Pressure 2</td>
                <td>0.30 - 0.50 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par002'] ?? '', 0.3, 0.5, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">3</td>
                <td colspan="2">@ Sic Sub Mount (SM) Vacum Pressure</td>
                <td>-80.0 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par003'] ?? '', null, -80, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">4</td>
                <td colspan="2">@ Middle Collet Vacum Pressure</td>
                <td>-80.0 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par004'] ?? '', null, -80, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">5</td>
                <td colspan="2">@ Die Bonding Collet Vacum Pressure</td>
                <td>-80.0 kPa atau kurang</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par005'] ?? '', null, -80, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">6</td>
                <td rowspan="2">@ LD collet Load</td>
                <td>CLX 2478 (p = 800 &mu;m)</td>
                <td>0.20 - 0.40 N</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par006'] ?? '', 0.2, 0.4, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>CLX 2878 (p = 1080 &mu;m)</td>
                <td>0.05 - 0.15 N</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par007'] ?? '', 0.05, 0.15, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">7</td>
                <td colspan="2">@ SM collet Load</td>
                <td>0.60 - 0.80 N</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par008'] ?? '', 0.6, 0.8, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">8</td>
                <td colspan="2">@ LD Needle Push Up Level</td>
                <td>0.20 - 0.60 mm</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par009'] ?? '', 0.2, 0.6, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">9</td>
                <td colspan="2">@ SM Needle Push Up Level</td>
                <td>0.20 - 0.60 mm</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par010'] ?? '', 0.2, 0.6, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">10</td>
                <td colspan="2">Posisi die bonding )*</td>
                <td>Lihat posisi die bonding pada monitor</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par011'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">11</td>
                <td colspan="2">Bersihkan collet, middle collet dan D/B stage )*</td>
                <td>Bersihkan menggunakan cotton bud kering</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par012'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">12</td>
                <td colspan="2">@ Idle temperature heater</td>
                <td>180 - 220 °C</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par013'] ?? '', 180, 220, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">13</td>
                <td rowspan="2" colspan="2">@ Setting temperature heater</td>
                <td>Step 1 : (295 - 335) °C</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par014'] ?? '', 295, 335, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Step 2 : 0 °C</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par015'] ?? '', -1, 1, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">14</td>
                <td rowspan="2" colspan="2">@ Rise Time heater</td>
                <td>Step 1 : 0.5 s (UP)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par016'] ?? '', 0, 1, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Step 2 : 0 s (UP)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par017'] ?? '', -1, 1, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">15</td>
                <td rowspan="2" colspan="2">@ Keep Time heater</td>
                <td>Step 1 : 2.0 s (HT)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par018'] ?? '', 1, 3, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Step 2 : 0 s (HT)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par019'] ?? '', -1, 1, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">16</td>
                <td colspan="2">@ Solid Point Heater</td>
                <td>Sama dengan idle temperature + 10 °C</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par020'] ?? '', 190, 230, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">17</td>
                <td colspan="2">@ Rise Point Heater</td>
                <td>Sama dengan Setting Temperature Step 1</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par021'] ?? '', 295, 335, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">18</td>
                <td colspan="2">@ Rising Detect</td>
                <td>2.5 s</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par022'] ?? '', 2, 3, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">19</td>
                <td colspan="2">Direction Ionizer Blower )*</td>
                <td>Arahkan Ionizer ke chip sheet dan check apakah Ionizer bekerja normal</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par023'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">20</td>
                <td colspan="2">Checking of the collet guide condition )*</td>
                <td>Pindahkan collet guide dari posisi atas ke bawah dan cek apakah collet guide goyang atau tidak</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par024'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td rowspan="7" align="center">21</td>
                <td colspan="2">@ Parameter setting value :</td>
                <td>-</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center">-</td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="2">a. No.42 Lower position time of collet BST part</td>
                <td>50</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par025'] ?? '', 45, 55, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="2">b. No.216 Auto start frequency of LD collet BST slow</td>
                <td>300</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par026'] ?? '', 280, 320, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="2">c. No. 217 Maximum frequency of LD collet BST slow</td>
                <td>300</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par027'] ?? '', 280, 320, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="2">d. No. 287 Waiting time of BST collet descent</td>
                <td>10</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par028'] ?? '', 8, 12, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="2">e. No.292 Waiting time of take out on take out PP BST</td>
                <td>1000</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par029'] ?? '', 900, 1100, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="2">f. No.293 On timing of heating</td>
                <td>0</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par030'] ?? '', -1, 1, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">22</td>
                <td colspan="2">Nitrogen flow</td>
                <td>5 - 6 &#8467; / min</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par031'] ?? '', 5, 6, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="4"><strong>Operator name</strong></td>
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
                    <td align="center"><?= ($v = trim((string)($rows[$i]['par032'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
        </tbody>
    </table>
</div>
