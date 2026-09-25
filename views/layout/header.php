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

  <script>
    (function() {
      if (localStorage.getItem('proshell_theme') !== 'dark') return;
      document.documentElement.classList.add('dark-mode');
      var s = document.createElement('style');
      s.id = 'dark-mode-inject';
      s.textContent = [
        'html.dark-mode, html.dark-mode body { background-color: #0f172a !important; color: #e2e8f0 !important; }',
        'html.dark-mode .main-wrapper { background-color: #0f172a !important; }',
        'html.dark-mode .card { background-color: #1e293b !important; border-color: #334155 !important; color: #e2e8f0 !important; }',
        'html.dark-mode .card-header { background-color: #1e293b !important; border-color: #334155 !important; }',
        'html.dark-mode .card-body { background-color: #1e293b !important; }',
        'html.dark-mode .top-header { background-color: #1e293b !important; border-color: #334155 !important; }',
        'html.dark-mode footer { background-color: #1e293b !important; border-color: #334155 !important; }',
        'html.dark-mode .page-title { color: #f8fafc !important; }',
        'html.dark-mode .page-subtitle { color: #94a3b8 !important; }',
        'html.dark-mode .card-title { color: #f1f5f9 !important; }',
        'html.dark-mode div, html.dark-mode p, html.dark-mode span:not(.badge):not(.nav-badge):not(.header-role-badge) { color: inherit; }',
        'html.dark-mode table { color: #e2e8f0 !important; }',
        'html.dark-mode th, html.dark-mode td { color: #e2e8f0 !important; border-color: #334155 !important; }',
        'html.dark-mode tr { border-color: #334155 !important; }',
        'html.dark-mode input, html.dark-mode select, html.dark-mode textarea { background-color: #0f172a !important; color: #f1f5f9 !important; border-color: #475569 !important; }',
        'html.dark-mode input:disabled { background-color: #1e293b !important; color: #64748b !important; }',
        'html.dark-mode label { color: #cbd5e1 !important; }',
        'html.dark-mode .form-input { background-color: #0f172a !important; color: #f1f5f9 !important; border-color: #475569 !important; }',
        'html.dark-mode .btn-secondary { background-color: #334155 !important; color: #e2e8f0 !important; border-color: #475569 !important; }',
        'html.dark-mode .btn-primary { background-color: #1d4ed8 !important; }',
        'html.dark-mode .module-card { background-color: #1e293b !important; border-color: #334155 !important; }',
        'html.dark-mode .module-card:hover { background-color: #293548 !important; }',
        'html.dark-mode .module-name { color: #f1f5f9 !important; }',
        'html.dark-mode .module-desc { color: #94a3b8 !important; }',
        'html.dark-mode .module-icon { background-color: #293548 !important; }',
        'html.dark-mode .alert-info { background-color: #1e3a8a !important; color: #bfdbfe !important; border-color: #1e40af !important; }',
        'html.dark-mode .alert-error { background-color: #450a0a !important; color: #fecaca !important; border-color: #7f1d1d !important; }',
        'html.dark-mode [style*="background:#fff"], html.dark-mode [style*="background: #fff"], html.dark-mode [style*="background-color:#fff"], html.dark-mode [style*="background-color: #fff"] { background-color: #1e293b !important; }',
        'html.dark-mode [style*="background:#f8fafc"], html.dark-mode [style*="background: #f8fafc"] { background-color: #1e293b !important; }',
        'html.dark-mode [style*="background:#f1f5f9"], html.dark-mode [style*="background: #f1f5f9"] { background-color: #0f172a !important; }',
        'html.dark-mode [style*="background:#eff6ff"], html.dark-mode [style*="background:#faf5ff"], html.dark-mode [style*="background:#f0f4f8"] { background-color: #1e3a8a !important; }',
        'html.dark-mode [style*="color:#0f172a"], html.dark-mode [style*="color: #0f172a"] { color: #f1f5f9 !important; }',
        'html.dark-mode [style*="color:#1e293b"], html.dark-mode [style*="color: #1e293b"] { color: #e2e8f0 !important; }',
        'html.dark-mode [style*="color:#475569"], html.dark-mode [style*="color: #475569"] { color: #cbd5e1 !important; }',
        'html.dark-mode [style*="color:#64748b"], html.dark-mode [style*="color: #64748b"] { color: #94a3b8 !important; }',
        'html.dark-mode [style*="border-bottom:1px solid #e2e8f0"], html.dark-mode [style*="border:1px solid #e2e8f0"], html.dark-mode [style*="border-top:1px solid #e2e8f0"] { border-color: #334155 !important; }',
        'html.dark-mode select option { background-color: #1e293b !important; color: #f1f5f9 !important; }',
        'html.dark-mode .login-page { background: linear-gradient(135deg,#0f172a,#1e293b) !important; }',
        'html.dark-mode .login-card { background-color: #1e293b !important; }',
        'html.dark-mode .login-title, html.dark-mode .login-subtitle, html.dark-mode .login-form-title, html.dark-mode .login-form-sub { color: #f1f5f9 !important; }',
        'html.dark-mode .login-footer p { color: #64748b !important; }',
        'html.dark-mode .form-control { background-color: #0f172a !important; color: #f1f5f9 !important; border-color: #475569 !important; }',
        'html.dark-mode .input-group { background-color: #0f172a !important; }',
        'html.dark-mode .input-icon { color: #64748b !important; }',
        'html.dark-mode .header-user-pill { background-color: #0f172a !important; border-color: #334155 !important; }',
        'html.dark-mode .header-user-name { color: #f1f5f9 !important; }',
      ].join('\n');
      document.head.appendChild(s);
    })();
  </script>
  <title><?= htmlspecialchars($pageTitle) ?> – <?= APP_NAME ?></title>

  <!-- Google Fonts: Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap Icons (icon font only – no Bootstrap CSS) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <!-- App Stylesheet -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css?v=<?= filemtime(APP_ROOT . '/public/assets/css/style.css') ?>">
</head>
<body>
