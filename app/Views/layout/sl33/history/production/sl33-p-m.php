<div class="table-responsive mt-3" id="sl33-p-m">
<?= csrf_field(); ?>
<input type="hidden" id="cnt-table" value="1">
<input type="hidden" name="cnt-proses" value="1">
  <table class="table table-bordered table-hover" id="table1">
    <thead align="center">
      <tr>
        <th colspan="24" scope="col"><?php echo nl2br("PRODUCTION PROCESS CONTROL SHEET MARKING\n(SINGLE LASER 3.3)")?></th>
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
        <th colspan="3" scope="col">Quantity</th>
        <th colspan="3" scope="col">Marking Item</th>
        <th colspan="6" scope="col">Foregoing Inspection</th>
      </tr>
      <tr>
        <th rowspan="2">In</th>
        <th rowspan="2">Out</th>
        <th rowspan="2">Input</th>
        <th rowspan="2">Output</th>
        <th rowspan="2">Reject</th>
        <th rowspan="2">ID No by model</th>
        <th rowspan="2">ID No by user</th>
        <th rowspan="2">SSI (9)</th>
        <th colspan="3">Visual check 5 pcs/lot</th>
        <th colspan="3">Visual sampling inspection 20 pcs</th>
      </tr>
      <tr>
        <th scope="col">Pecah</th>
        <th scope="col">Tipis dan Pecah</th>
        <th scope="col">Bentuk</th>
        <th scope="col">Pecah</th>
        <th scope="col">Tipis</th>
        <th scope="col">Bentuk</th>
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
                <td><?= esc($alldata[$i]['par013'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par014'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par015'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par002'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par003'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par004'] ?? ''); ?></td>
                <td class="text-center"><?= esc($alldata[$i]['par017'] ?? ''); ?></td>
                <td class="text-center"><?= esc($alldata[$i]['par018'] ?? ''); ?></td>
                <td class="text-center"><?= esc($alldata[$i]['par019'] ?? ''); ?></td>
                <td class="text-center"><?= esc($alldata[$i]['par020'] ?? ''); ?></td>
                <td class="text-center"><?= esc($alldata[$i]['par021'] ?? ''); ?></td>
                <td class="text-center"><?= esc($alldata[$i]['par022'] ?? ''); ?></td>
            </tr>
        <?php } ?>
    </tbody>
  </table>
</div>
