<?php
/**
 * ProShell ERP – Completed Products
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
// ONLY ADMIN
requireRole([ROLE_ADMIN]);

$pageTitle   = 'Completed Products';
$currentPage = 'completed_products';

$fullName  = sessionGet('full_name');
$role      = sessionGet('role');
$initial   = strtoupper(substr($fullName, 0, 1));
$roleLabel = getRoleLabel($role);

$db = getDB();

// Fetch completed products
$sql = "SELECT p.*, u.full_name as completed_by_name,
        (SELECT process_name FROM product_process_records WHERE product_id = p.id ORDER BY recorded_at DESC LIMIT 1) as latest_process
        FROM products p
        LEFT JOIN users u ON p.completed_by = u.id
        WHERE p.status = 'COMPLETED'
        ORDER BY p.completed_at DESC";
$products = $db->query($sql)->fetchAll();

$msg = $_GET['msg'] ?? '';
?>
<?php include __DIR__ . '/../layout/header.php'; ?>

<div class="app-shell">
  <?php include __DIR__ . '/../layout/sidebar.php'; ?>

  <div class="main-wrapper">
    <header class="top-header" role="banner">
      <div class="top-header-left">
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Toggle navigation">
          <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <div>
          <div class="page-title">Completed Products</div>
          <div class="page-subtitle">View fully completed production runs</div>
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

    <main class="page-content" id="main-content">
      
      <?php if ($msg === 'completed'): ?>
        <div class="alert alert-success" style="margin-bottom: 24px;">
          <i class="bi bi-check-circle-fill"></i> Product production tracking marked as completed.
        </div>
      <?php endif; ?>

      <div class="card fade-in-up">
        <div class="card-header">
           <span class="card-title"><i class="bi bi-check2-all" style="color:#10b981;margin-right:6px;"></i> Completed Production</span>
        </div>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th>Product Name</th>
                <th>Product No. / Type</th>
                <th>Latest Process</th>
                <th>Completed Date</th>
                <th>Completed By</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($products)): ?>
                <tr>
                  <td colspan="6">
                    <div class="table-empty">
                      <div class="table-empty-icon"><i class="bi bi-inbox"></i></div>
                      <p>No completed products found.</p>
                    </div>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($products as $p): ?>
                  <tr>
                    <td style="font-weight: 600; color: var(--text-main); font-size: 1.05rem;">
                        <?= e($p['product_name']) ?>
                    </td>
                    <td>
                        <span class="roll-number-badge" style="margin-bottom: 4px; display: inline-block;"><?= e($p['product_number']) ?></span><br>
                        <span style="font-size: 0.85rem; color: var(--text-muted);"><?= e($p['product_type']) ?></span>
                    </td>
                    <td>
                      <?php if ($p['latest_process']): ?>
                        <span style="color: var(--text-main); font-weight: 500;"><?= e($p['latest_process']) ?></span>
                      <?php else: ?>
                        <span class="text-muted">None</span>
                      <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($p['completed_at']): ?>
                            <span style="font-weight: 500;"><?= e(date('d M Y, H:i', strtotime($p['completed_at']))) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span style="color: var(--text-muted);"><i class="bi bi-person"></i> <?= e($p['completed_by_name'] ?? 'System') ?></span>
                    </td>
                    <td class="text-center">
                      <div class="table-actions" style="justify-content: center;">
                        <a href="record.php?id=<?= $p['id'] ?>" class="btn btn-outline btn-sm" title="View History">
                          <i class="bi bi-clock-history"></i> History
                        </a>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</div>

<?php include __DIR__ . '/../layout/footer.php'; ?>
