<?php
/**
 * HARD CODE FORM INPUT - FL18-S-DB1B (Revisi 15)
 * Kategori      : startup
 * Lokasi Target : app/Views/layout/fl18/input/startup/fl18-s-db1b.php
 * Digenerate    : 2026-12-04 04:00:27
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
<div class="table-responsive" id="fl18-s-db1b">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="revision_id" name="revision_id" value="191">
    <?php if (isset($alldata) && isset($number)): ?>
        <input type="hidden" id="number-edit" name="number-edit" value="<?= esc($number) ?>">
    <?php endif; ?>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="4" scope="col">LD DIE BONDING 1 TYPE GH15*30*8C* / GH3*****C*</th>
            </tr>
            <tr>
                <th scope="col" width="5%">No</th>
                <th colspan="1" scope="col">Start up Check Item</th>
                <th scope="col">Standard</th>
                <th colspan="1" scope="col" width="24%">Data</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td rowspan="1" class="fw-bold">1</td>
                <td rowspan="1" colspan="1">@ Air Pressure 1</td>
                <td rowspan="1" colspan="1">0.05 ~ 0.25 MPa</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par001" name="par001" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par001')) ?>" data-min="0.05" data-orig-min="0.05" data-max="0.25" data-orig-max="0.25" data-param-name="0.05 ~ 0.25 MPa"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.05 ~ 0.25</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">2</td>
                <td rowspan="1" colspan="1">@ Air Pressure 2</td>
                <td rowspan="1" colspan="1">0.30 ~ 0.50 MPa</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" data-min="0.3" data-orig-min="0.3" data-max="0.5" data-orig-max="0.5" data-param-name="0.30 ~ 0.50 MPa"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.3 ~ 0.5</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">3</td>
                <td rowspan="1" colspan="1">@ Sub Mount (SM) Collet Vacum Pressure</td>
                <td rowspan="1" colspan="1">-80 kPa ~ -95.0 kPa</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" data-min="-95" data-orig-min="-95" data-max="-80" data-orig-max="-80" data-param-name="-80 kPa ~ -95.0 kPa"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: -95 ~ -80</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">4</td>
                <td rowspan="1" colspan="1">@ Middle Collet Vacum Pressure</td>
                <td rowspan="1" colspan="1">-80 kPa ~ -95.0 kPa</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par004" name="par004" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par004')) ?>" data-min="-95" data-orig-min="-95" data-max="-80" data-orig-max="-80" data-param-name="-80 kPa ~ -95.0 kPa"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: -95 ~ -80</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">5</td>
                <td rowspan="1" colspan="1">@ Die Bonding stage Vacum Pressure</td>
                <td rowspan="1" colspan="1">-80 kPa ~ -95.0 kPa</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par005" name="par005" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par005')) ?>" data-min="-95" data-orig-min="-95" data-max="-80" data-orig-max="-80" data-param-name="-80 kPa ~ -95.0 kPa"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: -95 ~ -80</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">6</td>
                <td rowspan="1" colspan="1">@ LD collet Load</td>
                <td rowspan="1" colspan="1">0.2 ~ 0.30 N</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par006" name="par006" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par006')) ?>" data-min="0.2" data-orig-min="0.2" data-max="0.3" data-orig-max="0.3" data-param-name="0.2 ~ 0.30 N"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.2 ~ 0.3</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">7</td>
                <td rowspan="1" colspan="1">@ SM collet Load</td>
                <td rowspan="1" colspan="1">0.60 ~ 0.80 N</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par007" name="par007" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par007')) ?>" data-min="0.6" data-orig-min="0.6" data-max="0.8" data-orig-max="0.8" data-param-name="0.60 ~ 0.80 N"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.6 ~ 0.8</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">8</td>
                <td rowspan="1" colspan="1">@ LD Needle Push Up Level</td>
                <td rowspan="1" colspan="1">0.20 ~ 0.60 mm</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par008" name="par008" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par008')) ?>" data-min="0.2" data-orig-min="0.2" data-max="0.6" data-orig-max="0.6" data-param-name="0.20 ~ 0.60 mm"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.2 ~ 0.6</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">9</td>
                <td rowspan="1" colspan="1">@ SM Needle Push Up Level</td>
                <td rowspan="1" colspan="1">0.20 ~ 0.60 mm</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par009" name="par009" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par009')) ?>" data-min="0.2" data-orig-min="0.2" data-max="0.6" data-orig-max="0.6" data-param-name="0.20 ~ 0.60 mm"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.2 ~ 0.6</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">10</td>
                <td rowspan="1" colspan="1">* Pengecekan bentuk needle ejector</td>
                <td rowspan="1" colspan="1">Jika bentuk needle sudah rusak (gompal) segera lakukan pergantian dengan yang baru. Jika OK lanjutkan proses <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par010'); ?><select class="form-control form-select dyn-input-el" id="par010" name="par010" required data-is-required="1"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">11</td>
                <td rowspan="1" colspan="1">* Pengecekan posisi Die Bonding</td>
                <td rowspan="1" colspan="1">Cek posisi die bonding pada tampilan monitor <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par011'); ?><select class="form-control form-select dyn-input-el" id="par011" name="par011" required data-is-required="1"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">12</td>
                <td rowspan="1" colspan="1">* Bersihkan Collet, Middle collet dan D/B stage</td>
                <td rowspan="1" colspan="1">Bersihkan menggunakan cotton bud kering <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par012'); ?><select class="form-control form-select dyn-input-el" id="par012" name="par012" required data-is-required="1"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">13</td>
                <td rowspan="1" colspan="1">* Arah lonizer Blower</td>
                <td rowspan="1" colspan="1">Arahkan lonizer ke chip sheet dan check apakah lonizer bekerja normal <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par013'); ?><select class="form-control form-select dyn-input-el" id="par013" name="par013" required data-is-required="1"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">14</td>
                <td rowspan="1" colspan="1">* Cek kondisi collet guide</td>
                <td rowspan="1" colspan="1">Pindahkan collet guide dari posisi atas ke bawah dan cek apakah collet guide goyang atau tidak <span class="text-danger fw-bold" title="Wajib diisi">*</span></td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par014'); ?><select class="form-control form-select dyn-input-el" id="par014" name="par014" required data-is-required="1"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">15</td>
                <td rowspan="1" colspan="1">@ Idle temperature heater</td>
                <td rowspan="1" colspan="1">180 ~ 220 °C</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" data-min="180" data-orig-min="180" data-max="220" data-orig-max="220" data-param-name="180 ~ 220 °C"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 180 ~ 220</small></td>
            </tr>
            <tr>
                <td rowspan="2" class="fw-bold">16</td>
                <td rowspan="2" colspan="1">@ Setting temperature heater</td>
                <td rowspan="1" colspan="1">Step 1 : 280 ~ 320 °C</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par016" name="par016" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par016')) ?>" data-min="280" data-orig-min="280" data-max="320" data-orig-max="320" data-param-name="Step 1 : 280 ~ 320 °C"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 280 ~ 320</small></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Step 2 : 0 °C</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par017" name="par017" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017')) ?>" data-min="-1" data-orig-min="-1" data-max="1" data-orig-max="1" data-param-name="Step 2 : 0 °C"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: -1 ~ 1</small></td>
            </tr>
            <tr>
                <td rowspan="2" class="fw-bold">17</td>
                <td rowspan="2" colspan="1">@ Rise Time heater</td>
                <td rowspan="1" colspan="1">Step 1 : 0.5 s (UP)</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par018" name="par018" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018')) ?>" data-min="0.5" data-orig-min="0.5" data-max="10" data-orig-max="10" data-param-name="Step 1 : 0.5 s (UP)"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0.5 ~ 10</small></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Step 2 : 0 s (UP)</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par019" name="par019" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019')) ?>" data-min="0" data-orig-min="0" data-max="10" data-orig-max="10" data-param-name="Step 2 : 0 s (UP)"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0 ~ 10</small></td>
            </tr>
            <tr>
                <td rowspan="2" class="fw-bold">18</td>
                <td rowspan="2" colspan="1">@ Hold Time heater</td>
                <td rowspan="1" colspan="1">Step 1 : 1.0 s (HT)</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par020" name="par020" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par020')) ?>" data-min="1" data-orig-min="1" data-max="10" data-orig-max="10" data-param-name="Step 1 : 1.0 s (HT)"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 1 ~ 10</small></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">Step 2 : 0 s (HT)</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par021" name="par021" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par021')) ?>" data-min="0" data-orig-min="0" data-max="10" data-orig-max="10" data-param-name="Step 2 : 0 s (HT)"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 0 ~ 10</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">19</td>
                <td rowspan="1" colspan="1">@ Solid Point Heater</td>
                <td rowspan="1" colspan="1">Sama dengan idle temperature + 10 °C</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par022" name="par022" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par022')) ?>" data-min="170" data-orig-min="170" data-max="230" data-orig-max="230" data-param-name="Sama dengan idle temperature + 10 °C"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 170 ~ 230</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">20</td>
                <td rowspan="1" colspan="1">@Rise Point Heater</td>
                <td rowspan="1" colspan="1">Sama dengan Setting Temperature Step 1</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par023" name="par023" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par023')) ?>" data-min="280" data-orig-min="280" data-max="320" data-orig-max="320" data-param-name="Sama dengan Setting Temperature Step 1"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 280 ~ 320</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">21</td>
                <td rowspan="1" colspan="1">@ Profile Detect</td>
                <td rowspan="1" colspan="1">2.5 s</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par024" name="par024" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par024')) ?>" data-min="2" data-orig-min="2" data-max="3" data-orig-max="3" data-param-name="2.5 s"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 2 ~ 3</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">22</td>
                <td rowspan="1" colspan="1">@ Parameter setting value :</td>
                <td rowspan="1" colspan="1">T13</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par025" name="par025" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par025')) ?>" data-param-name="T13"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">23</td>
                <td rowspan="1" colspan="1">a. No.42 Lower position time of collet BST part</td>
                <td rowspan="1" colspan="1">10 ~ 40</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par026" name="par026" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par026')) ?>" data-min="10" data-orig-min="10" data-max="40" data-orig-max="40" data-param-name="10 ~ 40"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 10 ~ 40</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">24</td>
                <td rowspan="1" colspan="1">b. No.216 Auto start frequency of LD collet BST slow</td>
                <td rowspan="1" colspan="1">300</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par027" name="par027" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par027')) ?>" data-min="280" data-orig-min="280" data-max="320" data-orig-max="320" data-param-name="300"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 280 ~ 320</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">25</td>
                <td rowspan="1" colspan="1">c. No.217 Maximum frequency of LD collet BST slow</td>
                <td rowspan="1" colspan="1">300</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par028" name="par028" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par028')) ?>" data-min="280" data-orig-min="280" data-max="320" data-orig-max="320" data-param-name="300"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 280 ~ 320</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">26</td>
                <td rowspan="1" colspan="1">d. No.287 Waiting time of BST collet descent</td>
                <td rowspan="1" colspan="1">10</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par029" name="par029" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par029')) ?>" data-min="8" data-orig-min="8" data-max="12" data-orig-max="12" data-param-name="10"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 8 ~ 12</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">27</td>
                <td rowspan="1" colspan="1">e. No.292 Waiting time of take out on take out PP BST</td>
                <td rowspan="1" colspan="1">0</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par030" name="par030" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par030')) ?>" data-min="-1" data-orig-min="-1" data-max="1" data-orig-max="1"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: -1 ~ 1</small></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">28</td>
                <td rowspan="1" colspan="1">f. No.293 On timing of heating</td>
                <td rowspan="1" colspan="1">0</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par031" name="par031" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par031')) ?>" data-min="-1" data-orig-min="-1" data-max="1" data-orig-max="1"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: -1 ~ 1</small></td>
            </tr>
            <tr>
                <td rowspan="3" class="fw-bold">29</td>
                <td rowspan="3" colspan="1">Pengecekan N2</td>
                <td rowspan="1" colspan="1">@ Nilai aliran N2 : 5 - 6 l/min</td>
                <td colspan="1"><input type="number" step="0.000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par033" name="par033" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par033')) ?>" data-min="5" data-orig-min="5" data-max="6" data-orig-max="6" data-param-name="@ Nilai aliran N2 : 5 - 6 l/min"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;">Std: 5 ~ 6</small></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">* Posisi N2</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par034'); ?><select class="form-control form-select dyn-input-el" id="par034" name="par034"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" colspan="1">* Hembusan N2</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par035'); ?><select class="form-control form-select dyn-input-el" id="par035" name="par035"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">30</td>
                <td rowspan="1" colspan="1">* Pembersihan mesin dan lingkungan sekitarnya</td>
                <td rowspan="1" colspan="1">Bersihkan dari debu dan kotoran</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par036'); ?><select class="form-control form-select dyn-input-el" id="par036" name="par036"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">31</td>
                <td rowspan="1" colspan="1">* Pengecekan connector wrist strap dan grounding</td>
                <td rowspan="1" colspan="1">Tidak kendor /tidak putus (Jika tidak ada tambahkan)</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par037'); ?><select class="form-control form-select dyn-input-el" id="par037" name="par037"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">32</td>
                <td rowspan="1" colspan="1">* Cek Kondisi Collet</td>
                <td rowspan="1" colspan="1">Jika terjadi kerusakan atau diluar standard, lakukan pergantian dengan yang baru. Jika OK lanjutkan proses</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par038'); ?><select class="form-control form-select dyn-input-el" id="par038" name="par038"><option value="">-- Pilih --</option><option value="✔" <?= in_array($v, ['✔', 'OK', 'V'], true) ? 'selected' : '' ?>>✔ (OK)</option><option value="✖" <?= in_array($v, ['✖', 'NG', 'X'], true) ? 'selected' : '' ?>>✖ (NG)</option></select></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">33</td>
                <td rowspan="1" colspan="2">Judgement Start Up*</td>
                <td colspan="1"><?php $v = hcGetInputVal($alldata ?? null, 0, 'par032'); $dv = ($v === '✔' || $v === 'OK') ? '✔' : (($v === '✖' || $v === 'NG') ? '✖' : $v); ?><input type="text" class="form-control text-center fw-bold dyn-input-el dyn-auto-judgment" id="par032" name="par032" value="<?= esc($dv) ?>" data-target-eval="*" readonly style="min-width: 80px; font-size: 1.15rem; background-color: #f8f9fa; cursor: not-allowed;"></td>
            </tr>
            <tr>
                <td rowspan="1" class="fw-bold">34</td>
                <td rowspan="1" colspan="2">Note</td>
                <td colspan="1"><input type="text" class="form-control dyn-input-el" style="min-width: 110px; " id="par039" name="par039" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par039')) ?>" data-is-note="1"></td>
            </tr>
        </tbody>
    </table>
    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-2"><i class="fas fa-info-circle text-primary me-1"></i> Catatan SOP Pemeriksaan:</h6>
        <div class="small text-secondary" style="white-space: pre-line; line-height: 1.6;">Catatan
@: isi kolom dengan nilai (value) di mesin
*: Beri tanda V jika OK/Good dan X jika NG
#: isi bagian note apabila ada penggantian part</div>
    </div>
</div>

<script>
(function() {
    let container = document.getElementById('fl18-s-db1b');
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
        let isStandby = !!((document.getElementById('is-standby') && document.getElementById('is-standby').checked) || (document.getElementById('is-libur') && document.getElementById('is-libur').checked));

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
        let isStandby = !!((document.getElementById('is-standby') && document.getElementById('is-standby').checked) || (document.getElementById('is-libur') && document.getElementById('is-libur').checked));
        container.querySelectorAll('[data-is-required="1"]').forEach(function(el) {
            if (isStandby) el.removeAttribute('required');
            else if (!el.disabled && !el.hasAttribute('readonly')) el.setAttribute('required', 'required');
        });
    }

    ['is-standby', 'is-libur'].forEach(function(toggleId) {
        let toggleEl = document.getElementById(toggleId);
        if (toggleEl) {
            toggleEl.addEventListener('change', function() { syncStandbyRequired(); evaluateAutoJudgments(); });
        }
    });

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
