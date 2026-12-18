<?php
/**
 * HARD CODE TABEL HISTORY - FL18-P-DB1 (Revisi 26)
 * Kategori      : production
 * Lokasi Target : app/Views/layout/fl18/history/production/fl18-p-db1.php
 * Digenerate    : 2026-12-16 02:30:13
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
<div class="table-responsive mt-3" id="fl18-p-db1">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <?php $totalTableCols = ($showFinishCols ? 9 : 7) + 20; ?>
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="<?= $totalTableCols ?>" scope="col">LD DIE BONDING 1 (REVISI 26)</th>
            </tr>
            <tr>
                <th rowspan="3">No.</th>
                <?php if ($showFinishCols): ?>
                    <th rowspan="3">Operator Start</th>
                    <th rowspan="3">Shift/Group</th>
                    <th rowspan="3">Operator Finish</th>
                    <th rowspan="3">Shift/Group</th>
                <?php else: ?>
                    <th rowspan="3">Operator</th>
                    <th rowspan="3">Shift/Group</th>
                <?php endif; ?>
                <th rowspan="3">Mch. No.</th>
                <th rowspan="3">Model</th>
                <th rowspan="3">Lot No.</th>
                <th rowspan="3">Date (dd/mm/yyyy)</th>
                <th colspan="2" rowspan="2">Time</th>
                <th rowspan="3">Condition</th>
                <th colspan="1" rowspan="3">LD chip Lot no.</th>
                <th colspan="1" rowspan="3">SM chip Lot no.</th>
                <th colspan="3" rowspan="2">Quantity (finish)</th>
                <th colspan="6" rowspan="1">Foregoing Result (20 pcs/lot)</th>
                <th colspan="2" rowspan="1">Back Side Checking (2pcs/Lot) ≥ 80%</th>
                <th colspan="2" rowspan="1">Die Bond Strength (2pcs/Lot)</th>
                <th colspan="1" rowspan="3">Fillet Check * (2pcs/Lot)</th>
                <th colspan="1" rowspan="3">Mark Check * (2pcs/Lot)</th>
            </tr>
            <tr>
                <th colspan="2" rowspan="1">SM chip</th>
                <th colspan="4" rowspan="1">LD chip</th>
                <th colspan="2" rowspan="1">Sample</th>
                <th colspan="2" rowspan="1">Sample</th>
            </tr>
            <tr>
                <th>IN</th>
                <th>OUT</th>
                <th colspan="1" rowspan="1">Input</th>
                <th colspan="1" rowspan="1">Output</th>
                <th colspan="1" rowspan="1">NG</th>
                <th colspan="1" rowspan="1">Crack</th>
                <th colspan="1" rowspan="1">Chipping</th>
                <th colspan="1" rowspan="1">LD pos</th>
                <th colspan="1" rowspan="1">Miss LD chip</th>
                <th colspan="1" rowspan="1">Crack</th>
                <th colspan="1" rowspan="1">Chipping</th>
                <th colspan="1" rowspan="1">1</th>
                <th colspan="1" rowspan="1">2</th>
                <th colspan="1" rowspan="1">1</th>
                <th colspan="1" rowspan="1">2</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($lenData === 0): ?>
                <tr><?php for ($c = 0; $c < $totalTableCols; $c++): ?><td align="center">-</td><?php endfor; ?></tr>
            <?php else: ?>
                <?php
                $isSplitRows = (false && !isset($alldata[0]['par001a']) && !isset($alldata[0]['par013a']) && !isset($alldata[0]['par021a']));
                $step   = $isSplitRows ? 2 : 1;
                $noUrut = 1;
                ?>
                <?php for ($i = 0; $i < $lenData; $i += $step): $baseRow = $alldata[$i]; ?>
                    <?php $row_0 = ($isSplitRows && isset($alldata[$i + 0])) ? $alldata[$i + 0] : $baseRow; ?>
                    <tr>
                        <td rowspan="2" align="center"><?= $noUrut++ ?></td>
                        <?php $meta = hcExtractProdMeta($baseRow); ?>
                        <td rowspan="2" align="center"><?= esc($meta['op_start']) ?></td>
                        <td rowspan="2" align="center"><?= esc($meta['sg_start']) ?></td>
                        <?php if ($showFinishCols): ?>
                            <td rowspan="2" align="center"><?= esc($meta['op_finish']) ?></td>
                            <td rowspan="2" align="center"><?= esc($meta['sg_finish']) ?></td>
                        <?php endif; ?>
                        <td rowspan="2" align="center"><?= esc((string)($baseRow['machno'] ?? '-')) ?></td>
                        <td rowspan="2" align="center"><?= esc((string)($baseRow['model'] ?? '-')) ?></td>
                        <td rowspan="2" align="center"><?= esc((string)($baseRow['lotno'] ?? '-')) ?></td>
                        <td rowspan="2" align="center"><?= $meta['date_str'] ?></td>
                        <td rowspan="2" align="center"><?= $meta['time_in'] ?></td>
                        <td rowspan="2" align="center"><?= $meta['time_out'] ?></td>
                        <th scope="row" align="center">Lot No</th>
                        <td align="center"><?= (($v = trim((string)($row_0['par002'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                        <td align="center"><?= (($v = trim((string)($row_0['par003'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                        <td rowspan="2" align="center"><?= hcFormatNumberCell($baseRow['par013'] ?? '', null, null, $isExportMode) ?></td>
                        <td rowspan="2" align="center"><?= hcFormatNumberCell($baseRow['par014'] ?? '', null, null, $isExportMode) ?></td>
                        <td rowspan="2" align="center"><?= hcFormatNumberCell($baseRow['par015'] ?? '', null, null, $isExportMode) ?></td>
                        <td rowspan="2" align="center"><?= (($v = trim((string)($baseRow['par035'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                        <td rowspan="2" align="center"><?= (($v = trim((string)($baseRow['par036'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                        <td rowspan="2" align="center"><?= (($v = trim((string)($baseRow['par037'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                        <td rowspan="2" align="center"><?= (($v = trim((string)($baseRow['par038'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                        <td rowspan="2" align="center"><?= (($v = trim((string)($baseRow['par039'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                        <td rowspan="2" align="center"><?= (($v = trim((string)($baseRow['par040'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                        <td rowspan="2" align="center"><?= hcFormatNumberCell($baseRow['par006'] ?? '', null, null, $isExportMode) ?></td>
                        <td rowspan="2" align="center"><?= hcFormatNumberCell($baseRow['par007'] ?? '', null, null, $isExportMode) ?></td>
                        <td rowspan="2" align="center"><?= hcFormatNumberCell($baseRow['par010'] ?? '', null, null, $isExportMode) ?></td>
                        <td rowspan="2" align="center"><?= hcFormatNumberCell($baseRow['par011'] ?? '', null, null, $isExportMode) ?></td>
                        <td rowspan="2" align="center"><?= (($v = trim((string)($baseRow['par041'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                        <td rowspan="2" align="center"><?= (($v = trim((string)($baseRow['par042'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    </tr>
                    <?php $row_1 = ($isSplitRows && isset($alldata[$i + 1])) ? $alldata[$i + 1] : $baseRow; ?>
                    <tr>
                        <th scope="row" align="center">Qty</th>
                        <td align="center"><?= (($v = trim((string)($row_1['par004'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                        <td align="center"><?= (($v = trim((string)($row_1['par005'] ?? ''))) !== '' ? esc($v) : '-') ?></td>
                    </tr>
                <?php endfor; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>