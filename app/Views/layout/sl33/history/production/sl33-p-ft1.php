<div class="table-responsive mt-3" id="sl33-p-ft1">
<?= csrf_field(); ?>
<input type="hidden" id="cnt-table" value="1">
<input type="hidden" name="cnt-proses" value="3">
    <table class="table table-bordered table-hover" id="table1">
        <thead align="center">
            <tr>
                <th colspan="24" scope="col"><?php echo nl2br("PRODUCTION CONTROL SHEET FINAL TEST (SINGLE LASER 3.3t)\nFOR MODEL GH06510F4A & GH06510F4AK")?></th>
            </tr>
        </thead>
        <thead align="center">
            <tr>
                <th rowspan="4">No.</th>
                <th rowspan="4">Operator Start</th>
                <th rowspan="4">Shift/Group</th>
                <th rowspan="4">Operator Finish</th>
                <th rowspan="4">Shift/Group</th>
                <th rowspan="4">Mch. No.</th>         
                <th rowspan="4">Model</th>
                <th rowspan="4">Lot No.</th> 
                <th rowspan="4">Date (dd/mm/yyyy)</th>
                <th colspan="3" scope="col">Quantity</th>
                <th colspan="12" scope="col">Failure Item</th>
            </tr>
        
            <tr>            
                <th rowspan="3">Input</th>
                <th rowspan="1" colspan="2">Output</th>
                <th>Ldir/Ldir.Err <br> &lt;00&gt;</th>
                <th>Iop.Err &lt;01&gt; <br> AGL ≥ 5%</th>
                <th>Iop &lt;02&gt; <br> AGL ≥ 5%</th>
                <th>Ith <br> &lt;03&gt;</th>
                <th>Kink &lt;04&gt; <br> AGL ≥ 30%</th>
                <th>Vop <br> &lt;05&gt;</th>
                <th>Open &lt;06&gt; <br> AGL ≥ 5%</th>
                <th>Imop1 <br> &lt;07&gt;</th>
                <th>Idark1/PDIr. Err <br> &lt;08&gt;</th>
                <th>LP <br> &lt;09&gt;</th>
                <th>Thh <br> &lt;0A&gt;</th>
                <th>Thv <br> &lt;0B&gt;</th>
            </tr>
            
            <tr>         
                <th scope="col" rowspan="2">GO</th>
                <th scope="col" rowspan="2">NG</th>
                <th scope="col">Phh &lt;0C&gt; <br> AGL ≥ 5%</th>
                <th scope="col">Phv &lt;0D&gt; <br> AGL ≥ 30%</th>
                <th scope="col">Ripple &lt;0E&gt; <br> AGL ≥ 30%</th>
                <th scope="col">LDs.Err <br> &lt;0F&gt;</th>
                <th scope="col">Axis_diff <br> &lt;10&gt;</th>
                <th scope="col">Eta <br> &lt;11&gt;</th>
                <th scope="col">IfPD <br> &lt;12&gt;</th>
                <th scope="col">Vnr1/Vnr2 <br> &lt;13&gt;</th>
                <th scope="col">If.LD <br> &lt;14&gt;</th>
                <th scope="col">Vim <br> &lt;15&gt;</th>
                <th scope="col">Pulse <br> &lt;16&gt;</th>
                <th scope="col">Rdl <br> &lt;17&gt;</th>
            </tr>
            <tr>  
                <th scope="col">LDLeak <br> &lt;18&gt;</th>
                <th scope="col">Pol/PhPl <br> &lt;19&gt;</th>
                <th scope="col">Ub/FPH.Err/ FPV.Err <br> &lt;1A&gt;</th>
                <th scope="col">λ. Err <br> &lt;1B&gt;</th>
                <th scope="col">Pol.Err <br> &lt;1C&gt;</th>
                <th scope="col">Kink3 &lt;1D&gt; <br> AGL ≥ 4%</th>
                <th scope="col">mKink/Im.Err/WL.Err <br> &lt;1E&gt;</th>
                <th scope="col">Pth <br> &lt;1F&gt;</th>
                <th scope="col">Others</th>
                <th scope="col">Rank 2</th>
                <th scope="col">Rank 3</th>
                <th scope="col">Sampling</th>
            </tr>
        </thead>
        <tbody>
            <?php for($i = 0; $i < count($alldata); $i += 3) { ?>
                <tr>
                    <td rowspan="3"><?= intdiv($i, 3) + 1; ?></td>
                    <td rowspan="3"><?= esc($alldata[$i]['name'] ?? ''); ?></td>
                    <td rowspan="3"><?= esc(($alldata[$i]['shift'] ?? '') . ' / ' . ($alldata[$i]['group'] ?? '')); ?></td>
                    <td rowspan="3"><?= esc($alldata[$i]['name2'] ?? ''); ?></td>
                    <td rowspan="3">
                        <?php
                            if(!empty($alldata[$i]['shift2'])){
                                echo esc($alldata[$i]['shift2'] . ' / ' . ($alldata[$i]['group2'] ?? ''));
                            }
                        ?>
                    </td>
                    <td rowspan="3"><?= esc($alldata[$i]['machno'] ?? ''); ?></td>
                    <td rowspan="3"><?= esc($alldata[$i]['model'] ?? ''); ?></td>
                    <td rowspan="3"><?= esc($alldata[$i]['lotno'] ?? ''); ?></td>
                    <td rowspan="3"><?= !empty($alldata[$i]['created_at']) ? date('d/m/Y', strtotime($alldata[$i]['created_at'])) : '-'; ?></td>
                    <td rowspan="3"><?= esc($alldata[$i]['par013'] ?? ''); ?></td>
                    <td rowspan="3"><?= esc($alldata[$i]['par014'] ?? ''); ?></td>
                    <td rowspan="3"><?= esc($alldata[$i]['par015'] ?? ''); ?></td>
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
                </tr>
                <tr>
                    <td><?= esc($alldata[$i+1]['par017'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+1]['par018'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+1]['par019'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+1]['par020'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+1]['par021'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+1]['par022'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+1]['par023'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+1]['par024'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+1]['par025'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+1]['par026'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+1]['par027'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+1]['par028'] ?? ''); ?></td>
                </tr>
                <tr>
                    <td><?= esc($alldata[$i+2]['par017'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+2]['par018'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+2]['par019'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+2]['par020'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+2]['par021'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+2]['par022'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+2]['par023'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+2]['par024'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+2]['par025'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+2]['par026'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+2]['par027'] ?? ''); ?></td>
                    <td><?= esc($alldata[$i+2]['par028'] ?? ''); ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
