<?php
/**
 * ProShell ERP – Login Page
 *
 * Handles both GET (show form) and POST (via AuthController).
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

startSession();

// Already logged in → redirect to correct dashboard
if (isLoggedIn()) {
    header('Location: ' . getDashboardUrl());
    exit;
}

$error   = '';
$success = '';

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../controllers/AuthController.php';
    $result = AuthController::login();

    if ($result['success']) {
        header('Location: ' . $result['redirect']);
        exit;
    }

    $error = $result['error'];
}

$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Login to ProShell ERP – Corrugated Box Production Tracking">
  <meta name="robots" content="noindex, nofollow">

  <script src="<?= BASE_URL ?>/public/assets/js/app.js"></script>
  <title>Login – <?= APP_NAME ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/style.css">
</head>
<body>

<div class="login-page">
  <div class="login-container fade-in-up">

    <!-- Logo + App Name -->
    <div class="login-header">
      <div class="login-logo">
        <i class="bi bi-boxes"></i>
      </div>
      <h1 class="login-title"><?= APP_NAME ?></h1>
      <p class="login-subtitle">Corrugated Box Production Tracking</p>
    </div>

    <!-- Login Card -->
    <div class="login-card">
      <h2 class="login-form-title">Welcome back</h2>
      <p class="login-form-sub">Sign in to your account to continue</p>

      <?php if ($error): ?>
      <div class="alert alert-error" data-auto-dismiss="5000">
        <span class="alert-icon"><i class="bi bi-exclamation-circle-fill"></i></span>
        <span><?= e($error) ?></span>
      </div>
      <?php endif; ?>

      <form method="POST" action="" id="login-form" autocomplete="on" novalidate>
        <?= csrfField() ?>

        <!-- Username -->
        <div class="form-group">
          <label class="form-label" for="username">Username</label>
          <div class="input-group">
            <span class="input-icon"><i class="bi bi-person"></i></span>
            <input
              type="text"
              id="username"
              name="username"
              class="form-control"
              placeholder="Enter your username"
              value="<?= e(trim($_POST['username'] ?? '')) ?>"
              autocomplete="username"
              required
              autofocus
            >
          </div>
        </div>

        <!-- Password -->
        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <div class="input-group">
            <span class="input-icon"><i class="bi bi-lock"></i></span>
            <input
              type="password"
              id="password"
              name="password"
              class="form-control form-control-with-right"
              placeholder="Enter your password"
              autocomplete="current-password"
              required
            >
            <button type="button" class="input-icon-right" id="pwd-toggle" aria-label="Toggle password visibility" title="Show / hide password">
              &#128065;
            </button>
          </div>
        </div>

        <!-- Submit -->
        <button type="submit" class="btn btn-primary btn-block btn-lg" id="login-btn">
          <span class="spinner"></span>
          <span class="btn-text">Sign In</span>
          <i class="bi bi-arrow-right"></i>
        </button>
      </form>
    </div>

    <!-- Footer -->
    <div class="login-footer">
      <p><?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?></p>
      <p style="margin-top:4px;">For support, contact your system administrator</p>
    </div>

  </div>
</div>

<script src="<?= BASE_URL ?>/public/assets/js/app.js"></script>
</body>
</html>
