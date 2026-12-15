<?php
/**
 * FORM INPUT - SL38-F-FLDSM (SM-LM-001 Hal 2 Revisi 04)
 * Production Process Control Sheet LDSM Machine — Foregoing Die Bonding Strength & Wettability (Single Laser Ø 3.8)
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
if (!function_exists('renderFldsmOkNg')) {
    function renderFldsmOkNg(string $id, string $val = ''): string {
        $u = strtoupper(trim($val));
        $isOk = ($val === '✔' || in_array($u, ['OK', 'V', 'GO', 'PASS', 'CHECK'], true));
        $isNg = ($val === '✖' || in_array($u, ['NG', 'X', 'NOT'], true));
        return '<select class="form-control form-select text-center dyn-input-el fldsm-okng-sel" style="min-width: 100px;" id="' . $id . '" name="' . $id . '">'
            . '<option value="-">-</option>'
            . '<option value="✔"' . ($isOk ? ' selected' : '') . '>✔ (OK)</option>'
            . '<option value="✖"' . ($isNg ? ' selected' : '') . '>✖ (NG)</option>'
            . '</select>';
    }
}
$samples = [
    ['lbl' => 'Front 1', 'ldRes' => 'par004', 'rem' => 'par005', 'ldJ' => 'par006', 'smRes' => 'par007', 'smJ' => 'par008', 'wLd' => 'par009', 'wSm' => 'par010'],
    ['lbl' => 'Front 2', 'ldRes' => 'par011', 'rem' => 'par012', 'ldJ' => 'par013', 'smRes' => 'par014', 'smJ' => 'par015', 'wLd' => 'par016', 'wSm' => 'par017'],
    ['lbl' => 'Back 1',  'ldRes' => 'par018', 'rem' => 'par019', 'ldJ' => 'par020', 'smRes' => 'par021', 'smJ' => 'par022', 'wLd' => 'par023', 'wSm' => 'par024'],
    ['lbl' => 'Back 2',  'ldRes' => 'par025', 'rem' => 'par026', 'ldJ' => 'par027', 'smRes' => 'par028', 'smJ' => 'par029', 'wLd' => 'par030', 'wSm' => 'par031'],
];
$legacySrc = [
    ['ldRes' => 'par017', 'rem' => 'par018', 'ldJ' => 'par035', 'smRes' => 'par019', 'smJ' => 'par036', 'wLd' => 'par037', 'wSm' => 'par038'],
    ['ldRes' => 'par020', 'rem' => 'par021', 'ldJ' => '',       'smRes' => 'par022', 'smJ' => '',       'wLd' => '',       'wSm' => ''],
    ['ldRes' => 'par023', 'rem' => 'par024', 'ldJ' => '',       'smRes' => 'par025', 'smJ' => '',       'wLd' => '',       'wSm' => ''],
    ['ldRes' => 'par026', 'rem' => 'par027', 'ldJ' => '',       'smRes' => 'par028', 'smJ' => '',       'wLd' => '',       'wSm' => ''],
];
$isLegacyEdit = isset($alldata[0])
    && trim((string)($alldata[0]['par004'] ?? '')) === ''
    && trim((string)($alldata[0]['par005'] ?? '')) === ''
    && trim((string)($alldata[0]['par006'] ?? '')) === ''
    && (trim((string)($alldata[0]['par035'] ?? '')) !== '' || trim((string)($alldata[0]['par036'] ?? '')) !== '' || trim((string)($alldata[0]['par017'] ?? '')) !== '');
?>
<div class="table-responsive" id="sl38-f-fldsm">
    <?= csrf_field(); ?>
    <input type="hidden" id="cnt-proses" name="cnt-proses" value="1">
    <input type="hidden" id="number-edit" name="number-edit" value="<?= (isset($alldata) && isset($number)) ? esc($number) : '' ?>">

    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <div class="small text-muted">
            <strong>SM-LM-001 REV. 04 (Hal. 2)</strong> — Die Bonding Strength &amp; Wettability Area &ge; 90% (Single Laser Ø 3.8)
        </div>
        <button type="button" class="btn btn-sm btn-outline-success" onclick="sl38FldsmSetAllOk()" title="Set semua Judge &amp; Wettability ke ✔ OK">
            <i class="bi bi-check-all"></i> Semua ✔ OK
        </button>
    </div>

    <table class="table table-striped-columns table-bordered align-middle text-center">
        <thead align="center">
            <tr>
                <th colspan="10" scope="col">
                    FOREGOING LDSM MACHINE — DIE BONDING STRENGTH &amp; WETTABILITY (Single Laser Ø 3.8 - SM-LM-001 REV. 04)
                </th>
            </tr>
            <tr>
                <th class="input-form" rowspan="3" style="min-width: 130px;">SM Chip Lot No.</th>
                <th class="input-form" colspan="6">Die Bonding Strength<br><small class="fw-normal">(2x Bonding stage number — Back stage &amp; Front stage / Lot)</small></th>
                <th class="input-form" colspan="2">Wettability area &ge; 90%</th>
                <th class="input-form" rowspan="3" style="min-width: 130px;">Remark</th>
            </tr>
            <tr>
                <th class="input-form" rowspan="2">Sample</th>
                <th class="input-form" colspan="3">LD Chip &amp; SM</th>
                <th class="input-form" colspan="2">Submount &amp; Stem</th>
                <th class="input-form" rowspan="2">LD Chip &amp; SM</th>
                <th class="input-form" rowspan="2">Submount &amp; Stem</th>
            </tr>
            <tr>
                <th class="input-form">Result</th>
                <th class="input-form">Remain<br>% LD</th>
                <th class="input-form">Judge<br>(✔/✖)</th>
                <th class="input-form">Result</th>
                <th class="input-form">Judge<br>(✔/✖)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($samples as $idx => $s):
                $src = $isLegacyEdit ? $legacySrc[$idx] : $s;
            ?>
            <tr>
                <?php if ($idx === 0): ?>
                <td rowspan="4">
                    <input type="text" class="form-control text-center" id="par002" name="par002" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par002')) ?>" placeholder="SM Chip Lot No.">
                </td>
                <?php endif; ?>
                <th scope="row" class="bg-light text-nowrap"><?= esc($s['lbl']) ?></th>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="<?= $s['ldRes'] ?>" name="<?= $s['ldRes'] ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $src['ldRes'])) ?>" placeholder="Result"></td>
                <td><input type="number" step="0.01" class="form-control text-center" style="min-width: 82px;" id="<?= $s['rem'] ?>" name="<?= $s['rem'] ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $src['rem'])) ?>" placeholder="%"></td>
                <td><?= renderFldsmOkNg($s['ldJ'], hcGetInputVal($alldata ?? null, 0, $src['ldJ'])) ?></td>
                <td><input type="number" step="0.0001" class="form-control text-center" style="min-width: 82px;" id="<?= $s['smRes'] ?>" name="<?= $s['smRes'] ?>" value="<?= esc(hcGetInputVal($alldata ?? null, 0, $src['smRes'])) ?>" placeholder="Result"></td>
                <td><?= renderFldsmOkNg($s['smJ'], hcGetInputVal($alldata ?? null, 0, $src['smJ'])) ?></td>
                <td><?= renderFldsmOkNg($s['wLd'], hcGetInputVal($alldata ?? null, 0, $src['wLd'])) ?></td>
                <td><?= renderFldsmOkNg($s['wSm'], hcGetInputVal($alldata ?? null, 0, $src['wSm'])) ?></td>
                <?php if ($idx === 0): ?>
                <td rowspan="4">
                    <input type="text" class="form-control" id="par003" name="par003" value="<?= esc(hcGetInputVal($alldata ?? null, 0, 'par003')) ?>" placeholder="Remark">
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="note mt-3 p-3 bg-light border rounded">
        <h6 class="fw-bold mb-1"><i class="fas fa-info-circle text-primary me-1"></i> Pedoman SM-LM-001 Revisi 04 (Berlaku 03 Agustus 2026):</h6>
        <div class="small text-secondary">
            Kolom <strong>SM Chip Lot No.</strong> wajib diisi sesuai Revisi 04. Standar Die Bonding Strength (<code>GH05series</code>, <code>GH0631IA5G</code>, <code>GH05210H5K</code> LD Chip J-Up), Wettability &ge; 90%, dan AuSn dapat dilihat lengkap pada tombol <strong>Catatan</strong>.
        </div>
    </div>
</div>

<script>
function sl38FldsmSetAllOk() {
    var box = document.getElementById('sl38-f-fldsm');
    if (!box) return;
    box.querySelectorAll('.fldsm-okng-sel').forEach(function(sel) {
        if (!sel.disabled) sel.value = '✔';
    });
}
</script>
