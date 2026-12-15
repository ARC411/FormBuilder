<?php
/**
 * FORM INPUT - SL33-S-DB2C (NS-D2-016 Revisi 06)
 * LD Die Bonding 2 for High Speed Auto Machine Start Up Check Sheet (Single Laser Ø 3.3)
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
if (!function_exists('renderDb2cOkNg')) {
    function renderDb2cOkNg(string $id, string $val = '', string $extraClass = 'db2c-daily-sel', bool $required = true): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        $reqAttr = $required ? ' required data-is-required="1"' : '';
        $defVal = $required ? '' : '-';
        $defLbl = $required ? '-- Pilih --' : '-';
        return '<select class="form-control form-select text-center dyn-input-el ' . $extraClass . '" style="min-width: 115px;" id="' . $id . '" name="' . $id . '"' . $reqAttr . '>'
            . '<option value="' . $defVal . '">' . $defLbl . '</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
?>
<div class="table-responsive" id="sl33-s-db2c">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= (isset($alldata) && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="5" scope="col">
                    LD DIE BONDING 2 FOR HIGH SPEED AUTO MACHINE START UP CHECK SHEET<br>
                    (Single Laser Ø 3.3 - NS-D2-016 REV. 06)
                </th>
            </tr>
            <tr>
                <th scope="col" width="5%">No.</th>
                <th colspan="2" scope="col" width="32%">Start Up Check Item</th>
                <th scope="col" width="37%">Standard</th>
                <th scope="col" width="26%">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span>Hasil Start Up Check</span>
                        <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="sl33Db2cSetAllOk()" title="Set semua checklist wajib ke ✔ OK">
                            <i class="bi bi-check-all"></i> Semua ✔ OK
                        </button>
                    </div>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="2" class="fw-bold">1</td>
                <td rowspan="2" class="text-start">@ Air Pressure</td>
                <td>Transfer</td>
                <td>0.4 ~ 0.49 MPa</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" data-min1="0.4" data-max1="0.49" data-std-label="0.4 ~ 0.49 MPa">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: 0.4 ~ 0.49 MPa</small>
                </td>
            </tr>
            <tr>
                <td>CTBU</td>
                <td>0.08 ~ 0.12 MPa</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" data-min1="0.08" data-max1="0.12" data-std-label="0.08 ~ 0.12 MPa">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: 0.08 ~ 0.12 MPa</small>
                </td>
            </tr>

            <tr>
                <td rowspan="2" class="fw-bold">2</td>
                <td rowspan="2" class="text-start">@ Vacuum level</td>
                <td>Stem transfer</td>
                <td>-80 kPa atau kurang</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" data-max1="-80" data-std-label="&le; -80 kPa">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: &le; -80 kPa</small>
                </td>
            </tr>
            <tr>
                <td>CTBU</td>
                <td>-90 kPa atau kurang</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" data-max1="-90" data-std-label="&le; -90 kPa">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: &le; -90 kPa</small>
                </td>
            </tr>

            <tr>
                <td rowspan="3" class="fw-bold">3</td>
                <td rowspan="3" class="text-start">@ Collet Vacum Level</td>
                <td>A collet</td>
                <td>-80 kPa atau kurang</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" data-max1="-80" data-std-label="&le; -80 kPa">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: &le; -80 kPa</small>
                </td>
            </tr>
            <tr>
                <td>B collet</td>
                <td>-80 kPa atau kurang</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par006" name="par006" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>" data-max1="-80" data-std-label="&le; -80 kPa">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: &le; -80 kPa</small>
                </td>
            </tr>
            <tr>
                <td>Middle stage</td>
                <td>-80 kPa atau kurang</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par007" name="par007" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par007')) ?>" data-max1="-80" data-std-label="&le; -80 kPa">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: &le; -80 kPa</small>
                </td>
            </tr>

            <tr>
                <td rowspan="3" class="fw-bold">4</td>
                <td rowspan="3" colspan="2" class="text-start">* Collet Cleaning</td>
                <td>Collet A <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderDb2cOkNg('par008', hcGetInputVal($alldata ?? null, 0, 'par008'), 'db2c-daily-sel', true) ?></td>
            </tr>
            <tr>
                <td>Collet B <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderDb2cOkNg('par009', hcGetInputVal($alldata ?? null, 0, 'par009'), 'db2c-daily-sel', true) ?></td>
            </tr>
            <tr>
                <td>Middle Collet <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderDb2cOkNg('par010', hcGetInputVal($alldata ?? null, 0, 'par010'), 'db2c-daily-sel', true) ?></td>
            </tr>

            <tr>
                <td class="fw-bold">5</td>
                <td colspan="2" class="text-start">* Cek kondisi collet guide</td>
                <td class="text-start">Cek kondisi collet guide goyang atau tidak <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderDb2cOkNg('par011', hcGetInputVal($alldata ?? null, 0, 'par011'), 'db2c-daily-sel', true) ?></td>
            </tr>

            <tr>
                <td rowspan="2" class="fw-bold">6</td>
                <td rowspan="2" colspan="2" class="text-start">@ Collet Load</td>
                <td>Collet A : 0.49 ~ 0.88 N (49 ~ 88 gr)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par012" name="par012" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par012')) ?>" data-min1="0.49" data-max1="0.88" data-min2="49" data-max2="88" data-std-label="0.49 ~ 0.88 N atau 49 ~ 88 gr">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: 0.49~0.88 N / 49~88 gr</small>
                </td>
            </tr>
            <tr>
                <td>Collet B : 0.69 ~ 1.47 N (69 ~ 147 gr)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par013" name="par013" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" data-min1="0.69" data-max1="1.47" data-min2="69" data-max2="147" data-std-label="0.69 ~ 1.47 N atau 69 ~ 147 gr">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: 0.69~1.47 N / 69~147 gr</small>
                </td>
            </tr>

            <tr>
                <td class="fw-bold">7</td>
                <td colspan="2" class="text-start">@ Needle Push Up Level</td>
                <td>0.20 ~ 0.60 mm / 0.40 ~ 0.80 mm</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par014" name="par014" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" data-min1="0.2" data-max1="0.6" data-min2="0.4" data-max2="0.8" data-std-label="0.20 ~ 0.60 mm atau 0.40 ~ 0.80 mm">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: 0.20~0.60 / 0.40~0.80 mm</small>
                </td>
            </tr>

            <tr>
                <td class="fw-bold">8</td>
                <td colspan="2" class="text-start">* Cek posisi die bonding pada monitor</td>
                <td class="text-start">Pergeseran LD maksimal 2 mm dari cursor <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderDb2cOkNg('par015', hcGetInputVal($alldata ?? null, 0, 'par015'), 'db2c-daily-sel', true) ?></td>
            </tr>

            <tr>
                <td rowspan="6" class="fw-bold">9</td>
                <td rowspan="6" class="text-start">Ag Paste Dispenser</td>
                <td rowspan="3">Digital</td>
                <td class="text-start">@ Air Pressure : 0.005 ~ 0.1 MPa (5 ~ 100 kPa)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par016" name="par016" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>" data-min1="0.005" data-max1="0.1" data-min2="5" data-max2="100" data-std-label="0.005 ~ 0.1 MPa atau 5 ~ 100 kPa">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: 0.005~0.1 MPa / 5~100 kPa</small>
                </td>
            </tr>
            <tr>
                <td class="text-start">@ Dispense Time : 5 ~ 100 ms (0.005 ~ 0.100 s)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" data-min1="5" data-max1="100" data-min2="0.005" data-max2="0.1" data-std-label="5 ~ 100 ms atau 0.005 ~ 0.100 s">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: 5~100 ms / 0.005~0.100 s</small>
                </td>
            </tr>
            <tr>
                <td class="text-start">@ Suction force : -0.4 ~ 0 kPa</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par018" name="par018" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" data-min1="-0.4" data-max1="0" data-std-label="-0.4 ~ 0 kPa">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: -0.4 ~ 0 kPa</small>
                </td>
            </tr>
            <tr>
                <td rowspan="3">Analog</td>
                <td class="text-start">@ Air Pressure : 0.01 ~ 0.10 MPa (10 ~ 100 kPa)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" data-min1="0.01" data-max1="0.1" data-min2="10" data-max2="100" data-std-label="0.01 ~ 0.10 MPa atau 10 ~ 100 kPa">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: 0.01~0.10 MPa / 10~100 kPa</small>
                </td>
            </tr>
            <tr>
                <td class="text-start">@ Dispense Time : 10 ~ 100 ms (0.010 ~ 0.100 s)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par020" name="par020" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>" data-min1="10" data-max1="100" data-min2="0.01" data-max2="0.1" data-std-label="10 ~ 100 ms atau 0.010 ~ 0.100 s">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: 10~100 ms / 0.010~0.100 s</small>
                </td>
            </tr>
            <tr>
                <td class="text-start">* Suction force : kurang dari 1/6 dari posisi closed<br><small class="text-muted">(putaran berlawanan arah jarum jam)* (opsional jika tipe Digital)</small></td>
                <td><?= renderDb2cOkNg('par021', hcGetInputVal($alldata ?? null, 0, 'par021'), 'db2c-opt-sel', false) ?></td>
            </tr>

            <tr>
                <td rowspan="2" class="fw-bold">10</td>
                <td rowspan="2" colspan="2" class="text-start">Ag Paste Condition</td>
                <td class="text-start">* Posisi <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderDb2cOkNg('par022', hcGetInputVal($alldata ?? null, 0, 'par022'), 'db2c-daily-sel', true) ?></td>
            </tr>
            <tr>
                <td class="text-start">@ Quantity</td>
                <td>
                    <input class="form-control text-center dyn-input-el" type="text" id="par023" name="par023" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par023')) ?>" placeholder="Nilai quantity">
                </td>
            </tr>

            <tr>
                <td rowspan="2" class="fw-bold">11</td>
                <td rowspan="2" colspan="2" class="text-start">* Direction Ion Blower Fan</td>
                <td class="text-start">Posisi blower <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderDb2cOkNg('par024', hcGetInputVal($alldata ?? null, 0, 'par024'), 'db2c-daily-sel', true) ?></td>
            </tr>
            <tr>
                <td class="text-start">Putaran blower <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderDb2cOkNg('par025', hcGetInputVal($alldata ?? null, 0, 'par025'), 'db2c-daily-sel', true) ?></td>
            </tr>

            <tr>
                <td class="fw-bold">12</td>
                <td colspan="2" class="text-start">* Cek Stem Nozzle Condition</td>
                <td class="text-start">Tidak ada gompal atau crack pada stem nozzle <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderDb2cOkNg('par026', hcGetInputVal($alldata ?? null, 0, 'par026'), 'db2c-daily-sel', true) ?></td>
            </tr>

            <tr>
                <td rowspan="3" class="fw-bold">13</td>
                <td rowspan="3" class="text-start">@ Bonding Offset Parameter</td>
                <td>X</td>
                <td>-20 ~ 20 (65516 ~ 65556)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par027" name="par027" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par027')) ?>" data-min1="-20" data-max1="20" data-min2="65516" data-max2="65556" data-std-label="-20 ~ 20 atau 65516 ~ 65556">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: -20~20 / 65516~65556</small>
                </td>
            </tr>
            <tr>
                <td>Y</td>
                <td>-20 ~ 20 (65516 ~ 65556)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par028" name="par028" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par028')) ?>" data-min1="-20" data-max1="20" data-min2="65516" data-max2="65556" data-std-label="-20 ~ 20 atau 65516 ~ 65556">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: -20~20 / 65516~65556</small>
                </td>
            </tr>
            <tr>
                <td>&theta;</td>
                <td>-20 ~ 20 (65516 ~ 65556)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-num-dual" type="number" step="0.000000001" id="par029" name="par029" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par029')) ?>" data-min1="-20" data-max1="20" data-min2="65516" data-max2="65556" data-std-label="-20 ~ 20 atau 65516 ~ 65556">
                    <small class="text-muted d-block mt-1" style="font-size:10px;">Std: -20~20 / 65516~65556</small>
                </td>
            </tr>

            <tr>
                <td class="fw-bold">14</td>
                <td colspan="2" class="text-start">* Cleaning Machine</td>
                <td class="text-start">Bersihkan mesin dan lingkungan sekitarnya dari debu dan kotoran <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderDb2cOkNg('par030', hcGetInputVal($alldata ?? null, 0, 'par030'), 'db2c-daily-sel', true) ?></td>
            </tr>

            <tr>
                <td colspan="4" class="fw-bold text-start">Note</td>
                <td>
                    <input class="form-control dyn-input-el" type="text" placeholder="Catatan / pergantian part / adjustment" id="par031" name="par031" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par031')) ?>" data-is-note="1">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Keterangan (NS-D2-016 Revisi 06):</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">Time : Satu kali/hari pada awal shift A
@ : Isi kolom tsb dengan nilai (value) di mesin
* : Pilih (✔) jika hasil sesuai standar, atau (✖) jika tidak sesuai standar
Isi bagian note (catatan) apabila melakukan penggantian part, melakukan adjustment, atau terjadi kondisi yang tidak sesuai dengan standar</div>
    </div>
</div>

<script>
function sl33Db2cSetAllOk() {
    var box = document.getElementById('sl33-s-db2c');
    if (!box) return;
    box.querySelectorAll('.db2c-daily-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
(function() {
    var box = document.getElementById('sl33-s-db2c');
    if (!box) return;
    function validateDual(el, triggerAlert) {
        var raw = (el && el.value ? el.value.trim() : '');
        if (!el || raw === '' || raw === '-' || el.disabled) {
            if (el) {
                el.dataset.hasError = '0';
                el.style.backgroundColor = el.hasAttribute('readonly') ? '#e9ecef' : '';
            }
            if (typeof syncErrorCount === 'function') syncErrorCount();
            return;
        }
        var val = parseFloat(raw.replace(',', '.'));
        var min1 = el.getAttribute('data-min1');
        var max1 = el.getAttribute('data-max1');
        var min2 = el.getAttribute('data-min2');
        var max2 = el.getAttribute('data-max2');
        var ok1 = !isNaN(val) && (min1 === null || min1 === '' || val >= parseFloat(min1)) && (max1 === null || max1 === '' || val <= parseFloat(max1));
        var hasR2 = (min2 !== null && min2 !== '') || (max2 !== null && max2 !== '');
        var ok2 = hasR2 && !isNaN(val) && (min2 === null || min2 === '' || val >= parseFloat(min2)) && (max2 === null || max2 === '' || val <= parseFloat(max2));
        var ok = ok1 || ok2;
        el.dataset.hasError = ok ? '0' : '1';
        el.style.backgroundColor = ok ? '' : '#ffcccc';
        if (typeof syncErrorCount === 'function') syncErrorCount();
        if (!ok && triggerAlert) {
            alert('Perhatian: Nilai input di luar batas standar (' + (el.getAttribute('data-std-label') || '') + ').');
        }
    }
    box.querySelectorAll('.dyn-num-dual').forEach(function(el) {
        el.addEventListener('input', function() { validateDual(el, false); });
        el.addEventListener('change', function() { validateDual(el, true); });
        if (el.value !== '') validateDual(el, false);
    });
})();
</script>
