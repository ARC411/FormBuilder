<div class="table-responsive mt-3" id="sl33-p-db1b">
<?= csrf_field(); ?>
<?php
if (!function_exists('renderOkNg')) {
    function renderOkNg($val) {
        $valStr = strtoupper(trim((string)$val));
        if ($valStr === 'OK' || $valStr === '✔' || $valStr === 'V' || $valStr === '0' || $valStr === '0.0' || $valStr === '0.00') return '<strong>&#10004;</strong>';
        if ($valStr === 'NG' || $valStr === '✖' || $valStr === 'X') return '<strong>&#10008;</strong>';
        return ($val !== '' && $val !== null) ? $val : '-';
    }
}
?>
<input type="hidden" id="cnt-table" value="1">
<input type="hidden" name="cnt-proses" value="1">
<table class="table table-bordered table-hover" id="table1">
    <thead align="center">
      <tr>
        <th colspan="39" scope="col"><?php echo nl2br("PRODUCTION PROCESS CONTROL SHEET LD DIE BONDING 1 (GH06510F4A, GH06510F4AK & GH07P28F4C)\n(SINGLE LASER 3.3)")?></th>
      </tr>
    </thead>
    <thead align="center">
      <tr>
        <th rowspan="3">No.</th>
        <th rowspan="3">Operator Start</th>
        <th rowspan="3">Shift/Group</th>
        <th rowspan="3">Operator Finish</th>
        <th rowspan="3">Shift/Group</th>
        <th rowspan="3">Mch. No.</th>         
        <th rowspan="3">Model</th>
        <th rowspan="3">Lot No.</th> 
        <th rowspan="3">Date (dd/mm/yyyy)</th>
        <th colspan="2" scope="col">Time</th>
        <th colspan="6" scope="col">Foregoing Result (20 pcs/lot)</th>
        <th colspan="3" scope="col">Quantity</th>
        <th colspan="10" scope="col">Reject Item</th>
        <th colspan="3">Back side <br><small>standard: 80% area good colour</small></th>
        <th colspan="3">Die Share</th>
        <th colspan="2">LD Collet Pick Up Record</th>
        <th rowspan="3">Remark</th>
      </tr>
      <tr>
        <th rowspan="2">In</th>
        <th rowspan="2">Out</th>
        <th colspan="2">SM Chip</th>
        <th colspan="4">LD Chip</th>
        <th rowspan="2">Input</th>
        <th rowspan="2">Output</th>
        <th rowspan="2">NG</th>
        <th rowspan="2">LD X Diff</th>  
        <th rowspan="2">LD Y Diff</th>
        <th rowspan="2">LD Slant</th>
        <th rowspan="2">LD Crack</th>
        <th rowspan="2">LD Chipping</th>
        <th rowspan="2">LD Scratch</th>
        <th rowspan="2">LD Dirt</th>
        <th rowspan="2">LD Nothing</th>
        <th rowspan="2">AuSn NG</th>
        <th rowspan="2">Others</th>
        <th rowspan="2">Sample 1</th>
        <th rowspan="2">Sample 2</th>
        <th rowspan="2">Sample 3</th>
        <th rowspan="2">Sample 1</th>
        <th rowspan="2">Sample 2</th>
        <th rowspan="2">Sample 3</th>
        <th rowspan="2">Total Counter</th>
        <th rowspan="2">Total Collet Pick Up</th>
      </tr>
      <tr>      
        <th>Crack</th>
        <th>Chipping</th>
        <th>LD position</th>
        <th>Miss LD Chip</th>
        <th>Crack</th>
        <th>Chipping</th>
      </tr>
    </thead>
    <tbody>
    <?php for($i = 0; $i < count($alldata); $i++) { ?>
    <tr>
        <td><?= $i + 1; ?></td>
        <td><?= esc($alldata[$i]['name'] ?? ''); ?></td>
        <td><?= esc(($alldata[$i]['shift'] ?? '') . ' / ' . ($alldata[$i]['group'] ?? '')); ?></td>
        <td><?= esc($alldata[$i]['name2'] ?? ''); ?></td>
        <td>
          <?php
              if(!empty($alldata[$i]['shift2'])){
                echo esc($alldata[$i]['shift2'] . ' / ' . ($alldata[$i]['group2'] ?? ''));
              }
          ?>
        </td>
        <td><?= esc($alldata[$i]['machno'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['model'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['lotno'] ?? ''); ?></td>
        <td><?= !empty($alldata[$i]['created_at']) ? date('d/m/Y', strtotime($alldata[$i]['created_at'])) : '-'; ?></td>
        <td><?= !empty($alldata[$i]['par008']) ? date('H:i', strtotime($alldata[$i]['par008'])) : '-'; ?></td>
        <td><?= !empty($alldata[$i]['par009']) ? date('H:i', strtotime($alldata[$i]['par009'])) : ''; ?></td>
        <td><?= renderOkNg($alldata[$i]['par027'] ?? ''); ?></td>
        <td><?= renderOkNg($alldata[$i]['par028'] ?? ''); ?></td>
        <td><?= renderOkNg($alldata[$i]['par029'] ?? ''); ?></td>
        <td><?= renderOkNg($alldata[$i]['par030'] ?? ''); ?></td>
        <td><?= renderOkNg($alldata[$i]['par031'] ?? ''); ?></td>
        <td><?= renderOkNg($alldata[$i]['par032'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par013'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par014'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par015'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par033'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par034'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par035'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par036'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par037'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par038'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par039'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par040'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par041'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par042'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par017'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par018'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par019'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par020'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par021'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par022'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par023'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par024'] ?? ''); ?></td>
        <td><?= esc($alldata[$i]['par002'] ?? ''); ?></td>
      </tr>
      <?php } ?>
    </tbody>
  </table>
</div>
