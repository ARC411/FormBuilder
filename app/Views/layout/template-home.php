<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title; ?></title>
    <?= $this->include('layout/pwa-head'); ?>
    <script>
      var BASE_URL = "<?= rtrim(base_url(), '/') . '/'; ?>";
    </script>
    <link href="<?= base_url('assets/css/bootstrap.css') ?>" rel="stylesheet" integrity="sha384-gH2yIJqKdNHPEq0n4Mqa/HGKIhSkIHeL5AyhkYV8i59U5AR6csBvApHHNl/vI1Bx" crossorigin="anonymous">

    <link href="<?= base_url('assets/css/dataTables.bootstrap5.css') ?>" rel="stylesheet" integrity="sha384-gH2yIJqKdNHPEq0n4Mqa/HGKIhSkIHeL5AyhkYV8i59U5AR6csBvApHHNl/vI1Bx" crossorigin="anonymous">
  </head>
  <body>

  <?= $this->include('layout/header'); ?>
  
  <?= $this->renderSection('content'); ?>

<script src="<?= base_url('assets/js/bootstrap.js') ?>" integrity="sha384-A3rJD856KowSb7dwlZdYEkO39Gagi7vIsF0jrRAoQmDKKtQBHUuLZ9AsSv4jD4Xa" crossorigin="anonymous"></script>
  </body>
</html>