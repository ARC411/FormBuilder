<?php
/**
 * FORM INPUT - SL33-S-CS (NS-CS-009 Revisi 04, Berlaku 16 November 2026)
 * Cap Seal Machine Start Up Check Sheet (Common SL3.3)
 * DAITOH HCP-2000 (High Speed Without Baking)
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
if (!function_exists('renderCsOkNg')) {
    function renderCsOkNg(string $id, string $val = '', string $extraClass = '', bool $required = false): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        $reqAttr = $required ? ' required data-is-required="1"' : '';
        $defaultLabel = $required ? '-- Pilih --' : '-';
        $defaultVal = $required ? '' : '-';
        return '<select class="form-control form-select text-center dyn-input-el ' . $extraClass . '" style="min-width: 115px;" id="' . $id . '" name="' . $id . '"' . $reqAttr . '>'
            . '<option value="' . $defaultVal . '">' . $defaultLabel . '</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$judgRaw = hcGetInputVal($alldata ?? null, 0, 'par021');
$judgVal = ($judgRaw === '✔' || in_array(strtoupper($judgRaw), ['OK', 'V'], true)) ? '✔'
         : (($judgRaw === '✖' || in_array(strtoupper($judgRaw), ['NG', 'X'], true)) ? '✖' : $judgRaw);
?>
<div class="table-responsive" id="sl33-s-cs">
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
                <th colspan="6" scope="col">
                    CAP SEAL MACHINE START UP CHECK SHEET (Common SL3.3)<br>
                    DAITOH HCP-2000 (High Speed Without Baking) - NS-CS-009 REV. 04
                </th>
            </tr>
            <tr>
                <th scope="col" width="5%">No</th>
                <th scope="col" width="29%">Start Up Check Item</th>
                <th colspan="3" scope="col" width="40%">Standard</th>
                <th scope="col" width="26%">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span>Hasil Start Up Check</span>
                        <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="sl33CsSetDailyOk()" title="Set item harian (No. 6 &amp; 7) ke ✔ OK">
                            <i class="bi bi-check-all"></i> Harian ✔ OK
                        </button>
                    </div>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-bold">1</td>
                <td class="text-start">@ Checking of air source pressure<br><small class="text-muted">Memeriksa tekanan air pressure</small></td>
                <td colspan="3">0.39 ~ 0.59 MPa</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" data-min="0.39" data-orig-min="0.39" data-max="0.59" data-orig-max="0.59" data-param-name="0.39 ~ 0.59 MPa">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.39 ~ 0.59</small>
                </td>
            </tr>

            <tr>
                <td rowspan="2" class="fw-bold">2</td>
                <td rowspan="2" class="text-start">@ Checking of electrode use time<br><small class="text-muted">Memeriksa pemakaian electrode</small></td>
                <td colspan="3">Upper electrode (max 24000)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" data-min="0" data-orig-min="0" data-max="24000" data-orig-max="24000" data-param-name="Upper electrode (max 24000)">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0 ~ 24000</small>
                </td>
            </tr>
            <tr>
                <td colspan="3">Middle electrode (max 2000)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" data-min="0" data-orig-min="0" data-max="2000" data-orig-max="2000" data-param-name="Middle electrode (max 2000)">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0 ~ 2000</small>
                </td>
            </tr>

            <tr>
                <td rowspan="2" class="fw-bold">3</td>
                <td rowspan="2" class="text-start">@ Value of setting welding power<br><small class="text-muted">Nilai setting welding power suply</small></td>
                <td>Cap Shinko</td>
                <td colspan="2">290 - 300 kVA</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" data-min="290" data-orig-min="290" data-max="300" data-orig-max="300" data-optional-pair="1" data-param-name="Cap Shinko 290 - 300 kVA">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 290 ~ 300</small>
                </td>
            </tr>
            <tr>
                <td>Cap Yamamura</td>
                <td colspan="2">264 - 270 kVA</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par012" name="par012" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par012')) ?>" data-min="264" data-orig-min="264" data-max="270" data-orig-max="270" data-optional-pair="1" data-param-name="Cap Yamamura 264 - 270 kVA">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 264 ~ 270</small>
                </td>
            </tr>

            <tr>
                <td rowspan="4" class="fw-bold">4</td>
                <td rowspan="4" class="text-start">@ Value of welding checker<br><small class="text-muted">Nilai welding checker</small></td>
                <td rowspan="2">Cap Shinko</td>
                <td colspan="2">Ip : 2.50 ~ 3.50 kA</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" data-min="2.5" data-orig-min="2.5" data-max="3.5" data-orig-max="3.5" data-optional-pair="1" data-param-name="Cap Shinko Ip 2.50 ~ 3.50 kA">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 2.50 ~ 3.50</small>
                </td>
            </tr>
            <tr>
                <td colspan="2">Tp : 3.00 ~ 4.00 ms</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par006" name="par006" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>" data-min="3" data-orig-min="3" data-max="4" data-orig-max="4" data-optional-pair="1" data-param-name="Cap Shinko Tp 3.00 ~ 4.00 ms">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 3.00 ~ 4.00</small>
                </td>
            </tr>
            <tr>
                <td rowspan="2">Cap Yamamura</td>
                <td colspan="2">Ip : 2.00 ~ 3.00 kA</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par013" name="par013" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" data-min="2" data-orig-min="2" data-max="3" data-orig-max="3" data-optional-pair="1" data-param-name="Cap Yamamura Ip 2.00 ~ 3.00 kA">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 2.00 ~ 3.00</small>
                </td>
            </tr>
            <tr>
                <td colspan="2">Tp : 3.20 ~ 4.20 ms</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par014" name="par014" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" data-min="3.2" data-orig-min="3.2" data-max="4.2" data-orig-max="4.2" data-optional-pair="1" data-param-name="Cap Yamamura Tp 3.20 ~ 4.20 ms">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 3.20 ~ 4.20</small>
                </td>
            </tr>

            <tr>
                <td rowspan="2" class="fw-bold">5</td>
                <td rowspan="2" class="text-start">@ Value of pressure / sealer load<br><small class="text-muted">Nilai pressure checker</small></td>
                <td>Cap Shinko</td>
                <td colspan="2">32 - 36 kgf</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par007" name="par007" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par007')) ?>" data-min="32" data-orig-min="32" data-max="36" data-orig-max="36" data-optional-pair="1" data-param-name="Cap Shinko 32 - 36 kgf">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 32 ~ 36</small>
                </td>
            </tr>
            <tr>
                <td>Cap Yamamura</td>
                <td colspan="2">31 - 35 kgf</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" style="min-width: 100px;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" data-min="31" data-orig-min="31" data-max="35" data-orig-max="35" data-optional-pair="1" data-param-name="Cap Yamamura 31 - 35 kgf">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 31 ~ 35</small>
                </td>
            </tr>

            <tr>
                <td rowspan="2" class="fw-bold">6</td>
                <td rowspan="2" class="text-start">Peel Off and Off Center *<br><small class="text-muted">(isi ✔ jika OK, ✖ jika NG)</small></td>
                <td>Peel Off</td>
                <td colspan="2">2 pcs / head <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderCsOkNg('par008', hcGetInputVal($alldata ?? null, 0, 'par008'), 'cs-daily-sel', true) ?></td>
            </tr>
            <tr>
                <td>Off Center</td>
                <td colspan="2">2 pcs / head <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderCsOkNg('par009', hcGetInputVal($alldata ?? null, 0, 'par009'), 'cs-daily-sel', true) ?></td>
            </tr>

            <tr>
                <td class="fw-bold">7</td>
                <td class="text-start">Cleaning of machine<br><small class="text-muted">Membersihkan mesin**</small></td>
                <td colspan="3" class="text-start">Bersihkan mesin dari stem atau cap yang terjatuh dan bersihkan dari debu/kotoran <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderCsOkNg('par010', hcGetInputVal($alldata ?? null, 0, 'par010'), 'cs-daily-sel', true) ?></td>
            </tr>

            <tr>
                <td rowspan="5" class="fw-bold">8</td>
                <td rowspan="5" class="text-start">
                    # Checking of Parallelisme electrode<br>
                    <small class="text-muted">Memeriksa parallelisme elektroda pada saat ganti elektroda * menggunakan kertas pengecekan tekanan</small>
                </td>
                <td>Parallelisme check</td>
                <td colspan="2" class="text-start">Keliling elektrode harus memiliki tanda tekanan yang seragam.</td>
                <td><?= renderCsOkNg('par016', hcGetInputVal($alldata ?? null, 0, 'par016'), 'cs-opt-sel', false) ?></td>
            </tr>
            <tr>
                <td>Visual inspection*</td>
                <td colspan="2">2 pcs / head</td>
                <td><?= renderCsOkNg('par017', hcGetInputVal($alldata ?? null, 0, 'par017'), 'cs-opt-sel', false) ?></td>
            </tr>
            <tr>
                <td>Dimension check*</td>
                <td colspan="2">2 pcs / head</td>
                <td><?= renderCsOkNg('par018', hcGetInputVal($alldata ?? null, 0, 'par018'), 'cs-opt-sel', false) ?></td>
            </tr>
            <tr>
                <td rowspan="2">Leak Test**</td>
                <td rowspan="2">2 pcs / head</td>
                <td>Fine</td>
                <td><?= renderCsOkNg('par019', hcGetInputVal($alldata ?? null, 0, 'par019'), 'cs-opt-sel', false) ?></td>
            </tr>
            <tr>
                <td>Gross</td>
                <td><?= renderCsOkNg('par020', hcGetInputVal($alldata ?? null, 0, 'par020'), 'cs-opt-sel', false) ?></td>
            </tr>

            <tr>
                <td colspan="5" class="fw-bold text-start">Judgment Start Up **</td>
                <td>
                    <input type="text" class="form-control text-center fw-bold dyn-input-el dyn-auto-judgment" id="par021" name="par021" value="<?= esc($judgVal) ?>" readonly style="min-width: 90px; font-size: 1.15rem; background-color: #f8f9fa; cursor: not-allowed;">
                </td>
            </tr>

            <tr>
                <td colspan="5" class="fw-bold text-start">Note</td>
                <td>
                    <input class="form-control dyn-input-el" type="text" placeholder="Catatan / pergantian part / adjustment" id="par011" name="par011" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par011')) ?>" data-is-note="1">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SOP Pemeriksaan (NS-CS-009 Revisi 04 — Berlaku 16 November 2026):</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">Time : Satu kali/hari pada awal shift A (kecuali point no. 8)
@  : Tulis hasil pemeriksaan sesuai dengan angka yang ditunjukkan pada masing-masing alat ukur
-  : Isi bagian note (catatan) apabila melakukan penggantian part, melakukan adjustment, atau kondisi tidak sesuai dengan standard
*  : Hasil / Nilai pengukuran, dicatat pada dokumen Production Control sheet cap Seal No. Dok. NS-CS-017, foregoing halaman 2/2
** : Isi hasil judgment; (✔) untuk OK, (✖) untuk NG
#  : Flow Parallelisme check =&gt; Visual inspection, eccentricity check, dimensional check, and peel test =&gt; Leak test
     Mass Produksi / lot produksi selanjutnya dapat dimulai kembali setelah selesai Leak Test (hasil OK)
     Lakukan start up ulang untuk item No 1 s.d 7, bila ada pergantian elektrode / dilakukan parallelisme check.</div>
    </div>
</div>

<script>
function sl33CsSetDailyOk() {
    var box = document.getElementById('sl33-s-cs');
    if (!box) return;
    box.querySelectorAll('.cs-daily-sel').forEach(function(sel) {
        if (!sel.disabled) {
            sel.value = '✔';
            sel.dispatchEvent(new Event('change'));
        }
    });
}
(function() {
    var box = document.getElementById('sl33-s-cs');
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

    function evalJudg() {
        var judgEl = document.getElementById('par021');
        if (!judgEl) return;
        var isStandby = !!((document.getElementById('is-standby') && document.getElementById('is-standby').checked) || (document.getElementById('is-libur') && document.getElementById('is-libur').checked));
        if (isStandby) {
            judgEl.value = '-';
            judgEl.style.backgroundColor = '#e9ecef';
            judgEl.style.color = '#495057';
            return;
        }
        var hasNg = false;
        var anyFilled = false;
        box.querySelectorAll('.dyn-input-el').forEach(function(inp) {
            if (inp.classList.contains('dyn-auto-judgment') || inp.getAttribute('data-is-note') === '1' || inp.disabled) return;
            var val = (inp.value || '').trim();
            if (val !== '' && val !== '-') anyFilled = true;
            if (inp.dataset.hasError === '1' || inp.style.backgroundColor === 'rgb(255, 204, 204)' || inp.style.backgroundColor === 'red') hasNg = true;
            if (val === '✖' || val === 'X' || val.toUpperCase() === 'NG') hasNg = true;
        });

        var dailyFilled = true;
        box.querySelectorAll('.cs-daily-sel').forEach(function(sel) {
            var v = (sel.value || '').trim();
            if (v === '' || v === '-') dailyFilled = false;
        });

        if (hasNg) {
            judgEl.value = '✖';
            judgEl.style.backgroundColor = '#f8d7da';
            judgEl.style.color = '#721c24';
        } else if (anyFilled && dailyFilled) {
            judgEl.value = '✔';
            judgEl.style.backgroundColor = '#d1e7dd';
            judgEl.style.color = '#0f5132';
        } else {
            judgEl.value = '';
            judgEl.style.backgroundColor = '#f8f9fa';
            judgEl.style.color = '#212529';
        }
    }

    box.querySelectorAll('.dyn-number-input').forEach(function(el) {
        el.addEventListener('input', function() { validateNum(el, false); evalJudg(); });
        el.addEventListener('change', function() { validateNum(el, true); evalJudg(); });
        if (el.value !== '') validateNum(el, false);
    });
    box.querySelectorAll('select.dyn-input-el').forEach(function(sel) {
        sel.addEventListener('change', evalJudg);
    });
    var standbyEl = document.getElementById('is-standby');
    if (standbyEl) standbyEl.addEventListener('change', evalJudg);
    var liburEl = document.getElementById('is-libur');
    if (liburEl) liburEl.addEventListener('change', evalJudg);

    evalJudg();
})();
</script>
