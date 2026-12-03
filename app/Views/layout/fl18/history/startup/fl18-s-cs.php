<?php
/**
 * HARD CODE TABEL HISTORY - FL18-S-CS (Revisi 03)
 * Kategori      : startup
 * Lokasi Target : app/Views/layout/fl18/history/startup/fl18-s-cs.php
 * Digenerate    : 2026-12-01 01:43:46
 */
if (!function_exists('hcResolveEmpId')) {
    function hcResolveEmpId($val): string {
        static $empMap = null;
        $clean = trim((string)$val);
        if ($clean === '' || $clean === '-') return '-';
        if (function_exists('histResolveEmpId')) return histResolveEmpId($clean);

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
<div class="table-responsive mt-3" id="fl18-s-cs">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <?php $dataColsSpan = max(1, max(1, $lenData) * 1); ?>
    <table class="table table-bordered table-hover" id="table1" data-cols-per-day="1">
        <thead align="center">
            <tr>
                <th colspan="<?= 5 + $dataColsSpan ?>" scope="col">CAP SET (REVISI 03)</th>
            </tr>
            <tr>
                <th scope="col" rowspan="2">No</th>
                <th scope="col" colspan="3" rowspan="2">Start Up Check Item</th>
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
                <td rowspan="2" align="center">1</td>
                <td rowspan="2" colspan="3">* Cleaning Part Feeder</td>
                <td rowspan="1" colspan="1">Hopper</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par001'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Part</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par002'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">2</td>
                <td rowspan="2" colspan="3">* Cleaning PP Head</td>
                <td rowspan="1" colspan="1">Head A</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par003'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Head B</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par004'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" align="center">3</td>
                <td rowspan="1" colspan="3">* Main Air Pressure</td>
                <td rowspan="1" colspan="1">0.38 ~ 0.42 Mpa</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par005'] ?? '', 0.38, 0.42, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">4</td>
                <td rowspan="2" colspan="2">@ Part Feeder Pressure</td>
                <td rowspan="1" colspan="1">Head A</td>
                <td rowspan="1" colspan="1">0.38 ~ 0.42 Mpa</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par006'] ?? '', 0.38, 0.42, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Head B</td>
                <td rowspan="1" colspan="1">0.38 ~ 0.42 Mpa</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par007'] ?? '', 0.38, 0.42, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="6" align="center">5</td>
                <td rowspan="6" colspan="1">@ Part Feeder Controler</td>
                <td rowspan="3" colspan="1">Head A</td>
                <td rowspan="1" colspan="1">Linear</td>
                <td rowspan="1" colspan="1">70.0 ± 7.0</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par008'] ?? '', 63, 77, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Part</td>
                <td rowspan="1" colspan="1">23.0 ± 2.3</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par009'] ?? '', 20.7, 25.3, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Hooper</td>
                <td rowspan="1" colspan="1">4.0 ± 0.4</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par010'] ?? '', 3.6, 4.4, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="3" colspan="1">Head B</td>
                <td rowspan="1" colspan="1">Linear</td>
                <td rowspan="1" colspan="1">70.0 ± 7.0</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par011'] ?? '', 63, 77, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Part</td>
                <td rowspan="1" colspan="1">23.0 ± 2.3</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par012'] ?? '', 20.7, 25.3, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Hooper</td>
                <td rowspan="1" colspan="1">4.0 ± 0.4</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= hcFormatNumberCell($alldata[$i]['par013'] ?? '', 3.6, 4.4, $isExportMode) ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="2" align="center">6</td>
                <td rowspan="2" colspan="2">* Ion Blower</td>
                <td rowspan="1" colspan="1">SW</td>
                <td rowspan="1" colspan="1">ON</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par014'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Vol</td>
                <td rowspan="1" colspan="1">MIN</td>
                <?php if ($lenData > 0): ?>
                    <?php for ($i = 0; $i < $lenData; $i++): ?>
                        <td align="center"><?= (($v = trim((string)($alldata[$i]['par015'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    <?php endfor; ?>
                <?php else: ?>
                    <td align="center">-</td>
                <?php endif; ?>
            </tr>
            <tr>
                <td colspan="5"><strong>Operator</strong></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= esc(hcResolveEmpId($alldata[$i]['empid'] ?? $alldata[$i]['name'] ?? $alldata[$i]['operator'] ?? '-')) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="5"><strong>Checked</strong></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= esc(hcFormatCheckedEmpId($alldata[$i] ?? null)) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="5">Note #</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= esc(hcFormatStartupNote($alldata[$i], 'par016', ['par001', 'par002', 'par003', 'par004', 'par005', 'par006', 'par007', 'par008', 'par009', 'par010', 'par011', 'par012', 'par013', 'par014', 'par015'])) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
        </tbody>
    </table>
</div>