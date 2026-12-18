<?php
/**
 * FORM INPUT - SL56-P-WBC (EG-LS-008 Revisi 05)
 * Capillary Change Record Sheet (Single Laser Ø 5.6)
 * Catatan kompatibilitas DB:
 *   par002=Equipment No (VARCHAR(11)), par003=Product (VARCHAR(11)), par004=Process (VARCHAR(11))
 *   par017=Usage Qty, par035=Unit (Wires/Point), par036=Change Yes/No
 *   par018=Setting Capillary Limit, par037=Torque Screw Driver (✔/✖)
 *   par019..026=Tool Height Renew (LD 1st/2nd, MS1 1st/2nd, MS1 1st/2nd, PD 1st/2nd)
 *   par038=Centering Gold Ball CTD (✔/✖), par039=US Calibration (Yes/No)
 *   par005=PIC (VARCHAR(11)), par027=REMARK (VARCHAR(50), fallback baca legacy par006)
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
        $val = strtoupper(trim((string)$val));
        $selDash = ($val === '' || $val === '-') ? ' selected' : '';
        $selOk   = ($val === 'OK' || $val === 'GO' || $val === 'PASS' || $val === '✔' || $val === 'V' || $val === 'CHECK' || $val === '0' || $val === '0.0' || $val === '0.00') ? ' selected' : '';
        $selNg   = ($val === 'NG' || $val === 'NOT' || $val === '✖' || $val === 'X') ? ' selected' : '';
        if (!$selDash && !$selOk && !$selNg) $selDash = ' selected';
        return '<select id="' . $id . '" name="' . $id . '" class="' . $class . '" style="min-width: 95px;">
            <option value="-"' . $selDash . '>-</option>
            <option value="✔"' . $selOk . '>✔ (OK)</option>
            <option value="✖"' . $selNg . '>✖ (NG)</option>
        </select>';
    }
}
if (!function_exists('renderYesNoSelect')) {
    function renderYesNoSelect($id, $val = '-', $class = 'form-select text-center') {
        $valU = strtoupper(trim((string)$val));
        $selDash = ($valU === '' || $valU === '-') ? ' selected' : '';
        $selYes  = ($valU === 'YES' || $valU === 'Y' || $valU === '✔' || $valU === 'V' || $valU === 'OK') ? ' selected' : '';
        $selNo   = ($valU === 'NO' || $valU === 'N' || $valU === '✖' || $valU === 'X' || $valU === 'NG') ? ' selected' : '';
        if (!$selDash && !$selYes && !$selNo) $selDash = ' selected';
        return '<select id="' . $id . '" name="' . $id . '" class="' . $class . '" style="min-width: 90px;">
            <option value="-"' . $selDash . '>-</option>
            <option value="Yes"' . $selYes . '>Yes</option>
            <option value="No"' . $selNo . '>No</option>
        </select>';
    }
}
$isEdit = isset($alldata) && is_array($alldata) && count($alldata) > 0;
$vUnit = trim(hcGetInputVal($alldata ?? null, 0, 'par035'));
$remarkVal = $isEdit ? trim(hcGetInputVal($alldata, 0, 'par027')) : '';
if ($isEdit && $remarkVal === '') $remarkVal = trim(hcGetInputVal($alldata, 0, 'par006'));
?>
<div class="table-responsive" id="sl56-p-wbc">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= ($isEdit && isset($number)) ? esc($number) : '' ?>">

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="20" scope="col">CAPILLARY CHANGE RECORD SHEET (EG-LS-008 REV. 05)</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3">Equipment No</th>
                <th class="input-form" rowspan="3">Product</th>
                <th class="input-form" rowspan="3">Process</th>
                <th class="input-form" colspan="3" scope="col">CAPILLARY USAGE QTY</th>
                <th class="input-form" rowspan="3">3) Setting<br>Capillary<br>Limit<br>at<br>Machine</th>
                <th class="input-form" rowspan="3">4) Setting<br>Value<br>of Torque<br>Screw<br>Driver</th>
                <th class="input-form" colspan="8">5) TOOL HEIGHT RENEW</th>
                <th class="input-form" rowspan="3">6) Centering<br>Gold Ball<br>(CTD)<br>RENEW</th>
                <th class="input-form" rowspan="3">7) US<br>Calibration</th>
                <th class="input-form" rowspan="3">PIC</th>
                <th class="input-form" rowspan="3">REMARK</th>
            </tr>
            <tr>
                <th class="input-form" colspan="2" rowspan="2">1) Usage Qty</th>
                <th class="input-form" rowspan="2">2) Change<br>Yes/No</th>
                <th class="input-form" colspan="2">LD</th>
                <th class="input-form" colspan="2">MS1</th>
                <th class="input-form" colspan="2">MS1</th>
                <th class="input-form" colspan="2">PD</th>
            </tr>
            <tr>
                <th class="input-form">1st</th>
                <th class="input-form">2nd</th>
                <th class="input-form">1st</th>
                <th class="input-form">2nd</th>
                <th class="input-form">1st</th>
                <th class="input-form">2nd</th>
                <th class="input-form">1st</th>
                <th class="input-form">2nd</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <input type="text" maxlength="11" class="form-control text-center" style="min-width: 110px;" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="Equip. No">
                </td>
                <td>
                    <input type="text" maxlength="11" class="form-control text-center" style="min-width: 100px;" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003') ?: 'SL 5.6') ?>" placeholder="SL 5.6">
                </td>
                <td>
                    <input type="text" maxlength="11" class="form-control text-center" style="min-width: 100px;" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004') ?: 'WB') ?>" placeholder="WB">
                </td>
                <td>
                    <input type="number" step="0.01" class="form-control text-center" style="min-width: 95px;" id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" placeholder="Qty">
                </td>
                <td>
                    <select class="form-select text-center" style="min-width: 95px;" id="par035" name="par035">
                        <option value="-" <?= ($vUnit === '' || $vUnit === '-') ? 'selected' : '' ?>>-</option>
                        <option value="Wires" <?= (strcasecmp($vUnit, 'Wires') === 0 || $vUnit === 'V') ? 'selected' : '' ?>>Wires</option>
                        <option value="Point" <?= (strcasecmp($vUnit, 'Point') === 0) ? 'selected' : '' ?>>Point</option>
                    </select>
                </td>
                <td><?= renderYesNoSelect('par036', hcGetInputVal($alldata ?? null, 0, 'par036')); ?></td>
                <td>
                    <input type="number" step="0.01" class="form-control text-center" style="min-width: 95px;" id="par018" name="par018" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" placeholder="Limit">
                </td>
                <td><?= renderOkNgSelect('par037', hcGetInputVal($alldata ?? null, 0, 'par037')); ?></td>
                <td><input type="number" step="0.01" class="form-control text-center" style="min-width: 80px;" id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>"></td>
                <td><input type="number" step="0.01" class="form-control text-center" style="min-width: 80px;" id="par020" name="par020" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>"></td>
                <td><input type="number" step="0.01" class="form-control text-center" style="min-width: 80px;" id="par021" name="par021" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>"></td>
                <td><input type="number" step="0.01" class="form-control text-center" style="min-width: 80px;" id="par022" name="par022" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par022')) ?>"></td>
                <td><input type="number" step="0.01" class="form-control text-center" style="min-width: 80px;" id="par023" name="par023" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par023')) ?>"></td>
                <td><input type="number" step="0.01" class="form-control text-center" style="min-width: 80px;" id="par024" name="par024" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par024')) ?>"></td>
                <td><input type="number" step="0.01" class="form-control text-center" style="min-width: 80px;" id="par025" name="par025" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par025')) ?>"></td>
                <td><input type="number" step="0.01" class="form-control text-center" style="min-width: 80px;" id="par026" name="par026" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par026')) ?>"></td>
                <td><?= renderOkNgSelect('par038', hcGetInputVal($alldata ?? null, 0, 'par038')); ?></td>
                <td><?= renderYesNoSelect('par039', hcGetInputVal($alldata ?? null, 0, 'par039')); ?></td>
                <td>
                    <input type="text" maxlength="11" class="form-control text-center" style="min-width: 100px;" id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" placeholder="PIC">
                </td>
                <td>
                    <input type="text" maxlength="50" class="form-control" style="min-width: 140px;" id="par027" name="par027" value="<?= esc($remarkVal) ?>" placeholder="Remark">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded text-start">
        <h6 class="fw-bold mb-2">Keterangan (EG-LS-008 Revisi 05):</h6>
        <ol class="small text-secondary mb-3 ps-3" style="line-height: 1.6;">
            <li>Periksa dan tulis jumlah pemakaian capillary (tool) setiap akhir lot dan bila ada pergantian capillary, pilih unit dengan memilih <strong>WIRES</strong> atau <strong>POINT</strong>.</li>
            <li>Pilih <strong>YES</strong> atau <strong>NO</strong>: <strong>YES</strong> jika ada pergantian capillary, <strong>NO</strong> jika tidak ada pergantian capillary.</li>
            <li>Tulis setting capillary limit yang digunakan pada mesin.</li>
            <li>Diisi bila ada pergantian capillary (pilihan kolom 2) Change = YES). Pilih <strong>✔ (OK)</strong> jika sesuai standard dan <strong>✖ (NG)</strong> jika tidak sesuai standar.</li>
            <li>Lakukan Tool Height pada pad dan lead sesuai dengan spesifikasi device masing-masing.</li>
            <li>Lakukan Centering Gold Ball (CTD). Pilih <strong>✔ (OK)</strong> jika sudah dilakukan dan <strong>✖ (NG)</strong> jika tidak dilakukan.</li>
            <li>Lakukan US Kalibrasi, pilih <strong>YES</strong> jika melakukan kalibrasi, <strong>NO</strong> jika tidak melakukan kalibrasi.</li>
        </ol>

        <table class="table table-bordered table-sm text-center align-middle mb-0" style="max-width: 520px; font-size: 0.85rem;">
            <thead class="table-secondary">
                <tr>
                    <th colspan="3">Standar Setting Nilai Torque Screwdriver</th>
                </tr>
                <tr>
                    <th>Category Product</th>
                    <th>Nama Mesin</th>
                    <th>Nilai</th>
                </tr>
            </thead>
            <tbody>
                <tr class="table-info fw-semibold">
                    <td>SL 3.3, SL 5.6</td>
                    <td>Shibaura</td>
                    <td rowspan="2">14.7 cNm</td>
                </tr>
                <tr>
                    <td>FL 1.8t</td>
                    <td>Shinkawa</td>
                </tr>
                <tr class="table-info fw-semibold">
                    <td>SL 5.6t</td>
                    <td>ASM</td>
                    <td>19.6 cNm</td>
                </tr>
                <tr class="table-info fw-semibold">
                    <td>SL 5.6t</td>
                    <td>Kaijo</td>
                    <td>18 cNm</td>
                </tr>
                <tr>
                    <td>FL 1.8t</td>
                    <td>ASM</td>
                    <td>20 cNm</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
