<?php
/**
 * TABEL HISTORY - SL38-S-PHT (MP-SMHT-001 Revisi 01)
 * Periodical Checksheet of Hot Test Machine Alphax (LD1220TE) for Single Laser Ø 3.8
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
if (!function_exists('renderPhtCell')) {
    function renderPhtCell($val): string {
        $s = trim((string)$val);
        $u = strtoupper($s);
        if ($s === '✔' || in_array($u, ['OK', 'V', 'GOOD', 'PASS', 'CHECK', '√'], true)) return '<strong>&#10004;</strong>';
        if ($s === '✖' || in_array($u, ['NG', 'X', 'NOT'], true)) return '<strong>&#10008;</strong>';
        if (in_array($u, ['A', 'CP', 'WP'], true)) return '<strong>' . esc($u) . '</strong>';
        return ($s !== '') ? esc($s) : '-';
    }
}
$rows = is_array($alldata ?? null) ? $alldata : [];
$lenData = count($rows);
$dataColsSpan = max(1, $lenData);
?>
<div class="table-responsive mt-3" id="sl38-s-pht">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <table class="table table-bordered table-hover" id="table1" data-cols-per-day="1">
        <thead align="center">
            <tr>
                <th colspan="<?= 4 + $dataColsSpan ?>" scope="col">
                    PERIODICAL CHECKSHEET OF HOT TEST MACHINE ALPHAX (LD1220TE) (Single Laser Ø 3.8 - MP-SMHT-001 REV. 01)
                </th>
            </tr>
            <tr>
                <th scope="col" rowspan="2">No.</th>
                <th scope="col" rowspan="2">Periodical Check Item</th>
                <th scope="col" rowspan="2">Standard</th>
                <th scope="col" rowspan="2">Interval</th>
                <th scope="col" colspan="<?= $dataColsSpan ?>">Date / Month / Year &amp; Judgement (J)</th>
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
                <td>Membersihkan saringan udara<br>Cleaning of air filter</td>
                <td>Bersihkan saringan udara dengan udara bertekanan atau ganti dengan yang baru jika tidak bisa dibersihkan</td>
                <td align="center">1 Bulan</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderPhtCell($rows[$i]['par001'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">2</td>
                <td>Setiap drive parts dan slide parts<br>Each drive parts and slide parts</td>
                <td>Mengoleskan grease</td>
                <td align="center">1 Bulan</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderPhtCell($rows[$i]['par002'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">3</td>
                <td>Baut dan mur utama<br>Main bolt and screw</td>
                <td>Periksa baut dan mur utama, kencangkan apabila longgar</td>
                <td align="center">6 Bulan</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderPhtCell($rows[$i]['par003'] ?? '-') ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
            <tr>
                <td align="center">4</td>
                <td>Bersihkan dan ganti probe pin in holder<br>Clean up &amp; Exchange probe pin in holder</td>
                <td>Bersihkan probe pin in holder; jika probe mengalami kerusakan, ganti probe pin</td>
                <td align="center">1 Bulan</td>
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++): ?>
                    <td align="center"><?= renderPhtCell($rows[$i]['par004'] ?? '-') ?></td>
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
                <?php if ($lenData > 0): for ($i = 0; $i < $lenData; $i++):
                    $nv = trim((string)($rows[$i]['par005'] ?? ''));
                    if (($nv === '' || strtoupper($nv) === 'OK') && trim((string)($rows[$i]['par026'] ?? '')) !== '') {
                        $nv = trim((string)$rows[$i]['par026']);
                    }
                ?>
                    <td align="center"><?= $nv !== '' ? esc($nv) : '-' ?></td>
                <?php endfor; else: ?><td align="center">-</td><?php endif; ?>
            </tr>
        </tbody>
    </table>
</div>
