<div class="table-responsive" id="sl33-p-ft1">
<?= csrf_field(); ?>
<input type="hidden" name="cnt-proses" value="3">
<input type="hidden" id="number-edit" name="number-edit" value="<?php if(!empty($alldata) && isset($number)){echo esc($number);} ?>">
      <table class="table table-striped-columns">
        <thead align="center">
          <tr>
            <th colspan="15" scope="col"><?php echo nl2br("PRODUCTION CONTROL SHEET FINAL TEST (SINGLE LASER 3.3t)\nFOR MODEL GH06510F4A & GH06510F4AK")?></th>
          </tr>
        </thead>
        <thead align="center">
          <tr>
            <th class="input-form" colspan="3" scope="col" style="width:25%;">Quantity</th>
            <th class="input-form" colspan="12" scope="col">Failure Item</th>
          </tr>
          <tr>            
            <th class="input-form" rowspan="3">Input</th>
            <th class="input-form" rowspan="1" colspan="2">Output</th>
            <th class="input-form">Ldir/Ldir.Err <br> &lt;00&gt;</th>
            <th class="input-form">Iop.Err &lt;01&gt; <br> AGL ≥ 5%</th>
            <th class="input-form">Iop &lt;02&gt; <br> AGL ≥ 5%</th>
            <th class="input-form">Ith <br> &lt;03&gt;</th>
            <th class="input-form">Kink &lt;04&gt; <br> AGL ≥ 30%</th>
            <th class="input-form">Vop <br> &lt;05&gt;</th>
            <th class="input-form">Open &lt;06&gt; <br> AGL ≥ 5%</th>
            <th class="input-form">Imop1 <br> &lt;07&gt;</th>
            <th class="input-form">Idark1/PDIr. Err <br> &lt;08&gt;</th>
            <th class="input-form">LP <br> &lt;09&gt;</th>
            <th class="input-form">Thh <br> &lt;0A&gt;</th>
            <th class="input-form">Thv <br> &lt;0B&gt;</th>
          </tr>
          <tr>         
            <th class="input-form" scope="col" rowspan="2">GO</th>
            <th class="input-form" scope="col" rowspan="2">NG</th>
            <th class="input-form" scope="col">Phh &lt;0C&gt; <br> AGL ≥ 5%</th>
            <th class="input-form" scope="col">Phv &lt;0D&gt; <br> AGL ≥ 30%</th>
            <th class="input-form" scope="col">Ripple &lt;0E&gt; <br> AGL ≥ 30%</th>
            <th class="input-form" scope="col">LDs.Err <br> &lt;0F&gt;</th>
            <th class="input-form" scope="col">Axis_diff <br> &lt;10&gt;</th>
            <th class="input-form" scope="col">Eta <br> &lt;11&gt;</th>
            <th class="input-form" scope="col">IfPD <br> &lt;12&gt;</th>
            <th class="input-form" scope="col">Vnr1/Vnr2 <br> &lt;13&gt;</th>
            <th class="input-form" scope="col">If.LD <br> &lt;14&gt;</th>
            <th class="input-form" scope="col">Vim <br> &lt;15&gt;</th>
            <th class="input-form" scope="col">Pulse <br> &lt;16&gt;</th>
            <th class="input-form" scope="col">Rdl <br> &lt;17&gt;</th>
          </tr>
          <tr>  
            <th class="input-form" scope="col">LDLeak <br> &lt;18&gt;</th>
            <th class="input-form" scope="col">Pol/PhPl <br> &lt;19&gt;</th>
            <th class="input-form" scope="col">Ub/FPH.Err/ FPV.Err <br> &lt;1A&gt;</th>
            <th class="input-form" scope="col">λ. Err <br> &lt;1B&gt;</th>
            <th class="input-form" scope="col">Pol.Err <br> &lt;1C&gt;</th>
            <th class="input-form" scope="col">Kink3 &lt;1D&gt; <br> AGL ≥ 4%</th>
            <th class="input-form" scope="col">mKink/Im.Err/WL.Err <br> &lt;1E&gt;</th>
            <th class="input-form" scope="col">Pth <br> &lt;1F&gt;</th>
            <th class="input-form" scope="col">Others</th>
            <th class="input-form" scope="col">Rank 2</th>
            <th class="input-form" scope="col">Rank 3</th>
            <th class="input-form" scope="col">Sampling</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td rowspan="3">
              <input type="number" step="1" class="form-control" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" placeholder="Input" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par013'].'" readonly';} ?>>
            </td>
            <td rowspan="3">
              <input type="number" step="1" class="form-control" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" placeholder="GO" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par014'].'"';} ?>>
            </td>
            <td rowspan="3">
              <input type="number" step="1" class="form-control" id="par015" name="par015" placeholder="NG" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par015'].'"';} ?> readonly>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par017a" name="par017a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par017'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par018a" name="par018a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par018'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par019a" name="par019a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par019'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par020a" name="par020a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par020'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par021a" name="par021a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par021'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par022a" name="par022a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par022'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par023a" name="par023a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par023'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par024a" name="par024a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par024'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par025a" name="par025a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par025'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par026a" name="par026a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par026'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par027a" name="par027a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par027'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par028a" name="par028a" <?php if(!empty($alldata[0])){echo 'value="'.$alldata[0]['par028'].'"';} ?>>
            </td>
          </tr>
          <tr>
            <td>
              <input type="number" step="1" class="form-control" id="par017b" name="par017b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par017'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par018b" name="par018b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par018'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par019b" name="par019b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par019'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par020b" name="par020b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par020'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par021b" name="par021b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par021'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par022b" name="par022b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par022'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par023b" name="par023b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par023'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par024b" name="par024b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par024'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par025b" name="par025b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par025'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par026b" name="par026b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par026'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par027b" name="par027b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par027'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par028b" name="par028b" <?php if(!empty($alldata[1])){echo 'value="'.$alldata[1]['par028'].'"';} ?>>
            </td>
          </tr>
          <tr>
            <td>
              <input type="number" step="1" class="form-control" id="par017c" name="par017c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par017'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par018c" name="par018c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par018'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par019c" name="par019c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par019'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par020c" name="par020c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par020'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par021c" name="par021c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par021'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par022c" name="par022c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par022'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par023c" name="par023c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par023'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par024c" name="par024c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par024'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par025c" name="par025c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par025'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par026c" name="par026c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par026'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par027c" name="par027c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par027'].'"';} ?>>
            </td>
            <td>
              <input type="number" step="1" class="form-control" id="par028c" name="par028c" <?php if(!empty($alldata[2])){echo 'value="'.$alldata[2]['par028'].'"';} ?>>
            </td>
          </tr>
        </tbody>
    </table>
</div>
