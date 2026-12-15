<?php
/**
 * FORM INPUT - SL38-P-LDSM (SM-LM-001 Hal 1 Revisi 04)
 * Production Process Control Sheet LDSM Machine (Single Laser Ø 3.8)
 * Catatan kompatibilitas DB (268 record eksisting):
 *   cnt-proses = 4 (Front 1=a, Front 2=b, Back 1=c, Back 2=d)
 *   par013=IN, par014=OUT, par015=NG (dulu Yield, dihitung otomatis via quantityChange4())
 *   par017=Point 1 (θc), par018=Point 2 (Xc), par019=Point 3 (Zo)
 *   par020=Point 4 (X), par023=Point 5 (Y) [BARU Rev 04], par021=Point 6 (Z), par022=Point 7 (θ)
 *   par035=AuSn (✔/✖), par036=STEM (✔/✖), par002=Remark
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
if (!function_exists('renderLdsmOkNg')) {
    function renderLdsmOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el ldsm-okng-sel" style="min-width: 96px;" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$rowsEdit = isset($alldata) && is_array($alldata) ? array_values($alldata) : [];
$isEdit = count($rowsEdit) > 0;
$ngInit = '';
if ($isEdit) {
    $qIn = $rowsEdit[0]['par013'] ?? '';
    $qOut = $rowsEdit[0]['par014'] ?? '';
    $qRaw15 = $rowsEdit[0]['par015'] ?? '';
    if (is_numeric($qIn) && is_numeric($qOut)) {
        $calcNg = max(0, (int)$qIn - (int)$qOut);
        $ngInit = (is_numeric($qRaw15) && (float)$qRaw15 == (float)$calcNg) ? (string)$qRaw15 : (string)$calcNg;
    } else {
        $ngInit = (string)$qRaw15;
    }
}
$samples = [
    ['idx' => 0, 'sfx' => 'a', 'lbl' => 'Front 1'],
    ['idx' => 1, 'sfx' => 'b', 'lbl' => 'Front 2'],
    ['idx' => 2, 'sfx' => 'c', 'lbl' => 'Back 1'],
    ['idx' => 3, 'sfx' => 'd', 'lbl' => 'Back 2'],
];
?>
<div class="table-responsive" id="sl38-p-ldsm">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="4">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-LM-001 REV. 04 (Hal. 1)</strong> — Production Process Control Sheet LDSM Machine (Single Laser Ø 3.8)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38LdsmSetAllOk()" title="Set semua AuSn &amp; STEM ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center mb-3">
        <thead align="center">
            <tr>
                <th colspan="3" scope="col">
                    PRODUCTION PROCESS CONTROL SHEET LDSM MACHINE (Single Laser Ø 3.8 - SM-LM-001 REV. 04)
                </th>
            </tr>
            <tr>
                <th class="input-form" colspan="3" scope="col">Quantity</th>
            </tr>
            <tr>
                <th class="input-form">IN</th>
                <th class="input-form">OUT</th>
                <th class="input-form">NG</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="number" step="1" class="form-control text-center" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($rowsEdit, 0, 'par013')) ?>" <?= $isEdit ? 'readonly' : '' ?> placeholder="Qty IN">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" value="<?= esc(hcGetInputVal($rowsEdit, 0, 'par014')) ?>" placeholder="Qty OUT">
                </td>
                <td>
                    <input type="number" step="1" class="form-control text-center bg-light" id="par015" name="par015" value="<?= esc($ngInit) ?>" readonly placeholder="Auto NG">
                </td>
            </tr>
        </tbody>
    </table>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th class="input-form" colspan="8" scope="col">Measuring of 2x Bonding stage number (Back stage &amp; Front stage) / Lot</th>
                <th class="input-form" rowspan="3">AuSn *<br><small class="fw-normal">(✔/✖)</small></th>
                <th class="input-form" rowspan="3">STEM *<br><small class="fw-normal">(✔/✖)</small></th>
                <th class="input-form" rowspan="3" style="min-width: 140px;">Remark</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">Sample</th>
                <th class="input-form" colspan="3">LD Chip &amp; SM</th>
                <th class="input-form" colspan="4">LD Chip (COS) &amp; Stem</th>
            </tr>
            <tr>
                <th class="input-form">Point 1<br>(θc)</th>
                <th class="input-form">Point 2<br>(Xc)</th>
                <th class="input-form">Point 3<br>(Zo)</th>
                <th class="input-form">Point 4<br>(X)</th>
                <th class="input-form">Point 5<br>(Y)</th>
                <th class="input-form">Point 6<br>(Z)</th>
                <th class="input-form">Point 7<br>(θ)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($samples as $s):
                $i = $s['idx']; $x = $s['sfx'];
            ?>
            <tr>
                <th scope="row" class="bg-light text-nowrap"><?= esc($s['lbl']) ?></th>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par017<?= $x ?>" name="par017<?= $x ?>" value="<?= esc(hcGetInputVal($rowsEdit, $i, 'par017')) ?>" placeholder="θc"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par018<?= $x ?>" name="par018<?= $x ?>" value="<?= esc(hcGetInputVal($rowsEdit, $i, 'par018')) ?>" placeholder="Xc"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par019<?= $x ?>" name="par019<?= $x ?>" value="<?= esc(hcGetInputVal($rowsEdit, $i, 'par019')) ?>" placeholder="Zo"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par020<?= $x ?>" name="par020<?= $x ?>" value="<?= esc(hcGetInputVal($rowsEdit, $i, 'par020')) ?>" placeholder="X"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par023<?= $x ?>" name="par023<?= $x ?>" value="<?= esc(hcGetInputVal($rowsEdit, $i, 'par023')) ?>" placeholder="Y"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par021<?= $x ?>" name="par021<?= $x ?>" value="<?= esc(hcGetInputVal($rowsEdit, $i, 'par021')) ?>" placeholder="Z"></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="par022<?= $x ?>" name="par022<?= $x ?>" value="<?= esc(hcGetInputVal($rowsEdit, $i, 'par022')) ?>" placeholder="θ"></td>
                <td><?= renderLdsmOkNg('par035' . $x, hcGetInputVal($rowsEdit, $i, 'par035')) ?></td>
                <td><?= renderLdsmOkNg('par036' . $x, hcGetInputVal($rowsEdit, $i, 'par036')) ?></td>
                <?php if ($i === 0): ?>
                <td rowspan="4">
                    <input type="text" class="form-control" id="par002" name="par002" value="<?= esc(hcGetInputVal($rowsEdit, 0, 'par002')) ?>" placeholder="Remark">
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-1"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SM-LM-001 Revisi 04 (Berlaku 03 Agustus 2026):</h6>
        <ul class="mb-0 small text-secondary ps-3">
            <li><strong>* AuSn</strong>: AuSn cukup meleleh di antara LD Chip dengan Submount (menyebarkan AuSn dari 3 atau 4 sisi submount).</li>
            <li><strong>* STEM</strong>: Lakukan pengecekan Stem (Scratch / Chipping / Dent).</li>
            <li>Kolom <strong>Yield (%)</strong> diganti menjadi <strong>NG</strong> (C/A Audit FFT) dan ditambahkan kolom pengukuran <strong>Point 5 (Y)</strong>. Standar batas per model tersedia pada tombol <strong>Catatan</strong>.</li>
        </ul>
    </div>
</div>

<script>
function sl38LdsmSetAllOk() {
    var box = document.getElementById('sl38-p-ldsm');
    if (!box) return;
    box.querySelectorAll('.ldsm-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
</script>
