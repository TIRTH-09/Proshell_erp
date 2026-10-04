<?php
/**
 * ProShell ERP – Admin Dashboard
 *
 * Protected: Admin role only.
 * v1.3.0 – Paper Roll Registry stat card (real data).
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Guard: must be logged in AND must be Admin
requireLogin();
requireRole(ROLE_ADMIN);

$pageTitle   = 'Dashboard';
$currentPage = 'dashboard';

$fullName = sessionGet('full_name');
$role     = sessionGet('role');
$username = sessionGet('username');
$initial  = strtoupper(substr($fullName, 0, 1));

// Greeting based on time of day
$hour     = (int) date('G');
$greeting = match(true) {
    $hour >= 5  && $hour < 12 => 'Good morning',
    $hour >= 12 && $hour < 17 => 'Good afternoon',
    $hour >= 17 && $hour < 21 => 'Good evening',
    default                    => 'Welcome back',
};

// Live stats
try {
    $db = getDB();
    $rollCount = (int) $db->query('SELECT COUNT(*) FROM paper_rolls')->fetchColumn();
} catch (PDOException $e) {
    $rollCount = 0;
}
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
        <div class="header-user-pill" aria-label="Logged in as <?= e($fullName) ?>">
          <div class="header-avatar"><?= e($initial) ?></div>
          <span class="header-user-name"><?= e($fullName) ?></span>
          <span class="header-role-badge">Administrator</span>
        </div>
      </div>
    </header>

    <!-- Page Content -->
    <main class="page-content" id="main-content">

      <?php
      // Show session-expired message if redirected here after expiry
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
          <i class="bi bi-boxes"></i>
        </div>
        <div class="dashboard-welcome-text">
          <h1 class="dashboard-welcome-title"><?= e(APP_NAME) ?></h1>
          <p class="dashboard-welcome-sub">Production Management System &nbsp;·&nbsp; v<?= APP_VERSION ?></p>
        </div>
      </div>

      <!-- Stats Row -->
      <div class="stat-cards-row grid-4 fade-in-up fade-in-up-delay-1" style="margin-bottom:24px;">
        <a href="<?= BASE_URL ?>/views/rolls/index.php" class="stat-card" style="text-decoration:none;">
          <div class="stat-icon stat-icon-amber">
            <i class="bi bi-upc-scan"></i>
          </div>
          <div class="stat-info">
            <div class="stat-label">Paper Rolls</div>
            <div class="stat-value"><?= $rollCount ?></div>
            <div class="stat-note">Registered rolls</div>
          </div>
        </a>
      </div>

      <?php
      // Fetch latest product process
      $latestProcSql = "SELECT p.product_number, p.product_name, p.product_type, r.process_name, r.recorded_at, u.full_name as worker_name 
                        FROM product_process_records r 
                        JOIN products p ON r.product_id = p.id 
                        JOIN users u ON r.worker_id = u.id 
                        WHERE p.status = 'ACTIVE'
                        ORDER BY r.recorded_at DESC LIMIT 1";
      $latestProc = null;
      try {
          $latestProc = $db->query($latestProcSql)->fetch();
      } catch (Exception $e) {}
      ?>
      <?php if ($latestProc): ?>
      <div class="card fade-in-up" style="margin-bottom: 24px; animation-delay: 0.1s;">
        <div class="card-header" style="background: rgba(16,185,129,0.05); border-bottom: 1px solid rgba(16,185,129,0.2);">
          <span class="card-title" style="color: #047857;"><i class="bi bi-activity"></i> Live Product Process</span>
          <a href="<?= BASE_URL ?>/views/tracking/index.php" class="btn btn-outline btn-sm">View All Tracking</a>
        </div>
        <div class="card-body" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
          <div>
            <strong style="font-size: 1.25rem; color: var(--text-main); display: block; margin-bottom: 4px;"><?= e($latestProc['product_name']) ?></strong>
            <span style="font-weight: 600; color: var(--accent);"><?= e($latestProc['product_number']) ?></span>
            <span class="text-muted" style="margin: 0 6px;">&bull;</span>
            <span style="color: var(--text-muted); font-size: 0.9rem;"><?= e($latestProc['product_type']) ?></span>
          </div>
          <div style="font-size: 0.95rem;">
            <span style="color: var(--text-muted);">Latest Process:</span>
            <strong style="color: #10b981; margin-left: 5px;"><?= e($latestProc['process_name']) ?></strong>
          </div>
          <div style="font-size: 0.9rem; color: var(--text-muted);">
            <i class="bi bi-person"></i> <?= e($latestProc['worker_name']) ?> &nbsp;&middot;&nbsp; 
            <i class="bi bi-clock"></i> <?= e(date('d M y H:i', strtotime($latestProc['recorded_at']))) ?>
          </div>
        </div>
      </div>
      <?php endif; ?>


      <!-- ERP Modules Grid -->
      <div class="erp-section fade-in-up fade-in-up-delay-2">
        <div class="erp-section-header">
          <span class="erp-section-title">
            <i class="bi bi-grid-3x3-gap"></i>
            ERP Modules
          </span>
          <span class="erp-section-sub">Modules are activated as development is completed</span>
        </div>

        <div class="erp-modules-grid">
          <?php
          $modules = [
              [
                  'icon'    => 'bi-upc-scan',
                  'color'   => '#f59e0b',
                  'bg'      => 'rgba(245,158,11,0.10)',
                  'name'    => 'Paper Roll Registry',
                  'desc'    => 'Register and manage incoming paper rolls — Roll Number, GSM, Deckle Size, BF, Weight, Color.',
                  'active'  => true,
                  'href'    => BASE_URL . '/views/rolls/index.php',
              ],
              [
                  'icon'    => 'bi-archive',
                  'color'   => '#10b981',
                  'bg'      => 'rgba(16,185,129,0.10)',
                  'name'    => 'Stock / Consumption',
                  'desc'    => 'Track paper roll stock levels and consumption across production runs.',
                  'active'  => true,
                  'href'    => BASE_URL . '/views/stock/index.php',
              ],
              [
                  'icon'    => 'bi-box-seam',
                  'color'   => '#0ea5e9',
                  'bg'      => 'rgba(14, 165, 233, 0.10)',
                  'name'    => 'Product Registry',
                  'desc'    => 'Manage product catalog and generate unique product QR labels.',
                  'active'  => true,
                  'href'    => BASE_URL . '/views/products/index.php',
              ],
              [
                  'icon'    => 'bi-clipboard2-data',
                  'color'   => '#3b82f6',
                  'bg'      => 'rgba(59,130,246,0.10)',
                  'name'    => 'Process Tracking',
                  'desc'    => 'Record production activity and track processes per product.',
                  'active'  => true,
                  'href'    => BASE_URL . '/views/tracking/index.php',
              ],
              [
                  'icon'    => 'bi-qr-code',
                  'color'   => '#6366f1',
                  'bg'      => 'rgba(99,102,241,0.10)',
                  'name'    => 'QR Labels',
                  'desc'    => 'Generate and reprint QR stickers permanently linked to each Roll Number.',
                  'active'  => true,
                  'href'    => BASE_URL . '/views/qr/index.php',
              ],
              [
                  'icon'    => 'bi-bar-chart-line',
                  'color'   => '#ec4899',
                  'bg'      => 'rgba(236,72,153,0.10)',
                  'name'    => 'Production Reports',
                  'desc'    => 'View production history per roll, process, worker, date range, and machine.',
                  'active'  => false,
              ],
              [
                  'icon'    => 'bi-people',
                  'color'   => '#94a3b8',
                  'bg'      => 'rgba(148,163,184,0.10)',
                  'name'    => 'User Management',
                  'desc'    => 'Add, disable, or update passwords for worker accounts.',
                  'active'  => false,
              ],
          ];
          foreach ($modules as $m):
              $statusClass = $m['active'] ? 'erp-module-card--active' : 'erp-module-card--pending';
              $href        = $m['href'] ?? null;
          ?>
          <?php if ($href): ?>
          <a href="<?= e($href) ?>" class="erp-module-card <?= $statusClass ?>" role="article" style="text-decoration:none;">
          <?php else: ?>
          <div class="erp-module-card <?= $statusClass ?>" role="article">
          <?php endif; ?>
            <div class="erp-module-icon" style="background:<?= $m['bg'] ?>; color:<?= $m['color'] ?>;">
              <i class="bi <?= $m['icon'] ?>"></i>
            </div>
            <div class="erp-module-info">
              <div class="erp-module-name"><?= $m['name'] ?></div>
              <div class="erp-module-desc"><?= $m['desc'] ?></div>
            </div>
            <?php if (!$m['active']): ?>
              <span class="erp-module-status">Upcoming</span>
            <?php else: ?>
              <span class="erp-module-status erp-module-status--active">Active</span>
            <?php endif; ?>
          <?php if ($href): ?></a><?php else: ?></div><?php endif; ?>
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
