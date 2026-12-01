<div class="table-responsive" id="sl33-p-dbqc">
<?= csrf_field(); ?>
<input type="hidden" name="cnt-proses" value="1">
<input type="hidden" id="number-edit" name="number-edit" value="<?php if(!empty($alldata) && isset($number)){echo esc($number);} ?>">
  <table class="table table-striped-columns">
    <thead align="center">
        <tr>
            <th colspan="21" scope="col"><?php echo nl2br("INSPECTION LD D/B 2 CONTROL CHECK SHEET\n(SINGLE LASER Ø 3.3)")?></th>
        </tr>
    </thead>
    <thead align="center">
        <tr>
            <th class="input-form" colspan="1" scope="col">Refers</th>
            <th class="input-form" colspan="3" scope="col">Quantity</th>
            <th class="input-form" colspan="17" scope="col">Reject Item</th>
        </tr>
        <tr>
            <th class="input-form">LD D/B2 Machine</th>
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
      <tr>
        <td>
            <input type="text" class="form-control" id="par002" name="par002" placeholder="Machine No" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par002'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par013" name="par013" onkeyup="quantityChange4()" onchange="quantityChange4()" placeholder="Input" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par013'].'" readonly';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par014" name="par014" onkeyup="quantityChange4()" onchange="quantityChange4()" placeholder="Output" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par014'].'"';} ?>>
        </td>
        <td>
          <input type="number" step="1" class="form-control" id="par015" name="par015" placeholder="Reject" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par015'].'"';} ?> readonly>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par017" name="par017" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par017'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par018" name="par018" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par018'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par019" name="par019" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par019'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par020" name="par020" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par020'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par021" name="par021" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par021'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par022" name="par022" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par022'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par023" name="par023" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par023'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par024" name="par024" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par024'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par025" name="par025" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par025'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par026" name="par026" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par026'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par027" name="par027" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par027'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par028" name="par028" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par028'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par029" name="par029" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par029'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par030" name="par030" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par030'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par031" name="par031" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par031'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par032" name="par032" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par032'].'"';} ?>>
        </td>
        <td>
            <input type="number" step="1" class="form-control" id="par033" name="par033" <?php if(!empty($alldata)){echo 'value="'.$alldata[0]['par033'].'"';} ?>>
        </td>
      </tr>
    </tbody>
  </table>
</div>
