<?php
/**
 * TABEL HISTORY - SL33-S-BI (NS-BI-020 Revisi 03)
 * Burn In Auto Machine Start Up Check Sheet (Single Laser 3.3 Diode)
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
        if (!$isExport && is_numeric($s)) {
            $f = (float)$s;
            if (($min !== null && $f < $min) || ($max !== null && $f > $max)) {
                return '<span style="color: #dc3545; font-weight: bold;">' . esc($s) . '</span>';
            }
        }
        return esc($s);
    }
}
if (!function_exists('hcFormatBiTempDiff')) {
    function hcFormatBiTempDiff($dispRaw, $setRaw, bool $isExport = false): string {
        $d = trim((string)$dispRaw);
        $s = trim((string)$setRaw);
        if ($d === '' || $d === '-') return '-';
        if (!$isExport && is_numeric(str_replace(',', '.', $d)) && is_numeric(str_replace(',', '.', $s))) {
            $diff = abs((float)str_replace(',', '.', $d) - (float)str_replace(',', '.', $s));
            if ($diff > 0.3001) {
                return '<span style="color: #dc3545; font-weight: bold;">' . esc($d) . '</span>';
            }
        }
        return esc($d);
    }
}

$isExportMode = !empty($is_export) || (isset($_SERVER['REQUEST_URI']) && (stripos($_SERVER['REQUEST_URI'], 'exportPDF') !== false || stripos($_SERVER['REQUEST_URI'], 'exportExcel') !== false));
$rows = is_array($alldata ?? null) ? $alldata : [];
$lenData = count($rows);
$dataColsSpan = max(1, $lenData);
$chambers = [
    ['ch' => 'A', 'disp' => 'par003', 'set' => 'par004', 'pname' => 'par019', 'graph' => 'par020'],
    ['ch' => 'B', 'disp' => 'par005', 'set' => 'par006', 'pname' => 'par021', 'graph' => 'par022'],
    ['ch' => 'C', 'disp' => 'par007', 'set' => 'par008', 'pname' => 'par023', 'graph' => 'par024'],
    ['ch' => 'D', 'disp' => 'par009', 'set' => 'par010', 'pname' => 'par025', 'graph' => 'par026'],
    ['ch' => 'E', 'disp' => 'par011', 'set' => 'par012', 'pname' => 'par027', 'graph' => 'par028'],
    ['ch' => 'F', 'disp' => 'par013', 'set' => 'par014', 'pname' => 'par029', 'graph' => 'par030'],
    ['ch' => 'G', 'disp' => 'par015', 'set' => 'par016', 'pname' => 'par031', 'graph' => 'par032'],
    ['ch' => 'H', 'disp' => 'par017', 'set' => 'par018', 'pname' => 'par033', 'graph' => 'par034'],
];
?>
<div class="table-responsive mt-3" id="sl33-s-bi">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1" data-cols-per-day="1">
        <thead align="center">
            <tr>
                <th colspan="<?= 4 + $dataColsSpan ?>" scope="col">BURN IN AUTO MACHINE START UP CHECK SHEET (Single Laser 3.3 Diode - NS-BI-020 REV. 03)</th>
            </tr>
            <tr>
                <th scope="col" rowspan="2">No</th>
                <th scope="col" rowspan="2">Start Up Check Item</th>
                <th colspan="2" rowspan="2" scope="col">Standard</th>
                <th scope="col" colspan="<?= $dataColsSpan ?>">Start Up Check Result</th>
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
                <td rowspan="2">@ Memeriksa tekanan udara pada mesin set dan reset<br>@ (Checking of air pressure in set and reset machine)</td>
                <td colspan="2">Set Machine<br>0.4 ~ 0.6 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par001'] ?? '', 0.4, 0.6, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="2">Reset machine<br>0.4 ~ 0.6 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par002'] ?? '', 0.4, 0.6, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <?php foreach ($chambers as $idx => $c): ?>
            <tr>
                <?php if ($idx === 0): ?>
                    <td rowspan="16" align="center">2</td>
                    <td rowspan="16">* Memeriksa temperatur oven<br>* (Checking of oven temperature)<br>Chamber temp : &plusmn;0.3 &deg;C<br>Ket. :<br>Pemeriksaan ini dilakukan pada saat dalam kondisi paling stabil dalam 1 kali Burn In<br>This checking condition do, when it on most stabil condition at 1 time Burn In</td>
                <?php endif; ?>
                <td rowspan="2" align="center"><?= $c['ch'] ?></td>
                <td>Display temperature</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatBiTempDiff($rows[$i][$c['disp']] ?? '', $rows[$i][$c['set']] ?? '', $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Setting temperature</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= ($v = trim((string)($rows[$i][$c['set']] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <?php endforeach; ?>

            <?php foreach ($chambers as $idx => $c): ?>
            <tr>
                <?php if ($idx === 0): ?>
                    <td rowspan="16" align="center">3</td>
                    <td rowspan="16">* Memeriksa hasil print out Iop running graph<br>*(Checking of print out Iop running graph)</td>
                <?php endif; ?>
                <td rowspan="2" align="center"><?= $c['ch'] ?></td>
                <td>Parameter name</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= ($v = trim((string)($rows[$i][$c['pname']] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td>Iop running graph</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i][$c['graph']] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <?php endforeach; ?>

            <tr>
                <td align="center">4</td>
                <td>* Membersihkan mesin<br>* (Cleaning the machine)</td>
                <td colspan="2">Bersihkan mesin setting dan resetting dari debu &amp; device yang terjatuh<br>Clean setting machine and re setting machine from dust &amp; drop device</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par035'] ?? '-') ?></td>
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
                    <td align="center"><?= ($v = trim((string)($rows[$i]['par036'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
        </tbody>
    </table>
</div>
