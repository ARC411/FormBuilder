<?php
/**
 * TABEL HISTORY - SL33-S-WB (NS-WB-007 Revisi 03)
 * Wire Bond Machine Start Up Check Sheet (Shibaura Type HN-942) (Single Laser Ø 3.3)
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
// Deteksi record lama (format Rev 00 sebelum ekspansi parameter Rev 03)
$isLegacyWb = [];
for ($i = 0; $i < $lenData; $i++) {
    $r = $rows[$i];
    $hasNewFields = false;
    for ($p = 9; $p <= 36; $p++) {
        $pk = 'par' . str_pad((string)$p, 3, '0', STR_PAD_LEFT);
        if (trim((string)($r[$pk] ?? '')) !== '') { $hasNewFields = true; break; }
    }
    $p5u = strtoupper(trim((string)($r['par005'] ?? '')));
    $p7u = strtoupper(trim((string)($r['par007'] ?? '')));
    $isLegacyWb[$i] = !$hasNewFields && (
        in_array($p5u, ['OK','NG','V','X','-'], true) ||
        in_array($p7u, ['OK','NG','V','X','-'], true) ||
        (is_numeric((string)($r['par004'] ?? '')) && (float)$r['par004'] < 2)
    );
}

$bondRows = [
    ['param' => 'SEARCH HEIGHT', 'wire' => 'GND Wire',    'col' => 'par006'],
    ['param' => 'SEARCH HEIGHT', 'wire' => 'LD Wire',     'col' => 'par007'],
    ['param' => 'SEARCH HEIGHT', 'wire' => 'SM/Sub Wire', 'col' => 'par008'],
    ['param' => 'SEARCH HEIGHT', 'wire' => 'PD',          'col' => 'par009'],
    ['param' => 'SEARCH HEIGHT', 'wire' => '2nd Ball',    'col' => 'par010'],
    ['param' => 'SEARCH LEVEL',  'wire' => 'GND Wire',    'col' => 'par011'],
    ['param' => 'SEARCH LEVEL',  'wire' => 'LD Wire',     'col' => 'par012'],
    ['param' => 'SEARCH LEVEL',  'wire' => 'SM/Sub Wire', 'col' => 'par013'],
    ['param' => 'SEARCH LEVEL',  'wire' => 'PD',          'col' => 'par014'],
    ['param' => 'SEARCH LEVEL',  'wire' => '2nd Ball',    'col' => 'par015'],
    ['param' => 'POWER',         'wire' => 'GND Wire',    'col' => 'par016'],
    ['param' => 'POWER',         'wire' => 'LD Wire',     'col' => 'par017'],
    ['param' => 'POWER',         'wire' => 'SM/Sub Wire', 'col' => 'par018'],
    ['param' => 'POWER',         'wire' => 'PD',          'col' => 'par019'],
    ['param' => 'POWER',         'wire' => '2nd Ball',    'col' => 'par020'],
    ['param' => 'TIME',          'wire' => 'GND Wire',    'col' => 'par021'],
    ['param' => 'TIME',          'wire' => 'LD Wire',     'col' => 'par022'],
    ['param' => 'TIME',          'wire' => 'SM/Sub Wire', 'col' => 'par023'],
    ['param' => 'TIME',          'wire' => 'PD',          'col' => 'par024'],
    ['param' => 'TIME',          'wire' => '2nd Ball',    'col' => 'par025'],
    ['param' => 'FORCE',         'wire' => 'GND Wire',    'col' => 'par026'],
    ['param' => 'FORCE',         'wire' => 'LD Wire',     'col' => 'par027'],
    ['param' => 'FORCE',         'wire' => 'SM/Sub Wire', 'col' => 'par028'],
    ['param' => 'FORCE',         'wire' => 'PD',          'col' => 'par029'],
    ['param' => 'FORCE',         'wire' => '2nd Ball',    'col' => 'par030'],
];
?>
<div class="table-responsive mt-3" id="sl33-s-wb">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1" data-cols-per-day="1">
        <thead align="center">
            <tr>
                <th colspan="<?= 4 + $dataColsSpan ?>" scope="col">
                    WIRE BOND MACHINE START UP CHECK SHEET (Shibaura Type HN-942) (Single Laser Ø 3.3 - NS-WB-007 REV. 03)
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
                <td>* Checking of gold wire route<br>(Pemeriksaan rute gold wire)</td>
                <td colspan="2">Lap dan bersihkan wire guide dan ring guide dengan bemcot beralkohol.</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par001'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">2</td>
                <td>@ Checking of vacuum pressure<br>(Memeriksa nilai vacuum pressure)</td>
                <td colspan="2">-75 ~ -25 kPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <?php if (!empty($isLegacyWb[$i])):
                        $lv = trim((string)($rows[$i]['par002'] ?? ''));
                        if ($lv === '' || $lv === '-') $lv = trim((string)($rows[$i]['par003'] ?? ''));
                    ?>
                        <td align="center"><?= ($lv !== '' && $lv !== '-') ? esc($lv . ' MPa') : '-' ?></td>
                    <?php else: ?>
                        <td align="center"><?= hcFormatNumberCell($rows[$i]['par002'] ?? '', -75, -25, $isExportMode) ?></td>
                    <?php endif; ?>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">3</td>
                <td>@ Checking of air pressure<br>(Memeriksa nilai air pressure)</td>
                <td colspan="2">0.34 ~ 0.59 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell(!empty($isLegacyWb[$i]) ? ($rows[$i]['par004'] ?? '') : ($rows[$i]['par003'] ?? ''), 0.34, 0.59, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">4</td>
                <td>@ Capillary usage count<br>(Pemakaian capillary)</td>
                <td colspan="2">100.000 wire = 200.000 point</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++):
                    if (!empty($isLegacyWb[$i])) {
                        $cHtml = renderOkNg($rows[$i]['par005'] ?? '-');
                    } else {
                        $cVal = trim((string)($rows[$i]['par004'] ?? ''));
                        $cUnit = trim((string)($rows[$i]['par005'] ?? ''));
                        $cMax = (strtolower($cUnit) === 'point') ? 200000 : 100000;
                        if ($cVal === '' || $cVal === '-') {
                            $cHtml = '-';
                        } else {
                            $disp = $cVal . ($cUnit !== '' ? (' ' . $cUnit) : '');
                            $over = (!$isExportMode && is_numeric($cVal) && (float)$cVal > $cMax);
                            $cHtml = $over ? ('<span style="color: #dc3545; font-weight: bold;">' . esc($disp) . '</span>') : esc($disp);
                        }
                    }
                ?>
                    <td align="center"><?= $cHtml ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <?php foreach ($bondRows as $idx => $br): ?>
            <tr>
                <?php if ($idx === 0): ?>
                    <td rowspan="25" align="center">5</td>
                    <td rowspan="25">@ Checking of bonding parameter<br>(Memeriksa parameter bonding)<br>WI O-W-SLWB-005-xx</td>
                <?php endif; ?>
                <?php if ($idx % 5 === 0): ?>
                    <td rowspan="5" align="center"><?= esc($br['param']) ?></td>
                <?php endif; ?>
                <td><?= esc($br['wire']) ?></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <?php if (!empty($isLegacyWb[$i])): ?>
                        <td align="center"><?= ($idx === 0) ? renderOkNg($rows[$i]['par006'] ?? '-') : '-' ?></td>
                    <?php else: ?>
                        <td align="center"><?= ($v = trim((string)($rows[$i][$br['col']] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                    <?php endif; ?>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <?php endforeach; ?>

            <tr>
                <td align="center">6</td>
                <td>* Cleaning of machine<br>(Membersihkan mesin)</td>
                <td colspan="2">Bersihkan mesin dari debu/kotoran dengan lap dan device yang terjatuh</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg(!empty($isLegacyWb[$i]) ? ($rows[$i]['par007'] ?? '-') : ($rows[$i]['par031'] ?? '-')) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <?php
            $nexifCols = [[1,'par032'],[2,'par033'],[3,'par034'],[4,'par035']];
            foreach ($nexifCols as $idx => $nc):
            ?>
            <tr>
                <?php if ($idx === 0): ?>
                    <td rowspan="4" align="center">7</td>
                    <td rowspan="4">* Measurement 2nd Bond Position of GND Wire<br>(Pengukuran Posisi 2nd Bond untuk GND Wire)</td>
                    <td rowspan="4">Ukur posisi 2nd Bond dengan mesin NEXIF sebanyak 4 pcs; judgment harus OK untuk setiap sample</td>
                <?php endif; ?>
                <td align="center">Sample <?= $nc[0] ?></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= !empty($isLegacyWb[$i]) ? '-' : renderOkNg($rows[$i][$nc[1]] ?? '-') ?></td>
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
                    <?php $noteVal = !empty($isLegacyWb[$i]) ? ($rows[$i]['par008'] ?? '') : ($rows[$i]['par036'] ?? ''); ?>
                    <td align="center"><?= ($v = trim((string)$noteVal)) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
        </tbody>
    </table>
</div>
