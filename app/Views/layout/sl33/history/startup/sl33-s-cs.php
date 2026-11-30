<div class="table-responsive mt-3" id="sl33-s-cs">
<?= csrf_field(); ?>
<?php
if (!function_exists('renderOkNg')) {
    function renderOkNg($val) {
        $valStr = strtoupper(trim((string)$val));
        if ($valStr === 'OK' || $val === '✔' || $valStr === '✔' || $valStr === 'V' || $valStr === 'GO' || $valStr === 'PASS' || $valStr === 'CHECK' || $valStr === '0' || $valStr === '0.0' || $valStr === '0.00') return '<strong>&#10004;</strong>';
        if ($valStr === 'NG' || $val === '✖' || $valStr === '✖' || $valStr === 'X' || $valStr === 'NOT') return '<strong>&#10008;</strong>';
        return ($val !== '' && $val !== null) ? $val : '-';
    }
}
?>
<?php $lenData = count($alldata) ?>
<input type="hidden" id="cnt-table" value="1">
<table class="table table-bordered table-hover" id="table1">
    <thead align="center">
        <tr>
            <th colspan=<?= 4+$lenData ?> scope="col"><?php echo nl2br("CAP SET MACHINE START UP DAITOH HCP-2000 (High Speed Without Baking)")?></th>
        </tr>
    </thead>
    <thead align="center">
        <tr>
            <th scope="col" rowspan="2">No</th>
            <th scope="col" rowspan="2">Start up Check Item</th>
            <th colspan="2" rowspan="2" scope="col" >Standard</th>
            <th scope="col" colspan=<?= $lenData ?>>Hasil Start Up Check</th>
        </tr>

        <tr>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= date('d/m/Y', strtotime((string)$alldata[$i]['created_at'])); ?></td>
            <?php } ?>
        </tr>
    </thead>

    <tbody>
        <tr>
            <td >1</td>
            <td >@ Checking of air source pressure <br> Memeriksa tekanan air pressure</td>
            <td colspan="2">0.39 ~ 0.59 MPa</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= (string)$alldata[$i]['par001']; ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td rowspan="2">2</td>
            <td rowspan="2">@ Checking of electrode use time <br> Memeriksa pemakaian electrode</td>
            <td colspan="2">Upper electrode (max 24000)</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= (string)$alldata[$i]['par002']; ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td colspan="2">Middle electrode (max 2000)</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= (string)$alldata[$i]['par003']; ?></td>
            <?php } ?>
        </tr>
        
        <tr>
            <td >3</td>
            <td >@ Value of setting welding power suply <br> Nilai setting welding power suply</td>
            <td colspan="2">330 - 400 kVA</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= (string)$alldata[$i]['par004']; ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td rowspan="2">4</td>
            <td rowspan="2">@ Value of welding checker <br> Nilai welding checker</td>
            <td colspan="2">lp : 3.85 ~ 4.85 kA</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= (string)$alldata[$i]['par005']; ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td colspan="2">Tp : 3.00 ~ 4.00 ms</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= (string)$alldata[$i]['par006']; ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td >5</td>
            <td >@ Value of pressure cap seal <br> Nilai pressure cap seal</td>
            <td colspan="2">32 -38 kgf</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= (string)$alldata[$i]['par007']; ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td rowspan="2">6</td>
            <td rowspan="2">Peel Off and Off Center</td>
            <td >Peel Off</td>
            <td >2 pcs / head</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= (string)$alldata[$i]['par008']; ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td >Off Center</td>
            <td >2 pcs / head</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= (string)$alldata[$i]['par009']; ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td >6</td>
            <td >Cleaning of machine <br> Membersihkan mesin</td>
            <td colspan="2">Bersihkan mesin dari stem atau cap yang terjatuh dan bersihkan dari debu/kotoran</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= renderOkNg($alldata[$i]['par010'] ?? '-'); ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td colspan="4">Note</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= (string)$alldata[$i]['par011']; ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td colspan="4">Status Approval</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= (string)$alldata[$i]['status']; ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td colspan="4">Operator</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= esc(getOperatorName($alldata[$i] ?? null)); ?></td>
            <?php } ?>
        </tr>

        <tr>
            <td colspan="4">Time</td>
            <?php for($i = 0; $i < $lenData; $i=$i+1) { ?>
                <td colspan="col"><?= date('H:i', strtotime((string)$alldata[$i]['updated_at'])); ?></td>
            <?php } ?>
        </tr>
    </tbody>
    
    </table>
</div>