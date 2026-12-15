<?php
/**
 * FORM INPUT - SL33-S-BI (NS-BI-020 Revisi 03)
 * Burn In Auto Machine Start Up Check Sheet (Single Laser 3.3 Diode)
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
if (!function_exists('renderBiOkNg')) {
    function renderBiOkNg(string $id, string $val = '', string $extraClass = '', bool $required = false): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        $reqAttr = $required ? ' required data-is-required="1"' : '';
        return '<select class="form-control form-select text-center dyn-input-el ' . $extraClass . '" style="min-width: 115px;" id="' . $id . '" name="' . $id . '"' . $reqAttr . '>'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$chambers = [
    ['ch' => 'A', 'disp' => 'par003', 'set' => 'par004', 'pname' => 'par019', 'graph' => 'par020'],
    ['ch' => 'B', 'disp' => 'par005', 'set' => 'par006', 'pname' => 'par021', 'graph' => 'par022'],
    ['ch' => 'C', 'disp' => 'par007', 'set' => 'par008', 'pname' => 'par023', 'graph' => 'par024'],
    ['ch' => 'D', 'disp' => 'par009', 'set' => 'par010', 'pname' => 'par025', 'graph' => 'par026'],
    ['ch' => 'E', 'disp' => 'par011', 'set' => 'par012', 'pname' => 'par027', 'graph' => 'par028'],
    ['ch' => 'F', 'disp' => 'par013', 'set' => 'par014', 'pname' => 'par029', 'graph' => 'par030'],
    ['ch' => 'G', 'disp' => 'par015', 'set' => 'par016', 'pname' => 'par031', 'graph' => 'par032'],
    ['ch' => 'H', 'disp' => 'par017', 'set' => 'par018', 'pname' => 'par033', 'graph' => 'par034'],
];
?>
<div class="table-responsive" id="sl33-s-bi">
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
                <th colspan="5" scope="col">BURN IN AUTO MACHINE START UP CHECK SHEET (Single Laser 3.3 Diode - NS-BI-020 REV. 03)</th>
            </tr>
            <tr>
                <th scope="col" width="5%">No</th>
                <th scope="col" width="35%">Start Up Check Item</th>
                <th colspan="2" scope="col" width="34%">Standard</th>
                <th scope="col" width="26%">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span>Start Up Check Result</span>
                        <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="sl33BiSetAllOk()" title="Set semua Iop Graph & Cleaning ke ✔ OK">
                            <i class="bi bi-check-all"></i> Semua ✔ OK
                        </button>
                    </div>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2" class="fw-bold">1</td>
                <td rowspan="2" class="text-start">
                    @ Memeriksa tekanan udara pada mesin set dan reset<br>
                    <small class="text-muted">@ (Checking of air pressure in set and reset machine)</small>
                </td>
                <td colspan="2">Set Machine<br>0.4 ~ 0.6 MPa</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" data-min="0.4" data-orig-min="0.4" data-max="0.6" data-orig-max="0.6" data-param-name="Set Machine 0.4 ~ 0.6 MPa">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.4 ~ 0.6</small>
                </td>
            </tr>
            <tr>
                <td colspan="2">Reset machine<br>0.4 ~ 0.6 MPa</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" data-min="0.4" data-orig-min="0.4" data-max="0.6" data-orig-max="0.6" data-param-name="Reset machine 0.4 ~ 0.6 MPa">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.4 ~ 0.6</small>
                </td>
            </tr>

            <?php foreach ($chambers as $idx => $c): ?>
            <tr>
                <?php if ($idx === 0): ?>
                    <td rowspan="16" class="fw-bold">2</td>
                    <td rowspan="16" class="text-start">
                        * Memeriksa temperatur oven<br>
                        <small class="text-muted">* (Checking of oven temperature)</small><br>
                        <strong>Chamber temp : &plusmn;0.3 &deg;C</strong><br><br>
                        <small>Note :<br>
                        Pemeriksaan ini dilakukan pada saat dalam kondisi paling stabil dalam 1 kali Burn In<br>
                        <em>This checking condition do, when it on most stabil condition at 1 time Burn In</em></small>
                    </td>
                <?php endif; ?>
                <td rowspan="2" class="fw-bold" width="8%"><?= $c['ch'] ?></td>
                <td class="text-start">Display temperature</td>
                <td>
                    <input class="form-control text-center dyn-input-el bi-temp-disp" type="text" inputmode="decimal" data-pair-set="<?= $c['set'] ?>" id="<?= $c['disp'] ?>" name="<?= $c['disp'] ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $c['disp'])) ?>" placeholder="°C / -">
                </td>
            </tr>
            <tr>
                <td class="text-start">Setting temperature</td>
                <td>
                    <input class="form-control text-center dyn-input-el bi-temp-set" type="text" inputmode="decimal" data-pair-disp="<?= $c['disp'] ?>" id="<?= $c['set'] ?>" name="<?= $c['set'] ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $c['set'])) ?>" placeholder="°C / -">
                </td>
            </tr>
            <?php endforeach; ?>

            <?php foreach ($chambers as $idx => $c): ?>
            <tr>
                <?php if ($idx === 0): ?>
                    <td rowspan="16" class="fw-bold">3</td>
                    <td rowspan="16" class="text-start">
                        * Memeriksa hasil print out Iop running graph<br>
                        <small class="text-muted">*(Checking of print out Iop running graph)</small>
                    </td>
                <?php endif; ?>
                <td rowspan="2" class="fw-bold"><?= $c['ch'] ?></td>
                <td class="text-start">Parameter name</td>
                <td>
                    <input class="form-control text-center dyn-input-el" type="text" id="<?= $c['pname'] ?>" name="<?= $c['pname'] ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $c['pname'])) ?>" placeholder="Parameter / -">
                </td>
            </tr>
            <tr>
                <td class="text-start">Iop running graph</td>
                <td><?= renderBiOkNg($c['graph'], hcGetInputVal($alldata ?? null, 0, $c['graph']), 'bi-okng-sel', false) ?></td>
            </tr>
            <?php endforeach; ?>

            <tr>
                <td class="fw-bold">4</td>
                <td class="text-start">
                    * Membersihkan mesin<br>
                    <small class="text-muted">* (Cleaning the machine)</small>
                </td>
                <td colspan="2" class="text-start">
                    Bersihkan mesin setting dan resetting dari debu &amp; device yang terjatuh<br>
                    <small class="text-muted">Clean setting machine and re setting machine from dust &amp; drop device</small>
                    <span class="text-danger fw-bold" title="Wajib diisi">*</span>
                </td>
                <td><?= renderBiOkNg('par035', hcGetInputVal($alldata ?? null, 0, 'par035'), 'bi-okng-sel', true) ?></td>
            </tr>

            <tr>
                <td colspan="4" class="fw-bold text-start">Note</td>
                <td>
                    <input class="form-control dyn-input-el" type="text" id="par036" name="par036" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par036')) ?>" placeholder="Catatan / pergantian part / adjustment" data-is-note="1">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SOP Pemeriksaan (NS-BI-020 Revisi 03):</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">- Tulis hasil pemeriksaan sesuai dengan angka yang ditunjukkan pada masing-masing alat ukur pada mesin.
- * : Jika hasil pengamatan OK pilih (✔) dan jika NG pilih (✖).
- @ : Isi kolom dengan waktu pengerjaan dan nilai (Value) pada alat ukur/mesin.
- Isi bagian note (catatan) apabila melakukan penggantian part, melakukan adjustment, atau kondisi tidak sesuai dengan standard.
- SLB01 = 8 Chamber; SLB02 = 8 Chamber; SLB05 = 8 Chamber.</div>
    </div>
</div>

<script>
function sl33BiSetAllOk() {
    var box = document.getElementById('sl33-s-bi');
    if (!box) return;
    box.querySelectorAll('.bi-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
(function() {
    var box = document.getElementById('sl33-s-bi');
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

    function validateChamberTemp(dispEl, setEl) {
        if (!dispEl || !setEl) return;
        var dRaw = (dispEl.value || '').trim().replace(',', '.');
        var sRaw = (setEl.value || '').trim().replace(',', '.');
        if (dRaw === '' || dRaw === '-' || sRaw === '' || sRaw === '-') {
            dispEl.dataset.hasError = '0';
            dispEl.style.backgroundColor = '';
            return;
        }
        var d = parseFloat(dRaw);
        var s = parseFloat(sRaw);
        if (!isNaN(d) && !isNaN(s) && Math.abs(d - s) > 0.3001) {
            dispEl.dataset.hasError = '1';
            dispEl.style.backgroundColor = '#ffcccc';
        } else {
            dispEl.dataset.hasError = '0';
            dispEl.style.backgroundColor = '';
        }
        if (typeof syncErrorCount === 'function') syncErrorCount();
    }

    box.querySelectorAll('.dyn-number-input').forEach(function(el) {
        el.addEventListener('input', function() { validateNum(el, false); });
        el.addEventListener('change', function() { validateNum(el, true); });
        if (el.value !== '') validateNum(el, false);
    });

    box.querySelectorAll('.bi-temp-disp').forEach(function(dispEl) {
        var setId = dispEl.getAttribute('data-pair-set');
        var setEl = document.getElementById(setId);
        if (!setEl) return;
        var checkFn = function() { validateChamberTemp(dispEl, setEl); };
        dispEl.addEventListener('input', checkFn);
        dispEl.addEventListener('change', checkFn);
        setEl.addEventListener('input', checkFn);
        setEl.addEventListener('change', checkFn);
        checkFn();
    });
})();
</script>
