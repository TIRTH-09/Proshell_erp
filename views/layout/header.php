<?php
/**
 * ProShell ERP – HTML Document Head + Opening Tags
 *
 * @param string $pageTitle  Title shown in browser tab (e.g. "Dashboard")
 */
if (!isset($pageTitle)) $pageTitle = 'ProShell ERP';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="ProShell ERP – Corrugated Box Production Tracking System">
  <meta name="robots" content="noindex, nofollow">

  <title><?= htmlspecialchars($pageTitle) ?> – <?= APP_NAME ?></title>

  <!-- Google Fonts: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap Icons (icon font only – no Bootstrap CSS) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <!-- App Stylesheet -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">

  <!--
    Apply saved theme BEFORE first paint to eliminate the white flash.
    Reads localStorage; defaults to 'light' if not set.
  -->
  <script>
    (function () {
      var theme = localStorage.getItem('proshell_theme') || 'light';
      if (theme === 'dark') document.documentElement.classList.add('dark');
    })();
  </script>
</head>
<body>
