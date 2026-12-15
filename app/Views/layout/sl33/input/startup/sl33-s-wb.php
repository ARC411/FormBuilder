<?php
/**
 * FORM INPUT - SL33-S-WB (NS-WB-007 Revisi 03)
 * Wire Bond Machine Start Up Check Sheet (Shibaura Type HN-942) (Single Laser Ø 3.3)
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
if (!function_exists('renderWbOkNg')) {
    function renderWbOkNg(string $id, string $val = '', bool $required = true): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        $reqAttr = $required ? ' required data-is-required="1"' : '';
        return '<select class="form-control form-select text-center dyn-input-el wb-okng-sel" style="min-width: 110px;" id="' . $id . '" name="' . $id . '"' . $reqAttr . '>'
            . '<option value="">-- Pilih --</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$capUnit = strtolower(trim(hcGetInputVal($alldata ?? null, 0, 'par005')));
if ($capUnit !== 'point') $capUnit = 'wire';

$bondMatrix = [
    ['label' => 'SEARCH HEIGHT', 'std' => '300 ~ 600',               'cols' => ['par006','par007','par008','par009','par010']],
    ['label' => 'SEARCH LEVEL',  'std' => '1 ~ 6',                   'cols' => ['par011','par012','par013','par014','par015']],
    ['label' => 'POWER',         'std' => '50~80 (2nd PD/SB: 100~150)', 'cols' => ['par016','par017','par018','par019','par020']],
    ['label' => 'TIME (ms)',     'std' => '20 ~ 70',                 'cols' => ['par021','par022','par023','par024','par025']],
    ['label' => 'FORCE (g)',     'std' => '400~700 (2nd PD/SB: 800~1500)', 'cols' => ['par026','par027','par028','par029','par030']],
];
$wireHeaders = ['GND Wire', 'LD Wire', 'SM/Sub Wire', 'PD', '2nd Ball'];
?>
<div class="table-responsive" id="sl33-s-wb">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= (isset($alldata) && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="8" scope="col">
                    WIRE BOND MACHINE START UP CHECK SHEET (Shibaura Type HN-942)<br>
                    (Single Laser Ø 3.3 - NS-WB-007 REV. 03)
                </th>
            </tr>
            <tr>
                <th scope="col" width="5%">No</th>
                <th scope="col" width="24%">Start Up Check Item</th>
                <th scope="col" width="23%">Standard</th>
                <th colspan="5" scope="col" width="48%">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span>Hasil Start Up</span>
                        <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="sl33WbSetAllOk()" title="Set semua checklist ke ✔ OK">
                            <i class="bi bi-check-all"></i> Semua ✔ OK
                        </button>
                    </div>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-bold">1</td>
                <td class="text-start">* Checking of gold wire route<br><small class="text-muted">(Pemeriksaan rute gold wire)</small></td>
                <td class="text-start">Lap dan bersihkan wire guide dan ring guide dengan bemcot beralkohol. <span class="text-danger fw-bold">*</span></td>
                <td colspan="5"><?= renderWbOkNg('par001', hcGetInputVal($alldata ?? null, 0, 'par001'), true) ?></td>
            </tr>
            <tr>
                <td class="fw-bold">2</td>
                <td class="text-start">@ Checking of vacuum pressure<br><small class="text-muted">(Memeriksa nilai vacuum pressure)</small></td>
                <td>-75 ~ -25 kPa</td>
                <td colspan="5">
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" data-min="-75" data-orig-min="-75" data-max="-25" data-orig-max="-25" data-param-name="-75 ~ -25 kPa">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: -75 ~ -25 kPa</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">3</td>
                <td class="text-start">@ Checking of air pressure<br><small class="text-muted">(Memeriksa nilai air pressure)</small></td>
                <td>0.34 ~ 0.59 MPa</td>
                <td colspan="5">
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" data-min="0.34" data-orig-min="0.34" data-max="0.59" data-orig-max="0.59" data-param-name="0.34 ~ 0.59 MPa">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.34 ~ 0.59 MPa</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">4</td>
                <td class="text-start">@ Capillary usage count<br><small class="text-muted">(Pemakaian capillary)</small></td>
                <td>100.000 wire = 200.000 point</td>
                <td colspan="3">
                    <input class="form-control text-center dyn-input-el" type="number" step="1" min="0" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" placeholder="Jumlah pemakaian">
                    <small class="text-muted d-block mt-1" id="wb-cap-std-lbl" style="font-size:10px;">Max: 100000 wire / 200000 point</small>
                </td>
                <td colspan="2">
                    <select class="form-control form-select text-center dyn-input-el" id="par005" name="par005">
                        <option value="wire"<?= $capUnit === 'wire' ? ' selected' : '' ?>>wire (Max 100.000)</option>
                        <option value="point"<?= $capUnit === 'point' ? ' selected' : '' ?>>point (Max 200.000)</option>
                    </select>
                </td>
            </tr>

            <tr>
                <td rowspan="6" class="fw-bold">5</td>
                <td rowspan="6" class="text-start">
                    @ Checking of bonding parameter<br>
                    <small class="text-muted">(Memeriksa parameter bonding)<br>Format: <code>1st / 2nd</code> (Head A/B)<br>Acuan: WI O-W-SLWB-005-xx</small>
                </td>
                <td class="fw-semibold bg-light">Parameter / Standard</td>
                <?php foreach ($wireHeaders as $wh): ?>
                    <td class="fw-semibold bg-light" style="font-size: 0.8rem;"><?= esc($wh) ?><br><small class="text-muted">1st / 2nd</small></td>
                <?php endforeach; ?>
            </tr>
            <?php foreach ($bondMatrix as $bm): ?>
            <tr>
                <td class="text-start">
                    <strong><?= esc($bm['label']) ?></strong><br>
                    <small class="text-muted"><?= esc($bm['std']) ?></small>
                </td>
                <?php foreach ($bm['cols'] as $ci => $colKey): ?>
                <td>
                    <input type="text" class="form-control text-center dyn-input-el" style="min-width: 82px;" id="<?= $colKey ?>" name="<?= $colKey ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $colKey)) ?>" placeholder="1st/2nd" title="<?= esc($bm['label'] . ' - ' . $wireHeaders[$ci]) ?>">
                </td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>

            <tr>
                <td class="fw-bold">6</td>
                <td class="text-start">* Cleaning of machine<br><small class="text-muted">(Membersihkan mesin)</small></td>
                <td class="text-start">Bersihkan mesin dari debu/kotoran dengan lap dan device yang terjatuh <span class="text-danger fw-bold">*</span></td>
                <td colspan="5"><?= renderWbOkNg('par031', hcGetInputVal($alldata ?? null, 0, 'par031'), true) ?></td>
            </tr>

            <tr>
                <td rowspan="2" class="fw-bold">7</td>
                <td rowspan="2" class="text-start">* Measurement 2nd Bond Position of GND Wire<br><small class="text-muted">(Pengukuran Posisi 2nd Bond untuk GND Wire)</small></td>
                <td rowspan="2" class="text-start">Ukur posisi 2nd Bond dengan mesin NEXIF sebanyak 4 pcs; judgment harus OK untuk setiap sample <span class="text-danger fw-bold">*</span></td>
                <td class="fw-semibold bg-light">Sample</td>
                <td class="fw-semibold bg-light">Sample 1</td>
                <td class="fw-semibold bg-light">Sample 2</td>
                <td class="fw-semibold bg-light">Sample 3</td>
                <td class="fw-semibold bg-light">Sample 4</td>
            </tr>
            <tr>
                <td class="fw-semibold">Judgment</td>
                <td><?= renderWbOkNg('par032', hcGetInputVal($alldata ?? null, 0, 'par032'), true) ?></td>
                <td><?= renderWbOkNg('par033', hcGetInputVal($alldata ?? null, 0, 'par033'), true) ?></td>
                <td><?= renderWbOkNg('par034', hcGetInputVal($alldata ?? null, 0, 'par034'), true) ?></td>
                <td><?= renderWbOkNg('par035', hcGetInputVal($alldata ?? null, 0, 'par035'), true) ?></td>
            </tr>

            <tr>
                <td colspan="3" class="fw-bold text-start">Note</td>
                <td colspan="5">
                    <input class="form-control dyn-input-el" type="text" placeholder="Catatan / pergantian part / adjustment" id="par036" name="par036" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par036')) ?>" data-is-note="1">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SOP Pemeriksaan (NS-WB-007 Revisi 03):</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">Time : Satu kali / hari pada awal shift A
@ : Tulis hasil pemeriksaan sesuai dengan angka yang ditunjukkan
* : Pilih (✔) jika kondisi GOOD atau sudah dilakukan dan pilih (✖) jika hasil pemeriksaan NG
- : Isi bagian note (catatan) apabila melakukan penggantian part, melakukan adjustment, atau kondisi tidak sesuai dengan standard
Lihat Work Instruction / WI no O-W-SLWB-005-xx (atau tombol Catatan) untuk tabel standar Bonding Parameter Model GH06510F4A.</div>
    </div>
</div>

<script>
function sl33WbSetAllOk() {
    var box = document.getElementById('sl33-s-wb');
    if (!box) return;
    box.querySelectorAll('.wb-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
(function() {
    var box = document.getElementById('sl33-s-wb');
    if (!box) return;

    function validateNum(el, triggerAlert) {
        var raw = (el && el.value ? el.value.trim() : '');
        if (!el || raw === '' || raw === '-' || el.disabled) {
            if (el) {
                el.dataset.hasError = '0';
                el.style.backgroundColor = '';
            }
            if (typeof syncErrorCount === 'function') syncErrorCount();
            return;
        }
        var val = parseFloat(raw.replace(',', '.'));
        var min = parseFloat(el.getAttribute('data-min'));
        var max = parseFloat(el.getAttribute('data-max'));
        var ok = !isNaN(val) && (isNaN(min) || val >= min) && (isNaN(max) || val <= max);
        el.dataset.hasError = ok ? '0' : '1';
        el.style.backgroundColor = ok ? '' : '#ffcccc';
        if (typeof syncErrorCount === 'function') syncErrorCount();
        if (!ok && triggerAlert && typeof changeRange === 'function') {
            changeRange(el.id, min, max);
        }
    }

    function validateCap(triggerAlert) {
        var capEl = document.getElementById('par004');
        var unitEl = document.getElementById('par005');
        if (!capEl || !unitEl) return;
        var raw = (capEl.value || '').trim();
        if (raw === '' || raw === '-' || capEl.disabled) {
            capEl.dataset.hasError = '0';
            capEl.style.backgroundColor = '';
            if (typeof syncErrorCount === 'function') syncErrorCount();
            return;
        }
        var val = parseFloat(raw.replace(',', '.'));
        var limit = (unitEl.value === 'point') ? 200000 : 100000;
        var ok = !isNaN(val) && val >= 0 && val <= limit;
        capEl.dataset.hasError = ok ? '0' : '1';
        capEl.style.backgroundColor = ok ? '' : '#ffcccc';
        if (typeof syncErrorCount === 'function') syncErrorCount();
        if (!ok && triggerAlert) {
            alert('Perhatian: Pemakaian capillary melebihi batas standar (Max ' + limit.toLocaleString('id-ID') + ' ' + unitEl.value + ').');
        }
    }

    box.querySelectorAll('.dyn-number-input').forEach(function(el) {
        el.addEventListener('input', function() { validateNum(el, false); });
        el.addEventListener('change', function() { validateNum(el, true); });
        if (el.value !== '') validateNum(el, false);
    });
    var capEl = document.getElementById('par004');
    var unitEl = document.getElementById('par005');
    if (capEl && unitEl) {
        capEl.addEventListener('input', function() { validateCap(false); });
        capEl.addEventListener('change', function() { validateCap(true); });
        unitEl.addEventListener('change', function() { validateCap(false); });
        if (capEl.value !== '') validateCap(false);
    }
})();
</script>
