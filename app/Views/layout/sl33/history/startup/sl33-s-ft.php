<?php
/**
 * TABEL HISTORY - SL33-S-FT (NS-FT-004 Revisi 02)
 * Final Test Auto Machine Start Up Check Sheet (Single Laser 3.3)
 * Disusun 1 kolom per hari (In side 1-8 & Out side 1-8) agar 100% kompatibel dengan PdfGenerator & ExcelGenerator (7 hari/halaman).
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
$inHolders  = [[1,'par002'],[2,'par004'],[3,'par006'],[4,'par008'],[5,'par010'],[6,'par012'],[7,'par014'],[8,'par016']];
$outHolders = [[1,'par003'],[2,'par005'],[3,'par007'],[4,'par009'],[5,'par011'],[6,'par013'],[7,'par015'],[8,'par017']];
?>
<div class="table-responsive mt-3" id="sl33-s-ft">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1" data-cols-per-day="1">
        <thead align="center">
            <tr>
                <th colspan="<?= 5 + $dataColsSpan ?>" scope="col">
                    FINAL TEST AUTO MACHINE START UP CHECK SHEET (Single Laser 3.3 - NS-FT-004 REV. 02)
                </th>
            </tr>
            <tr>
                <th scope="col" rowspan="2">No</th>
                <th scope="col" rowspan="2">Start Up Check Item</th>
                <th colspan="3" rowspan="2" scope="col">Standard</th>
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
                <td>@ Air Pressure</td>
                <td colspan="3">0.4 ~ 0.6 MPa</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= hcFormatNumberCell($rows[$i]['par001'] ?? '', 0.4, 0.6, $isExportMode) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <?php foreach ($inHolders as $idx => $h): ?>
            <tr>
                <?php if ($idx === 0): ?>
                    <td rowspan="16" align="center">2</td>
                    <td rowspan="16">Standard Sample Measurement<br>(Pengukuran Standard Sample)</td>
                    <td rowspan="16">Ukur standard sample pada setiap holder</td>
                    <td rowspan="8" align="center">In side</td>
                <?php endif; ?>
                <td align="center"><?= $h[0] ?></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i][$h[1]] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <?php endforeach; ?>

            <?php foreach ($outHolders as $idx => $h): ?>
            <tr>
                <?php if ($idx === 0): ?>
                    <td rowspan="8" align="center">Out side</td>
                <?php endif; ?>
                <td align="center"><?= $h[0] ?></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i][$h[1]] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <?php endforeach; ?>

            <tr>
                <td align="center">3</td>
                <td>Checking judgment<br>(Cek Judgment)</td>
                <td colspan="3">Pengukuran O.K sample dan NG sample dan check judge harus benar</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par018'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td align="center">4</td>
                <td colspan="4">Cleaning device cramp parts and circle table fix parts each 8 parts by alcohol<br>(Bersihkan bagian penjepit device dan circle table fix parts untuk setiap 8 parts dengan alkohol)</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par019'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td align="center">5</td>
                <td>Cleaning of Machine<br>(Membersihkan Mesin)</td>
                <td colspan="3">Bersihkan mesin dari debu atau kotoran dengan Lap dan dari device yang terjatuh</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderOkNg($rows[$i]['par020'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>

            <tr>
                <td colspan="5"><strong>Operator</strong></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= esc(hcResolveEmpId(!empty($rows[$i]['empid']) && $rows[$i]['empid'] !== '-' ? $rows[$i]['empid'] : ($rows[$i]['name'] ?? '-'))) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="5"><strong>Checked</strong></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= esc(hcFormatCheckedEmpId($rows[$i] ?? null)) ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td colspan="5"><strong>Note</strong></td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= ($v = trim((string)($rows[$i]['par021'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
        </tbody>
    </table>
</div>
