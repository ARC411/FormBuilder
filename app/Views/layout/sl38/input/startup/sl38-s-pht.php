<?php
/**
 * FORM INPUT - SL38-S-PHT (MP-SMHT-001 Revisi 01)
 * Periodical Checksheet of Hot Test Machine Alphax (LD1220TE) for Single Laser Ø 3.8
 * Judgement (J): ✔ = Good, A = Adjust, CP = Change Part, WP = Waiting Part, ✖ = NG.
 */
if (!function_exists('hcGetInputVal')) {
    function hcGetInputVal($alldata, int $rowIdx, string $colDb): string {
        if (!is_array($alldata) || $colDb === '') return '';
        $baseCol = preg_replace('/[a-z]$/i', '', $colDb);
        if (isset($alldata[$rowIdx][$colDb])) return (string)$alldata[$rowIdx][$colDb];
        if (isset($alldata[$rowIdx][$baseCol])) return (string)$alldata[$rowIdx][$baseCol];
        if (isset($alldata[0][$colDb])) return (string)$alldata[0][$colDb];
        return '';
    }
}
if (!function_exists('renderPhtJudge')) {
    function renderPhtJudge(string $id, string $val = ''): string {
        $s = trim($val);
        $u = strtoupper($s);
        $sel = '-';
        if ($s === '✔' || in_array($u, ['OK', 'V', 'GOOD', 'PASS', 'CHECK', '√'], true)) $sel = '✔';
        elseif ($u === 'A') $sel = 'A';
        elseif ($u === 'CP') $sel = 'CP';
        elseif ($u === 'WP') $sel = 'WP';
        elseif ($s === '✖' || in_array($u, ['NG', 'X', 'NOT'], true)) $sel = '✖';
        $opts = [
            '-'  => '-',
            '✔'  => '✔ (OK / Good)',
            'A'  => 'A (Adjust)',
            'CP' => 'CP (Change Part)',
            'WP' => 'WP (Waiting Part)',
            '✖'  => '✖ (NG)',
        ];
        $html = '<select class="form-control form-select text-center dyn-input-el pht-judge-sel" id="' . $id . '" name="' . $id . '">';
        foreach ($opts as $k => $lbl) {
            $html .= '<option value="' . $k . '"' . ($sel === $k ? ' selected' : '') . '>' . $lbl . '</option>';
        }
        return $html . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
$noteVal = hcGetInputVal($alldata ?? null, 0, 'par005');
if ($isEdit && ($noteVal === '' || strtoupper(trim($noteVal)) === 'OK') && trim(hcGetInputVal($alldata ?? null, 0, 'par026')) !== '') {
    $noteVal = hcGetInputVal($alldata ?? null, 0, 'par026');
}
?>
<div class="table-responsive" id="sl38-s-pht">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>MP-SMHT-001 REV. 01</strong> — Periodical Checksheet of Hot Test Machine Alphax (LD1220TE) for Single Laser Ø 3.8
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38PhtSetAllOk()" title="Set semua Judgement (J) ke ✔ (OK / Good)">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle">
        <thead align="center">
            <tr>
                <th colspan="5" scope="col">
                    PERIODICAL CHECKSHEET OF HOT TEST MACHINE ALPHAX (LD1220TE) (Single Laser Ø 3.8 - MP-SMHT-001 REV. 01)
                </th>
            </tr>
            <tr>
                <th style="width: 55px;">No.</th>
                <th>Periodical Check Item</th>
                <th>Standard</th>
                <th style="width: 110px;">Interval</th>
                <th style="min-width: 195px;">Judgement (J)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center fw-bold">1</td>
                <td>Membersihkan saringan udara<br><small class="text-muted">Cleaning of air filter</small></td>
                <td>Bersihkan saringan udara dengan udara bertekanan atau ganti dengan yang baru jika tidak bisa dibersihkan</td>
                <td class="text-center fw-semibold">1 Bulan</td>
                <td><?= renderPhtJudge('par001', hcGetInputVal($alldata ?? null, 0, 'par001')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">2</td>
                <td>Setiap drive parts dan slide parts<br><small class="text-muted">Each drive parts and slide parts</small></td>
                <td>Mengoleskan grease</td>
                <td class="text-center fw-semibold">1 Bulan</td>
                <td><?= renderPhtJudge('par002', hcGetInputVal($alldata ?? null, 0, 'par002')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">3</td>
                <td>Baut dan mur utama<br><small class="text-muted">Main bolt and screw</small></td>
                <td>Periksa baut dan mur utama, kencangkan apabila longgar</td>
                <td class="text-center fw-semibold">6 Bulan</td>
                <td><?= renderPhtJudge('par003', hcGetInputVal($alldata ?? null, 0, 'par003')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">4</td>
                <td>Bersihkan dan ganti probe pin in holder<br><small class="text-muted">Clean up &amp; Exchange probe pin in holder</small></td>
                <td>Bersihkan probe pin in holder; jika probe mengalami kerusakan, ganti probe pin</td>
                <td class="text-center fw-semibold">1 Bulan</td>
                <td><?= renderPhtJudge('par004', hcGetInputVal($alldata ?? null, 0, 'par004')) ?></td>
            </tr>
            <tr class="table-light">
                <td colspan="4" class="fw-bold text-end">Note *:</td>
                <td>
                    <input class="form-control" type="text" id="par005" name="par005" data-is-note="1" value="<?= esc($noteVal) ?>" placeholder="Catatan penggantian part / adjustment">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-2 p-2 bg-light border rounded small text-secondary">
        <strong>Keterangan Judgement (J):</strong> <code>✔</code> = Good &nbsp;|&nbsp; <code>A</code> = Adjust &nbsp;|&nbsp; <code>CP</code> = Change Part &nbsp;|&nbsp; <code>WP</code> = Waiting Part &nbsp;|&nbsp; <code>✖</code> = NG.<br>
        <strong>Note *:</strong> Isi kolom bila melakukan penggantian part, adjustment, atau terjadi kondisi yang tidak sesuai standar.
    </div>
</div>

<script>
function sl38PhtSetAllOk() {
    var box = document.getElementById('sl38-s-pht');
    if (!box) return;
    box.querySelectorAll('.pht-judge-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
</script>
