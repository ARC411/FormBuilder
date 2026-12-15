<?php
/**
 * FORM INPUT - SL33-S-DB1B (NS-D1-014 Revisi 01)
 * LD Die Bonding 1 Machine Start Up Check Sheet (Type : GH07P28F4C2) (Single Laser Ø 3.3)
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
if (!function_exists('renderStartupOkNg')) {
    function renderStartupOkNg(string $id, string $val = '', bool $required = false): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        $reqAttr = $required ? ' required data-is-required="1"' : '';
        return '<select class="form-control form-select text-center dyn-input-el db1b-okng-sel" style="min-width: 115px;" id="' . $id . '" name="' . $id . '"' . $reqAttr . '>'
            . '<option value="">-- Pilih --</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
?>
<div class="table-responsive" id="sl33-s-db1b">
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
                <th colspan="5" scope="col">
                    LD DIE BONDING 1 MACHINE START UP CHECK SHEET (Type : GH07P28F4C2)<br>
                    (Single Laser Ø 3.3 - NS-D1-014 REV. 01)
                </th>
            </tr>
            <tr>
                <th scope="col" width="5%">No</th>
                <th colspan="2" scope="col" width="38%">Start up check item</th>
                <th scope="col" width="31%">Standard</th>
                <th scope="col" width="26%">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span>Hasil Start Up Check</span>
                        <button type="button" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size: 0.75rem;" onclick="sl33Db1bSetAllOk()" title="Set semua checklist ke ✔ OK">
                            <i class="bi bi-check-all"></i> Semua ✔ OK
                        </button>
                    </div>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-bold">1</td>
                <td colspan="2" class="text-start">@ Air Pressure 1</td>
                <td>0.05 - 0.25 MPa</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" data-min="0.05" data-orig-min="0.05" data-max="0.25" data-orig-max="0.25" data-param-name="0.05 - 0.25 MPa">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.05 ~ 0.25</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">2</td>
                <td colspan="2" class="text-start">@ Air Pressure 2</td>
                <td>0.30 - 0.50 MPa</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" data-min="0.3" data-orig-min="0.3" data-max="0.5" data-orig-max="0.5" data-param-name="0.30 - 0.50 MPa">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.30 ~ 0.50</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">3</td>
                <td colspan="2" class="text-start">@ Sic Sub Mount (SM) Vacum Pressure</td>
                <td>-80.0 kPa atau kurang</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" data-max="-80" data-orig-max="-80" data-param-name="-80.0 kPa atau kurang">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: &le; -80.0</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">4</td>
                <td colspan="2" class="text-start">@ Middle Collet Vacum Pressure</td>
                <td>-80.0 kPa atau kurang</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" data-max="-80" data-orig-max="-80" data-param-name="-80.0 kPa atau kurang">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: &le; -80.0</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">5</td>
                <td colspan="2" class="text-start">@ Die Bonding Collet Vacum Pressure</td>
                <td>-80.0 kPa atau kurang</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" data-max="-80" data-orig-max="-80" data-param-name="-80.0 kPa atau kurang">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: &le; -80.0</small>
                </td>
            </tr>
            <tr>
                <td rowspan="2" class="fw-bold">6</td>
                <td rowspan="2" class="text-start">@ LD collet Load</td>
                <td>CLX 2478 (p = 800 &mu;m)</td>
                <td>0.20 - 0.40 N</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par006" name="par006" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>" data-min="0.2" data-orig-min="0.2" data-max="0.4" data-orig-max="0.4" data-param-name="0.20 - 0.40 N">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.20 ~ 0.40</small>
                </td>
            </tr>
            <tr>
                <td>CLX 2878 (p = 1080 &mu;m)</td>
                <td>0.05 - 0.15 N</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par007" name="par007" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par007')) ?>" data-min="0.05" data-orig-min="0.05" data-max="0.15" data-orig-max="0.15" data-param-name="0.05 - 0.15 N">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.05 ~ 0.15</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">7</td>
                <td colspan="2" class="text-start">@ SM collet Load</td>
                <td>0.60 - 0.80 N</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par008" name="par008" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par008')) ?>" data-min="0.6" data-orig-min="0.6" data-max="0.8" data-orig-max="0.8" data-param-name="0.60 - 0.80 N">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.60 ~ 0.80</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">8</td>
                <td colspan="2" class="text-start">@ LD Needle Push Up Level</td>
                <td>0.20 - 0.60 mm</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par009" name="par009" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par009')) ?>" data-min="0.2" data-orig-min="0.2" data-max="0.6" data-orig-max="0.6" data-param-name="0.20 - 0.60 mm">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.20 ~ 0.60</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">9</td>
                <td colspan="2" class="text-start">@ SM Needle Push Up Level</td>
                <td>0.20 - 0.60 mm</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par010" name="par010" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par010')) ?>" data-min="0.2" data-orig-min="0.2" data-max="0.6" data-orig-max="0.6" data-param-name="0.20 - 0.60 mm">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.20 ~ 0.60</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">10</td>
                <td colspan="2" class="text-start">Posisi die bonding )*</td>
                <td class="text-start">Lihat posisi die bonding pada monitor <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderStartupOkNg('par011', hcGetInputVal($alldata ?? null, 0, 'par011'), true) ?></td>
            </tr>
            <tr>
                <td class="fw-bold">11</td>
                <td colspan="2" class="text-start">Bersihkan collet, middle collet dan D/B stage )*</td>
                <td class="text-start">Bersihkan menggunakan cotton bud kering <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderStartupOkNg('par012', hcGetInputVal($alldata ?? null, 0, 'par012'), true) ?></td>
            </tr>
            <tr>
                <td class="fw-bold">12</td>
                <td colspan="2" class="text-start">@ Idle temperature heater</td>
                <td>180 - 220 °C</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par013" name="par013" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" data-min="180" data-orig-min="180" data-max="220" data-orig-max="220" data-param-name="180 - 220 °C">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 180 ~ 220</small>
                </td>
            </tr>
            <tr>
                <td rowspan="2" class="fw-bold">13</td>
                <td rowspan="2" colspan="2" class="text-start">@ Setting temperature heater</td>
                <td>Step 1 : (295 - 335) °C</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par014" name="par014" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" data-min="295" data-orig-min="295" data-max="335" data-orig-max="335" data-param-name="Step 1 : (295 - 335) °C">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 295 ~ 335</small>
                </td>
            </tr>
            <tr>
                <td>Step 2 : 0 °C</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" data-min="-1" data-orig-min="-1" data-max="1" data-orig-max="1" data-param-name="Step 2 : 0 °C">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0 (-1 ~ 1)</small>
                </td>
            </tr>
            <tr>
                <td rowspan="2" class="fw-bold">14</td>
                <td rowspan="2" colspan="2" class="text-start">@ Rise Time heater</td>
                <td>Step 1 : 0.5 s (UP)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par016" name="par016" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>" data-min="0" data-orig-min="0" data-max="1" data-orig-max="1" data-param-name="Step 1 : 0.5 s (UP)">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.5 (0 ~ 1)</small>
                </td>
            </tr>
            <tr>
                <td>Step 2 : 0 s (UP)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" data-min="-1" data-orig-min="-1" data-max="1" data-orig-max="1" data-param-name="Step 2 : 0 s (UP)">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0 (-1 ~ 1)</small>
                </td>
            </tr>
            <tr>
                <td rowspan="2" class="fw-bold">15</td>
                <td rowspan="2" colspan="2" class="text-start">@ Keep Time heater</td>
                <td>Step 1 : 2.0 s (HT)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par018" name="par018" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" data-min="1" data-orig-min="1" data-max="3" data-orig-max="3" data-param-name="Step 1 : 2.0 s (HT)">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 2.0 (1 ~ 3)</small>
                </td>
            </tr>
            <tr>
                <td>Step 2 : 0 s (HT)</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" data-min="-1" data-orig-min="-1" data-max="1" data-orig-max="1" data-param-name="Step 2 : 0 s (HT)">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0 (-1 ~ 1)</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">16</td>
                <td colspan="2" class="text-start">@ Solid Point Heater</td>
                <td>Sama dengan idle temperature + 10 °C</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par020" name="par020" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>" data-min="190" data-orig-min="190" data-max="230" data-orig-max="230" data-param-name="Idle + 10 °C (190 ~ 230)">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 190 ~ 230 (Idle + 10)</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">17</td>
                <td colspan="2" class="text-start">@ Rise Point Heater</td>
                <td>Sama dengan Setting Temperature Step 1</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par021" name="par021" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>" data-min="295" data-orig-min="295" data-max="335" data-orig-max="335" data-param-name="Setting Temp Step 1 (295 ~ 335)">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 295 ~ 335</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">18</td>
                <td colspan="2" class="text-start">@ Rising Detect</td>
                <td>2.5 s</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par022" name="par022" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par022')) ?>" data-min="2" data-orig-min="2" data-max="3" data-orig-max="3" data-param-name="2.5 s">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 2.5 (2 ~ 3)</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">19</td>
                <td colspan="2" class="text-start">Direction Ionizer Blower )*</td>
                <td class="text-start">Arahkan Ionizer ke chip sheet dan check apakah Ionizer bekerja normal <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderStartupOkNg('par023', hcGetInputVal($alldata ?? null, 0, 'par023'), true) ?></td>
            </tr>
            <tr>
                <td class="fw-bold">20</td>
                <td colspan="2" class="text-start">Checking of the collet guide condition )*</td>
                <td class="text-start">Pindahkan collet guide dari posisi atas ke bawah dan cek apakah collet guide goyang atau tidak <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td><?= renderStartupOkNg('par024', hcGetInputVal($alldata ?? null, 0, 'par024'), true) ?></td>
            </tr>
            <tr>
                <td rowspan="7" class="fw-bold">21</td>
                <td colspan="4" class="text-start fw-semibold bg-light">@ Parameter setting value :</td>
            </tr>
            <tr>
                <td colspan="2" class="text-start ps-4">a. No.42 Lower position time of collet BST part</td>
                <td>50</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par025" name="par025" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par025')) ?>" data-min="45" data-orig-min="45" data-max="55" data-orig-max="55" data-param-name="50">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 50 (45 ~ 55)</small>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="text-start ps-4">b. No.216 Auto start frequency of LD collet BST slow</td>
                <td>300</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par026" name="par026" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par026')) ?>" data-min="280" data-orig-min="280" data-max="320" data-orig-max="320" data-param-name="300">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 300 (280 ~ 320)</small>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="text-start ps-4">c. No. 217 Maximum frequency of LD collet BST slow</td>
                <td>300</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par027" name="par027" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par027')) ?>" data-min="280" data-orig-min="280" data-max="320" data-orig-max="320" data-param-name="300">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 300 (280 ~ 320)</small>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="text-start ps-4">d. No. 287 Waiting time of BST collet descent</td>
                <td>10</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par028" name="par028" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par028')) ?>" data-min="8" data-orig-min="8" data-max="12" data-orig-max="12" data-param-name="10">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 10 (8 ~ 12)</small>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="text-start ps-4">e. No.292 Waiting time of take out on take out PP BST</td>
                <td>1000</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par029" name="par029" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par029')) ?>" data-min="900" data-orig-min="900" data-max="1100" data-orig-max="1100" data-param-name="1000">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 1000 (900 ~ 1100)</small>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="text-start ps-4">f. No.293 On timing of heating</td>
                <td>0</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par030" name="par030" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par030')) ?>" data-min="-1" data-orig-min="-1" data-max="1" data-orig-max="1" data-param-name="0">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0 (-1 ~ 1)</small>
                </td>
            </tr>
            <tr>
                <td class="fw-bold">22</td>
                <td colspan="2" class="text-start">Nitrogen flow</td>
                <td>5 - 6 &#8467; / min</td>
                <td>
                    <input class="form-control text-center dyn-input-el dyn-number-input" type="number" step="0.000000001" id="par031" name="par031" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par031')) ?>" data-min="5" data-orig-min="5" data-max="6" data-orig-max="6" data-param-name="5 - 6 l / min">
                    <small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 5 ~ 6</small>
                </td>
            </tr>
            <tr>
                <td colspan="4" class="fw-bold text-start">Note</td>
                <td>
                    <input class="form-control dyn-input-el" type="text" placeholder="Catatan / pergantian part / adjustment" id="par032" name="par032" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par032')) ?>" data-is-note="1">
                </td>
            </tr>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SOP Pemeriksaan (NS-D1-014 Revisi 01):</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">Waktu : Satu kali/hari pada awal shift A
- )* Beri tanda (✔) jika kondisi OK/Good dan beri tanda (✖) jika hasil pemeriksaan NG
- Isi bagian note (catatan) apabila melakukan penggantian part, melakukan adjustment, atau kondisi tidak sesuai dengan standard
- @ Tulis hasil pemeriksaan sesuai dengan angka yang ditunjukkan pada masing-masing alat ukur</div>
    </div>
</div>

<script>
function sl33Db1bSetAllOk() {
    var box = document.getElementById('sl33-s-db1b');
    if (!box) return;
    box.querySelectorAll('.db1b-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
(function() {
    var box = document.getElementById('sl33-s-db1b');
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
        var minAttr = el.getAttribute('data-min');
        var maxAttr = el.getAttribute('data-max');
        var min = (minAttr !== null && minAttr !== '') ? parseFloat(minAttr) : -999999999;
        var max = (maxAttr !== null && maxAttr !== '') ? parseFloat(maxAttr) : 999999999;
        var ok = !isNaN(val) && val >= min && val <= max;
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
