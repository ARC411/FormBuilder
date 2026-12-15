<?php
/**
 * FORM INPUT - SL33-S-AG (NS-D2-006 Revisi 06)
 * Ag Paste Hardening Oven Start Up Check Sheet (Single Laser Ø 3.3)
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
if (!function_exists('renderStartupOkNg')) {
    function renderStartupOkNg(string $id, string $val = '', bool $required = false): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        $reqAttr = $required ? ' required data-is-required="1"' : '';
        return '<select class="form-control form-select text-center dyn-input-el startup-okng-sel" style="min-width: 115px;" id="' . $id . '" name="' . $id . '"' . $reqAttr . '>'
            . '<option value="">-- Pilih --</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
?>
<div class="table-responsive" id="sl33-s-ag">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <?php if (isset($alldata) && isset($number)): ?>
        <input type="hidden" id="number-edit" name="number-edit" value="<?= esc($number) ?>">
    <?php else: ?>
        <input type="hidden" id="number-edit" name="number-edit" value="">
    <?php endif; ?>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="4" scope="col">AG PASTE HARDENING OVEN START UP CHECK SHEET (Single Laser Ø 3.3 - NS-D2-006 REV. 06)</th>
            </tr>
            <tr>
                <th scope="col" width="6%">No</th>
                <th scope="col" width="32%">Start Up Check Item</th>
                <th scope="col" width="36%">Standard</th>
                <th scope="col" width="26%">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span>Hasil Start Up</span>
                        <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="sl33AgSetAllOk()" title="Set semua checklist ke ✔ OK">
                            <i class="bi bi-check-all"></i> Semua ✔ OK
                        </button>
                    </div>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-bold">1</td>
                <td class="text-start">@ Temperature Setting Oven</td>
                <td>150 ~ 160 °C</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" data-min="150" data-orig-min="150" data-max="160" data-orig-max="160" data-param-name="150 ~ 160 °C">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 150 ~ 160</small>
                </td>
            </tr>
            <tr>
                <td rowspan="2" class="fw-bold">2</td>
                <td class="text-start">@ Setting open-close damper</td>
                <td>25% ~ 35%</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" data-min="25" data-orig-min="25" data-max="35" data-orig-max="35" data-param-name="25% ~ 35%">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 25 ~ 35</small>
                </td>
            </tr>
            <tr>
                <td class="text-start">@ Hardening time of silver paste</td>
                <td>90 ~ 120 min</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" data-min="90" data-orig-min="90" data-max="120" data-orig-max="120" data-param-name="90 ~ 120 min">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 90 ~ 120</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">3</td>
                <td class="text-start">- Pintu Oven</td>
                <td class="text-start">Periksa apakah pintu oven rapat saat ditutup <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderStartupOkNg('par004', hcGetInputVal($alldata ?? null, 0, 'par004'), true) ?></td>
            </tr>
            <tr>
                <td class="fw-bold">4</td>
                <td class="text-start">- Membersihkan Oven</td>
                <td class="text-start">Bersihkan Oven dari debu atau kotoran dengan lap dan NG product yang terjatuh <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderStartupOkNg('par005', hcGetInputVal($alldata ?? null, 0, 'par005'), true) ?></td>
            </tr>
            <tr>
                <td colspan="3" class="fw-bold text-start">Note</td>
                <td>
                    <input class="form-control dyn-input-el" type="text" placeholder="Catatan / pergantian part / adjustment" id="par006" name="par006" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>" data-is-note="1">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SOP Pemeriksaan (NS-D2-006 Revisi 06):</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">Time : Satu kali/hari pada awal shift A
@ Tulis hasil pemeriksaan sesuai angka yang ditunjukkan pada masing-masing alat ukur.
- Beri tanda (✔) jika OK/Good atau sudah dilakukan dan beri tanda (✖) jika No Good pada hasil start up check.
- Isi bagian Note apabila melakukan pergantian part, melakukan adjustment, atau kondisi tidak sesuai standart.
- Standard untuk setting open-close damper sama untuk oven type Ps-222 dan PHH-201.</div>
    </div>
</div>

<script>
function sl33AgSetAllOk() {
    var box = document.getElementById('sl33-s-ag');
    if (!box) return;
    box.querySelectorAll('.startup-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
(function() {
    var box = document.getElementById('sl33-s-ag');
    if (!box) return;
    function validateNum(el, triggerAlert) {
        if (!el || el.value === '' || el.value === '-' || el.disabled) {
            el.dataset.hasError = '0';
            el.style.backgroundColor = el.hasAttribute('readonly') ? '#e9ecef' : '';
            if (typeof syncErrorCount === 'function') syncErrorCount();
            return;
        }
        var val = parseFloat(el.value);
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
    box.querySelectorAll('.dyn-number-input').forEach(function(el) {
        el.addEventListener('input', function() { validateNum(el, false); });
        el.addEventListener('change', function() { validateNum(el, true); });
        if (el.value !== '') validateNum(el, false);
    });
})();
</script>
