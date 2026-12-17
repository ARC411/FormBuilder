<?= $this->extend('layout/templ-home'); ?>
<?= $this->section('content'); ?>
<main>
  <?= $this->include('layout/navbar'); ?>
  <link rel="stylesheet" href="assets/css/daterangepicker.css">
  <link rel="stylesheet" href="assets/css/global.css">

  <section class="container-fluid">
    <div class="card shadow mb-5">

      <div class="card-header py-3">
        <h3 class="m-0 font-weight-bold">Lot Pending History</h3>
      </div>
      <!-- <div class="card-text">
      </div> -->
        
      <div class="card-body">
        <p >Klik status untuk melengkapi data</p>
        <div class="table-responsive">
          <table class="table table-responsive table-striped table-bordered mt-3" id="table-lot-history">
            <thead align="center">
                <tr>
                    <th class="sorting">No.</th>
                    <th>Start Date</th>     
                    <th>Device</th>         
                    <th>Lot No</th>
                    <th>Process</th>
                    <th>Status</th>
                </tr>
            </thead>
              
            <tbody></tbody>
          </table> 
        </div>
      </div>
      <?php 
          if (session()->getFlashdata('message')){ 
            echo '<p id=msgsuccess class="invisible">' . session()->getFlashdata('message').'</p>'; 
          }else{ 
            echo '<p id=msgsuccess class="invisible">Kosong</p>'; ;}
        ?>
    </div>
  </section>
  <script src="assets/js/jquery.min.js"></script>
  <script src="assets/js/moment.min.js"></script>
  <script src="assets/js/dataTable.js"></script>
  <script src="assets/js/dataTables.bootstrap4.js"></script>
  <script type="text/javascript">
    // Call the dataTables jQuery plugin (Server-Side Pagination)
    $(document).ready(function() {
      function escHtml(v) {
        return $('<div>').text(v == null ? '' : v).html();
      }
      var editBaseUrl = "<?= base_url('production/edit'); ?>/";
      new DataTable('#table-lot-history', {
          processing: true,
          serverSide: true,
          responsive: true,
          pageLength: 25,
          ajax: "<?= base_url('home/datatable'); ?>",
          order: [[1, 'desc']],
          columns: [
              {
                  data: null,
                  orderable: false,
                  render: function(d, t, r, meta) {
                      return meta.row + meta.settings._iDisplayStart + 1;
                  }
              },
              { data: 'created_at', render: escHtml },
              { data: 'device_name', render: escHtml },
              { data: 'lotno', render: escHtml },
              { data: 'name', render: escHtml },
              {
                  data: 'par045',
                  render: function(d, t, r) {
                      if (d === 'Process Start') {
                          return '<a href="' + editBaseUrl + encodeURIComponent(r.number) + '">' + escHtml(d) + '</a>';
                      }
                      return escHtml(d);
                  }
              }
          ]
      });
    });
    if($('#msgsuccess').html()!="Kosong"){
        alert($('#msgsuccess').html());
    }
  </script>
</main>

    
<?= $this->endSection(); ?>