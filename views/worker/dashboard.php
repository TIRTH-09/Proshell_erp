<?php
/**
 * ProShell ERP – Worker Dashboard
 * 
 * Protected: Production 1 and Production 2 roles.
 * Admin is redirected to the admin dashboard via index.php.
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Guard: must be logged in AND must be a worker role
requireLogin();
requireRole(WORKER_ROLES);

$pageTitle   = 'Worker Dashboard';
$currentPage = 'dashboard';

$fullName = sessionGet('full_name');
$role     = sessionGet('role');
$username = sessionGet('username');
$initial  = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);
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
          <div class="page-title">Worker Dashboard</div>
          <div class="page-subtitle">Hello, <?= e($fullName) ?> 👋</div>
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

      <!-- Welcome Banner -->
      <div class="alert alert-info" style="margin-bottom:24px;">
        <span class="alert-icon"><i class="bi bi-info-circle-fill"></i></span>
        <div>
          <strong>Production modules are active.</strong> &nbsp;
          You can now scan QR codes and record production events.
        </div>
      </div>

      <!-- Two Column: User Info + Quick Actions -->
      <div class="grid-2" style="margin-bottom:24px;">

        <!-- Worker Info Card -->
        <div class="card fade-in-up">
          <div class="card-header">
            <span class="card-title">
              <i class="bi bi-person-badge" style="margin-right:6px;color:#3b82f6;"></i>
              My Account
            </span>
          </div>
          <div class="card-body">
            <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;">
              <div style="width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#6366f1);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.5rem;font-weight:700;flex-shrink:0;">
                <?= e($initial) ?>
              </div>
              <div>
                <div style="font-size:1.125rem;font-weight:700;color:#0f172a;"><?= e($fullName) ?></div>
                <div style="font-size:0.875rem;color:#64748b;">@<?= e($username) ?></div>
              </div>
            </div>
            <table style="width:100%;border-collapse:collapse;">
              <tbody>
                <?php
                $info = [
                    ['Role',         e($roleLabel)],
                    ['Status',       '<span class="badge badge-green"><i class="bi bi-circle-fill" style="font-size:8px;"></i> Active</span>'],
                    ['Session',      'Active &nbsp;·&nbsp; <span style="color:#64748b;">' . date('d M Y, H:i') . '</span>'],
                ];
                foreach ($info as [$label, $value]):
                ?>
                <tr style="border-bottom:1px solid #f1f5f9;">
                  <td style="padding:10px 0;font-size:0.875rem;font-weight:600;color:#475569;width:40%;"><?= $label ?></td>
                  <td style="padding:10px 0;font-size:0.875rem;color:#0f172a;"><?= $value ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Quick Actions (all disabled for V1) -->
        <div class="card fade-in-up">
          <div class="card-header">
            <span class="card-title">
              <i class="bi bi-lightning-charge" style="margin-right:6px;color:#f59e0b;"></i>
              Quick Actions
            </span>
          </div>
          <div class="card-body">
            <?php
            $actions = [
                ['bi-qr-code-scan', 'Scan QR Code',        'Scan a paper roll QR sticker to start recording production.',  '#eff6ff', '#3b82f6', BASE_URL . '/views/production/scan.php', true],
                ['bi-plus-circle',  'Record Production',   'Manually enter production details for a roll.',                '#f0fdf4', '#22c55e', BASE_URL . '/views/production/scan.php', true],
                ['bi-journal-text', 'Paper Roll Registry', 'Register and manage paper rolls.',                             '#f0f4f8', '#94a3b8', BASE_URL . '/views/admin/rolls/index.php', true],
                ['bi-qr-code',      'QR Label Generator',  'Generate and print QR labels for paper rolls.',                '#f0f4f8', '#94a3b8', BASE_URL . '/views/admin/qr/index.php', true],
                ['bi-clock-history','View My Log',         'Review your recent production activity log.',                  '#f0f4f8', '#94a3b8', '#', false],
            ];
            foreach ($actions as [$icon, $title, $desc, $bg, $iconColor, $link, $active]):
            ?>
            <a href="<?= e($link) ?>" style="display:flex;align-items:center;gap:14px;padding:14px;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:10px;text-decoration:none;<?= $active ? 'background:#fff;' : 'opacity:0.6;cursor:not-allowed;background:'.$bg.';' ?>">
              <div style="width:40px;height:40px;border-radius:8px;background:<?= $active ? $bg : '#e2e8f0' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="bi <?= $icon ?>" style="font-size:18px;color:<?= $iconColor ?>;"></i>
              </div>
              <div style="flex:1;">
                <div style="font-size:0.875rem;font-weight:600;color:#475569;"><?= $title ?></div>
                <div style="font-size:0.75rem;color:#94a3b8;margin-top:1px;"><?= $desc ?></div>
              </div>
              <?php if (!$active): ?>
                <span class="badge badge-gray" style="font-size:10px;">Soon</span>
              <?php endif; ?>
            </a>
            <?php endforeach; ?>
          </div>
        </div>

      </div><!-- /grid-2 -->

      <!-- Production Process Reference Card -->
      <div class="card fade-in-up">
        <div class="card-header">
          <span class="card-title">
            <i class="bi bi-diagram-3" style="margin-right:6px;color:#6366f1;"></i>
            Production Processes Reference
          </span>
          <span class="badge badge-gray">For Reference Only</span>
        </div>
        <div class="card-body">
          <p style="font-size:0.875rem;color:#64748b;margin-bottom:16px;">
            The following processes will be available to record once the production module is active.
            You will be able to select <em>any</em> process at any time — the system tracks, it does not restrict.
          </p>
          <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px;">
            <?php
            $processes = [
                ['1', 'Paper Cutting',  'bi-scissors'],
                ['2', 'Corrugation',    'bi-layers'],
                ['3', 'Pasting',        'bi-moisture'],
                ['4', 'Creasing',       'bi-hammer'],
                ['5', 'Slotting',       'bi-grid-1x2'],
                ['6', 'Punching',       'bi-bullseye'],
                ['7', 'Printing',       'bi-printer'],
                ['8', 'Pin / Glue',     'bi-pin-angle'],
                ['9', 'Bundling',       'bi-box-seam'],
            ];
            foreach ($processes as [$num, $name, $icon]):
            ?>
            <div style="display:flex;align-items:center;gap:10px;padding:12px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;">
              <div style="width:32px;height:32px;border-radius:6px;background:#eff6ff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="bi <?= $icon ?>" style="color:#3b82f6;font-size:14px;"></i>
              </div>
              <div>
                <div style="font-size:0.6875rem;color:#94a3b8;font-weight:600;">STEP <?= $num ?></div>
                <div style="font-size:0.8125rem;font-weight:600;color:#1e293b;"><?= $name ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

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
