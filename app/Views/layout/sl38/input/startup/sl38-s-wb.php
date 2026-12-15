<?php
/**
 * FORM INPUT - SL38-S-WB (SM-WB-002 Revisi 01)
 * Wire Bond Machine Start Up Check Sheet (KAIJO MACHINE FB-910 LDW) — Single Laser Ø 3.8
 * Rev. 01 (20 April 2026): Kop FTI + melengkapi bonding parameter (SEARCH HEIGHT, SEARCH SPEED/LEVEL,
 *   POWER, TIME, PRESS) untuk 1st & 2nd pada LD, MS, & PD.
 * Catatan kompatibilitas DB (4 record eksisting):
 *   par001..par007 = Item 1..7 (tetap sama)
 *   par008..par010 = POWER 1st (LD, MS, PD); par011..par013 = TIME 1st; par014..par016 = PRESS 1st; par017 = Note
 *   par018..par023 = SEARCH HEIGHT (1st LD/MS/PD, 2nd LD/MS/PD)
 *   par024..par029 = SEARCH SPEED/LEVEL (1st LD/MS/PD, 2nd LD/MS/PD)
 *   par030..par032 = POWER 2nd (LD, MS, PD); par033..par035 = TIME 2nd; par036..par038 = PRESS 2nd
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
if (!function_exists('renderSWbOkNg')) {
    function renderSWbOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el swb-okng-sel" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
$bondParams = [
    [
        'name' => 'SEARCH HEIGHT', 'unit' => '',
        'ld1' => ['col'=>'par018','min'=>200,'max'=>500], 'ld2' => ['col'=>'par021','min'=>250,'max'=>550],
        'ms1' => ['col'=>'par019','min'=>200,'max'=>500], 'ms2' => ['col'=>'par022','min'=>250,'max'=>550],
        'pd1' => ['col'=>'par020','min'=>200,'max'=>500], 'pd2' => ['col'=>'par023','min'=>250,'max'=>550],
    ],
    [
        'name' => 'SEARCH SPEED / LEVEL', 'unit' => '',
        'ld1' => ['col'=>'par024','min'=>1,'max'=>6], 'ld2' => ['col'=>'par027','min'=>1,'max'=>6],
        'ms1' => ['col'=>'par025','min'=>1,'max'=>6], 'ms2' => ['col'=>'par028','min'=>1,'max'=>6],
        'pd1' => ['col'=>'par026','min'=>1,'max'=>6], 'pd2' => ['col'=>'par029','min'=>1,'max'=>6],
    ],
    [
        'name' => 'POWER', 'unit' => '',
        'ld1' => ['col'=>'par008','min'=>20,'max'=>30], 'ld2' => ['col'=>'par030','min'=>30,'max'=>40],
        'ms1' => ['col'=>'par009','min'=>20,'max'=>30], 'ms2' => ['col'=>'par031','min'=>30,'max'=>40],
        'pd1' => ['col'=>'par010','min'=>25,'max'=>35], 'pd2' => ['col'=>'par032','min'=>30,'max'=>40],
    ],
    [
        'name' => 'TIME', 'unit' => 'ms',
        'ld1' => ['col'=>'par011','min'=>10,'max'=>20], 'ld2' => ['col'=>'par033','min'=>15,'max'=>25],
        'ms1' => ['col'=>'par012','min'=>10,'max'=>20], 'ms2' => ['col'=>'par034','min'=>15,'max'=>25],
        'pd1' => ['col'=>'par013','min'=>10,'max'=>20], 'pd2' => ['col'=>'par035','min'=>15,'max'=>25],
    ],
    [
        'name' => 'PRESS', 'unit' => 'g',
        'ld1' => ['col'=>'par014','min'=>20,'max'=>35], 'ld2' => ['col'=>'par036','min'=>65,'max'=>75],
        'ms1' => ['col'=>'par015','min'=>20,'max'=>35], 'ms2' => ['col'=>'par037','min'=>65,'max'=>75],
        'pd1' => ['col'=>'par016','min'=>20,'max'=>35], 'pd2' => ['col'=>'par038','min'=>65,'max'=>75],
    ],
];
?>
<div class="table-responsive" id="sl38-s-wb">
    <?= csrf_field(); ?>
    <input type="hidden" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-WB-002 REV. 01</strong> — Wire Bond Machine Start Up Check Sheet (KAIJO MACHINE FB-910 LDW — Single Laser Ø 3.8) | <em>Satu kali/hari awal shift A</em>
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38SWbSetAllOk()" title="Set item 1 (✔/✖) ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle">
        <thead align="center">
            <tr>
                <th colspan="9" scope="col">
                    WIRE BOND MACHINE START UP CHECK SHEET — KAIJO MACHINE FB-910 LDW (Single Laser Ø 3.8 - SM-WB-002 REV. 01)
                </th>
            </tr>
            <tr>
                <th style="width: 50px;">No</th>
                <th style="min-width: 210px;">Start Up Check Item</th>
                <th style="min-width: 170px;">Standard</th>
                <th colspan="6">Hasil Start Up</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center fw-bold">1</td>
                <td>Cleaning of the wire course<br><small class="text-muted">(Membersihkan rute gold wire)</small></td>
                <td>Lap dan bersihkan wire guide dan ring guide dengan bemcot beralkohol.</td>
                <td colspan="6"><?= renderSWbOkNg('par001', hcGetInputVal($alldata ?? null, 0, 'par001')) ?></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">2</td>
                <td>@ Confirm the value of the vacuum pressure gauge<br><small class="text-muted">(Confirm nilai vacuum pressure)</small></td>
                <td>-40 kPa or less</td>
                <td colspan="6"><input class="form-control text-center sl38-swb-num" data-max="-40" type="number" step="0.1" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" oninput="sl38SWbCheckNum(this)" placeholder="&le; -40 kPa"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">3</td>
                <td>@ Confirm the value of the air pressure gauge<br><small class="text-muted">(Confirm nilai air pressure)</small></td>
                <td>0.29 ~ 0.59 MPa</td>
                <td colspan="6"><input class="form-control text-center sl38-swb-num" data-min="0.29" data-max="0.59" type="number" step="0.001" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" oninput="sl38SWbCheckNum(this)" placeholder="0.29 ~ 0.59 MPa"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">4</td>
                <td>@ Confirm of air tension<br><small class="text-muted">(Confirm nilai air tension)</small></td>
                <td>3.0 &plusmn; 0.5 l/min (2.5 ~ 3.5)</td>
                <td colspan="6"><input class="form-control text-center sl38-swb-num" data-min="2.5" data-max="3.5" type="number" step="0.01" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" oninput="sl38SWbCheckNum(this)" placeholder="2.5 ~ 3.5"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">5</td>
                <td>@ Confirm of wireFeed<br><small class="text-muted">(Confirm nilai wire feed)</small></td>
                <td>20.0 &plusmn; 0.5 l/min (19.5 ~ 20.5)</td>
                <td colspan="6"><input class="form-control text-center sl38-swb-num" data-min="19.5" data-max="20.5" type="number" step="0.01" id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" oninput="sl38SWbCheckNum(this)" placeholder="19.5 ~ 20.5"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">6</td>
                <td>@ Capillary usage count<br><small class="text-muted">(Pemakaian capillary)</small></td>
                <td>100.000 wire/kurang<br>= 200.000 point/kurang</td>
                <td colspan="6"><input class="form-control text-center" type="text" id="par006" name="par006" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>" placeholder="Contoh: 85000 wire / 150000 point"></td>
            </tr>
            <tr>
                <td class="text-center fw-bold">7</td>
                <td>@ Confirm of heater temperature<br><small class="text-muted">(Confirm nilai heater temperature)</small></td>
                <td>200 ~ 220&deg;C</td>
                <td colspan="6"><input class="form-control text-center sl38-swb-num" data-min="200" data-max="220" type="number" step="0.1" id="par007" name="par007" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par007')) ?>" oninput="sl38SWbCheckNum(this)" placeholder="200 ~ 220°C"></td>
            </tr>

            <tr class="table-secondary text-center fw-bold">
                <td rowspan="7" class="bg-white align-middle">8</td>
                <td rowspan="7" class="bg-white align-middle text-start fw-normal">
                    @ Checking of bonding parameter<br>
                    <small class="text-muted">(Memeriksa parameter bonding — WI O-W-SLWB-005-xx)</small>
                </td>
                <td rowspan="2" class="align-middle">Parameter</td>
                <td colspan="2">LD Chip (LD)</td>
                <td colspan="2">Sub Chip (MS)</td>
                <td colspan="2">Pin Chip (PD)</td>
            </tr>
            <tr class="table-secondary text-center fw-bold small">
                <td>1st</td><td>2nd</td>
                <td>1st</td><td>2nd</td>
                <td>1st</td><td>2nd</td>
            </tr>
            <?php foreach ($bondParams as $bp): ?>
            <tr>
                <td class="fw-semibold small"><?= esc($bp['name']) ?><?= $bp['unit'] !== '' ? (' (' . esc($bp['unit']) . ')') : '' ?></td>
                <?php foreach (['ld1','ld2','ms1','ms2','pd1','pd2'] as $k):
                    $meta = $bp[$k];
                ?>
                <td>
                    <input class="form-control form-control-sm text-center sl38-swb-num" style="min-width: 68px;"
                           data-min="<?= $meta['min'] ?>" data-max="<?= $meta['max'] ?>"
                           type="number" step="0.1" id="<?= $meta['col'] ?>" name="<?= $meta['col'] ?>"
                           value="<?= esc(hcGetInputVal($alldata ?? null, 0, $meta['col'])) ?>"
                           oninput="sl38SWbCheckNum(this)"
                           placeholder="<?= $meta['min'] ?>~<?= $meta['max'] ?>">
                </td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>

            <tr class="table-light">
                <td colspan="3" class="fw-bold text-end">Note (Nama Model / Part / Adjustment):</td>
                <td colspan="6">
                    <input class="form-control" type="text" id="par017" name="par017" data-is-note="1" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" placeholder="Nama Model / Penggantian Part / Adjustment">
                </td>
            </tr>
        </tbody>
    </table>
</div>

<script>
function sl38SWbSetAllOk() {
    var box = document.getElementById('sl38-s-wb');
    if (!box) return;
    box.querySelectorAll('.swb-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
function sl38SWbCheckNum(el) {
    var raw = (el.value || '').trim().replace(',', '.');
    if (raw === '' || isNaN(Number(raw))) { el.style.backgroundColor = ''; el.style.color = ''; el.style.fontWeight = ''; return; }
    var v = parseFloat(raw), bad = false;
    if (el.dataset.min !== undefined && el.dataset.min !== '' && v < parseFloat(el.dataset.min)) bad = true;
    if (el.dataset.max !== undefined && el.dataset.max !== '' && v > parseFloat(el.dataset.max)) bad = true;
    if (bad) {
        el.style.backgroundColor = '#f8d7da'; el.style.color = '#842029'; el.style.fontWeight = 'bold';
    } else {
        el.style.backgroundColor = '#d1e7dd'; el.style.color = '#0f5132'; el.style.fontWeight = 'normal';
    }
}
(function() {
    var box = document.getElementById('sl38-s-wb');
    if (!box) return;
    box.querySelectorAll('.sl38-swb-num').forEach(sl38SWbCheckNum);
})();
</script>
