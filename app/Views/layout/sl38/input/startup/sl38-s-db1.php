<?php
/**
 * FORM INPUT - SL38-S-DB1 (SM-P1-002 Revisi 01)
 * PIN Die Bonding 1 Machine Start Up Check Sheet (Single Laser Ø 3.8)
 * 100% mempertahankan pemetaan par001..par020 untuk 12 record eksisting.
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
if (!function_exists('renderDb1OkNg')) {
    function renderDb1OkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el db1-okng-sel" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
?>
<div class="table-responsive" id="sl38-s-db1">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-P1-002 REV. 01</strong> — PIN Die Bonding 1 Machine Start Up Check Sheet (Single Laser Ø 3.8) | <em>Satu kali/hari awal shift A</em>
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38Db1SetAllOk()" title="Set semua item * (✔/✖) ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle">
        <thead align="center">
            <tr>
                <th colspan="5" scope="col">
                    PIN DIE BONDING 1 MACHINE START UP CHECK SHEET (Single Laser Ø 3.8 - SM-P1-002 REV. 01)
                </th>
            </tr>
            <tr>
                <th style="width: 55px;">No</th>
                <th colspan="2">Start Up Check Item</th>
                <th style="min-width: 195px;">Standard</th>
                <th style="min-width: 185px;">Hasil Start Up</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2" class="text-center fw-bold">1</td>
                <td rowspan="2">@ Pressure</td>
                <td>Air Pressure</td>
                <td>0.30 ~ 0.50 MPa</td>
                <td><input class="form-control text-center sl38-db1-num" data-min="0.30" data-max="0.50" type="number" step="0.001" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="0.30 ~ 0.50"></td>
            </tr>
            <tr>
                <td>N2 Pressure</td>
                <td>0.14 ~ 0.16 MPa</td>
                <td><input class="form-control text-center sl38-db1-num" data-min="0.14" data-max="0.16" type="number" step="0.001" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="0.14 ~ 0.16"></td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">2</td>
                <td rowspan="2">@ Vacuum Pressure</td>
                <td>D/B Collet</td>
                <td>-80.0 kPa atau kurang</td>
                <td><input class="form-control text-center sl38-db1-num" data-max="-80" type="number" step="0.1" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="&le; -80.0"></td>
            </tr>
            <tr>
                <td>Middle Collet</td>
                <td>-80.0 kPa atau kurang</td>
                <td><input class="form-control text-center sl38-db1-num" data-max="-80" type="number" step="0.1" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="&le; -80.0"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">3</td>
                <td colspan="2">@ Collet Load</td>
                <td>0.8 ~ 1.2 N</td>
                <td><input class="form-control text-center sl38-db1-num" data-min="0.8" data-max="1.2" type="number" step="0.01" id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="0.8 ~ 1.2"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">4</td>
                <td colspan="2">@ Needle Push Up Level</td>
                <td>0.4 ~ 0.6 mm</td>
                <td><input class="form-control text-center sl38-db1-num" data-min="0.4" data-max="0.6" type="number" step="0.01" id="par006" name="par006" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="0.4 ~ 0.6"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">5</td>
                <td colspan="3">* Pengecekan posisi die bonding<br><small class="text-muted">(Check posisi die bonding pada monitor)</small></td>
                <td><?= renderDb1OkNg('par007', hcGetInputVal($alldata ?? null, 0, 'par007')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">6</td>
                <td colspan="3">* Needle and collet Check the shape and dirt<br><small class="text-muted">(Bersihkan dengan Cotton Bud)</small></td>
                <td><?= renderDb1OkNg('par008', hcGetInputVal($alldata ?? null, 0, 'par008')) ?></td>
            </tr>
            <tr>
                <td rowspan="3" class="text-center fw-bold">7</td>
                <td rowspan="3">@ Collet down position</td>
                <td>Chip sheet</td>
                <td>-80 ~ -120 &mu;m</td>
                <td><input class="form-control text-center sl38-db1-num" data-min="-120" data-max="-80" type="number" step="0.1" id="par009" name="par009" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par009')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="-120 ~ -80"></td>
            </tr>
            <tr>
                <td>Middle stage</td>
                <td>-80 ~ -120 &mu;m</td>
                <td><input class="form-control text-center sl38-db1-num" data-min="-120" data-max="-80" type="number" step="0.1" id="par010" name="par010" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par010')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="-120 ~ -80"></td>
            </tr>
            <tr>
                <td>D/B Stage</td>
                <td>-80 ~ -120 &mu;m</td>
                <td><input class="form-control text-center sl38-db1-num" data-min="-120" data-max="-80" type="number" step="0.1" id="par011" name="par011" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par011')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="-120 ~ -80"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">8</td>
                <td colspan="3">* Pengecekan kondisi collet guide <small class="text-muted">(Check apakah collet guide goyang)</small></td>
                <td><?= renderDb1OkNg('par012', hcGetInputVal($alldata ?? null, 0, 'par012')) ?></td>
            </tr>
            <tr>
                <td rowspan="3" class="text-center fw-bold">9</td>
                <td rowspan="3">@ Dispenser indication</td>
                <td>Air Pressure</td>
                <td>0.05 ~ 0.30 MPa</td>
                <td><input class="form-control text-center sl38-db1-num" data-min="0.05" data-max="0.30" type="number" step="0.001" id="par013" name="par013" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="0.05 ~ 0.30"></td>
            </tr>
            <tr>
                <td>Dispense Time</td>
                <td>20 ~ 100 ms</td>
                <td><input class="form-control text-center sl38-db1-num" data-min="20" data-max="100" type="number" step="0.1" id="par014" name="par014" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="20 ~ 100"></td>
            </tr>
            <tr>
                <td>Vacuum Pressure</td>
                <td>-0.3 ~ -0.1 kPa</td>
                <td><input class="form-control text-center sl38-db1-num" data-min="-0.3" data-max="-0.1" type="number" step="0.01" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" oninput="sl38Db1CheckNum(this)" placeholder="-0.3 ~ -0.1"></td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">10</td>
                <td rowspan="2" colspan="2">* Check kondisi Ag Paste</td>
                <td>Posisi</td>
                <td><?= renderDb1OkNg('par016', hcGetInputVal($alldata ?? null, 0, 'par016')) ?></td>
            </tr>
            <tr>
                <td>Quantity</td>
                <td><?= renderDb1OkNg('par017', hcGetInputVal($alldata ?? null, 0, 'par017')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">11</td>
                <td colspan="3">* Cleaning Machine<br><small class="text-muted">(Bersihkan mesin dan lingkungan sekitarnya dari debu dan kotoran)</small></td>
                <td><?= renderDb1OkNg('par018', hcGetInputVal($alldata ?? null, 0, 'par018')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">12</td>
                <td colspan="3">* Check the dropped material<br><small class="text-muted">(Pengecekan apakah ada material yang jatuh seperti chip, stem, dll)</small></td>
                <td><?= renderDb1OkNg('par019', hcGetInputVal($alldata ?? null, 0, 'par019')) ?></td>
            </tr>
            <tr class="table-light">
                <td colspan="4" class="fw-bold text-end">Note #:</td>
                <td>
                    <input class="form-control" type="text" id="par020" name="par020" data-is-note="1" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>" placeholder="Catatan / Adjustment / Part">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl38Db1SetAllOk() {
    var box = document.getElementById('sl38-s-db1');
    if (!box) return;
    box.querySelectorAll('.db1-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
function sl38Db1CheckNum(el) {
    var raw = (el.value || '').trim().replace(',', '.');
    if (raw === '' || isNaN(Number(raw))) { el.style.backgroundColor = ''; el.style.color = ''; el.style.fontWeight = ''; return; }
    var v = parseFloat(raw), bad = false;
    if (el.dataset.min !== undefined && el.dataset.min !== '' && v < parseFloat(el.dataset.min)) bad = true;
    if (el.dataset.max !== undefined && el.dataset.max !== '' && v > parseFloat(el.dataset.max)) bad = true;
    if (bad) {
        el.style.backgroundColor = '#f8d7da'; el.style.color = '#842029'; el.style.fontWeight = 'bold';
    } else {
        el.style.backgroundColor = '#d1e7dd'; el.style.color = '#0f5132'; el.style.fontWeight = 'normal';
    }
}
(function() {
    var box = document.getElementById('sl38-s-db1');
    if (!box) return;
    box.querySelectorAll('.sl38-db1-num').forEach(sl38Db1CheckNum);
})();
</script>
