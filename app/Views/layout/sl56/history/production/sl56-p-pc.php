<?php
/**
 * TABEL HISTORY - SL56-P-PC (SL-PK-002 Revisi 02)
 * Production Control Sheet Packing (Single Laser 5.6)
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
        if (!empty($row['supervisor']) && $row['supervisor'] !== '-') return hcResolveEmpId($row['supervisor']) . ' (Supervisor)';
        if (!empty($row['leader']) && $row['leader'] !== '-') return hcResolveEmpId($row['leader']) . ' (Leader)';
        if (!empty($row['foreman']) && $row['foreman'] !== '-') return hcResolveEmpId($row['foreman']) . ' (Foreman)';
        if (!empty($row['par040']) && $row['par040'] !== '-') return esc((string)$row['par040']);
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
$rows = is_array($alldata ?? null) ? $alldata : [];
?>
<div class="table-responsive w-auto mt-3" id="sl56-p-pc">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="1">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="19" scope="col">
                    PRODUCTION CONTROL SHEET PACKING (Single Laser 5.6 - SL-PK-002 REV. 02)
                </th>
            </tr>
            <tr>
                <th rowspan="2">No.</th>
                <th rowspan="2">Tgl</th>
                <th rowspan="2">Operator Start</th>
                <th rowspan="2">Shift/Group</th>
                <th rowspan="2">Operator Finish</th>
                <th rowspan="2">Shift/Group</th>
                <th rowspan="2">Mesin Final Test</th>
                <th rowspan="2">Model Name</th>
                <th colspan="2">Assembly</th>
                <th rowspan="2">Packing<br>(pcs)</th>
                <th rowspan="2">Stock<br>Sisa (pcs)</th>
                <th rowspan="2">Shipping (1)<br>Qty = 2000 pcs</th>
                <th rowspan="2">Qty/Tray (2)<br>Qty = 400 pcs</th>
                <th colspan="2">Pengecekan</th>
                <th rowspan="2">Shipping<br>Lot No</th>
                <th rowspan="2">Keterangan</th>
                <th rowspan="2">Cek<br>(by foreman)</th>
            </tr>
            <tr>
                <th>Lot No</th>
                <th>Jumlah (pcs)</th>
                <th>Kode Marking</th>
                <th>Label (3)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) > 0):
                $no = 1;
                foreach ($rows as $c):
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($c, 'd/m/Y')
                        : (!empty($c['created_at']) && $c['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$c['created_at'])) : '-');
                    $opStart = hcResolveEmpId(!empty($c['empid']) && $c['empid'] !== '-' ? $c['empid'] : ($c['name'] ?? '-'));
                    $sgStart = (!empty($c['shift']) && $c['shift'] !== '-') ? ($c['shift'] . ' / ' . ($c['group'] ?? '-')) : '-';
                    $opFin   = hcResolveEmpId(!empty($c['empid2']) && $c['empid2'] !== '-' ? $c['empid2'] : ($c['name2'] ?? ''));
                    $sgFin   = (!empty($c['shift2']) && $c['shift2'] !== '-') ? ($c['shift2'] . ' / ' . ($c['group2'] ?? '-')) : '-';
                    $shipRaw = trim((string)($c['par017'] ?? ''));
                    $trayRaw = trim((string)($c['par035'] ?? ''));
                    if ($shipRaw === '' && $trayRaw !== '' && !in_array(strtoupper($trayRaw), ['-', '✔', '✖', 'OK', 'NG', 'V', 'X'], true)) {
                        $shipShow = $trayRaw;
                        $trayShow = '-';
                    } else {
                        $shipShow = $shipRaw;
                        $trayShow = $trayRaw;
                    }
                    $markStr = trim((string)($c['par018'] ?? ''));
                    if ($markStr === '') $markStr = trim((string)($c['par036'] ?? ''));
                    $slotStr = trim((string)($c['par019'] ?? ''));
                    if ($slotStr === '') $slotStr = trim((string)($c['par038'] ?? ''));
                    $ketStr  = trim((string)($c['par020'] ?? ''));
                    if ($ketStr === '') $ketStr = trim((string)($c['par039'] ?? ''));
            ?>
            <tr>
                <td align="center"><?= $no++ ?></td>
                <td align="center"><?= esc($dateStr) ?></td>
                <td align="center"><?= esc($opStart) ?></td>
                <td align="center"><?= esc($sgStart) ?></td>
                <td align="center"><?= esc($opFin) ?></td>
                <td align="center"><?= esc($sgFin) ?></td>
                <td align="center"><?= esc((string)($c['machno'] ?? '-')) ?></td>
                <td align="center"><?= esc((string)($c['model'] ?? '-')) ?></td>
                <td align="center"><?= esc((string)($c['lotno'] ?? '-')) ?></td>
                <td align="center"><?= ($v = trim((string)($c['par013'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par014'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= ($v = trim((string)($c['par015'] ?? ''))) !== '' ? esc($v) : '-' ?></td>
                <td align="center"><?= renderOkNg($shipShow) ?></td>
                <td align="center"><?= renderOkNg($trayShow) ?></td>
                <td align="center"><?= $markStr !== '' ? esc($markStr) : '-' ?></td>
                <td align="center"><?= renderOkNg($c['par037'] ?? '-') ?></td>
                <td align="center"><?= $slotStr !== '' ? esc($slotStr) : '-' ?></td>
                <td><?= $ketStr !== '' ? esc($ketStr) : '-' ?></td>
                <td align="center"><?= esc(hcFormatCheckedEmpId($c)) ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="19" class="text-center text-muted">Belum ada data history.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
