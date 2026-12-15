<?php
/**
 * TABEL HISTORY - SL33-P-WBQC (NS-WB-005 Revisi 05)
 * Inspection Wire Bonding Control Check Sheet (Single Laser 3.3)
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

$rawRows = is_array($alldata ?? null) ? $alldata : [];
$groupedLots = [];
$idxMap = [];
foreach ($rawRows as $r) {
    $numKey = isset($r['number']) && $r['number'] !== '' ? (string)$r['number'] : ('row_' . count($groupedLots));
    $bNo = (int)($r['par001'] ?? 1);
    if (!isset($idxMap[$numKey])) {
        $idxMap[$numKey] = count($groupedLots);
        $groupedLots[] = [1 => null, 2 => null];
    }
    $gIdx = $idxMap[$numKey];
    if ($bNo === 2) {
        $groupedLots[$gIdx][2] = $r;
    } else {
        if ($groupedLots[$gIdx][1] === null) {
            $groupedLots[$gIdx][1] = $r;
        } else {
            $groupedLots[$gIdx][2] = $r;
        }
    }
}
$rejectCols = [];
for ($p = 17; $p <= 41; $p++) {
    $rejectCols[] = 'par' . str_pad((string)$p, 3, '0', STR_PAD_LEFT);
}
?>
<div class="table-responsive mt-3" id="sl33-p-wbqc">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-table" value="1">
    <input type="hidden" name="cnt-proses" value="2">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="41" scope="col"><?= nl2br("INSPECTION WIRE BONDING CONTROL CHECK SHEET\n(Single Laser 3.3 - NS-WB-005 REV. 05)") ?></th>
            </tr>
            <tr>
                <th rowspan="4">No</th>
                <th rowspan="4">Operator Start</th>
                <th rowspan="4">Shift/Group</th>
                <th rowspan="4">Operator Finish</th>
                <th rowspan="4">Shift/Group</th>
                <th rowspan="4">Mch. No.</th>
                <th rowspan="4">Model</th>
                <th rowspan="4">Lot No.</th>
                <th rowspan="4">Date (dd/mm/yyyy)</th>
                <th rowspan="2" colspan="2" scope="col">Time</th>
                <th rowspan="4">Machine WB</th>
                <th colspan="4" scope="col">Quantity</th>
                <th colspan="25" scope="col">Reject Item</th>
            </tr>
            <tr>
                <th rowspan="3">Input</th>
                <th rowspan="3">Output</th>
                <th rowspan="3">Reject</th>
                <th rowspan="3">Yield</th>
                <th>GD 1st<br>Diff</th>
                <th>GD 2nd<br>Diff</th>
                <th>GD 2nd<br>Miss</th>
                <th>GD Loop<br>NG</th>
                <th>GD NG<br>Wire</th>
                <th>G. Ball<br>For 2nd<br>GND Diff</th>
                <th>No Gold<br>Ball For<br>2nd GND</th>
                <th>LD 1st<br>Diff</th>
                <th>LD 2nd<br>Diff</th>
                <th>LD 1st<br>Miss</th>
                <th>LD 2nd<br>Miss</th>
                <th>LD<br>Loop<br>NG</th>
                <th>G. Ball<br>Pusher<br>Miss</th>
                <th>G. Ball<br>Pusher<br>1st Diff</th>
                <th>G. Ball<br>Pusher<br>2nd Diff</th>
                <th>W dest<br>Miss</th>
                <th>LD<br>Lack</th>
                <th>LD Dirt</th>
                <th>SM 1st<br>Diff</th>
                <th>SM 2nd<br>Diff</th>
                <th>SM 2nd<br>Miss</th>
                <th>SM Loop<br>NG</th>
                <th>SM No<br>Wire</th>
                <th>G. Ball<br>For 2nd<br>SM Diff</th>
                <th>No Gold<br>Ball For<br>2nd SM</th>
            </tr>
            <tr>
                <th rowspan="2">In</th>
                <th rowspan="2">Out</th>
                <th rowspan="2">LD<br>Peel</th>
                <th rowspan="2">Sic<br>Peel</th>
                <th rowspan="2">Stem<br>NG</th>
                <th rowspan="2">LD<br>nothing</th>
                <th rowspan="2">Pull<br>Test</th>
                <th rowspan="2">AG Paste<br>NG</th>
                <th rowspan="2">B. Point<br>NG</th>
                <th rowspan="2">Gold<br>Thick</th>
                <th rowspan="2">Pos. Gold</th>
                <th rowspan="2">Tail<br>NG</th>
                <th rowspan="2">PD 1st<br>Diff</th>
                <th rowspan="2">PD 2nd<br>Diff</th>
                <th rowspan="2">PD 2nd<br>Miss</th>
                <th rowspan="2">PD Loop<br>NG</th>
                <th rowspan="2">PD No<br>Wire</th>
                <th rowspan="2">G. Ball<br>For 2nd<br>PD Diff</th>
                <th rowspan="2">No Gold<br>Ball For<br>2nd PD</th>
                <th colspan="8">Others</th>
            </tr>
            <tr>
                <th>LD Chip Float</th>
                <th>Sic Float</th>
                <th>A' Failure</th>
                <th>Diameter gold Ball</th>
                <th>2nd bond position</th>
                <th>2nd stich</th>
                <th>Loop Shape</th>
                <th>Others</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($groupedLots) > 0): ?>
                <?php foreach ($groupedLots as $lotIdx => $pair):
                    $r1 = $pair[1] ?? $pair[2] ?? [];
                    $r2 = $pair[2] ?? [];
                    $op1 = hcResolveEmpId(!empty($r1['empid']) && $r1['empid'] !== '-' ? $r1['empid'] : ($r1['name'] ?? '-'));
                    $sg1 = (!empty($r1['shift']) && $r1['shift'] !== '-') ? ($r1['shift'] . ' / ' . ($r1['group'] ?? '-')) : '-';
                    $op2Raw = !empty($r1['empid2']) && $r1['empid2'] !== '-' ? $r1['empid2'] : ($r1['name2'] ?? '');
                    $hasOp2 = ($op2Raw !== '' && $op2Raw !== '-');
                    $op2 = $hasOp2 ? hcResolveEmpId($op2Raw) : '-';
                    $sg2 = ($hasOp2 && !empty($r1['shift2']) && $r1['shift2'] !== '-') ? ($r1['shift2'] . ' / ' . ($r1['group2'] ?? '-')) : '-';
                    $dateStr = function_exists('getRecordWorkDate')
                        ? getRecordWorkDate($r1, 'd/m/Y')
                        : (!empty($r1['created_at']) && $r1['created_at'] !== '-' ? date('d/m/Y', strtotime((string)$r1['created_at'])) : '-');
                    $tInRaw = trim((string)($r1['par008'] ?? ''));
                    $tInStr = ($tInRaw !== '' && $tInRaw !== '-' && strtotime($tInRaw)) ? date('H:i', strtotime($tInRaw)) : ($tInRaw !== '' ? $tInRaw : '-');
                    $tOutRaw = trim((string)($r1['par009'] ?? ''));
                    $tOutStr = ($hasOp2 && $tOutRaw !== '' && $tOutRaw !== '-' && strtotime($tOutRaw)) ? date('H:i', strtotime($tOutRaw)) : '-';
                ?>
                <tr>
                    <td rowspan="2"><?= $lotIdx + 1 ?></td>
                    <td rowspan="2"><?= esc($op1) ?></td>
                    <td rowspan="2"><?= esc($sg1) ?></td>
                    <td rowspan="2"><?= esc($op2) ?></td>
                    <td rowspan="2"><?= esc($sg2) ?></td>
                    <td rowspan="2"><?= esc((string)($r1['machno'] ?? '-')) ?></td>
                    <td rowspan="2"><?= esc((string)($r1['model'] ?? '-')) ?></td>
                    <td rowspan="2"><?= esc((string)($r1['lotno'] ?? '-')) ?></td>
                    <td rowspan="2"><?= esc($dateStr) ?></td>
                    <td rowspan="2"><?= esc($tInStr) ?></td>
                    <td rowspan="2"><?= esc($tOutStr) ?></td>
                    <td rowspan="2"><?= esc((string)($r1['par002'] ?? '-')) ?></td>
                    <td rowspan="2"><?= esc((string)($r1['par013'] ?? '-')) ?></td>
                    <td rowspan="2"><?= esc((string)($r1['par014'] ?? '-')) ?></td>
                    <td rowspan="2"><?= esc((string)($r1['par015'] ?? '-')) ?></td>
                    <td rowspan="2"><?= esc((string)($r1['par016'] ?? '-')) ?></td>
                    <?php foreach ($rejectCols as $rc): ?>
                        <td><?= esc((string)($r1[$rc] ?? '-')) ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <?php foreach ($rejectCols as $rc): ?>
                        <td><?= esc((string)($r2[$rc] ?? '-')) ?></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="41" class="text-center text-muted">Belum ada data history.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
