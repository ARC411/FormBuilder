<?php
/**
 * FORM INPUT - SL33-S-FT (NS-FT-004 Revisi 02)
 * Final Test Auto Machine Start Up Check Sheet (Single Laser 3.3)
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
    function renderFtOkNg(string $id, string $val = '', bool $required = true): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        $reqAttr = $required ? ' required data-is-required="1"' : '';
        return '<select class="form-control form-select text-center dyn-input-el ft-okng-sel" style="min-width: 105px;" id="' . $id . '" name="' . $id . '"' . $reqAttr . '>'
            . '<option value="">-- Pilih --</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$holders = [
    [1, 'par002', 'par003'],
    [2, 'par004', 'par005'],
    [3, 'par006', 'par007'],
    [4, 'par008', 'par009'],
    [5, 'par010', 'par011'],
    [6, 'par012', 'par013'],
    [7, 'par014', 'par015'],
    [8, 'par016', 'par017'],
];
?>
<div class="table-responsive" id="sl33-s-ft">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= (isset($alldata) && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="7" scope="col">
                    FINAL TEST AUTO MACHINE START UP CHECK SHEET (Single Laser 3.3 - NS-FT-004 REV. 02)
                </th>
            </tr>
            <tr>
                <th scope="col" width="5%">No</th>
                <th scope="col" width="27%">Start Up Check Item</th>
                <th colspan="3" scope="col" width="38%">Standard</th>
                <th colspan="2" scope="col" width="30%">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span>Hasil Start Up</span>
                        <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="sl33FtSetAllOk()" title="Set semua checklist ke ✔ OK">
                            <i class="bi bi-check-all"></i> Semua ✔ OK
                        </button>
                    </div>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-bold">1</td>
                <td class="text-start">@ Air Pressure</td>
                <td colspan="3">0.4 ~ 0.6 MPa</td>
                <td colspan="2">
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" data-min="0.4" data-orig-min="0.4" data-max="0.6" data-orig-max="0.6" data-param-name="0.4 ~ 0.6 MPa">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.4 ~ 0.6 MPa</small>
                </td>
            </tr>

            <tr>
                <td rowspan="9" class="fw-bold">2</td>
                <td rowspan="9" class="text-start">Standard Sample Measurement<br><small class="text-muted">(Pengukuran Standard Sample)</small></td>
                <td rowspan="9">Ukur standard sample pada setiap holder <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td class="fw-semibold bg-light">In side</td>
                <td class="fw-semibold bg-light">Out side</td>
                <td class="fw-semibold bg-light">In side</td>
                <td class="fw-semibold bg-light">Out side</td>
            </tr>
            <?php foreach ($holders as $h): ?>
            <tr>
                <td class="fw-semibold"><?= $h[0] ?></td>
                <td class="fw-semibold"><?= $h[0] ?></td>
                <td><?= renderFtOkNg($h[1], hcGetInputVal($alldata ?? null, 0, $h[1]), true) ?></td>
                <td><?= renderFtOkNg($h[2], hcGetInputVal($alldata ?? null, 0, $h[2]), true) ?></td>
            </tr>
            <?php endforeach; ?>

            <tr>
                <td class="fw-bold">3</td>
                <td class="text-start">Checking judgment<br><small class="text-muted">(Cek Judgment)</small></td>
                <td colspan="3" class="text-start">Pengukuran O.K sample dan NG sample dan check judge harus benar <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td colspan="2"><?= renderFtOkNg('par018', hcGetInputVal($alldata ?? null, 0, 'par018'), true) ?></td>
            </tr>

            <tr>
                <td class="fw-bold">4</td>
                <td colspan="4" class="text-start">
                    Cleaning device cramp parts and circle table fix parts each 8 parts by alcohol<br>
                    <small class="text-muted">(Bersihkan bagian penjepit device dan circle table fix parts untuk setiap 8 parts dengan alkohol)</small> <span class="text-danger fw-bold" title="Wajib diisi">*</span>
                </td>
                <td colspan="2"><?= renderFtOkNg('par019', hcGetInputVal($alldata ?? null, 0, 'par019'), true) ?></td>
            </tr>

            <tr>
                <td class="fw-bold">5</td>
                <td class="text-start">Cleaning of Machine<br><small class="text-muted">(Membersihkan Mesin)</small></td>
                <td colspan="3" class="text-start">Bersihkan mesin dari debu atau kotoran dengan Lap dan dari device yang terjatuh <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td colspan="2"><?= renderFtOkNg('par020', hcGetInputVal($alldata ?? null, 0, 'par020'), true) ?></td>
            </tr>

            <tr>
                <td colspan="5" class="fw-bold text-start">Note</td>
                <td colspan="2">
                    <input class="form-control dyn-input-el" type="text" placeholder="Catatan / pergantian part / adjustment" id="par021" name="par021" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>" data-is-note="1">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SOP Pemeriksaan (NS-FT-004 Revisi 02):</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">TIME : Satu kali/hari pada awal shift A
- Pilih (✔) jika hasil pemeriksaan OK dan (✖) jika hasil pemeriksaan NG.
- Isi bagian Note apabila melakukan pergantian part, melakukan adjustment, atau kondisi tidak sesuai standar.</div>
    </div>
</div>

<script>
function sl33FtSetAllOk() {
    var box = document.getElementById('sl33-s-ft');
    if (!box) return;
    box.querySelectorAll('.ft-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
(function() {
    var box = document.getElementById('sl33-s-ft');
    if (!box) return;
    function validateNum(el, triggerAlert) {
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
