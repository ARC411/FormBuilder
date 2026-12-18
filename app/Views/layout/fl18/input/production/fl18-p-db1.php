<?php
/**
 * HARD CODE FORM INPUT - FL18-P-DB1 (Revisi 26)
 * Kategori      : production
 * Lokasi Target : app/Views/layout/fl18/input/production/fl18-p-db1.php
 * Digenerate    : 2026-12-16 02:30:13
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
<div class="table-responsive" id="fl18-p-db1">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="revision_id" name="revision_id" value="539">
    <?php if (isset($alldata) && isset($number)): ?>
        <input type="hidden" id="number-edit" name="number-edit" value="<?= esc($number) ?>">
    <?php endif; ?>

    <table class="table table-striped-columns table-bordered align-middle text-center mb-4" style="white-space: nowrap;">
        <thead align="center">
            <tr>
                <th colspan="18" scope="col">LD DIE BONDING 1</th>
            </tr>
            <tr>
                <th class="input-form align-middle" rowspan="3">Condition</th>
                <th class="input-form align-middle" colspan="1" rowspan="3">LD chip Lot no.</th>
                <th class="input-form align-middle" colspan="1" rowspan="3">SM chip Lot no.</th>
                <th class="input-form align-middle" colspan="3" rowspan="2">Quantity (finish)</th>
                <th class="input-form align-middle" colspan="6" rowspan="1">Foregoing Result (20 pcs/lot)</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">Back Side Checking (2pcs/Lot) ≥ 80%</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">Die Bond Strength (2pcs/Lot)</th>
                <th class="input-form align-middle" colspan="1" rowspan="3">Fillet Check * (2pcs/Lot)</th>
                <th class="input-form align-middle" colspan="1" rowspan="3">Mark Check * (2pcs/Lot)</th>
            </tr>
            <tr>
                <th class="input-form align-middle" colspan="2" rowspan="1">SM chip</th>
                <th class="input-form align-middle" colspan="4" rowspan="1">LD chip</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">Sample</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">Sample</th>
            </tr>
            <tr>
                <th class="input-form align-middle" colspan="1" rowspan="1">Input</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Output</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">NG</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Crack</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Chipping</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">LD pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Miss LD chip</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Crack</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Chipping</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">1</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">2</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">1</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">2</th>
            </tr>
        </thead>
        <tbody>
            <tr data-grid-row="Lot No">
                <th scope="row" class="align-middle">Lot No</th>
                <td><input type="text" class="form-control dyn-input-el" style="min-width: 110px; " id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>"></td>
                <td><input type="text" class="form-control dyn-input-el" style="min-width: 110px; " id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>"></td>
                <td rowspan="2" class="align-middle"><input type="number" step="any" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par013" name="par013" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" data-col-name="Input" data-param-name="Input" oninput="if(typeof quantityChange1==='function') quantityChange1();" onchange="if(typeof quantityChange1==='function') quantityChange1();"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td rowspan="2" class="align-middle"><input type="number" step="any" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par014" name="par014" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" data-col-name="Output" data-param-name="Output" oninput="if(typeof quantityChange1==='function') quantityChange1();" onchange="if(typeof quantityChange1==='function') quantityChange1();"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td rowspan="2" class="align-middle"><input type="number" step="any" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; background-color: #e9ecef;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" data-col-name="NG" data-param-name="NG" data-formula-type="ng" data-in-col="par013" data-out-col="par014" readonly><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td rowspan="2" class="align-middle"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par035'); ?><select class="form-select dyn-input-el" id="par035" name="par035" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td rowspan="2" class="align-middle"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par036'); ?><select class="form-select dyn-input-el" id="par036" name="par036" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td rowspan="2" class="align-middle"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par037'); ?><select class="form-select dyn-input-el" id="par037" name="par037" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td rowspan="2" class="align-middle"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par038'); ?><select class="form-select dyn-input-el" id="par038" name="par038" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td rowspan="2" class="align-middle"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par039'); ?><select class="form-select dyn-input-el" id="par039" name="par039" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td rowspan="2" class="align-middle"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par040'); ?><select class="form-select dyn-input-el" id="par040" name="par040" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td rowspan="2" class="align-middle"><input type="number" step="any" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par006" name="par006" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>" data-col-name="1" data-param-name="1"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td rowspan="2" class="align-middle"><input type="number" step="any" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par007" name="par007" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par007')) ?>" data-col-name="2" data-param-name="2"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td rowspan="2" class="align-middle"><input type="number" step="any" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par010" name="par010" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par010')) ?>" data-col-name="1" data-param-name="1"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td rowspan="2" class="align-middle"><input type="number" step="any" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par011" name="par011" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par011')) ?>" data-col-name="2" data-param-name="2"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td rowspan="2" class="align-middle"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par041'); ?><select class="form-select dyn-input-el" id="par041" name="par041" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td rowspan="2" class="align-middle"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par042'); ?><select class="form-select dyn-input-el" id="par042" name="par042" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
            </tr>
            <tr data-grid-row="Qty">
                <th scope="row" class="align-middle">Qty</th>
                <td><input type="text" class="form-control dyn-input-el" style="min-width: 110px; " id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 1, 'par004')) ?>"></td>
                <td><input type="text" class="form-control dyn-input-el" style="min-width: 110px; " id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 1, 'par005')) ?>"></td>
            </tr>
        </tbody>
    </table>
</div>

<script>
(function() {
    let container = document.getElementById('fl18-p-db1');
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
        let isStandby = (document.getElementById('is-standby') && document.getElementById('is-standby').checked);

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
        let isStandby = !!(document.getElementById('is-standby') && document.getElementById('is-standby').checked);
        container.querySelectorAll('[data-is-required="1"]').forEach(function(el) {
            if (isStandby) el.removeAttribute('required');
            else if (!el.disabled && !el.hasAttribute('readonly')) el.setAttribute('required', 'required');
        });
    }

    let standbyEl = document.getElementById('is-standby');
    if (standbyEl) {
        standbyEl.addEventListener('change', function() { syncStandbyRequired(); evaluateAutoJudgments(); });
    }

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