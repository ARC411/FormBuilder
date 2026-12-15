<?php
/**
 * FORM INPUT - SL38-S-FT (SM-FT-002 Revisi 02)
 * Final Test Machine Start Up Check Sheet (LD1360AHP Type) — Single Laser 3.8 Diode
 * Rev. 02 (11 Mei 2026): Format disamakan dengan FT SL5.6 (9 item + Waktu Start Up + Maintenance Action).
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
if (!function_exists('renderFtOkNg')) {
    function renderFtOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el ft-okng-sel" style="min-width: 105px;" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
?>
<div class="table-responsive" id="sl38-s-ft">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-FT-002 REV. 02</strong> — Final Test Machine Start Up Check Sheet (LD1360AHP Type — SFT-06/SFT-08/SFT-09) | <em>Satu kali/hari awal shift A</em>
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38FtSetAllOk()" title="Set semua item * (✔/✖) ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle">
        <thead align="center">
            <tr>
                <th colspan="5" scope="col">
                    FINAL TEST MACHINE START UP CHECK SHEET (LD1360AHP Type) (Single Laser 3.8 Diode - SM-FT-002 REV. 02)
                </th>
            </tr>
            <tr>
                <th style="width: 55px;">No</th>
                <th>Start Up Check Item</th>
                <th colspan="2" style="min-width: 240px;">Standard</th>
                <th style="min-width: 220px;">Hasil Start Up</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center fw-bold">1</td>
                <td>@ Air Pressure</td>
                <td colspan="2">0.4 ~ 0.6 MPa</td>
                <td>
                    <input class="form-control text-center sl38-ft-num" data-min="0.4" data-max="0.6" type="number" step="0.01" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" oninput="sl38FtCheckNum(this)" placeholder="0.4 ~ 0.6">
                </td>
            </tr>
            <?php for ($h = 1; $h <= 8; $h++):
                $pSel = 'par' . str_pad((string)($h + 1), 3, '0', STR_PAD_LEFT);
                $pNg  = 'par' . str_pad((string)($h + 21), 3, '0', STR_PAD_LEFT);
            ?>
            <tr>
                <?php if ($h === 1): ?>
                    <td rowspan="8" class="text-center fw-bold">2</td>
                    <td rowspan="8">* Standard Sample Measurement<br><small class="text-muted">*(Pengukuran Standard Sample)</small></td>
                    <td rowspan="8">Ukur standard sample pada setiap holder<br><small class="text-muted">Tuliskan item NG di sebelah judgement bila NG</small></td>
                <?php endif; ?>
                <td class="text-center fw-bold" style="width: 65px;">Holder <?= $h ?></td>
                <td>
                    <div class="d-flex gap-1 align-items-center">
                        <?= renderFtOkNg($pSel, hcGetInputVal($alldata ?? null, 0, $pSel)) ?>
                        <input class="form-control form-control-sm" type="text" id="<?= $pNg ?>" name="<?= $pNg ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $pNg)) ?>" placeholder="Item NG (opsional)">
                    </div>
                </td>
            </tr>
            <?php endfor; ?>
            <tr>
                <td class="text-center fw-bold">3</td>
                <td>* Checking of Contact pin<br><small class="text-muted">*(Memeriksa Contact Pin)</small></td>
                <td colspan="2">Check kondisi probe pin holder apakah terjadi pembengkokan, patah.</td>
                <td><?= renderFtOkNg('par010', hcGetInputVal($alldata ?? null, 0, 'par010')) ?></td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">4</td>
                <td rowspan="2">* Checking of Classification<br><small class="text-muted">*(Memeriksa klasifikasi)</small></td>
                <td colspan="2">Good Product</td>
                <td><?= renderFtOkNg('par011', hcGetInputVal($alldata ?? null, 0, 'par011')) ?></td>
            </tr>
            <tr>
                <td colspan="2">NG Product</td>
                <td><?= renderFtOkNg('par012', hcGetInputVal($alldata ?? null, 0, 'par012')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">5</td>
                <td>* Cleaning of Machine<br><small class="text-muted">*(Membersihkan Mesin)</small></td>
                <td colspan="2">Bersihkan mesin dari debu atau kotoran dengan lap dan dari device yang terjatuh.</td>
                <td><?= renderFtOkNg('par013', hcGetInputVal($alldata ?? null, 0, 'par013')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">6</td>
                <td>@ Cek temperature<br><small class="text-muted">(terlihat pada digital thermometer)</small></td>
                <td colspan="2">24&deg; ~ 30&deg;C</td>
                <td>
                    <input class="form-control text-center sl38-ft-num" data-min="24" data-max="30" type="number" step="0.1" id="par014" name="par014" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" oninput="sl38FtCheckNum(this)" placeholder="24 ~ 30°C">
                </td>
            </tr>
            <tr>
                <td class="text-center fw-bold">7</td>
                <td>* Check &amp; Wear safety goggles &copy;<br><small class="text-muted">*(Memeriksa &amp; memakai kacamata pengaman)</small></td>
                <td colspan="2">Check kondisi kacamata pengaman; ketika mengukur model High Power harus menggunakan kacamata pengaman.</td>
                <td><?= renderFtOkNg('par015', hcGetInputVal($alldata ?? null, 0, 'par015')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">8</td>
                <td>* Check Over Ride Setting, Cover Panel &amp; Door Lock<br><small class="text-muted">*(Memeriksa setting over ride, panel penutup &amp; kunci pintu)</small></td>
                <td colspan="2">Confirm setting Over Ride "OFF", semua bagian panel penutup mesin, &amp; kunci pintu saat auto running.</td>
                <td><?= renderFtOkNg('par016', hcGetInputVal($alldata ?? null, 0, 'par016')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">9</td>
                <td>* Check movement of sensor at holder unit of supply position #<br><small class="text-muted">*(Memeriksa pergerakan sensor pada unit holder)</small></td>
                <td colspan="2">Check pergerakan sensor pada holder stage open/close (ketika pressing-down device tertutup dan output sensor terbuka).</td>
                <td><?= renderFtOkNg('par017', hcGetInputVal($alldata ?? null, 0, 'par017')) ?></td>
            </tr>
            <tr class="table-light">
                <td colspan="4" class="fw-bold text-end">Waktu Start Up (Format: 00.00 - 00.00):</td>
                <td>
                    <input class="form-control text-center" type="text" id="par018" name="par018" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" placeholder="Contoh: 07.00 - 07.15">
                </td>
            </tr>
            <tr class="table-light">
                <td colspan="4" class="fw-bold text-end">Maintenance Action <small class="fw-normal text-muted">(diisi equipment bila ada perbaikan)</small>:</td>
                <td>
                    <input class="form-control" type="text" id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" placeholder="Tindakan perbaikan (opsional)">
                </td>
            </tr>
            <tr class="table-light">
                <td colspan="4" class="fw-bold text-end">Note (Remark / Start Up Status):</td>
                <td>
                    <input class="form-control" type="text" id="par021" name="par021" data-is-note="1" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>" placeholder="Remark / Start Up Status">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl38FtSetAllOk() {
    var box = document.getElementById('sl38-s-ft');
    if (!box) return;
    box.querySelectorAll('.ft-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
function sl38FtCheckNum(el) {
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
    var box = document.getElementById('sl38-s-ft');
    if (!box) return;
    box.querySelectorAll('.sl38-ft-num').forEach(sl38FtCheckNum);
})();
</script>
