<?php
/**
 * ProShell ERP – Worker Dashboard
 *
 * Protected: Production 1 and Production 2 roles.
 * v1.2.0 – Clean professional ERP shell.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Guard: must be logged in AND must be a worker role
requireLogin();
requireRole(WORKER_ROLES);

$pageTitle   = 'Dashboard';
$currentPage = 'dashboard';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$username  = sessionGet('username');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

// Greeting based on time of day
$hour     = (int) date('G');
$greeting = match(true) {
    $hour >= 5  && $hour < 12 => 'Good morning',
    $hour >= 12 && $hour < 17 => 'Good afternoon',
    $hour >= 17 && $hour < 21 => 'Good evening',
    default                    => 'Welcome back',
};
?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="app-shell">

  <!-- Sidebar -->
  <?php include __DIR__ . '/../layout/sidebar.php'; ?>

  <!-- Main Content -->
  <div class="main-wrapper">

    <!-- Top Header -->
    <header class="top-header" role="banner">
      <div class="top-header-left">
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Toggle navigation">
          <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <div>
          <div class="page-title">Dashboard</div>
          <div class="page-subtitle"><?= e($greeting) ?>, <?= e($fullName) ?></div>
        </div>
      </div>

      <div class="top-header-right">
        <div class="header-user-pill">
          <div class="header-avatar"><?= e($initial) ?></div>
          <span class="header-user-name"><?= e($fullName) ?></span>
          <span class="header-role-badge"><?= e($roleLabel) ?></span>
        </div>
      </div>
    </header>

    <!-- Page Content -->
    <main class="page-content" id="main-content">

      <?php
      $expiredReason = $_GET['expired'] ?? '';
      if ($expiredReason):
      ?>
      <div class="alert alert-warning" data-auto-dismiss="6000">
        <span class="alert-icon"><i class="bi bi-clock-history"></i></span>
        <div>Your previous session expired due to inactivity. Please log in again.</div>
      </div>
      <?php endif; ?>

      <!-- Welcome Banner -->
      <div class="dashboard-welcome fade-in-up">
        <div class="dashboard-welcome-icon">
          <i class="bi bi-person-gear"></i>
        </div>
        <div class="dashboard-welcome-text">
          <h1 class="dashboard-welcome-title"><?= e(APP_NAME) ?></h1>
          <p class="dashboard-welcome-sub"><?= e($roleLabel) ?> &nbsp;·&nbsp; Production Floor Portal</p>
        </div>
      </div>

      <!-- Production Modules Grid -->
      <div class="erp-section fade-in-up">
        <div class="erp-section-header">
          <span class="erp-section-title">
            <i class="bi bi-grid-3x3-gap"></i>
            Production Tools
          </span>
          <span class="erp-section-sub">Tools are activated as each module is completed</span>
        </div>

        <div class="erp-modules-grid">
          <?php
          $tools = [
              [
                  'icon'   => 'bi-upc-scan',
                  'color'  => '#f59e0b',
                  'bg'     => 'rgba(245,158,11,0.10)',
                  'name'   => 'Scan QR Code',
                  'desc'   => 'Scan a paper roll QR label to begin recording production for that roll.',
                  'active' => false,
              ],
              [
                  'icon'   => 'bi-clipboard2-plus',
                  'color'  => '#3b82f6',
                  'bg'     => 'rgba(59,130,246,0.10)',
                  'name'   => 'Record Production',
                  'desc'   => 'Log production activity — process step, product type, machine, and quantity.',
                  'active' => false,
              ],
              [
                  'icon'   => 'bi-clock-history',
                  'color'  => '#6366f1',
                  'bg'     => 'rgba(99,102,241,0.10)',
                  'name'   => 'My Activity Log',
                  'desc'   => 'Review your recent production entries and session history.',
                  'active' => false,
              ],
          ];
          foreach ($tools as $t):
              $statusClass = $t['active'] ? 'erp-module-card--active' : 'erp-module-card--pending';
          ?>
          <div class="erp-module-card <?= $statusClass ?>" role="article">
            <div class="erp-module-icon" style="background:<?= $t['bg'] ?>; color:<?= $t['color'] ?>;">
              <i class="bi <?= $t['icon'] ?>"></i>
            </div>
            <div class="erp-module-info">
              <div class="erp-module-name"><?= $t['name'] ?></div>
              <div class="erp-module-desc"><?= $t['desc'] ?></div>
            </div>
            <?php if (!$t['active']): ?>
              <span class="erp-module-status">Upcoming</span>
            <?php else: ?>
              <span class="erp-module-status erp-module-status--active">Active</span>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
        </div>
      </div><!-- /erp-section -->

    </main><!-- /page-content -->

    <!-- Page Footer -->
    <footer class="page-footer">
      <p><?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?></p>
    </footer>

  </div><!-- /main-wrapper -->
</div><!-- /app-shell -->

<?php include __DIR__ . '/../layout/footer.php'; ?>
