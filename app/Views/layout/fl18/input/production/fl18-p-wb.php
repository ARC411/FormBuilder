<?php
/**
 * HARD CODE FORM INPUT - FL18-P-WB (Revisi 06)
 * Kategori      : production
 * Lokasi Target : app/Views/layout/fl18/input/production/fl18-p-wb.php
 * Digenerate    : 2026-12-16 03:20:35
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
<div class="table-responsive" id="fl18-p-wb">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="revision_id" name="revision_id" value="181">
    <?php if (isset($alldata) && isset($number)): ?>
        <input type="hidden" id="number-edit" name="number-edit" value="<?= esc($number) ?>">
    <?php endif; ?>

    <table class="table table-striped-columns table-bordered align-middle text-center mb-4" style="white-space: nowrap;">
        <thead align="center">
            <tr>
                <th colspan="10" scope="col">WIRE BONDING</th>
            </tr>
            <tr>
                <th class="input-form align-middle" colspan="1" rowspan="3">Gold Wire Lot No.</th>
                <th class="input-form align-middle" colspan="3" rowspan="2">Quantity</th>
                <th class="input-form align-middle" colspan="6" rowspan="1">Foregoing Inspection (40pcs/Magazine)</th>
            </tr>
            <tr>
                <th class="input-form align-middle" colspan="3" rowspan="1">Magazine 1</th>
                <th class="input-form align-middle" colspan="3" rowspan="1">Magazine 2</th>
            </tr>
            <tr>
                <th class="input-form align-middle" colspan="1" rowspan="1">Input</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Output</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">NG</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Ball Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Ball Size</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Loop Shape</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Ball Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Ball Size</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Loop Shape</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><input type="text" class="form-control dyn-input-el" style="min-width: 110px; " id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>"></td>
                <td><input type="number" step="1" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par013" name="par013" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par013')) ?>" data-col-name="Input" data-param-name="Input" oninput="if(typeof quantityChange1==='function') quantityChange1();" onchange="if(typeof quantityChange1==='function') quantityChange1();"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><input type="number" step="1" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par014" name="par014" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par014')) ?>" data-col-name="Output" data-param-name="Output" oninput="if(typeof quantityChange1==='function') quantityChange1();" onchange="if(typeof quantityChange1==='function') quantityChange1();"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><input type="number" step="1" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; background-color: #e9ecef;" id="par015" name="par015" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par015')) ?>" data-col-name="NG" data-param-name="NG" data-formula-type="ng" data-in-col="par013" data-out-col="par014" readonly><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par035'); ?><select class="form-select dyn-input-el" id="par035" name="par035" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par036'); ?><select class="form-select dyn-input-el" id="par036" name="par036" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par037'); ?><select class="form-select dyn-input-el" id="par037" name="par037" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par038'); ?><select class="form-select dyn-input-el" id="par038" name="par038" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par039'); ?><select class="form-select dyn-input-el" id="par039" name="par039" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par040'); ?><select class="form-select dyn-input-el" id="par040" name="par040" style="min-width: 85px;"><option value="-" <?= ($v === '-' || $v === '') ? 'selected' : '' ?>>-</option><option value="OK" <?= ($v === 'OK') ? 'selected' : '' ?>>OK</option><option value="NG" <?= ($v === 'NG') ? 'selected' : '' ?>>NG</option></select></td>
            </tr>
        </tbody>
    </table>
    <table class="table table-striped-columns table-bordered align-middle text-center mb-4" style="white-space: nowrap;">
        <thead align="center">
            <tr>
                <th class="input-form align-middle" colspan="6" rowspan="1">Sample 1</th>
                <th class="input-form align-middle" colspan="6" rowspan="1">Sample 2</th>
            </tr>
            <tr>
                <th class="input-form align-middle" colspan="2" rowspan="1">SM</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">LD1</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">LD2</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">SM</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">LD1</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">LD2</th>
            </tr>
            <tr>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par017a" name="par017a" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017a')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par041a'); ?><select class="form-select dyn-input-el" id="par041a" name="par041a" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par018a" name="par018a" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018a')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par042a'); ?><select class="form-select dyn-input-el" id="par042a" name="par042a" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par019a" name="par019a" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019a')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par043a'); ?><select class="form-select dyn-input-el" id="par043a" name="par043a" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par017b" name="par017b" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017b')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par041b'); ?><select class="form-select dyn-input-el" id="par041b" name="par041b" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par018b" name="par018b" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018b')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par042b'); ?><select class="form-select dyn-input-el" id="par042b" name="par042b" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par019b" name="par019b" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019b')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par043b'); ?><select class="form-select dyn-input-el" id="par043b" name="par043b" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
            </tr>
        </tbody>
    </table>
    <table class="table table-striped-columns table-bordered align-middle text-center mb-4" style="white-space: nowrap;">
        <thead align="center">
            <tr>
                <th class="input-form align-middle" colspan="6" rowspan="1">Sample 3</th>
                <th class="input-form align-middle" colspan="6" rowspan="1">Sample 4</th>
            </tr>
            <tr>
                <th class="input-form align-middle" colspan="2" rowspan="1">SM</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">LD1</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">LD2</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">SM</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">LD1</th>
                <th class="input-form align-middle" colspan="2" rowspan="1">LD2</th>
            </tr>
            <tr>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Val</th>
                <th class="input-form align-middle" colspan="1" rowspan="1">Pos</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par017c" name="par017c" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017c')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par041c'); ?><select class="form-select dyn-input-el" id="par041c" name="par041c" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par018c" name="par018c" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018c')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par042c'); ?><select class="form-select dyn-input-el" id="par042c" name="par042c" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par019c" name="par019c" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019c')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par043c'); ?><select class="form-select dyn-input-el" id="par043c" name="par043c" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par017d" name="par017d" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par017d')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par041d'); ?><select class="form-select dyn-input-el" id="par041d" name="par041d" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par018d" name="par018d" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par018d')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par042d'); ?><select class="form-select dyn-input-el" id="par042d" name="par042d" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
                <td><input type="number" step="0.00000000001" class="form-control text-center dyn-input-el dyn-number-input" style="min-width: 95px; " id="par019d" name="par019d" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par019d')) ?>" data-col-name="Val" data-param-name="Val"><small class="dyn-std-label text-muted d-block mt-1" style="font-size:10px;"></small></td>
                <td><?php $v = hcGetInputVal($alldata ?? null, 0, 'par043d'); ?><select class="form-select dyn-input-el" id="par043d" name="par043d" style="min-width: 95px;"><option value="">-- Pilih --</option><option value="-" <?= ($v === '-') ? 'selected' : '' ?>>-</option><option value="A" <?= ($v === 'A') ? 'selected' : '' ?>>A</option><option value="B" <?= ($v === 'B') ? 'selected' : '' ?>>B</option><option value="C" <?= ($v === 'C') ? 'selected' : '' ?>>C</option><option value="D" <?= ($v === 'D') ? 'selected' : '' ?>>D</option><option value="E" <?= ($v === 'E') ? 'selected' : '' ?>>E</option></select></td>
            </tr>
        </tbody>
    </table>
</div>

<script>
(function() {
    let container = document.getElementById('fl18-p-wb');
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
        let isStandby = (document.getElementById('is-standby') && document.getElementById('is-standby').checked);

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
        let isStandby = !!(document.getElementById('is-standby') && document.getElementById('is-standby').checked);
        container.querySelectorAll('[data-is-required="1"]').forEach(function(el) {
            if (isStandby) el.removeAttribute('required');
            else if (!el.disabled && !el.hasAttribute('readonly')) el.setAttribute('required', 'required');
        });
    }

    let standbyEl = document.getElementById('is-standby');
    if (standbyEl) {
        standbyEl.addEventListener('change', function() { syncStandbyRequired(); evaluateAutoJudgments(); });
    }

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