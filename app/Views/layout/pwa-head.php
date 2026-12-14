<?php $pwa = \App\Controllers\Pwa::config(); ?>
<link rel="manifest" href="<?= base_url('manifest.webmanifest') ?>">
<meta name="theme-color" content="<?= esc($pwa['theme_color']) ?>">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="<?= esc($pwa['short_name']) ?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?= base_url('assets/img/pwa/' . $pwa['icon_192']) ?>">
<link rel="apple-touch-icon" sizes="192x192" href="<?= base_url('assets/img/pwa/' . $pwa['icon_192']) ?>">
<script>
  window.PWA_BASE_URL = "<?= rtrim(base_url(), '/') . '/'; ?>";
</script>
<script defer src="<?= base_url('assets/js/pwa.js?v=2') ?>"></script>
