<div class="table-responsive mt-3" id="sl33-p-dbqc">
<?= csrf_field(); ?>
<input type="hidden" id="cnt-table" value="1">
<input type="hidden" name="cnt-proses" value="1">
  <table class="table table-bordered table-hover" id="table1">
    <thead align="center">
        <tr>
            <th colspan="31" scope="col"><?php echo nl2br("INSPECTION LD D/B 2 CONTROL CHECK SHEET\n(SINGLE LASER Ø 3.3)")?></th>
        </tr>
    </thead>
    <thead align="center">
        <tr>
            <th rowspan="2">No.</th>
            <th rowspan="2">Operator Start</th>         
            <th rowspan="2">Shift/Group</th>
            <th rowspan="2">Operator Finish</th>         
            <th rowspan="2">Shift/Group</th>
            <th rowspan="2">Mch. No.</th>         
            <th rowspan="2">Model</th>
            <th rowspan="2">Lot No.</th>
            <th rowspan="2">Date (dd/mm/yyyy)</th>
            <th class="input-form" colspan="1" scope="col">Refers</th>
            <th colspan="2" scope="col">Time</th>
            <th class="input-form" colspan="3" scope="col">Quantity</th>
            <th class="input-form" colspan="17" scope="col">Reject Item</th>
        </tr>
        <tr>
            <th class="input-form">LD D/B2 Machine</th>
            <th class="input-form">In</th>
            <th class="input-form">Out</th>
            <th class="input-form">Input</th>
            <th class="input-form">Output</th>
            <th class="input-form">Reject</th>
            <th class="input-form">Sic Slant</th>
            <th class="input-form">Sic Diff</th>
            <th class="input-form">Sic Crack</th>
            <th class="input-form">Sic Dirt</th>
            <th class="input-form">Sic Nothing</th>
            <th class="input-form">LD X Diff</th>
            <th class="input-form">LD Y Diff</th>
            <th class="input-form">LD TH Slant</th>
            <th class="input-form">LD Crack</th>
            <th class="input-form">LD Dirt</th>
            <th class="input-form">LD Nothing</th>
            <th class="input-form">Ag Much</th>
            <th class="input-form">Ag Few</th>
            <th class="input-form">Ag NG</th>
            <th class="input-form">Sic Float</th>
            <th class="input-form">Stem Dis colour</th>
            <th class="input-form">OTHER</th>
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
                <td><?= esc($alldata[$i]['par002'] ?? ''); ?></td>
                <td><?= !empty($alldata[$i]['par008']) ? date('H:i', strtotime($alldata[$i]['par008'])) : '-'; ?></td>
                <td><?= !empty($alldata[$i]['par009']) ? date('H:i', strtotime($alldata[$i]['par009'])) : ''; ?></td>
                <td><?= esc($alldata[$i]['par013'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par014'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par015'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par017'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par018'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par019'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par020'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par021'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par022'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par023'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par024'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par025'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par026'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par027'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par028'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par029'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par030'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par031'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par032'] ?? ''); ?></td>
                <td><?= esc($alldata[$i]['par033'] ?? ''); ?></td>
            </tr>
        <?php } ?>
    </tbody>
  </table>
</div>
