<?php
/**
 * FORM INPUT - SL38-S-LDSM (SM-LM-002 Revisi 02)
 * LDSM Machine Start Up Check Sheet (Single Laser Ø 3.8, Ø 5.6, Ø 9.0)
 * 100% mempertahankan par001..par030 untuk 23 record eksisting + menambahkan Hal. 2 (Item 12..16: par031..par036).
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
if (!function_exists('renderSLdsmOkNg')) {
    function renderSLdsmOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el sldsm-okng-sel" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
$devVal = hcGetInputVal($alldata ?? null, 0, 'par035');
if ($devVal === '') $devVal = 'SL 3.8';
?>
<div class="table-responsive" id="sl38-s-ldsm">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-LM-002 REV. 02</strong> — LDSM Machine Start Up Check Sheet (Single Laser Ø 3.8, Ø 5.6, Ø 9.0) | <em>Satu kali/hari awal shift A</em>
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38SLdsmSetAllOk()" title="Set semua item * (✔/✖) ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle">
        <thead align="center">
            <tr>
                <th colspan="5" scope="col">
                    LDSM MACHINE START UP CHECK SHEET (Single Laser Ø 3.8, Ø 5.6, Ø 9.0 - SM-LM-002 REV. 02)
                </th>
            </tr>
            <tr>
                <th style="width: 55px;">No</th>
                <th colspan="2">Start Up Check Item</th>
                <th style="min-width: 210px;">Standard</th>
                <th style="min-width: 190px;">Hasil Start Up</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="3" class="text-center fw-bold">1</td>
                <td rowspan="2">@ Air Pressure</td>
                <td>Drive Air</td>
                <td rowspan="2">0.4 ~ 0.6 MPa</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-min="0.4" data-max="0.6" type="number" step="0.01" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="0.4 ~ 0.6"></td>
            </tr>
            <tr>
                <td>Blow Air</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-min="0.4" data-max="0.6" type="number" step="0.01" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="0.4 ~ 0.6"></td>
            </tr>
            <tr>
                <td colspan="2">N2 Pressure</td>
                <td>0.20 ~ 0.30 MPa</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-min="0.20" data-max="0.30" type="number" step="0.01" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="0.20 ~ 0.30"></td>
            </tr>
            <tr>
                <td rowspan="12" class="text-center fw-bold">2</td>
                <td rowspan="3">@ Vacuum Source Pressure</td>
                <td>Source Vacuum 1</td>
                <td>-70 kPa atau kurang</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-70" type="number" step="0.1" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -70"></td>
            </tr>
            <tr>
                <td>Source Vacuum 2</td>
                <td rowspan="2">-80 kPa atau kurang</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-80" type="number" step="0.1" id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -80"></td>
            </tr>
            <tr>
                <td>Source Vacuum 3</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-80" type="number" step="0.1" id="par006" name="par006" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -80"></td>
            </tr>
            <tr>
                <td rowspan="9">@ Vacuum Pressure</td>
                <td>Stem Loader PP1</td>
                <td rowspan="3">-70 kPa atau kurang</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-70" type="number" step="0.1" id="par007" name="par007" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par007')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -70"></td>
            </tr>
            <tr>
                <td>Stem Loader PP2</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-70" type="number" step="0.1" id="par008" name="par008" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par008')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -70"></td>
            </tr>
            <tr>
                <td>Stem Loader PP3</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-70" type="number" step="0.1" id="par009" name="par009" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par009')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -70"></td>
            </tr>
            <tr>
                <td>Submount Chip Ring</td>
                <td rowspan="2">-50 kPa atau kurang</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-50" type="number" step="0.1" id="par010" name="par010" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par010')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -50"></td>
            </tr>
            <tr>
                <td>Laser Chip Push-Up Ring</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-50" type="number" step="0.1" id="par011" name="par011" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par011')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -50"></td>
            </tr>
            <tr>
                <td>Stem Unloader PP1</td>
                <td rowspan="3">-70 kPa atau kurang</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-70" type="number" step="0.1" id="par012" name="par012" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par012')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -70"></td>
            </tr>
            <tr>
                <td>Stem Unloader PP2</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-70" type="number" step="0.1" id="par013" name="par013" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -70"></td>
            </tr>
            <tr>
                <td>Stem Unloader PP3</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-70" type="number" step="0.1" id="par014" name="par014" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -70"></td>
            </tr>
            <tr>
                <td>SM Loader PP</td>
                <td>-80 kPa atau kurang</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-max="-80" type="number" step="0.1" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="&le; -80"></td>
            </tr>
            <tr>
                <td rowspan="4" class="text-center fw-bold">3</td>
                <td rowspan="4">@ Collet Load</td>
                <td>LD Pick Up Collet</td>
                <td rowspan="2">0.2 ~ 0.4 N</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-min="0.2" data-max="0.4" type="number" step="0.01" id="par016" name="par016" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="0.2 ~ 0.4"></td>
            </tr>
            <tr>
                <td>LD DB Collet</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-min="0.2" data-max="0.4" type="number" step="0.01" id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="0.2 ~ 0.4"></td>
            </tr>
            <tr>
                <td>SM Pick Up Collet</td>
                <td rowspan="2">0.6 ~ 0.8 N</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-min="0.6" data-max="0.8" type="number" step="0.01" id="par018" name="par018" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="0.6 ~ 0.8"></td>
            </tr>
            <tr>
                <td>SM DB Collet</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-min="0.6" data-max="0.8" type="number" step="0.01" id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="0.6 ~ 0.8"></td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">4</td>
                <td rowspan="2">@ Needle Push Up Level</td>
                <td>LD</td>
                <td rowspan="2">0.2 ~ 0.6 mm</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-min="0.2" data-max="0.6" type="number" step="0.01" id="par020" name="par020" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="0.2 ~ 0.6"></td>
            </tr>
            <tr>
                <td>SM</td>
                <td><input class="form-control text-center sl38-sldsm-num" data-min="0.2" data-max="0.6" type="number" step="0.01" id="par021" name="par021" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>" oninput="sl38SLdsmCheckNum(this)" placeholder="0.2 ~ 0.6"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">5</td>
                <td>* Cleaning</td>
                <td>LD collet, SM collet, Stem collet dan masing-masing stage</td>
                <td>Bersihkan dengan cotton bud dan basahi dengan alkohol</td>
                <td><?= renderSLdsmOkNg('par022', hcGetInputVal($alldata ?? null, 0, 'par022')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">6</td>
                <td colspan="2">* Check the collet guide</td>
                <td>Check apakah collet guide smooth dan stabil</td>
                <td><?= renderSLdsmOkNg('par023', hcGetInputVal($alldata ?? null, 0, 'par023')) ?></td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">7</td>
                <td rowspan="2" colspan="2">* Check arah Ion Blower Fan</td>
                <td>Posisi blower</td>
                <td><?= renderSLdsmOkNg('par024', hcGetInputVal($alldata ?? null, 0, 'par024')) ?></td>
            </tr>
            <tr>
                <td>Putaran blower</td>
                <td><?= renderSLdsmOkNg('par025', hcGetInputVal($alldata ?? null, 0, 'par025')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">8</td>
                <td colspan="2">* Check die bonding position</td>
                <td>Periksa posisi die bonding dengan melihat monitor</td>
                <td><?= renderSLdsmOkNg('par026', hcGetInputVal($alldata ?? null, 0, 'par026')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">9</td>
                <td colspan="2">* Check the electromagnetic lock</td>
                <td>Periksa the lock "ON" pada saat pengoperasian auto</td>
                <td><?= renderSLdsmOkNg('par027', hcGetInputVal($alldata ?? null, 0, 'par027')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">10</td>
                <td colspan="2">* Cleaning Machine</td>
                <td>Bersihkan mesin dan lingkungan sekitarnya dari debu dan kotoran</td>
                <td><?= renderSLdsmOkNg('par028', hcGetInputVal($alldata ?? null, 0, 'par028')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">11</td>
                <td colspan="2">* Check the die bonding setting</td>
                <td>Periksa apakah pengaturan heater dan parameter sudah benar</td>
                <td><?= renderSLdsmOkNg('par029', hcGetInputVal($alldata ?? null, 0, 'par029')) ?></td>
            </tr>
            <tr>
                <td rowspan="2" class="text-center fw-bold">12</td>
                <td rowspan="2">@ N2 (Nitrogen)</td>
                <td>Bonding Stage F</td>
                <td rowspan="2">3 L/min</td>
                <td><input class="form-control text-center" type="number" step="0.1" id="par031" name="par031" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par031')) ?>" placeholder="3 L/min"></td>
            </tr>
            <tr>
                <td>Bonding Stage B</td>
                <td><input class="form-control text-center" type="number" step="0.1" id="par032" name="par032" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par032')) ?>" placeholder="3 L/min"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">13</td>
                <td colspan="2">* Check penutup mesin</td>
                <td>Pastikan bahwa penutup mesin sudah benar</td>
                <td><?= renderSLdsmOkNg('par033', hcGetInputVal($alldata ?? null, 0, 'par033')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">14</td>
                <td colspan="2">* Check collet condition</td>
                <td>Periksa secara visual LD collet dan SM collet (tidak ada foreign object, tidak chipping, collet tidak tersumbat)</td>
                <td><?= renderSLdsmOkNg('par034', hcGetInputVal($alldata ?? null, 0, 'par034')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">15</td>
                <td colspan="3">Device <small class="text-muted">(pilih salah satu)</small></td>
                <td>
                    <select class="form-control form-select text-center" id="par035" name="par035">
                        <option value="SL 3.8"<?= $devVal === 'SL 3.8' ? ' selected' : '' ?>>SL 3.8</option>
                        <option value="SL 5.6"<?= $devVal === 'SL 5.6' ? ' selected' : '' ?>>SL 5.6</option>
                        <option value="SL 9.0"<?= $devVal === 'SL 9.0' ? ' selected' : '' ?>>SL 9.0</option>
                    </select>
                </td>
            </tr>
            <tr>
                <td class="text-center fw-bold">16</td>
                <td colspan="3">* Model</td>
                <td>
                    <input class="form-control text-center" type="text" id="par036" name="par036" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par036')) ?>" placeholder="Nama Model">
                </td>
            </tr>
            <tr class="table-light">
                <td colspan="4" class="fw-bold text-end">Note #:</td>
                <td>
                    <input class="form-control" type="text" id="par030" name="par030" data-is-note="1" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par030')) ?>" placeholder="Catatan / Adjustment / Part">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl38SLdsmSetAllOk() {
    var box = document.getElementById('sl38-s-ldsm');
    if (!box) return;
    box.querySelectorAll('.sldsm-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
function sl38SLdsmCheckNum(el) {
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
    var box = document.getElementById('sl38-s-ldsm');
    if (!box) return;
    box.querySelectorAll('.sl38-sldsm-num').forEach(sl38SLdsmCheckNum);
})();
</script>
