<?php
/**
 * ProShell ERP – Sidebar Navigation
 *
 * Role-aware: shows different nav items depending on the logged-in role.
 * Expects $currentPage to be set by the calling view (e.g. 'dashboard').
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

$userRole     = sessionGet('role');
$userFullName = sessionGet('full_name') ?? 'User';
$userInitial  = strtoupper(substr($userFullName, 0, 1));
$roleLabel    = getRoleLabel($userRole ?? '');

if (!isset($currentPage)) $currentPage = '';

/**
 * Helper: render a nav link.
 *
 * @param string $href       URL
 * @param string $icon       Bootstrap Icons class (e.g. 'bi-speedometer2')
 * @param string $label      Visible text
 * @param string $page       Page key for active detection
 * @param bool   $disabled   Gray out the item
 * @param string $badge      Optional badge text (e.g. 'Soon')
 */
function navItem(string $href, string $icon, string $label, string $page, bool $disabled = false, string $badge = ''): void
{
    global $currentPage;
    $isActive   = ($currentPage === $page);
    $classes    = 'nav-item';
    if ($isActive)   $classes .= ' active';
    if ($disabled)   $classes .= ' nav-disabled';
    $badgeHtml  = $badge ? "<span class=\"nav-badge\">{$badge}</span>" : '';
    $targetAttr = $disabled ? '' : " href=\"{$href}\"";
    echo "<a class=\"{$classes}\"{$targetAttr} role=\"menuitem\">
        <span class=\"nav-item-icon\"><i class=\"{$icon}\"></i></span>
        <span>{$label}</span>
        {$badgeHtml}
    </a>\n";
}
?>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebar-overlay"></div>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar" role="navigation" aria-label="Main Navigation">

  <!-- Brand -->
  <div class="sidebar-brand">
    <div class="sidebar-brand-icon">
      <i class="bi bi-boxes"></i>
    </div>
    <div class="sidebar-brand-text">
      <span class="sidebar-brand-name"><?= APP_NAME ?></span>
      <span class="sidebar-brand-sub">v<?= APP_VERSION ?></span>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sidebar-nav">

    <?php if ($userRole === ROLE_ADMIN): ?>
    <!-- ── Admin Navigation ───────────────────────────── -->
    <div class="nav-section-label">Overview</div>
    <?php navItem(BASE_URL . '/views/admin/dashboard.php', 'bi-speedometer2', 'Dashboard', 'dashboard'); ?>

    <div class="nav-section-label">Modules</div>
    <?php navItem(BASE_URL . '/views/rolls/index.php', 'bi-upc-scan', 'Paper Roll Registry', 'rolls'); ?>
    <?php navItem(BASE_URL . '/views/stock/index.php', 'bi-archive',         'Stock / Consumption',       'stock'); ?>
    <?php navItem(BASE_URL . '/views/products/index.php', 'bi-box-seam', 'Product Registry', 'products'); ?>
    <?php navItem(BASE_URL . '/views/tracking/index.php', 'bi-clipboard2-data', 'Active Production', 'tracking'); ?>
    <?php navItem(BASE_URL . '/views/tracking/completed.php', 'bi-check2-all', 'Completed Products', 'completed_products'); ?>
    <?php navItem(BASE_URL . '/views/qr/index.php', 'bi-qr-code', 'QR Labels', 'qr'); ?>

    <div class="nav-section-label">Administration</div>
    <?php navItem('#', 'bi-bar-chart-line',  'Production Reports',        'reports',  true, 'Soon'); ?>
    <?php navItem('#', 'bi-people',          'User Management',           'users',    true, 'Soon'); ?>

    <?php else: ?>
    <!-- ── Worker Navigation ─────────────────────────── -->
    <div class="nav-section-label">Overview</div>
    <?php navItem(BASE_URL . '/views/worker/dashboard.php', 'bi-speedometer2', 'Dashboard', 'dashboard'); ?>

    <div class="nav-section-label">Modules</div>
    <?php navItem(BASE_URL . '/views/rolls/index.php', 'bi-upc-scan', 'Paper Roll Registry', 'rolls'); ?>
    <?php navItem(BASE_URL . '/views/stock/index.php', 'bi-archive',         'Stock / Consumption',       'stock'); ?>
    <?php navItem(BASE_URL . '/views/products/index.php', 'bi-box-seam', 'Product Registry', 'products'); ?>
    <?php navItem(BASE_URL . '/views/tracking/index.php', 'bi-clipboard2-data', 'Process Tracking', 'tracking'); ?>
    <?php navItem(BASE_URL . '/views/qr/index.php', 'bi-qr-code', 'QR Labels', 'qr'); ?>
    <?php endif; ?>

  </nav>

  <!-- Footer: Dark Mode Toggle + User Info + Logout -->
  <div class="sidebar-footer">
    <!-- Dark Mode Toggle -->
    <button class="theme-toggle-btn" id="theme-toggle" aria-label="Toggle dark mode" title="Toggle Dark / Light mode">
      <span class="theme-toggle-icon"><i class="bi bi-moon-stars-fill" id="theme-icon"></i></span>
      <span class="theme-toggle-label" id="theme-label">Dark Mode</span>
    </button>

    <div class="sidebar-user">
      <div class="sidebar-avatar" aria-hidden="true"><?= e($userInitial) ?></div>
      <div class="sidebar-user-info">
        <div class="sidebar-user-name"><?= e($userFullName) ?></div>
        <div class="sidebar-user-role"><?= e($roleLabel) ?></div>
      </div>
      <form method="POST" action="<?= BASE_URL ?>/logout.php" style="margin:0;">
        <?= csrfField() ?>
        <button type="submit" class="sidebar-logout-btn" title="Logout" aria-label="Logout">
          <i class="bi bi-box-arrow-right" style="font-size:18px;"></i>
        </button>
      </form>
    </div>
  </div>

</aside>
