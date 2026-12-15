<?php
/**
 * HARD CODE FORM INPUT - FL18-S-CS (Revisi 3)
 * Kategori      : startup
 * Lokasi Target : app/Views/layout/fl18/input/startup/fl18-s-cs.php
 * Digenerate    : 2026-12-01 01:43:46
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
?>
<div class="table-responsive" id="fl18-s-cs">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="revision_id" name="revision_id" value="349">
    <?php if (isset($alldata) && isset($number)): ?>
        <input type="hidden" id="number-edit" name="number-edit" value="<?= esc($number) ?>">
    <?php endif; ?>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="6" scope="col">CAP SET</th>
            </tr>
            <tr>
                <th scope="col" width="5%">No</th>
                <th colspan="3" scope="col">Start up Check Item</th>
                <th scope="col">Standard</th>
                <th colspan="1" scope="col" width="24%">Data</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2" class="fw-bold">1</td>
                <td rowspan="2" colspan="3">* Cleaning Part Feeder</td>
                <td rowspan="1" colspan="1">Hopper</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par001'); ?><select class="form-control form-select dyn-input-el" id="par001" name="par001"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Part</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par002'); ?><select class="form-control form-select dyn-input-el" id="par002" name="par002"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="2" class="fw-bold">2</td>
                <td rowspan="2" colspan="3">* Cleaning PP Head</td>
                <td rowspan="1" colspan="1">Head A</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par003'); ?><select class="form-control form-select dyn-input-el" id="par003" name="par003"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Head B</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par004'); ?><select class="form-control form-select dyn-input-el" id="par004" name="par004"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">3</td>
                <td rowspan="1" colspan="3">* Main Air Pressure</td>
                <td rowspan="1" colspan="1">0.38 ~ 0.42 Mpa</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" data-min="0.38" data-orig-min="0.38" data-max="0.42" data-orig-max="0.42" data-param-name="0.38 ~ 0.42 Mpa"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.38 ~ 0.42</small></td>
            </tr>
            <tr>
                <td rowspan="2" class="fw-bold">4</td>
                <td rowspan="2" colspan="2">@ Part Feeder Pressure</td>
                <td rowspan="1" colspan="1">Head A</td>
                <td rowspan="1" colspan="1">0.38 ~ 0.42 Mpa</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par006" name="par006" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>" data-min="0.38" data-orig-min="0.38" data-max="0.42" data-orig-max="0.42" data-param-name="0.38 ~ 0.42 Mpa"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.38 ~ 0.42</small></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Head B</td>
                <td rowspan="1" colspan="1">0.38 ~ 0.42 Mpa</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par007" name="par007" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par007')) ?>" data-min="0.38" data-orig-min="0.38" data-max="0.42" data-orig-max="0.42" data-param-name="0.38 ~ 0.42 Mpa"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.38 ~ 0.42</small></td>
            </tr>
            <tr>
                <td rowspan="6" class="fw-bold">5</td>
                <td rowspan="6" colspan="1">@ Part Feeder Controler</td>
                <td rowspan="3" colspan="1">Head A</td>
                <td rowspan="1" colspan="1">Linear</td>
                <td rowspan="1" colspan="1">70.0 ± 7.0</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par008" name="par008" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par008')) ?>" data-min="63" data-orig-min="63" data-max="77" data-orig-max="77" data-param-name="70.0 ± 7.0"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 63 ~ 77</small></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Part</td>
                <td rowspan="1" colspan="1">23.0 ± 2.3</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par009" name="par009" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par009')) ?>" data-min="20.7" data-orig-min="20.7" data-max="25.3" data-orig-max="25.3" data-param-name="23.0 ± 2.3"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 20.7 ~ 25.3</small></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Hooper</td>
                <td rowspan="1" colspan="1">4.0 ± 0.4</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par010" name="par010" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par010')) ?>" data-min="3.6" data-orig-min="3.6" data-max="4.4" data-orig-max="4.4" data-param-name="4.0 ± 0.4"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 3.6 ~ 4.4</small></td>
            </tr>
            <tr>
                <td rowspan="3" colspan="1">Head B</td>
                <td rowspan="1" colspan="1">Linear</td>
                <td rowspan="1" colspan="1">70.0 ± 7.0</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par011" name="par011" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par011')) ?>" data-min="63" data-orig-min="63" data-max="77" data-orig-max="77" data-param-name="70.0 ± 7.0"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 63 ~ 77</small></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Part</td>
                <td rowspan="1" colspan="1">23.0 ± 2.3</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par012" name="par012" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par012')) ?>" data-min="20.7" data-orig-min="20.7" data-max="25.3" data-orig-max="25.3" data-param-name="23.0 ± 2.3"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 20.7 ~ 25.3</small></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Hooper</td>
                <td rowspan="1" colspan="1">4.0 ± 0.4</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par013" name="par013" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" data-min="3.6" data-orig-min="3.6" data-max="4.4" data-orig-max="4.4" data-param-name="4.0 ± 0.4"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 3.6 ~ 4.4</small></td>
            </tr>
            <tr>
                <td rowspan="2" class="fw-bold">6</td>
                <td rowspan="2" colspan="2">* Ion Blower</td>
                <td rowspan="1" colspan="1">SW</td>
                <td rowspan="1" colspan="1">ON</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par014'); ?><select class="form-control form-select dyn-input-el" id="par014" name="par014"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Vol</td>
                <td rowspan="1" colspan="1">MIN</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par015'); ?><select class="form-control form-select dyn-input-el" id="par015" name="par015"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">7</td>
                <td rowspan="1" colspan="4">Note</td>
                <td colspan="1"><input type="text" class="form-control dyn-input-el" style="min-width: 110px; " id="par016" name="par016" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>" data-is-note="1"></td>
            </tr>
        </tbody>
    </table>
    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SOP Pemeriksaan:</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">Catatan
@: isi kolom dengan nilai (value) di mesin
*: Beri tanda V jika OK/Good dan X jika NG
#: isi bagian note apabila ada penggantian part</div>
    </div>
</div>

<script>
(function() {
    let container = document.getElementById('fl18-s-cs');
    if (!container) return;

    function checkInputMinMax(el, triggerAlert = false) {
        if (!el || el.value === '' || el.value === '-' || el.disabled) {
            el.dataset.hasError = "0";
            el.style.backgroundColor = el.hasAttribute('readonly') ? '#e9ecef' : '';
            if (typeof syncErrorCount === 'function') syncErrorCount();
            return;
        }
        let val = parseFloat(el.value);
        let rentangGandaAttr = el.getAttribute('data-rentang-ganda');

        if (rentangGandaAttr && rentangGandaAttr.trim() !== '') {
            let parts = [];
            try {
                if (rentangGandaAttr.startsWith('[') || rentangGandaAttr.startsWith('{')) {
                    let parsed = JSON.parse(rentangGandaAttr);
                    if (Array.isArray(parsed) && parsed.length >= 2) {
                        parts = [parseFloat(parsed[0].min), parseFloat(parsed[0].max), parseFloat(parsed[1].min), parseFloat(parsed[1].max)];
                    }
                } else {
                    parts = rentangGandaAttr.split(',').map(s => parseFloat(s.trim()));
                }
            } catch (e) {}

            if (parts.length === 4 && !parts.some(isNaN)) {
                let [min1, max1, min2, max2] = parts;
                let isValid = (!isNaN(val) && ((val >= min1 && val <= max1) || (val >= min2 && val <= max2)));
                el.dataset.hasError = isValid ? "0" : "1";
                el.style.backgroundColor = isValid ? (el.hasAttribute('readonly') ? '#e9ecef' : '') : '#ffcccc';
                if (!isValid && triggerAlert && typeof changeRange2 === 'function' && el.id) {
                    changeRange2(el.id, min1, max1, min2, max2);
                }
                if (typeof syncErrorCount === 'function') syncErrorCount();
                return;
            }
        }

        let minAttr = el.getAttribute('data-min');
        let maxAttr = el.getAttribute('data-max');
        let min = (minAttr !== null && minAttr !== '') ? parseFloat(minAttr) : -999999999;
        let max = (maxAttr !== null && maxAttr !== '') ? parseFloat(maxAttr) : 999999999;

        if (isNaN(val) || val < min || val > max) {
            el.dataset.hasError = "1";
            el.style.backgroundColor = '#ffcccc';
        } else {
            el.dataset.hasError = "0";
            el.style.backgroundColor = el.hasAttribute('readonly') ? '#e9ecef' : '';
        }

        if (typeof syncErrorCount === 'function') syncErrorCount();
        if (triggerAlert && typeof changeRange === 'function' && el.id && (min > -999999999 || max < 999999999)) {
            changeRange(el.id, min, max);
        }
    }

    function syncUnitInputGroup(colId, isFinishedTyping = false) {
        let valEl = document.getElementById(colId + '_val');
        let unitEl = document.getElementById(colId + '_unit');
        let hiddenEl = document.getElementById(colId);
        if (!valEl || !unitEl || !hiddenEl) return;

        let selectedOpt = unitEl.options[unitEl.selectedIndex];
        if (selectedOpt) {
            valEl.setAttribute('data-min', selectedOpt.getAttribute('data-min') || '');
            valEl.setAttribute('data-max', selectedOpt.getAttribute('data-max') || '');
        }
        hiddenEl.value = (valEl.value !== '') ? (valEl.value + ' ' + unitEl.value) : '';
        if (isFinishedTyping) checkInputMinMax(valEl, true);
    }

    function enforceExclusiveGroups() {
        let groups = {};
        container.querySelectorAll('[data-exclusive-group]').forEach(function(el) {
            let grp = el.getAttribute('data-exclusive-group');
            if (!groups[grp]) groups[grp] = [];
            groups[grp].push(el);
        });
        Object.keys(groups).forEach(function(grp) {
            let items = groups[grp];
            let filledItem = items.find(el => el.value !== '' && el.value !== '-');
            items.forEach(function(el) {
                let unitSibling = el.id.endsWith('_val') ? document.getElementById(el.id.replace('_val', '_unit')) : null;
                if (filledItem && el !== filledItem) {
                    el.disabled = true;
                    el.style.backgroundColor = '#e2e8f0';
                    if (unitSibling) unitSibling.disabled = true;
                } else {
                    el.disabled = false;
                    if (el.value === '' && !el.hasAttribute('readonly')) el.style.backgroundColor = '';
                    if (unitSibling) unitSibling.disabled = false;
                }
            });
        });
    }

    function recalculateFormulas() {
        container.querySelectorAll('[data-formula-type]').forEach(function(targetEl) {
            let fType = targetEl.getAttribute('data-formula-type');
            let inEl = document.getElementById(targetEl.getAttribute('data-in-col'));
            let outEl = document.getElementById(targetEl.getAttribute('data-out-col'));
            if (!inEl || !outEl) return;
            let inVal = parseFloat(inEl.value);
            let outVal = parseFloat(outEl.value);
            if (isNaN(inVal) || isNaN(outVal)) {
                targetEl.value = '';
                targetEl.style.backgroundColor = '#e9ecef';
                return;
            }
            if (fType === 'ng') {
                let ng = inVal - outVal;
                targetEl.value = Number.isInteger(ng) ? ng : parseFloat(ng.toFixed(4));
                targetEl.style.backgroundColor = (ng < 0) ? '#ffcccc' : '#e9ecef';
            } else if (fType === 'yield') {
                targetEl.value = (inVal <= 0) ? 0 : parseFloat(((outVal / inVal) * 100).toFixed(2));
                targetEl.style.backgroundColor = (outVal > inVal || outVal < 0) ? '#ffcccc' : '#e9ecef';
            }
        });
    }

    function evaluateAutoJudgments() {
        let autoJudgInputs = container.querySelectorAll('.dyn-auto-judgment');
        if (autoJudgInputs.length === 0) return;
        let isStandby = !!((document.getElementById('is-standby') && document.getElementById('is-standby').checked) || (document.getElementById('is-libur') && document.getElementById('is-libur').checked));

        autoJudgInputs.forEach(function(judgInput) {
            if (isStandby) {
                judgInput.value = '-';
                judgInput.style.backgroundColor = '#e9ecef';
                return;
            }
            let targetFilter = (judgInput.getAttribute('data-target-eval') || '*').trim();
            let targetCols = (targetFilter === '*' || targetFilter === '') ? null : targetFilter.split(',').map(s => s.trim().toLowerCase());
            let hasNg = false, allFilled = true, inputsToEvaluate = [];

            container.querySelectorAll('.dyn-input-el').forEach(function(inp) {
                if (inp.classList.contains('dyn-auto-judgment')) return;
                let colName = (inp.getAttribute('name') || inp.id || '').toLowerCase();
                if (colName.endsWith('_unit')) return;
                if (targetCols && !targetCols.includes(colName)) return;
                inputsToEvaluate.push(inp);
            });

            inputsToEvaluate.forEach(function(inp) {
                if (inp.disabled) return;
                let val = (inp.value || '').trim();
                if (inp.dataset.hasError === '1' || inp.style.backgroundColor === '#ffcccc' || inp.style.backgroundColor === 'rgb(255, 204, 204)') hasNg = true;
                if (val === '✖' || val === 'X' || val.toUpperCase().indexOf('NG') !== -1) hasNg = true;
                let isOptNote = (inp.getAttribute('data-is-note') === '1' && inp.getAttribute('data-is-required') !== '1');
                if (!inp.getAttribute('data-exclusive-group') && val === '' && !inp.hasAttribute('readonly') && !isOptNote) allFilled = false;
            });

            if (hasNg) {
                judgInput.value = '✖';
                judgInput.style.backgroundColor = '#f8d7da';
                judgInput.style.color = '#721c24';
            } else if (allFilled && inputsToEvaluate.length > 0) {
                judgInput.value = '✔';
                judgInput.style.backgroundColor = '#d1e7dd';
                judgInput.style.color = '#0f5132';
            } else {
                judgInput.value = '';
                judgInput.style.backgroundColor = '#f8f9fa';
            }
        });
    }

    container.querySelectorAll('.dyn-std-selector').forEach(function(sel) {
        function updateStdGroup() {
            let domId = sel.getAttribute('data-dom-id');
            let dbCol = sel.getAttribute('data-db-col');
            let opt = sel.options[sel.selectedIndex];
            let minVal = opt ? opt.getAttribute('data-min') : '';
            let lblSpan = document.getElementById('lbl_' + domId);
            let hiddenStd = document.getElementById(dbCol);
            if (lblSpan) lblSpan.textContent = minVal || '-';
            if (hiddenStd) hiddenStd.value = minVal || '';
            container.querySelectorAll('[data-dynstd-target="' + domId + '"]').forEach(function(inp) {
                inp.setAttribute('data-min', minVal || '');
                if (inp.value !== '') checkInputMinMax(inp, false);
            });
            evaluateAutoJudgments();
        }
        sel.addEventListener('change', updateStdGroup);
        if (sel.value !== '') updateStdGroup();
    });

    container.querySelectorAll('.dyn-unit-val, .dyn-unit-sel').forEach(function(el) {
        let colId = el.getAttribute('data-target-col');
        el.addEventListener('input', function() { syncUnitInputGroup(colId, false); enforceExclusiveGroups(); evaluateAutoJudgments(); });
        el.addEventListener('change', function() { syncUnitInputGroup(colId, true); enforceExclusiveGroups(); evaluateAutoJudgments(); });
        syncUnitInputGroup(colId, false);
    });

    container.querySelectorAll('.dyn-number-input').forEach(function(el) {
        el.addEventListener('input', function() {
            if (el.value === '' && !el.hasAttribute('readonly')) { el.style.backgroundColor = ''; el.dataset.hasError = '0'; }
            enforceExclusiveGroups(); recalculateFormulas(); evaluateAutoJudgments();
        });
        el.addEventListener('change', function() {
            checkInputMinMax(el, true); enforceExclusiveGroups(); recalculateFormulas(); evaluateAutoJudgments();
        });
    });

    container.querySelectorAll('.dyn-input-el:not(.dyn-number-input):not(.dyn-unit-val)').forEach(function(el) {
        el.addEventListener('change', function() { enforceExclusiveGroups(); evaluateAutoJudgments(); });
        el.addEventListener('input', function() { enforceExclusiveGroups(); evaluateAutoJudgments(); });
    });

    function syncStandbyRequired() {
        let isStandby = !!((document.getElementById('is-standby') && document.getElementById('is-standby').checked) || (document.getElementById('is-libur') && document.getElementById('is-libur').checked));
        container.querySelectorAll('[data-is-required="1"]').forEach(function(el) {
            if (isStandby) el.removeAttribute('required');
            else if (!el.disabled && !el.hasAttribute('readonly')) el.setAttribute('required', 'required');
        });
    }

    ['is-standby', 'is-libur'].forEach(function(toggleId) {
        let toggleEl = document.getElementById(toggleId);
        if (toggleEl) {
            toggleEl.addEventListener('change', function() { syncStandbyRequired(); evaluateAutoJudgments(); });
        }
    });

    container.querySelectorAll('.dyn-preset-variant-selector').forEach(function(vSel) {
        function applyHcPresetVariant() {
            let opt = vSel.options[vSel.selectedIndex];
            let rulesRaw = opt ? opt.getAttribute('data-rules') : '';
            let rules = {};
            if (rulesRaw) { try { rules = JSON.parse(rulesRaw) || {}; } catch (e) { rules = {}; } }
            Object.keys(rules).forEach(function(colKey) {
                let cfg = rules[colKey] || {};
                let targetInp = container.querySelector('#' + colKey + '_val') || container.querySelector('#' + colKey);
                if (!targetInp) return;
                let stdLbl = targetInp.parentElement ? targetInp.parentElement.querySelector('.dyn-std-label') : null;
                let isActive = (cfg.active === undefined || parseInt(cfg.active) === 1);
                if (!isActive) {
                    targetInp.setAttribute('type', 'text'); targetInp.value = '-'; targetInp.readOnly = true;
                    targetInp.removeAttribute('required'); targetInp.dataset.hasError = '0';
                } else {
                    let minV = (cfg.min !== null && cfg.min !== undefined && cfg.min !== '') ? String(cfg.min) : '';
                    let maxV = (cfg.max !== null && cfg.max !== undefined && cfg.max !== '') ? String(cfg.max) : '';
                    if (minV !== '') targetInp.setAttribute('data-min', minV); else targetInp.removeAttribute('data-min');
                    if (maxV !== '') targetInp.setAttribute('data-max', maxV); else targetInp.removeAttribute('data-max');
                    if (stdLbl) stdLbl.textContent = (minV !== '' || maxV !== '') ? ('Std: ' + (minV !== '' ? minV : '-∞') + ' ~ ' + (maxV !== '' ? maxV : '∞')) : '';
                    if (targetInp.value !== '' && targetInp.value !== '-') checkInputMinMax(targetInp, false);
                }
            });
            evaluateAutoJudgments();
        }
        vSel.addEventListener('change', applyHcPresetVariant);
        if (vSel.value !== '') applyHcPresetVariant();
    });

    function applyHcShiftRules() {
        let shEl = document.getElementById('shift-txt');
        let sc = shEl ? (shEl.value || '').trim().toUpperCase() : '';
        if (sc === '1') sc = 'A'; else if (sc === '2') sc = 'B'; else if (sc === '3') sc = 'C';
        container.querySelectorAll('[data-shift-rule]').forEach(function(el) {
            let rule = (el.getAttribute('data-shift-rule') || 'all').toLowerCase();
            let ok = (!sc || rule === 'all' || (rule === 'shift_a' && sc === 'A') || (rule === 'shift_ab' && (sc === 'A' || sc === 'B')) || (rule === 'shift_bc' && (sc === 'B' || sc === 'C')));
            if (!ok) {
                el.setAttribute('data-shift-locked', '1'); el.removeAttribute('required'); el.dataset.hasError = '0';
                if (el.tagName === 'SELECT') {
                    if (!Array.from(el.options).some(function(o) { return o.value === '-'; })) {
                        let o = document.createElement('option'); o.value = '-'; o.textContent = '-'; o.className = 'shift-rule-temp-opt'; el.appendChild(o);
                    }
                    el.value = '-'; el.style.pointerEvents = 'none';
                } else {
                    el.setAttribute('type', 'text'); el.value = '-'; el.readOnly = true;
                }
            } else if (el.getAttribute('data-shift-locked') === '1') {
                el.removeAttribute('data-shift-locked');
                if (el.tagName === 'SELECT') {
                    el.querySelectorAll('.shift-rule-temp-opt').forEach(function(o) { o.remove(); });
                    el.style.pointerEvents = ''; if (el.value === '-') el.value = '';
                } else {
                    if (el.value === '-') el.value = ''; el.readOnly = false;
                }
                if (el.getAttribute('data-is-required') === '1') el.setAttribute('required', 'required');
            }
        });
        evaluateAutoJudgments();
    }
    let shGlobal = document.getElementById('shift-txt');
    if (shGlobal) shGlobal.addEventListener('change', applyHcShiftRules);

    enforceExclusiveGroups();
    applyHcShiftRules();
    syncStandbyRequired();
    recalculateFormulas();
    evaluateAutoJudgments();
})();
</script>