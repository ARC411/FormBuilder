<?php
/**
 * HARD CODE TABEL HISTORY - FL18-S-DB1B (Revisi 15)
 * Kategori      : startup
 * Lokasi Target : app/Views/layout/fl18/history/startup/fl18-s-db1b.php
 * Digenerate    : 2026-12-04 04:00:27
 */
if (!function_exists('hcResolveEmpId')) {
    function hcResolveEmpId($val): string {
        static $empMap = null;
        $clean = trim((string)$val);
        if ($clean === '' || $clean === '-') return '-';
        if (function_exists('histResolveEmpId')) return histResolveEmpId($clean);
        if (class_exists('\App\Models\EmpModel') && method_exists('\App\Models\EmpModel', 'resolveNameToEmpId')) {
            return \App\Models\EmpModel::resolveNameToEmpId($clean);
        }

        $roleSuffix = '';
        if (preg_match('/^(.*?)\s*(\(.*?\))$/', $clean, $m)) {
            $clean = trim($m[1]);
            $roleSuffix = ' ' . trim($m[2]);
        }
        if (preg_match('/^[0-9A-Za-z_-]{3,12}$/', $clean) && preg_match('/\d/', $clean)) {
            return $clean . $roleSuffix;
        }
        if ($empMap === null) {
            $empMap = [];
            try {
                if (extension_loaded('sqlsrv') && function_exists('sqlsrv_connect')) {
                    $db2 = \Config\Database::connect('second');
                    foreach ($db2->query("SELECT empid, firstname, midname, lastname FROM tbempinfa")->getResultArray() as $r) {
                        $eid = trim((string)($r['empid'] ?? ''));
                        if ($eid === '') continue;
                        $fn = strtoupper(trim((string)($r['firstname'] ?? '')));
                        $mn = strtoupper(trim((string)($r['midname'] ?? '')));
                        $ln = strtoupper(trim((string)($r['lastname'] ?? '')));
                        $full = strtoupper(trim(preg_replace('/\s+/', ' ', "$fn $mn $ln")));
                        if ($full !== '') $empMap[$full] = $eid;
                        $fl = strtoupper(trim(preg_replace('/\s+/', ' ', "$fn $ln")));
                        if ($fl !== '' && !isset($empMap[$fl])) $empMap[$fl] = $eid;
                        if ($fn !== '' && !isset($empMap[$fn])) $empMap[$fn] = $eid;
                    }
                }
            } catch (\Throwable $e) {}
            try {
                $db = \Config\Database::connect('default');
                if ($db->tableExists('users')) {
                    foreach ($db->table('users')->select('username, name')->get()->getResultArray() as $ur) {
                        $uname = trim((string)($ur['username'] ?? ''));
                        $fn = strtoupper(trim((string)($ur['name'] ?? '')));
                        if ($uname !== '' && $fn !== '' && !isset($empMap[$fn])) $empMap[$fn] = $uname;
                    }
                }
            } catch (\Throwable $e) {}
        }
        $key = strtoupper((string)preg_replace('/\s+/', ' ', $clean));
        return ($empMap[$key] ?? $clean) . $roleSuffix;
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

if (!function_exists('hcExtractProdMeta')) {
    function hcExtractProdMeta(array $r): array {
        $op1Raw = !empty($r['empid']) ? $r['empid'] : (!empty($r['name']) ? $r['name'] : ($r['operator'] ?? '-'));
        $op1Emp = hcResolveEmpId($op1Raw);

        // Pertahankan logic Operator Finish & Shift/Group Finish
        $op2Raw = !empty($r['empid2']) ? $r['empid2'] : ($r['name2'] ?? '');
        $op2Emp = ($op2Raw !== '' && $op2Raw !== '-') ? hcResolveEmpId($op2Raw) : '';
        $hasOpFinish = ($op2Emp !== '' && $op2Emp !== '-');

        $shift1 = trim((string)($r['shift'] ?? ''));
        $group1 = trim((string)($r['group'] ?? ''));
        $sgStart = ($shift1 !== '' && $shift1 !== '-') ? ($shift1 . ' / ' . ($group1 !== '' ? $group1 : '-')) : ($group1 !== '' ? $group1 : '-');

        $shift2 = trim((string)($r['shift2'] ?? ''));
        $group2 = trim((string)($r['group2'] ?? ''));
        if ($shift2 === '1') $shift2 = 'A';
        elseif ($shift2 === '2') $shift2 = 'B';
        elseif ($shift2 === '3') $shift2 = 'C';

        $sgFinish = '-';
        if ($hasOpFinish && (($shift2 !== '' && $shift2 !== '-') || ($group2 !== '' && $group2 !== '-'))) {
            $sgFinish = ($shift2 !== '' && $shift2 !== '-') ? ($shift2 . ($group2 !== '' && $group2 !== '-' ? ' / ' . $group2 : '')) : $group2;
        }

        $createdRaw = trim((string)($r['created_at'] ?? ''));
        $tsCreated  = ($createdRaw !== '' && $createdRaw !== '-') ? strtotime($createdRaw) : false;
        $dateStr    = $tsCreated ? date('d/m/Y', $tsCreated) : '-';

        $timeIn  = (!empty($r['par008']) && $r['par008'] !== '-') ? date('H:i', strtotime((string)$r['par008'])) : '-';
        $timeOut = ($hasOpFinish && !empty($r['par009']) && $r['par009'] !== '-') ? date('H:i', strtotime((string)$r['par009'])) : '-';

        return [
            'op_start'  => $op1Emp,
            'sg_start'  => $sgStart,
            'op_finish' => $hasOpFinish ? $op2Emp : '-',
            'sg_finish' => $sgFinish,
            'date_str'  => $dateStr,
            'time_in'   => $timeIn,
            'time_out'  => $timeOut,
        ];
    }
}

if (!function_exists('hcFormatStdDisplay')) {
    function hcFormatStdDisplay($raw, string $suffix = ' N'): string {
        $s = trim((string)$raw);
        if ($s === '' || $s === '-') return '-';
        return stripos($s, trim($suffix)) === false ? esc($s . $suffix) : esc($s);
    }
}

if (!function_exists('hcFormatAutoJudgment')) {
    function hcFormatAutoJudgment($raw, bool $isExport = false): string {
        $s = trim((string)$raw);
        if ($s === '' || $s === '-') return '-';
        if ($s === '✔' || in_array(strtoupper($s), ['OK', 'V'], true)) return $isExport ? 'OK (✔)' : '<span class="badge bg-success text-white" style="font-size: 0.95rem;">✔</span>';
        if ($s === '✖' || in_array(strtoupper($s), ['NG', 'X'], true)) return $isExport ? 'NG (✖)' : '<span class="badge bg-danger text-white" style="font-size: 0.95rem;">✖</span>';
        return esc($s);
    }
}

if (!function_exists('hcFormatNumberCell')) {
    function hcFormatNumberCell($raw, $min, $max, bool $isExport = false, string $rgJson = '', string $unitsJson = ''): string {
        $s = trim((string)$raw);
        if ($s === '' || $s === '-') return '-';
        if (!$isExport) {
            $parts = explode(' ', $s, 2);
            $unitPart = isset($parts[1]) ? trim($parts[1]) : '';
            if ($unitPart !== '' && $unitsJson !== '') {
                $units = json_decode($unitsJson, true);
                if (is_array($units)) {
                    foreach ($units as $u) {
                        if (isset($u['unit']) && strtolower(trim((string)$u['unit'])) === strtolower($unitPart)) {
                            $min = ($u['min'] !== null && $u['min'] !== '') ? (float)$u['min'] : $min;
                            $max = ($u['max'] !== null && $u['max'] !== '') ? (float)$u['max'] : $max;
                            break;
                        }
                    }
                }
            }
            if (is_numeric($parts[0])) {
                $f = (float)$parts[0];
                $out = false;
                if ($rgJson !== '') {
                    $rg = (str_starts_with($rgJson, '[') || str_starts_with($rgJson, '{')) ? json_decode($rgJson, true) : null;
                    $rgParts = (is_array($rg) && count($rg) >= 2)
                        ? [(float)$rg[0]['min'], (float)$rg[0]['max'], (float)$rg[1]['min'], (float)$rg[1]['max']]
                        : array_map('floatval', explode(',', $rgJson));
                    if (count($rgParts) === 4) {
                        $out = !(($f >= $rgParts[0] && $f <= $rgParts[1]) || ($f >= $rgParts[2] && $f <= $rgParts[3]));
                    }
                } elseif (($min !== null && $f < $min) || ($max !== null && $f > $max)) {
                    $out = true;
                }
                if ($out) {
                    return '<span style="color: #dc3545; font-weight: bold;">' . esc($s) . '</span>';
                }
            }
        }
        return esc($s);
    }
}

if (!function_exists('hcFormatStartupJudgment')) {
    function hcFormatStartupJudgment(array $row, bool $isExport = false, string $judgDbCol = '', array $regularCols = []): string {
        $judg = '';
        if ($judgDbCol !== '' && isset($row[$judgDbCol])) {
            $judg = trim((string)$row[$judgDbCol]);
        }
        if ($judg === '' && isset($row['judgment'])) {
            $judg = trim((string)$row['judgment']);
        }
        if ($judg === '' && $judgDbCol === '' && !in_array('par025', $regularCols, true) && isset($row['par025'])) {
            $cand = trim((string)$row['par025']);
            if (in_array(strtoupper($cand), ['OK', 'NG', '✔', '✖', 'V', 'X', '-'], true)) {
                $judg = $cand;
            }
        }
        if ($judg === '') {
            $hasNg = false;
            $hasVal = false;
            $keys = !empty($regularCols) ? $regularCols : array_keys($row);
            foreach ($keys as $k) {
                if (!str_starts_with((string)$k, 'par') || $k === 'par000') continue;
                $raw = trim((string)($row[$k] ?? ''));
                if ($raw === '' || $raw === '-') continue;
                $hasVal = true;
                $vu = strtoupper($raw);
                if ($vu === 'NG' || $vu === '✖' || $vu === 'X') { $hasNg = true; break; }
            }
            $judg = !$hasVal ? '-' : ($hasNg ? '✖' : '✔');
        }
        if ($judg === '-') return '-';
        $isOk = ($judg === '✔' || in_array(strtoupper($judg), ['OK', 'V'], true));
        return $isOk
            ? ($isExport ? 'OK (✔)' : '<strong style="color: #198754; font-size: 1.1rem;">&#10004;</strong>')
            : ($isExport ? 'NG (✖)' : '<strong style="color: #dc3545; font-size: 1.1rem;">&#10008;</strong>');
    }
}

if (!function_exists('hcFormatStartupNote')) {
    function hcFormatStartupNote(array $row, string $noteDbCol = '', array $regularCols = []): string {
        $nv = trim((string)($row['note'] ?? $row['catatan'] ?? ''));
        if (($nv === '' || $nv === '-') && $noteDbCol !== '' && isset($row[$noteDbCol])) {
            $nv = trim((string)$row[$noteDbCol]);
        }
        if (($nv === '' || $nv === '-') && $noteDbCol === '') {
            if (!in_array('par030', $regularCols, true) && !empty($row['par030'])) $nv = trim((string)$row['par030']);
            elseif (!in_array('par023', $regularCols, true) && !empty($row['par023'])) $nv = trim((string)$row['par023']);
        }
        return $nv !== '' ? $nv : '-';
    }
}
$isExportMode   = !empty($is_export);
$showFinishCols = !empty($show_finish_cols);
$lenData        = count($alldata ?? []);
?>
<div class="table-responsive mt-3" id="fl18-s-db1b">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <?php $dataColsSpan = max(1, max(1, $lenData) * 1); ?>
    <table class="table table-bordered table-hover" id="table1" data-cols-per-day="1">
        <thead align="center">
            <tr>
                <th colspan="<?= 3 + $dataColsSpan ?>" scope="col">LD DIE BONDING 1 TYPE GH15*30*8C* / GH3*****C* (REVISI 15)</th>
            </tr>
            <tr>
                <th scope="col" rowspan="2">No</th>
                <th scope="col" colspan="1" rowspan="2">Start Up Check Item</th>
                <th scope="col" rowspan="2">Standard</th>
                <th scope="col" colspan="<?= $dataColsSpan ?>">Hasil Start Up Check</th>
            </tr>
            <tr>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td><?= (!empty($alldata[$i]['created_at']) && $alldata[$i]['created_at'] !== '-') ? date('d/m/Y', strtotime((string)$alldata[$i]['created_at'])) : '-' ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td>-</td>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="1" align="center">1</td>
                <td rowspan="1" colspan="1">@ Air Pressure 1</td>
                <td rowspan="1" colspan="1">0.05 ~ 0.25 MPa</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par001'] ?? '', 0.05, 0.25, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">2</td>
                <td rowspan="1" colspan="1">@ Air Pressure 2</td>
                <td rowspan="1" colspan="1">0.30 ~ 0.50 MPa</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par002'] ?? '', 0.3, 0.5, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">3</td>
                <td rowspan="1" colspan="1">@ Sub Mount (SM) Collet Vacum Pressure</td>
                <td rowspan="1" colspan="1">-80 kPa ~ -95.0 kPa</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par003'] ?? '', -95, -80, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">4</td>
                <td rowspan="1" colspan="1">@ Middle Collet Vacum Pressure</td>
                <td rowspan="1" colspan="1">-80 kPa ~ -95.0 kPa</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par004'] ?? '', -95, -80, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">5</td>
                <td rowspan="1" colspan="1">@ Die Bonding stage Vacum Pressure</td>
                <td rowspan="1" colspan="1">-80 kPa ~ -95.0 kPa</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par005'] ?? '', -95, -80, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">6</td>
                <td rowspan="1" colspan="1">@ LD collet Load</td>
                <td rowspan="1" colspan="1">0.2 ~ 0.30 N</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par006'] ?? '', 0.2, 0.3, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">7</td>
                <td rowspan="1" colspan="1">@ SM collet Load</td>
                <td rowspan="1" colspan="1">0.60 ~ 0.80 N</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par007'] ?? '', 0.6, 0.8, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">8</td>
                <td rowspan="1" colspan="1">@ LD Needle Push Up Level</td>
                <td rowspan="1" colspan="1">0.20 ~ 0.60 mm</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par008'] ?? '', 0.2, 0.6, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">9</td>
                <td rowspan="1" colspan="1">@ SM Needle Push Up Level</td>
                <td rowspan="1" colspan="1">0.20 ~ 0.60 mm</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par009'] ?? '', 0.2, 0.6, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">10</td>
                <td rowspan="1" colspan="1">* Pengecekan bentuk needle ejector</td>
                <td rowspan="1" colspan="1">Jika bentuk needle sudah rusak (gompal) segera lakukan pergantian dengan yang baru. Jika OK lanjutkan proses</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par010'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">11</td>
                <td rowspan="1" colspan="1">* Pengecekan posisi Die Bonding</td>
                <td rowspan="1" colspan="1">Cek posisi die bonding pada tampilan monitor</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par011'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">12</td>
                <td rowspan="1" colspan="1">* Bersihkan Collet, Middle collet dan D/B stage</td>
                <td rowspan="1" colspan="1">Bersihkan menggunakan cotton bud kering</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par012'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">13</td>
                <td rowspan="1" colspan="1">* Arah lonizer Blower</td>
                <td rowspan="1" colspan="1">Arahkan lonizer ke chip sheet dan check apakah lonizer bekerja normal</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par013'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">14</td>
                <td rowspan="1" colspan="1">* Cek kondisi collet guide</td>
                <td rowspan="1" colspan="1">Pindahkan collet guide dari posisi atas ke bawah dan cek apakah collet guide goyang atau tidak</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par014'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">15</td>
                <td rowspan="1" colspan="1">@ Idle temperature heater</td>
                <td rowspan="1" colspan="1">180 ~ 220 °C</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par015'] ?? '', 180, 220, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">16</td>
                <td rowspan="2" colspan="1">@ Setting temperature heater</td>
                <td rowspan="1" colspan="1">Step 1 : 280 ~ 320 °C</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par016'] ?? '', 280, 320, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Step 2 : 0 °C</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par017'] ?? '', -1, 1, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">17</td>
                <td rowspan="2" colspan="1">@ Rise Time heater</td>
                <td rowspan="1" colspan="1">Step 1 : 0.5 s (UP)</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par018'] ?? '', 0.5, 10, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Step 2 : 0 s (UP)</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par019'] ?? '', 0, 10, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">18</td>
                <td rowspan="2" colspan="1">@ Hold Time heater</td>
                <td rowspan="1" colspan="1">Step 1 : 1.0 s (HT)</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par020'] ?? '', 1, 10, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Step 2 : 0 s (HT)</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par021'] ?? '', 0, 10, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">19</td>
                <td rowspan="1" colspan="1">@ Solid Point Heater</td>
                <td rowspan="1" colspan="1">Sama dengan idle temperature + 10 °C</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par022'] ?? '', 170, 230, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">20</td>
                <td rowspan="1" colspan="1">@Rise Point Heater</td>
                <td rowspan="1" colspan="1">Sama dengan Setting Temperature Step 1</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par023'] ?? '', 280, 320, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">21</td>
                <td rowspan="1" colspan="1">@ Profile Detect</td>
                <td rowspan="1" colspan="1">2.5 s</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par024'] ?? '', 2, 3, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">22</td>
                <td rowspan="1" colspan="1">@ Parameter setting value :</td>
                <td rowspan="1" colspan="1">T13</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par025'] ?? '', null, null, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">23</td>
                <td rowspan="1" colspan="1">a. No.42 Lower position time of collet BST part</td>
                <td rowspan="1" colspan="1">10 ~ 40</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par026'] ?? '', 10, 40, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">24</td>
                <td rowspan="1" colspan="1">b. No.216 Auto start frequency of LD collet BST slow</td>
                <td rowspan="1" colspan="1">300</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par027'] ?? '', 280, 320, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">25</td>
                <td rowspan="1" colspan="1">c. No.217 Maximum frequency of LD collet BST slow</td>
                <td rowspan="1" colspan="1">300</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par028'] ?? '', 280, 320, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">26</td>
                <td rowspan="1" colspan="1">d. No.287 Waiting time of BST collet descent</td>
                <td rowspan="1" colspan="1">10</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par029'] ?? '', 8, 12, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">27</td>
                <td rowspan="1" colspan="1">e. No.292 Waiting time of take out on take out PP BST</td>
                <td rowspan="1" colspan="1">0</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par030'] ?? '', -1, 1, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">28</td>
                <td rowspan="1" colspan="1">f. No.293 On timing of heating</td>
                <td rowspan="1" colspan="1">0</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par031'] ?? '', -1, 1, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="3" align="center">29</td>
                <td rowspan="3" colspan="1">Pengecekan N2</td>
                <td rowspan="1" colspan="1">@ Nilai aliran N2 : 5 - 6 l/min</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par033'] ?? '', 5, 6, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">* Posisi N2</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par034'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">* Hembusan N2</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par035'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">30</td>
                <td rowspan="1" colspan="1">* Pembersihan mesin dan lingkungan sekitarnya</td>
                <td rowspan="1" colspan="1">Bersihkan dari debu dan kotoran</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par036'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">31</td>
                <td rowspan="1" colspan="1">* Pengecekan connector wrist strap dan grounding</td>
                <td rowspan="1" colspan="1">Tidak kendor /tidak putus (Jika tidak ada tambahkan)</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par037'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">32</td>
                <td rowspan="1" colspan="1">* Cek Kondisi Collet</td>
                <td rowspan="1" colspan="1">Jika terjadi kerusakan atau diluar standard, lakukan pergantian dengan yang baru. Jika OK lanjutkan proses</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par038'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">33</td>
                <td rowspan="1" colspan="2">Judgement Start Up*</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatAutoJudgment($alldata[$i]['par032'] ?? '', $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td colspan="3"><strong>Operator</strong></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= esc(hcResolveEmpId($alldata[$i]['empid'] ?? $alldata[$i]['name'] ?? $alldata[$i]['operator'] ?? '-')) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="3"><strong>Checked</strong></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= esc(hcFormatCheckedEmpId($alldata[$i] ?? null)) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="3">Note #</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= esc(hcFormatStartupNote($alldata[$i], 'par039', ['par001', 'par002', 'par003', 'par004', 'par005', 'par006', 'par007', 'par008', 'par009', 'par010', 'par011', 'par012', 'par013', 'par014', 'par015', 'par016', 'par017', 'par018', 'par019', 'par020', 'par021', 'par022', 'par023', 'par024', 'par025', 'par026', 'par027', 'par028', 'par029', 'par030', 'par031', 'par033', 'par034', 'par035', 'par036', 'par037', 'par038'])) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
        </tbody>
    </table>
</div>
