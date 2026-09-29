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
            <div class="stat-label">Paper Roll / Stock</div>
            <div class="stat-value">—</div>
            <div class="stat-note">Coming in next module</div>
          </div>
        </div>

        <div class="stat-card fade-in-up fade-in-up-delay-3">
          <div class="stat-icon stat-icon-green">
            <i class="bi bi-clipboard-check"></i>
          </div>
          <div class="stat-info">
            <div class="stat-label">Production Records</div>
            <div class="stat-value">—</div>
            <div class="stat-note">Module coming soon</div>
          </div>
        </div>

        <div class="stat-card fade-in-up fade-in-up-delay-4">
          <div class="stat-icon stat-icon-purple">
            <i class="bi bi-qr-code"></i>
          </div>
          <div class="stat-info">
            <div class="stat-label">QR Labels</div>
            <div class="stat-value">—</div>
            <div class="stat-note">Module coming soon</div>
          </div>
        </div>

      </div><!-- /stat-cards-row -->

      <!-- Two Column Row: System Info + Modules -->
      <div class="grid-2" style="margin-bottom:24px;">

        <!-- System Information Card -->
        <div class="card fade-in-up">
          <div class="card-header">
            <span class="card-title">
              <i class="bi bi-info-circle" style="margin-right:6px;color:#3b82f6;"></i>
              System Information
            </span>
          </div>
          <div class="card-body">
            <table style="width:100%;border-collapse:collapse;">
              <tbody>
                <?php
                $info = [
                    ['Logged In As',    e($fullName)],
                    ['Username',        e($username)],
                    ['Role',            'Administrator'],
                    ['App Version',     APP_VERSION],
                    ['PHP Version',     phpversion()],
                    ['Session Status',  'Active'],
                    ['Login Time',      date('d M Y, H:i')],
                ];
                foreach ($info as [$label, $value]):
                ?>
                <tr style="border-bottom:1px solid #f1f5f9;">
                  <td style="padding:10px 0;font-size:0.875rem;font-weight:600;color:#475569;width:45%;"><?= $label ?></td>
                  <td style="padding:10px 0;font-size:0.875rem;color:#0f172a;"><?= $value ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Three Roles Overview -->
        <div class="card fade-in-up">
          <div class="card-header">
            <span class="card-title">
              <i class="bi bi-shield-check" style="margin-right:6px;color:#22c55e;"></i>
              Access Roles
            </span>
          </div>
          <div class="card-body">
            <?php
            $roles = [
                ['Admin',          'bi-shield-fill',     'Manages the system, registers paper rolls and stock, views all production data.',                        'badge-navy'],
                ['Production 1',   'bi-person-gear',     'Records product and process tracking activity during production runs.',                                   'badge-blue'],
                ['Production 2',   'bi-person-gear',     'Records product and process tracking activity during production runs.',                                   'badge-blue'],
            ];
            foreach ($roles as [$name, $icon, $desc, $badge]):
            ?>
            <div style="display:flex;align-items:flex-start;gap:12px;margin-bottom:18px;">
              <div style="width:36px;height:36px;border-radius:8px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="bi <?= $icon ?>" style="color:#475569;font-size:16px;"></i>
              </div>
              <div>
                <div style="font-size:0.875rem;font-weight:700;color:#0f172a;display:flex;align-items:center;gap:8px;margin-bottom:2px;">
                  <?= $name ?>
                  <span class="badge <?= $badge ?>"><?= $name ?></span>
                </div>
                <div style="font-size:0.8125rem;color:#64748b;line-height:1.5;"><?= $desc ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

      </div><!-- /grid-2 -->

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
                ['bi-upc-scan',        'Paper Roll Registry',      'Register rolls with Roll Number, GSM, Deckle Size, BF, Weight, Color.',                     false, '#'],
                ['bi-archive',         'Stock / Consumption',      'Track paper roll stock levels and consumption across production runs.',                       false, '#'],
                ['bi-clipboard2-data', 'Product / Process Tracking','Workers record product type and process steps against each roll.',                          false, '#'],
                ['bi-qr-code',         'QR Labels',               'Auto-generate and reprint QR stickers tied to a permanent Roll Number.',                     false, '#'],
                ['bi-people',          'User Management',          'Admin can add, disable, or change passwords for worker accounts.',                           false, '#'],
                ['bi-bar-chart-line',  'Production Reports',       'Admin views production history per roll, process, worker, and date.',                        false, '#'],
                ['bi-box-seam',        'Box Type Config',          'Configure Universal Box and Custom Box production types.',                                    false, '#'],
                ['bi-cpu',             'Machine Registry',         'Register and manage machines used on the production floor.',                                  false, '#'],
                ['bi-gear',            'Settings',                 'App configuration, session timeouts, and system preferences.',                               false, '#'],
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
