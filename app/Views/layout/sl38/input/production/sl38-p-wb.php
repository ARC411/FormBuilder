<?php
/**
 * FORM INPUT - SL38-P-WB (SM-WB-001 Revisi 01)
 * Production Control Sheet Wire Bonding (Single Laser Ø 3.8)
 * Catatan kompatibilitas DB (13 record eksisting):
 *   par002=Gold Wire Lot No., par003=Assy. Lot No.
 *   par013=Input, par014=Output, par015=NG (Yield par016 dihapus sesuai Rev 01 C/A Audit FFT -> quantityChange4())
 *   par035=Ball Pos, par036=Ball Size X, par037=Ball Size Y, par038=Loop Shape (✔/✖)
 *   Wire Pull Test (2pcs/shift):
 *     Sample 1: Submount (par017/par039), LD (par018/par040), PD (par019/par041)
 *     Sample 2: Submount (par020/par042), LD (par021/par043), PD (par022/par034)
 *     (par034 menggantikan par044 yang sebelumnya bentrok dengan kolom approval status PENDING!)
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
    function renderWbOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el wb-okng-sel" style="min-width: 96px;" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
if (!function_exists('renderWbPosSelect')) {
    function renderWbPosSelect(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $opts = ['-', 'A', 'B', 'C', 'D', 'E'];
        $html = '<select class="form-control form-select text-center wb-pos-sel" style="min-width: 68px;" id="' . $id . '" name="' . $id . '" onchange="sl38WbCheckPos(this)">';
        foreach ($opts as $o) {
            $sel = ($u === $o || ($o === '-' && !in_array($u, ['A','B','C','D','E'], true))) ? ' selected' : '';
            $html .= '<option value="' . $o . '"' . $sel . '>' . $o . '</option>';
        }
        return $html . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
$pullPairs = [
    ['val' => 'par017', 'pos' => 'par039'],
    ['val' => 'par018', 'pos' => 'par040'],
    ['val' => 'par019', 'pos' => 'par041'],
    ['val' => 'par020', 'pos' => 'par042'],
    ['val' => 'par021', 'pos' => 'par043'],
    ['val' => 'par022', 'pos' => 'par034'],
];
?>
<div class="table-responsive" id="sl38-p-wb">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-WB-001 REV. 01</strong> — Production Control Sheet Wire Bonding (Single Laser Ø 3.8)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38WbSetAllOk()" title="Set semua Foregoing Inspection ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center mb-3">
        <thead align="center">
            <tr>
                <th colspan="9" scope="col">
                    PRODUCTION CONTROL SHEET WIRE BONDING (Single Laser Ø 3.8 - SM-WB-001 REV. 01)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 145px;">Gold Wire<br>Lot No.</th>
                <th class="input-form" rowspan="3" style="min-width: 145px;">Assy.<br>Lot No.</th>
                <th class="input-form" colspan="3">Quantity</th>
                <th class="input-form" colspan="4">Foregoing Inspection (20 pcs/lot, ✔ / ✖)</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">Input</th>
                <th class="input-form" rowspan="2">Output</th>
                <th class="input-form" rowspan="2">NG</th>
                <th class="input-form" rowspan="2">Ball Pos</th>
                <th class="input-form" colspan="2">Ball Size</th>
                <th class="input-form" rowspan="2">Loop Shape</th>
            </tr>
            <tr>
                <th class="input-form">X</th>
                <th class="input-form">Y</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><input type="text" class="form-control text-center" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="Gold Wire Lot"></td>
                <td><input type="text" class="form-control text-center" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" placeholder="Assy Lot No."></td>
                <td><input type="number" step="1" class="form-control text-center" style="min-width: 80px;" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Input"></td>
                <td><input type="number" step="1" class="form-control text-center" style="min-width: 80px;" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Output"></td>
                <td><input type="number" step="1" class="form-control text-center bg-light" style="min-width: 80px;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" readonly placeholder="Auto NG"></td>
                <td><?= renderWbOkNg('par035', hcGetInputVal($alldata ?? null, 0, 'par035')) ?></td>
                <td><?= renderWbOkNg('par036', hcGetInputVal($alldata ?? null, 0, 'par036')) ?></td>
                <td><?= renderWbOkNg('par037', hcGetInputVal($alldata ?? null, 0, 'par037')) ?></td>
                <td><?= renderWbOkNg('par038', hcGetInputVal($alldata ?? null, 0, 'par038')) ?></td>
            </tr>
        </tbody>
    </table>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="12" scope="col">Lakukan Wire Pull Test 2 pcs/shift * <small class="fw-normal">(Std: &ge; 3 g pada Point B, C, D; Point A &amp; E = NG)</small></th>
            </tr>
            <tr>
                <th class="input-form" colspan="6">Sample 1</th>
                <th class="input-form" colspan="6">Sample 2</th>
            </tr>
            <tr>
                <th class="input-form" colspan="2">Submount</th>
                <th class="input-form" colspan="2">LD</th>
                <th class="input-form" colspan="2">PD</th>
                <th class="input-form" colspan="2">Submount</th>
                <th class="input-form" colspan="2">LD</th>
                <th class="input-form" colspan="2">PD</th>
            </tr>
            <tr>
                <th class="input-form">Val (g)</th><th class="input-form">Pos</th>
                <th class="input-form">Val (g)</th><th class="input-form">Pos</th>
                <th class="input-form">Val (g)</th><th class="input-form">Pos</th>
                <th class="input-form">Val (g)</th><th class="input-form">Pos</th>
                <th class="input-form">Val (g)</th><th class="input-form">Pos</th>
                <th class="input-form">Val (g)</th><th class="input-form">Pos</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <?php foreach ($pullPairs as $pp): ?>
                <td>
                    <input type="number" step="0.01" class="form-control text-center wb-val-inp" style="min-width: 72px;" id="<?= $pp['val'] ?>" name="<?= $pp['val'] ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $pp['val'])) ?>" oninput="sl38WbCheckVal(this)" placeholder="&ge;3">
                </td>
                <td>
                    <?= renderWbPosSelect($pp['pos'], hcGetInputVal($alldata ?? null, 0, $pp['pos'])) ?>
                </td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded small text-secondary">
        <strong>* Standard Wire Pull Test:</strong> &ge; 3 g pada Point <strong>B, C, D</strong> &nbsp;|&nbsp; Point <strong>A &amp; E</strong> = <strong>NG</strong>.
        Gambar standar Ball Size &amp; Wire Pull Test dapat dilihat pada tombol <strong>Catatan</strong>.
    </div>
</div>

<script>
function sl38WbSetAllOk() {
    var box = document.getElementById('sl38-p-wb');
    if (!box) return;
    box.querySelectorAll('.wb-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
function sl38WbCheckVal(el) {
    var raw = (el.value || '').trim().replace(',', '.');
    if (raw === '' || isNaN(Number(raw))) { el.style.backgroundColor = ''; el.style.color = ''; el.style.fontWeight = ''; return; }
    if (parseFloat(raw) < 3) {
        el.style.backgroundColor = '#f8d7da'; el.style.color = '#842029'; el.style.fontWeight = 'bold';
    } else {
        el.style.backgroundColor = '#d1e7dd'; el.style.color = '#0f5132'; el.style.fontWeight = 'normal';
    }
}
function sl38WbCheckPos(el) {
    var v = (el.value || '').toUpperCase();
    if (v === 'A' || v === 'E') {
        el.style.backgroundColor = '#f8d7da'; el.style.color = '#842029'; el.style.fontWeight = 'bold';
    } else if (v === 'B' || v === 'C' || v === 'D') {
        el.style.backgroundColor = '#d1e7dd'; el.style.color = '#0f5132'; el.style.fontWeight = 'normal';
    } else {
        el.style.backgroundColor = ''; el.style.color = ''; el.style.fontWeight = '';
    }
}
(function() {
    var box = document.getElementById('sl38-p-wb');
    if (!box) return;
    box.querySelectorAll('.wb-val-inp').forEach(sl38WbCheckVal);
    box.querySelectorAll('.wb-pos-sel').forEach(sl38WbCheckPos);
})();
</script>
