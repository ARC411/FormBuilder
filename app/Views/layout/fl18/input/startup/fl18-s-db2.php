<div class="table-responsive" id="fldb1a">
<?= csrf_field(); ?>
<?php
if (!function_exists('renderOkNgSelect')) {
    function renderOkNgSelect($id, $val = '-', $class = 'form-select text-center') {
        $val = strtoupper(trim((string)$val));
        $selDash = ($val === '' || $val === '-') ? ' selected' : '';
        $selOk   = ($val === 'OK' || $val === 'GO' || $val === 'PASS' || $val === '✔' || $val === 'V' || $val === 'CHECK' || $val === '0' || $val === '0.0' || $val === '0.00') ? ' selected' : '';
        $selNg   = ($val === 'NG' || $val === 'NOT' || $val === '✖' || $val === 'X') ? ' selected' : '';
        if (!$selDash && !$selOk && !$selNg) $selDash = ' selected';
        return '<select id="' . $id . '" name="' . $id . '" class="' . $class . '">
            <option value="-"' . $selDash . '>-</option>
            <option value="✔"' . $selOk . '>✔ (OK)</option>
            <option value="✖"' . $selNg . '>✖ (NG)</option>
        </select>';
    }
}
?>
<?php 
if (!function_exists('getValUnit')) {
    function getValUnit($alldata, $param) {
        $result = ['val' => '', 'unit' => ''];
        if (isset($alldata) && isset($alldata[0][$param]) && $alldata[0][$param] !== '') {
            $parts = explode(' ', trim($alldata[0][$param]));
            $result['val'] = $parts[0];
            if (count($parts) > 1) {
                unset($parts[0]);
                $result['unit'] = implode(' ', $parts);
            }
        }
        return $result;
    }
}
?>
<input type="hidden" id="number-edit" name="number-edit" value=<?php if(isset($alldata)){echo $number;} ?>>
    <table class="table table-striped-columns">
    <thead align="center">
        <tr>
        <th colspan="19" scope="col"><?php echo nl2br("LD DIE BONDING 2 MACHINE")?></th>
        </tr>
    </thead>
    <thead align="center">
        <tr>
            <th scope="col" >No</th>
            <th scope="col" colspan="2" >Start Up Check Item</th>
            <th scope="col" >Standard</th>
            <th scope="col" >Hasil Start Up Check</th>
        </tr>
    </thead>

    <tbody>
        <tr>
            <td >1</td>
            <td colspan="2">@ Air Pressure 1</td>
            <td >0.05 ~ 0.15 MPa</td>
            <td >
                <input class="form-control" type="number" step="0.000000001" onchange="changeRange('par001',0.05,0.15)" id="par001" name="par001" placeholder="" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par001'].'"';} ?>>
            </td>
        </tr>

        <tr>
            <td >2</td>
            <td colspan="2">@ Air Pressure 2</td>
            <td >0.35 ~ 0.50 MPa</td>
            <td >
                <input class="form-control" type="number" step="0.000000001" onchange="changeRange('par002',0.35,0.5)"  id="par002" name="par002" placeholder="" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par002'].'"';} ?>>
            </td>
        </tr>

        <tr>
            <td >3</td>
            <td colspan="2">Middle Push Up</td>
            <td >-80 kPa atau kurang</td>
            <td >
                <input class="form-control" type="number" step="0.000000001" onchange="changeRange('par003',-99999999,-80)"  id="par003" name="par003" placeholder="" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par003'].'"';} ?>>
          </td>
        </tr>

        <tr>
            <td >4</td>
            <td colspan="2">@ Needle Push Up</td>
            <td >0.30 ~ 0.60 mm</td>
            <td >
                <input class="form-control" type="number" step="0.000000001" onchange="changeRange('par004',0.3,0.6)"  id="par004" name="par004" placeholder="" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par004'].'"';} ?>>
            </td>
        </tr>

        <tr>
            <td rowspan="2">5</td>
            <td rowspan="2" colspan="2">* Collet Cleaning <br> (Bersihkan dengan Cotton Bud yang dibasahi dengan Alkohol)</td>
            <td >D/B Collet</td>
            <td >
                <?= renderOkNgSelect('par005', $alldata[0]['par005'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td >Middle Collet</td>
            <td >
                <?= renderOkNgSelect('par006', $alldata[0]['par006'] ?? '-'); ?>
            </td>
        </tr>

        <!-- ITEM 6: TEKS BIASA (TIDAK WAJIB DIISI / BISA DIKOSONGKAN) -->
        <tr>
            <td >6</td>
            <td colspan="3">* Checking contact probe (Check jika patah atau bengkok ganti yang baru)</td>
            <td >
                <input class="form-control text-center" type="text" id="par007" name="par007" placeholder="" <?php if(isset($alldata)){echo 'value="'.htmlspecialchars($alldata[0]['par007'] ?? '').'"';} ?>>
            </td>
        </tr>

        <!-- ITEM 7: COLLET LOAD DENGAN PILIHAN SATUAN (N / gr) - WAJIB DIISI + VALIDASI MIN-MAX -->
        <tr>
            <td >7</td>
            <td colspan="2">@ Colled Load</td>
            <td >0.60 ~ 1.00N (60 ~ 100 gr)</td>
            <?php 
                $p008 = getValUnit(isset($alldata) ? $alldata : null, 'par008'); 
                $initUnit = ($p008['unit'] === 'gr') ? 'gr' : 'N';
                $initMin  = ($initUnit === 'gr') ? '60' : '0.60';
                $initMax  = ($initUnit === 'gr') ? '100' : '1.00';
            ?>
            <td >
                <div class="input-group">
                    <input type="hidden" id="par008" name="par008" value="<?= isset($alldata) ? htmlspecialchars($alldata[0]['par008'] ?? '') : '' ?>">
                    <input class="form-control" type="number" step="0.000000001" data-min="<?= $initMin ?>" data-max="<?= $initMax ?>" id="par008_val" name="par008_val" value="<?= htmlspecialchars($p008['val']) ?>" 
                           oninput="combineData('par008')" 
                           onchange="validateDynamicUnit('par008'); combineData('par008')">
                    <?= renderOkNgSelect('par008_unit', $alldata[0]['par009'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td rowspan="4">9</td>
            <td rowspan="4">@ Dispenser indication</td>
            <td >Air Pressure</td>
            <td >0.01 ~ 0.2 Mpa</td>
            <td >
                <input class="form-control" type="number" step="0.000000001" onchange="changeRange('par010',0.01,0.2)" id="par010" name="par010" placeholder="" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par010'].'"';} ?>>
            </td>
        </tr>

        <tr>
            <td >Dispense Time</td>
            <td >10 ~ 100 ms</td>
            <td >
                <input class="form-control" type="number" step="0.000000001" onchange="changeRange('par011',10,100)" id="par011" name="par011" placeholder="" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par011'].'"';} ?>>
            </td>
        </tr>
       
        <tr>
            <td >Vacuum pressure</td>
            <td >-0.30 ~ -0.10 kPa</td>
            <td >
              <input class="form-control" type="number" step="0.000000001" onchange="changeRange('par012',-0.30,-0.10)" id="par012" name="par012" placeholder="" <?php if(isset($alldata)){echo 'value="'.$alldata[0]['par012'].'"';} ?>>
            </td>
        </tr>

        <!-- ITEM 9 TERAKHIR: DROPDOWN OK / NG -->
        <tr>
            <td colspan="2">Nilai Air pressure, Dispenser time , vacuum pressure disesuaikan agar mendapatkan nilai <br>/hasil ag paste yg standard</td>
            <td>
                <?= renderOkNgSelect('par024', $alldata[0]['par024'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td rowspan="2">10</td>
            <td rowspan="2" colspan="2">* Check kondisi Ag Paste di monitor</td>
            <td >Posisi</td>
            <td >
                <?= renderOkNgSelect('par013', $alldata[0]['par013'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td >Quantity</td>
            <td >
                <?= renderOkNgSelect('par014', $alldata[0]['par014'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td rowspan="2">11</td>
            <td rowspan="2" colspan="2">* Check arah Ion Blower Fan</td>
            <td >Posisi blower</td>
            <td >
                <?= renderOkNgSelect('par015', $alldata[0]['par015'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td >Putaran blower</td>
            <td >
                <?= renderOkNgSelect('par016', $alldata[0]['par016'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td>12</td>
            <td colspan="2">* Cleaning Machine</td>
            <td >Bersihkan mesin dan sekitarnya dari debu dan kotoran</td>
            <td >
                <?= renderOkNgSelect('par017', $alldata[0]['par017'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td >13</td>
            <td colspan="2">* Pemeriksaan grounding <br> (Baut pengunci di conductive mat, banana plug, koneksi kabel grounding)</td>
            <td>Terpasang bagus/tidak longgar, lepas, putus</td>
            <td >
                <?= renderOkNgSelect('par018', $alldata[0]['par018'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td>14</td>
            <td colspan="2">* Cek Kondisi Collet</td>
            <td >Jika terjadi kerusakan atau diluar standard, <br> lakukan pergantian dengan yang baru. <br> Jika OK lanjutkan proses </td>
            <td >
                <?= renderOkNgSelect('par019', $alldata[0]['par019'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td >15</td>
            <td colspan="2">* Cek Kondisi Mesin terhadap Pick Up Miss Chip</td>
            <td >Berdasarkan Sensor</td>
            <td >
                <?= renderOkNgSelect('par020', $alldata[0]['par020'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td rowspan="2">16</td>
            <td rowspan="2" colspan="2">Collet Bonding Arm Check (gunakan jari untuk mengecek <br> pergerakan bonding collet)</td>
            <td >Arah depan-belakang (fix tidak bergerak)</td>
            <td >
                <?= renderOkNgSelect('par021', $alldata[0]['par021'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td >Arah atas-bawah</td>
            <td >
                <?= renderOkNgSelect('par022', $alldata[0]['par022'] ?? '-'); ?>
            </td>
        </tr>

        <tr>
            <td colspan="4">Judgment Start Up *</td>
            <td>
                <input class="form-control text-center font-weight-bold" type="text" id="par025" name="par025" readonly placeholder="✔ / ✖" style="font-size: 1.25rem; font-weight: bold;" <?php if(isset($alldata)){echo 'value="'.htmlspecialchars($alldata[0]['par025'] ?? '').'"';} ?>>
            </td>
        </tr>

        <tr>
            <td colspan="4">Note #</td>
            <td >
              <input class="form-control" type="text" id="par023" name="par023" placeholder="" <?php if(isset($alldata)){echo 'value="'.htmlspecialchars($alldata[0]['par023'] ?? '').'"';} ?>>
            </td>
        </tr>
    </tbody>   
    </table>
    <div class="note">
        <h3>Catatan</h3>
        <p>
            @: isi kolom dengan nilai (value) di mesin
        </p>
        <p>
            *: Beri tanda V jika OK/Good dan X jika NG
        </p>
        <p>
            #: isi bagian note apabila ada penggantian part    
        </p>
    </div>
</div>

<script>
// Fungsi penggabung nilai + satuan untuk Item 7 (par008)
window.combineData = function(paramId) {
    var valEl  = document.getElementById(paramId + '_val');
    var unitEl = document.getElementById(paramId + '_unit');
    var hidEl  = document.getElementById(paramId);
    if (!valEl || !hidEl) return;

    var rawVal  = String(valEl.value || '').trim().replace(',', '.');
    var unitVal = unitEl ? String(unitEl.value || '').trim() : '';

    if (rawVal !== '') {
        hidEl.value = unitVal !== '' ? (rawVal + ' ' + unitVal) : rawVal;
    } else {
        hidEl.value = '';
    }
};

// Fungsi validasi min-max dinamis sesuai satuan (N: 0.60~1.00, gr: 60~100)
window.validateDynamicUnit = function(paramId) {
    var valEl  = document.getElementById(paramId + '_val');
    var unitEl = document.getElementById(paramId + '_unit');
    if (!valEl || !unitEl) return;

    var selectedOpt = unitEl.options[unitEl.selectedIndex];
    var minVal = parseFloat(selectedOpt.getAttribute('data-min'));
    var maxVal = parseFloat(selectedOpt.getAttribute('data-max'));

    // Update atribut min & max HTML5 secara dinamis mengikuti satuan yang dipilih
    if (!isNaN(minVal)) valEl.setAttribute('min', minVal);
    if (!isNaN(maxVal)) valEl.setAttribute('max', maxVal);

    if (valEl.value === '' || valEl.value === '-' || valEl.readOnly) {
        window.combineData(paramId);
        return;
    }

    // Panggil fungsi changeRange bawaan sistem (sama seperti Item 1, 2, 3, 4, 9)
    if (typeof window.changeRange === 'function') {
        window.changeRange(paramId + '_val', minVal, maxVal);
    } else {
        // Fallback jika changeRange belum termuat
        var numVal = parseFloat(String(valEl.value).replace(',', '.'));
        if (!isNaN(numVal) && (numVal < minVal || numVal > maxVal)) {
            alert('Nilai di luar standar (' + minVal + ' ~ ' + maxVal + ' ' + unitEl.value + ')!');
            valEl.value = '';
        }
    }

    // Sinkronkan kembali nilai ke input hidden par008 setelah divalidasi changeRange
    window.combineData(paramId);
};

// Fungsi evaluasi otomatis Judgment Start Up untuk FL 1.8 Die Bonding 2
function evaluateStartupJudgmentFl18() {
    var judgInput = document.getElementById('par025');
    if (!judgInput) return;

    var isStandby = (document.getElementById('is-standby') && document.getElementById('is-standby').checked);
    if (isStandby) {
        judgInput.value = '-';
        judgInput.style.backgroundColor = '#e9ecef';
        judgInput.style.color = '#495057';
        judgInput.style.borderColor = '#ced4da';
        return;
    }

    var container = document.getElementById('fldb1a') || document;
    var hasNg = false;
    var allFilled = true;

    // 1. Cek semua select dropdown item checklist
    var selects = container.querySelectorAll('select:not([id="par025"]):not([id$="_unit"])');
    selects.forEach(function(sel) {
        if (sel.disabled) return;
        var val = (sel.value || '').trim();
        if (val === '') {
            allFilled = false;
        } else if (val === 'NG' || val.indexOf('NG') !== -1 || val.indexOf('✖') !== -1 || val === 'X') {
            hasNg = true;
        }
    });

    // 2. Cek semua input numerik wajib: Item 1, 2, 3, 4, 7 (par008_val), 9 (par010, par011, par012)
    var numInputs = ['par001', 'par002', 'par003', 'par004', 'par008_val', 'par010', 'par011', 'par012'];
    numInputs.forEach(function(id) {
        var el = document.getElementById(id);
        if (!el || el.disabled) return;
        var val = el.value.trim();
        if (val === '' || val === '-') {
            allFilled = false;
        } else if (el.dataset.hasError === "1" || el.style.backgroundColor === "red") {
            hasNg = true;
        }
    });

    // Cek penanda error di container form
    var errInputs = container.querySelectorAll('input[data-has-error="1"], select[data-has-error="1"]');
    if (errInputs.length > 0) {
        hasNg = true;
    }

    // Tentukan nilai dan styling Judgment Start Up (ceklis ✔ / silang ✖)
    if (hasNg) {
        judgInput.value = '✖';
        judgInput.style.backgroundColor = '#f8d7da';
        judgInput.style.color = '#842029';
        judgInput.style.borderColor = '#f5c2c7';
    } else if (allFilled) {
        judgInput.value = '✔';
        judgInput.style.backgroundColor = '#d1e7dd';
        judgInput.style.color = '#0f5132';
        judgInput.style.borderColor = '#badbcc';
    } else {
        var curVal = (judgInput.value || '').trim();
        if (curVal === 'OK' || curVal === '✔') {
            judgInput.value = '✔';
            judgInput.style.backgroundColor = '#d1e7dd';
            judgInput.style.color = '#0f5132';
            judgInput.style.borderColor = '#badbcc';
        } else if (curVal === 'NG' || curVal === '✖') {
            judgInput.value = '✖';
            judgInput.style.backgroundColor = '#f8d7da';
            judgInput.style.color = '#842029';
            judgInput.style.borderColor = '#f5c2c7';
        } else {
            judgInput.value = '';
            judgInput.style.backgroundColor = '';
            judgInput.style.color = '';
            judgInput.style.borderColor = '';
        }
    }
}

window.evaluateStartupJudgmentFl18 = evaluateStartupJudgmentFl18;

// Pastikan saat form di-submit, Item 7 terisi dan Judgment dihitung akurat
(function() {
    window.validateDynamicUnit('par008');
    window.combineData('par008');

    var valEl  = document.getElementById('par008_val');
    var unitEl = document.getElementById('par008_unit');
    var container = document.getElementById('fldb1a');
    var formEl = valEl ? valEl.closest('form') : (container ? container.closest('form') : null);

    if (container) {
        container.addEventListener('input', function() {
            setTimeout(evaluateStartupJudgmentFl18, 40);
        });
        container.addEventListener('change', function() {
            setTimeout(evaluateStartupJudgmentFl18, 40);
        });
    }

    setTimeout(evaluateStartupJudgmentFl18, 100);

    if (formEl) {
        formEl.addEventListener('submit', function(e) {
            var isStandbyActive = (document.getElementById('is-standby') && document.getElementById('is-standby').checked) || (valEl && valEl.value === '-');
            if (isStandbyActive) {
                window.combineData('par008');
                evaluateStartupJudgmentFl18();
                return;
            }
            window.validateDynamicUnit('par008');
            window.combineData('par008');
            evaluateStartupJudgmentFl18();
        }, true);
    }
})();
</script>