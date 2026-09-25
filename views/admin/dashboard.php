<?php
/**
 * ProShell ERP – Admin Dashboard
 * 
 * Protected: Admin role only.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

// Guard: must be logged in AND must be Admin
requireLogin();
requireRole(ROLE_ADMIN);

$pageTitle   = 'Admin Dashboard';
$currentPage = 'dashboard';

$fullName = sessionGet('full_name');
$role     = sessionGet('role');
$username = sessionGet('username');
$initial  = strtoupper(substr($fullName, 0, 1));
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
          <div class="page-subtitle">Welcome back, <?= e($fullName) ?></div>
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

      <!-- System Status Banner -->
      <div class="alert alert-info" style="margin-bottom:24px;">
        <span class="alert-icon"><i class="bi bi-info-circle-fill"></i></span>
        <div>
          <strong>V1 Foundation Active</strong> &nbsp;·&nbsp;
          Authentication and role management are running. Production modules will be added in the next development phase.
        </div>
      </div>

      <!-- Stat Cards Row -->
      <div class="grid-4 stat-cards-row" style="margin-bottom:24px;">
        
        <div class="stat-card fade-in-up fade-in-up-delay-1">
          <div class="stat-icon stat-icon-blue">
            <i class="bi bi-people-fill"></i>
          </div>
          <div class="stat-info">
            <div class="stat-label">Active Users</div>
            <div class="stat-value">3</div>
            <div class="stat-note">Admin + 2 Workers</div>
          </div>
        </div>

        <div class="stat-card fade-in-up fade-in-up-delay-2">
          <div class="stat-icon stat-icon-amber">
            <i class="bi bi-upc-scan"></i>
          </div>
          <div class="stat-info">
            <div class="stat-label">Paper Rolls</div>
            <div class="stat-value">
              <?php
                $rollCount = getDB()->query("SELECT COUNT(*) FROM paper_rolls")->fetchColumn();
                echo e($rollCount);
              ?>
            </div>
            <div class="stat-note">Registered Rolls</div>
          </div>
        </div>

        <div class="stat-card fade-in-up fade-in-up-delay-3">
          <div class="stat-icon stat-icon-green">
            <i class="bi bi-clipboard-check"></i>
          </div>
          <div class="stat-info">
            <div class="stat-label">Production Records</div>
            <div class="stat-value">
              <?php
                $prodCount = getDB()->query("SELECT COUNT(*) FROM production_records")->fetchColumn();
                echo e($prodCount);
              ?>
            </div>
            <div class="stat-note">Total recorded events</div>
          </div>
        </div>

        <div class="stat-card fade-in-up fade-in-up-delay-4">
          <div class="stat-icon stat-icon-purple">
            <i class="bi bi-qr-code"></i>
          </div>
          <div class="stat-info">
            <div class="stat-label">QR Labels</div>
            <div class="stat-value"><?= e($rollCount) ?></div>
            <div class="stat-note">Generated per roll</div>
          </div>
        </div>

      </div><!-- /stat-cards-row -->

      <!-- Live Production Overview -->
      <div class="card fade-in-up" style="margin-bottom:24px;">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
          <span class="card-title">
            <i class="bi bi-activity" style="margin-right:6px;color:#22c55e;"></i>
            Live Production (Active Rolls)
          </span>
          <a href="<?= BASE_URL ?>/views/admin/production/index.php" class="btn btn-secondary" style="padding:4px 12px; font-size:0.75rem;">
            View Full Tracking <i class="bi bi-arrow-right"></i>
          </a>
        </div>
        <div class="card-body">
            <?php
            $sql = "
                SELECT 
                    pr.id AS roll_id,
                    pr.roll_number,
                    (SELECT production_type FROM production_records WHERE roll_id = pr.id ORDER BY id DESC LIMIT 1) AS production_type,
                    (SELECT process FROM production_records WHERE roll_id = pr.id ORDER BY id DESC LIMIT 1) AS latest_process,
                    (SELECT u.full_name FROM production_records r JOIN users u ON r.worker_id = u.id WHERE r.roll_id = pr.id ORDER BY r.id DESC LIMIT 1) AS latest_worker,
                    (SELECT machine FROM production_records WHERE roll_id = pr.id ORDER BY id DESC LIMIT 1) AS latest_machine,
                    (SELECT MIN(created_at) FROM production_records WHERE roll_id = pr.id) AS started_at,
                    (SELECT MAX(created_at) FROM production_records WHERE roll_id = pr.id) AS last_activity
                FROM paper_rolls pr
                WHERE EXISTS (SELECT 1 FROM production_records WHERE roll_id = pr.id)
                ORDER BY last_activity DESC
                LIMIT 5
            ";
            $activeRolls = getDB()->query($sql)->fetchAll();
            ?>
            
            <?php if (empty($activeRolls)): ?>
              <div style="text-align:center; padding: 20px; color: #64748b;">
                <p style="margin:0;">No active production activity at the moment.</p>
              </div>
            <?php else: ?>
              <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; min-width:800px;">
                  <thead>
                    <tr style="border-bottom: 2px solid #e2e8f0; text-align:left;">
                      <th style="padding: 10px; font-weight:600; color:#475569; font-size:0.875rem;">Roll Number</th>
                      <th style="padding: 10px; font-weight:600; color:#475569; font-size:0.875rem;">Type</th>
                      <th style="padding: 10px; font-weight:600; color:#475569; font-size:0.875rem;">Latest Process</th>
                      <th style="padding: 10px; font-weight:600; color:#475569; font-size:0.875rem;">Worker</th>
                      <th style="padding: 10px; font-weight:600; color:#475569; font-size:0.875rem;">Machine</th>
                      <th style="padding: 10px; font-weight:600; color:#475569; font-size:0.875rem;">Last Activity</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($activeRolls as $r): ?>
                    <tr style="border-bottom: 1px solid #f1f5f9;">
                      <td style="padding: 10px; font-size:0.875rem; font-weight:700; color:#0f172a;"><?= e($r['roll_number']) ?></td>
                      <td style="padding: 10px; font-size:0.875rem; color:#475569;"><?= e($r['production_type']) ?></td>
                      <td style="padding: 10px; font-size:0.875rem; color:#1d4ed8; font-weight:600;"><?= e($r['latest_process']) ?></td>
                      <td style="padding: 10px; font-size:0.875rem; color:#475569;"><?= e($r['latest_worker']) ?></td>
                      <td style="padding: 10px; font-size:0.875rem; color:#475569;"><?= e($r['latest_machine'] ?? '-') ?></td>
                      <td style="padding: 10px; font-size:0.875rem; color:#64748b;"><?= date('d M, h:i A', strtotime($r['last_activity'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
        </div>
      </div>

      <!-- Upcoming Modules -->
      <div class="card fade-in-up">
        <div class="card-header">
          <span class="card-title">
            <i class="bi bi-grid-3x3-gap" style="margin-right:6px;color:#a855f7;"></i>
            Upcoming Modules
          </span>
          <span class="badge badge-gray">V1 Roadmap</span>
        </div>
        <div class="card-body">
          <div class="module-grid">
            <?php
            $modules = [
                ['bi-upc-scan',        'Paper Roll Registry',   'Register rolls with Roll Number, GSM, Deckle Size, BF, Weight, Color.',          true, 'rolls/index.php'],
                ['bi-qr-code',         'QR Label Generator',    'Auto-generate and reprint QR stickers tied to a permanent Roll Number.',          true, 'qr/index.php'],
                ['bi-clipboard2-data', 'Production Tracking',   'Workers scan QR to record process, time, machine, and production type.',          true, 'production/index.php'],
                ['bi-printer',         'QR Reprint',            'Reprint a damaged QR sticker using the existing Roll Number – no new roll.',       false, '#'],
                ['bi-people',          'User Management',       'Admin can add, disable, or change passwords for worker accounts.',                 false, '#'],
                ['bi-bar-chart-line',  'Production Reports',    'Admin views production history per roll, process, worker, and date.',              false, '#'],
                ['bi-box-seam',        'Box Type Config',       'Configure Universal Box and Custom Box production types.',                         false, '#'],
                ['bi-cpu',             'Machine Registry',      'Register and manage machines used in the production floor.',                       false, '#'],
                ['bi-gear',            'Settings',              'App configuration, session timeouts, and system preferences.',                     false, '#'],
            ];
            foreach ($modules as [$icon, $name, $desc, $active, $link]):
            ?>
            <a href="<?= $active ? $link : '#' ?>" class="module-card <?= $active ? '' : 'disabled' ?>" style="text-decoration:none; color:inherit;">
              <div class="module-icon <?= $active ? 'module-icon-active' : 'disabled-icon' ?>"><i class="bi <?= $icon ?>"></i></div>
              <div>
                <div class="module-name"><?= $name ?></div>
                <div class="module-desc"><?= $desc ?></div>
              </div>
              <?php if (!$active): ?>
                <span class="badge badge-gray" style="margin-top:4px;">Coming Soon</span>
              <?php endif; ?>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div><!-- /upcoming modules -->

    </main><!-- /page-content -->

    <!-- Page Footer -->
    <footer style="padding:16px 28px;border-top:1px solid #e2e8f0;background:#fff;text-align:center;">
      <p style="font-size:0.75rem;color:#94a3b8;">
        <?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?>
      </p>
    </footer>

  </div><!-- /main-wrapper -->
</div><!-- /app-shell -->

<?php include __DIR__ . '/../layout/footer.php'; ?>
