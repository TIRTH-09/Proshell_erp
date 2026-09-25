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

    <div class="nav-section-label">Production</div>
    <?php navItem(BASE_URL . '/views/admin/rolls/index.php', 'bi-journal-text', 'Paper Rolls', 'rolls'); ?>
    <?php navItem(BASE_URL . '/views/admin/qr/index.php', 'bi-qr-code', 'QR Label Generator', 'qr'); ?>
    <?php navItem(BASE_URL . '/views/production/scan.php', 'bi-upc-scan', 'Scan QR Code', 'scan'); ?>
    <?php navItem(BASE_URL . '/views/admin/production/index.php', 'bi-clipboard-data','Production Records', 'records'); ?>
    <?php navItem('#', 'bi-printer', 'QR Reprint', 'qr_reprint', true, 'Soon'); ?>

    <div class="nav-section-label">Administration</div>
    <?php navItem('#', 'bi-people',        'Users',                'users',    true, 'Soon'); ?>
    <?php navItem('#', 'bi-gear',          'Settings',             'settings', true, 'Soon'); ?>

    <?php else: ?>
    <!-- ── Worker Navigation ─────────────────────────── -->
    <div class="nav-section-label">My Work</div>
    <?php navItem(BASE_URL . '/views/worker/dashboard.php', 'bi-speedometer2', 'Dashboard', 'dashboard'); ?>

    <div class="nav-section-label">Production</div>
    <?php navItem(BASE_URL . '/views/admin/rolls/index.php', 'bi-journal-text', 'Paper Rolls', 'rolls'); ?>
    <?php navItem(BASE_URL . '/views/admin/qr/index.php', 'bi-qr-code', 'QR Label Generator', 'qr'); ?>
    <?php navItem(BASE_URL . '/views/production/scan.php', 'bi-upc-scan',   'Scan QR Code',         'scan'); ?>
    <?php navItem(BASE_URL . '/views/admin/production/index.php', 'bi-clock-history','My Activity Log', 'records'); ?>
    <?php navItem('#', 'bi-printer', 'QR Reprint', 'qr_reprint', true, 'Soon'); ?>
    <?php endif; ?>

  </nav>

  <!-- Footer: User Info + Logout -->
  <div class="sidebar-footer">

    <!-- Dark Mode Toggle -->
    <div style="padding: 8px 16px 8px; border-bottom: 1px solid rgba(255,255,255,0.08);">
      <button id="theme-toggle" onclick="ProShellToggleDark()" style="
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        background: rgba(255,255,255,0.07);
        border: 1px solid rgba(255,255,255,0.1);
        border-radius: 8px;
        padding: 8px 12px;
        cursor: pointer;
        color: #cbd5e1;
        font-size: 0.8125rem;
        font-weight: 500;
        transition: background 0.2s;
      " onmouseover="this.style.background='rgba(255,255,255,0.12)'" onmouseout="this.style.background='rgba(255,255,255,0.07)'">
        <i id="theme-toggle-icon" class="bi bi-moon" style="font-size:15px;"></i>
        <span id="theme-toggle-label">Dark Mode</span>
      </button>
    </div>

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

<script>
  // Sync the sidebar toggle button icon/label to the current saved theme
  (function() {
    var icon  = document.getElementById('theme-toggle-icon');
    var label = document.getElementById('theme-toggle-label');
    if (!icon || !label) return;
    if (localStorage.getItem('proshell_theme') === 'dark') {
      icon.className  = 'bi bi-brightness-high';
      label.textContent = 'Light Mode';
    }
  })();
</script>
