<?php
/**
 * FORM INPUT - SL56-P-PC (SL-PK-002 Revisi 02)
 * Production Control Sheet Packing (Single Laser 5.6)
 * Catatan kompatibilitas DB:
 *   par013 = Assembly Jumlah (pcs), par014 = Packing (pcs), par015 = Stock Sisa (pcs)
 *   par017 = Shipping (1) Qty = 2000 pcs (VARCHAR(50): ✔ bila 2000 pcs atau qty aktual bila < 2000 pcs)
 *   par035 = Qty/Tray (2) Qty = 400 pcs (VARCHAR(5): ✔ / ✖)
 *   par018 = Pengecekan Kode Marking (VARCHAR(50))
 *   par037 = Pengecekan Label (3) (VARCHAR(5): ✔ / ✖)
 *   par019 = Shipping Lot No (VARCHAR(50))
 *   par020 = Keterangan (VARCHAR(50))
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
if (!function_exists('renderOkNgSelect')) {
    function renderOkNgSelect($id, $val = '-', $class = 'form-select text-center') {
        $valU = strtoupper(trim((string)$val));
        $selOk = ($val === '✔' || in_array($valU, ['OK', 'GO', 'PASS', '✔', 'V', 'CHECK'], true)) ? ' selected' : '';
        $selNg = ($val === '✖' || in_array($valU, ['NG', 'NOT', '✖', 'X'], true)) ? ' selected' : '';
        $selDash = (!$selOk && !$selNg) ? ' selected' : '';
        return '<select id="' . $id . '" name="' . $id . '" class="' . $class . '" style="min-width: 95px;">
            <option value="-"' . $selDash . '>-</option>
            <option value="✔"' . $selOk . '>✔ (OK)</option>
            <option value="✖"' . $selNg . '>✖ (NG)</option>
        </select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
$shipVal = trim(hcGetInputVal($alldata ?? null, 0, 'par017'));
$trayRaw = trim(hcGetInputVal($alldata ?? null, 0, 'par035'));
if ($shipVal === '' && $trayRaw !== '' && !in_array(strtoupper($trayRaw), ['-', '✔', '✖', 'OK', 'NG', 'V', 'X'], true)) {
    $shipVal = $trayRaw;
    $trayVal = '-';
} else {
    $trayVal = $trayRaw;
}
$markVal = trim(hcGetInputVal($alldata ?? null, 0, 'par018'));
if ($markVal === '') $markVal = trim(hcGetInputVal($alldata ?? null, 0, 'par036'));
$slotVal = trim(hcGetInputVal($alldata ?? null, 0, 'par019'));
if ($slotVal === '') $slotVal = trim(hcGetInputVal($alldata ?? null, 0, 'par038'));
$ketVal  = trim(hcGetInputVal($alldata ?? null, 0, 'par020'));
if ($ketVal === '') $ketVal = trim(hcGetInputVal($alldata ?? null, 0, 'par039'));
?>
<div class="table-responsive" id="sl56-p-pc">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="9" scope="col">
                    PRODUCTION CONTROL SHEET PACKING (Single Laser 5.6 - SL-PK-002 REV. 02)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">Assembly<br>Jumlah (pcs)</th>
                <th class="input-form" rowspan="2">Packing<br>(pcs)</th>
                <th class="input-form" rowspan="2">Stock<br>Sisa (pcs)</th>
                <th class="input-form" rowspan="2">Shipping (1)<br>Qty = 2000 pcs</th>
                <th class="input-form" rowspan="2">Qty/Tray (2)<br>Qty = 400 pcs</th>
                <th class="input-form" colspan="2">Pengecekan</th>
                <th class="input-form" rowspan="2">Shipping<br>Lot No</th>
                <th class="input-form" rowspan="2">Keterangan</th>
            </tr>
            <tr>
                <th class="input-form">Kode Marking</th>
                <th class="input-form">Label (3)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 90px;" id="par013" name="par013" onkeyup="sl56PcCalcSisa()" onchange="sl56PcCalcSisa()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" placeholder="Jumlah">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 90px;" id="par014" name="par014" onkeyup="sl56PcCalcSisa()" onchange="sl56PcCalcSisa()" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" placeholder="Packing">
                </td>
                <td>
                    <input type="number" step="1" min="0" class="form-control text-center" style="min-width: 90px;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" placeholder="Sisa">
                </td>
                <td>
                    <div class="input-group input-group-sm" style="min-width: 125px;">
                        <input type="text" maxlength="50" class="form-control text-center" id="par017" name="par017" value="<?= esc($shipVal) ?>" placeholder="✔ atau Qty">
                        <button type="button" class="btn btn-outline-success" onclick="document.getElementById('par017').value='✔';" title="Isi ✔ jika posisi benar & Qty = 2000 pcs">✔</button>
                    </div>
                </td>
                <td><?= renderOkNgSelect('par035', $trayVal); ?></td>
                <td>
                    <input type="text" maxlength="50" class="form-control text-center" style="min-width: 115px;" id="par018" name="par018" value="<?= esc($markVal) ?>" placeholder="Kode Marking">
                </td>
                <td><?= renderOkNgSelect('par037', hcGetInputVal($alldata ?? null, 0, 'par037')); ?></td>
                <td>
                    <input type="text" maxlength="50" class="form-control text-center" style="min-width: 120px;" id="par019" name="par019" value="<?= esc($slotVal) ?>" placeholder="Shipping Lot No">
                </td>
                <td>
                    <input type="text" maxlength="50" class="form-control" style="min-width: 130px;" id="par020" name="par020" value="<?= esc($ketVal) ?>" placeholder="Keterangan">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-2 p-2 bg-light border rounded small text-secondary text-start">
        <strong>Note (SL-PK-002 REV. 02):</strong>
        (1) Isi tanda <strong>✔</strong> bila posisi produk benar &amp; Qty = 2000 pcs, atau isi quantity aktual bila &lt; 2000 pcs. |
        (2) Pilih <strong>✔ (OK)</strong> bila posisi benar &amp; Qty = 400 pcs/tray. |
        (3) Pilih <strong>✔ (OK)</strong> bila model &amp; quantity antara aktual dan monitor saat cetak Shipping label sudah sesuai.
    </div>
</div>

<script>
function sl56PcCalcSisa() {
    var a = document.getElementById('par013');
    var p = document.getElementById('par014');
    var s = document.getElementById('par015');
    if (!a || !p || !s) return;
    if (a.value !== '' && p.value !== '') {
        var av = parseFloat(a.value), pv = parseFloat(p.value);
        if (!isNaN(av) && !isNaN(pv)) {
            s.value = Math.max(0, av - pv);
        }
    }
}
</script>
