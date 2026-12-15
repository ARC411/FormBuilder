<?php
/**
 * FORM INPUT - SL38-S-HT (SM-HT-002 Revisi 04)
 * Hot Test Machine Start Up Check Sheet (LD1220TE Type) — Single Laser 3.8 Diode
 * Rev. 04 (24 April 2026): Temperatur holder diperbarui menjadi 84° ~ 86°C,
 *   dilengkapi item Hal. 2 (Item 8, 9, 10: par023..par025), serta perbaikan typo teks/JS.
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
if (!function_exists('renderHtOkNg')) {
    function renderHtOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el ht-okng-sel" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
?>
<div class="table-responsive" id="sl38-s-ht">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-HT-002 REV. 04</strong> — Hot Test Machine Start Up Check Sheet (LD1220TE Type) | <em>Satu kali/hari awal shift A</em>
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38HtSetAllOk()" title="Set semua item * (✔/✖) ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle">
        <thead align="center">
            <tr>
                <th colspan="5" scope="col">
                    HOT TEST MACHINE START UP CHECK SHEET (LD1220TE Type) (Single Laser 3.8 Diode - SM-HT-002 REV. 04)
                </th>
            </tr>
            <tr>
                <th style="width: 55px;">No</th>
                <th>Start Up Check Item</th>
                <th colspan="2" style="min-width: 240px;">Standard</th>
                <th style="min-width: 190px;">Hasil Start Up</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center fw-bold">1</td>
                <td>@ Air Pressure</td>
                <td colspan="2">0.4 ~ 0.6 MPa</td>
                <td>
                    <input class="form-control text-center sl38-ht-num" data-min="0.4" data-max="0.6" type="number" step="0.01" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" oninput="sl38HtCheckNum(this)" placeholder="0.4 ~ 0.6">
                </td>
            </tr>
            <?php for ($h = 1; $h <= 8; $h++):
                $pCol = 'par' . str_pad((string)($h + 1), 3, '0', STR_PAD_LEFT);
            ?>
            <tr>
                <?php if ($h === 1): ?>
                    <td rowspan="8" class="text-center fw-bold">2</td>
                    <td rowspan="8">* Standard Sample Measurement<br><small class="text-muted">*(Pengukuran Standard Sample)</small></td>
                    <td rowspan="8">Ukur standard sample pada setiap holder</td>
                <?php endif; ?>
                <td class="text-center fw-bold" style="width: 65px;"><?= $h ?></td>
                <td><?= renderHtOkNg($pCol, hcGetInputVal($alldata ?? null, 0, $pCol)) ?></td>
            </tr>
            <?php endfor; ?>
            <tr>
                <td class="text-center fw-bold">3</td>
                <td>* Checking of Contact pin<br><small class="text-muted">*(Memeriksa Contact Pin)</small></td>
                <td colspan="2">Check kondisi probe pin holder apakah terjadi pembengkokan, patah.</td>
                <td><?= renderHtOkNg('par010', hcGetInputVal($alldata ?? null, 0, 'par010')) ?></td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">4</td>
                <td rowspan="2">* Checking of Classification<br><small class="text-muted">*(Memeriksa klasifikasi)</small></td>
                <td colspan="2">Good Product</td>
                <td><?= renderHtOkNg('par011', hcGetInputVal($alldata ?? null, 0, 'par011')) ?></td>
            </tr>
            <tr>
                <td colspan="2">NG Product</td>
                <td><?= renderHtOkNg('par012', hcGetInputVal($alldata ?? null, 0, 'par012')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">5</td>
                <td>* Cleaning of Machine<br><small class="text-muted">*(Membersihkan Mesin)</small></td>
                <td colspan="2">Bersihkan mesin dari debu atau kotoran dengan lap dan dari device yang terjatuh.</td>
                <td><?= renderHtOkNg('par013', hcGetInputVal($alldata ?? null, 0, 'par013')) ?></td>
            </tr>
            <?php for ($h = 1; $h <= 8; $h++):
                $pCol = 'par' . str_pad((string)($h + 13), 3, '0', STR_PAD_LEFT);
            ?>
            <tr>
                <?php if ($h === 1): ?>
                    <td rowspan="8" class="text-center fw-bold">6</td>
                    <td rowspan="8">* Cek temperature holder<br><small class="text-muted">*(Memeriksa temperatur holder)</small></td>
                    <td rowspan="8"><strong>84&deg; ~ 86&deg;C</strong></td>
                <?php endif; ?>
                <td class="text-center fw-bold" style="width: 65px;"><?= $h ?></td>
                <td><?= renderHtOkNg($pCol, hcGetInputVal($alldata ?? null, 0, $pCol)) ?></td>
            </tr>
            <?php endfor; ?>
            <tr>
                <td class="text-center fw-bold">7</td>
                <td>* Check &amp; Wear safety goggles<br><small class="text-muted">*(Memeriksa &amp; memakai kacamata pengaman)</small></td>
                <td colspan="2">Check kondisi kacamata pengaman; ketika mengukur model High Power harus menggunakan kacamata pengaman.</td>
                <td><?= renderHtOkNg('par022', hcGetInputVal($alldata ?? null, 0, 'par022')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">8</td>
                <td>* Check Over Ride Setting, Cover Panel &amp; Door Lock<br><small class="text-muted">*(Memeriksa setting over ride, panel penutup &amp; kunci pintu)</small></td>
                <td colspan="2">Confirm setting Over Ride "OFF", semua bagian panel penutup mesin, &amp; kunci pintu saat auto running.</td>
                <td><?= renderHtOkNg('par023', hcGetInputVal($alldata ?? null, 0, 'par023')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">9</td>
                <td>* Check movement of sensor at holder unit of supply position #<br><small class="text-muted">*(Memeriksa pergerakan sensor pada unit holder)</small></td>
                <td colspan="2">Check pergerakan sensor pada holder stage open/close (ketika pressing-down device tertutup dan output sensor terbuka).</td>
                <td><?= renderHtOkNg('par024', hcGetInputVal($alldata ?? null, 0, 'par024')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">10</td>
                <td>* Check Hot blower temperature</td>
                <td colspan="2">Pastikan bahwa temperature (A sensor) dari hot blower berada di bawah &plusmn;1&deg;C dari setting temperature.</td>
                <td><?= renderHtOkNg('par025', hcGetInputVal($alldata ?? null, 0, 'par025')) ?></td>
            </tr>
            <tr class="table-light">
                <td colspan="4" class="fw-bold text-end">Note (Catatan):</td>
                <td>
                    <input class="form-control" type="text" id="par026" name="par026" data-is-note="1" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par026')) ?>" placeholder="Catatan / Adjustment / Part">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl38HtSetAllOk() {
    var box = document.getElementById('sl38-s-ht');
    if (!box) return;
    box.querySelectorAll('.ht-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
function sl38HtCheckNum(el) {
    var raw = (el.value || '').trim().replace(',', '.');
    if (raw === '' || isNaN(Number(raw))) { el.style.backgroundColor = ''; el.style.color = ''; el.style.fontWeight = ''; return; }
    var v = parseFloat(raw), mn = parseFloat(el.dataset.min), mx = parseFloat(el.dataset.max);
    if (v < mn || v > mx) {
        el.style.backgroundColor = '#f8d7da'; el.style.color = '#842029'; el.style.fontWeight = 'bold';
    } else {
        el.style.backgroundColor = '#d1e7dd'; el.style.color = '#0f5132'; el.style.fontWeight = 'normal';
    }
}
(function() {
    var box = document.getElementById('sl38-s-ht');
    if (!box) return;
    box.querySelectorAll('.sl38-ht-num').forEach(sl38HtCheckNum);
})();
</script>
