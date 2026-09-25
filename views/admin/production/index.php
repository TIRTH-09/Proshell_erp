<?php
/**
 * ProShell ERP – Production Tracking Overview (Admin)
 * Admin only.
 */

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/functions.php';

requireLogin();
requireRole(ROLE_ADMIN);

$pageTitle   = 'Production Tracking';
$currentPage = 'records';

$fullName = sessionGet('full_name');
$initial  = strtoupper(substr($fullName, 0, 1));

$db = getDB();

// Get search query
$search = $_GET['search'] ?? '';
$whereClause = "WHERE EXISTS (SELECT 1 FROM production_records WHERE roll_id = pr.id)";
$params = [];

if ($search !== '') {
    $whereClause .= " AND (pr.roll_number LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

$sql = "
    SELECT 
        pr.id AS roll_id,
        pr.roll_number,
        (SELECT production_type FROM production_records WHERE roll_id = pr.id ORDER BY id DESC LIMIT 1) AS production_type,
        (SELECT process FROM production_records WHERE roll_id = pr.id ORDER BY id DESC LIMIT 1) AS latest_process,
        (SELECT machine FROM production_records WHERE roll_id = pr.id ORDER BY id DESC LIMIT 1) AS latest_machine,
        (SELECT u.full_name FROM production_records r JOIN users u ON r.worker_id = u.id WHERE r.roll_id = pr.id ORDER BY r.id DESC LIMIT 1) AS latest_worker,
        (SELECT MIN(created_at) FROM production_records WHERE roll_id = pr.id) AS started_at,
        (SELECT MAX(created_at) FROM production_records WHERE roll_id = pr.id) AS last_activity,
        (SELECT COUNT(*) FROM production_records WHERE roll_id = pr.id) AS event_count
    FROM paper_rolls pr
    $whereClause
    ORDER BY last_activity DESC
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$activeRolls = $stmt->fetchAll();
?>
<?php include __DIR__ . '/../../layout/header.php'; ?>

<div class="app-shell">
  <?php include __DIR__ . '/../../layout/sidebar.php'; ?>

  <div class="main-wrapper">
    <header class="top-header" role="banner">
      <div class="top-header-left">
        <button class="hamburger-btn" id="hamburger-btn" aria-label="Toggle navigation">
          <i class="bi bi-list" style="font-size:22px;"></i>
        </button>
        <div>
          <div class="page-title">Production Tracking</div>
          <div class="page-subtitle">Overview of active production rolls</div>
        </div>
      </div>
      <div class="top-header-right">
        <div class="header-user-pill">
          <div class="header-avatar"><?= e($initial) ?></div>
          <span class="header-user-name"><?= e($fullName) ?></span>
          <span class="header-role-badge">Administrator</span>
        </div>
      </div>
    </header>

    <main class="page-content" id="main-content">
      
      <div class="card fade-in-up">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
          <form method="GET" action="index.php" style="display:flex; gap:8px; align-items:center;">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search Roll Number..." class="form-input" style="width:300px;">
            <button type="submit" class="btn btn-primary" style="padding: 8px 16px;"><i class="bi bi-search"></i> Search</button>
            <?php if ($search !== ''): ?>
              <a href="index.php" class="btn btn-secondary" style="padding: 8px 16px;">Clear</a>
            <?php endif; ?>
          </form>
          <a href="<?= BASE_URL ?>/views/production/scan.php" class="btn btn-primary" style="padding: 8px 16px;"><i class="bi bi-upc-scan"></i> Scan / Record</a>
        </div>
        
        <div class="card-body">
          <?php if (empty($activeRolls)): ?>
            <div style="text-align:center; padding: 40px; color: #64748b;">
              <i class="bi bi-clipboard-x" style="font-size:48px; color: #cbd5e1; margin-bottom: 16px; display:block;"></i>
              <p>No active production rolls found.</p>
            </div>
          <?php else: ?>
            <div style="overflow-x:auto;">
              <table style="width:100%; border-collapse:collapse; min-width: 900px;">
                <thead>
                  <tr style="border-bottom: 2px solid #e2e8f0; text-align:left;">
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Roll Number</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Type</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Latest Process</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Worker</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Machine</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Started At</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem;">Last Activity</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem; text-align:center;">Events</th>
                    <th style="padding: 12px; font-weight:600; color:#475569; font-size:0.875rem; text-align:right;">History</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($activeRolls as $roll): ?>
                  <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="padding: 12px; font-size:0.875rem; font-weight:700; color:#0f172a;"><?= e($roll['roll_number']) ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['production_type']) ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#1d4ed8; font-weight:600;"><?= e($roll['latest_process']) ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['latest_worker']) ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= e($roll['latest_machine'] ?? '-') ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= date('d M Y, h:i A', strtotime($roll['started_at'])) ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569;"><?= date('d M Y, h:i A', strtotime($roll['last_activity'])) ?></td>
                    <td style="padding: 12px; font-size:0.875rem; color:#475569; text-align:center;">
                        <span class="badge badge-navy"><?= e($roll['event_count']) ?></span>
                    </td>
                    <td style="padding: 12px; font-size:0.875rem; text-align:right;">
                      <a href="history.php?roll_id=<?= $roll['roll_id'] ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.75rem;">
                        <i class="bi bi-clock-history"></i> View Log
                      </a>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>
      
    </main>

    <footer style="padding:16px 28px;border-top:1px solid #e2e8f0;background:#fff;text-align:center;">
      <p style="font-size:0.75rem;color:#94a3b8;">
        <?= APP_NAME ?> &nbsp;·&nbsp; v<?= APP_VERSION ?> &nbsp;·&nbsp; &copy; <?= date('Y') ?>
      </p>
    </footer>
  </div>
</div>

<?php include __DIR__ . '/../../layout/footer.php'; ?>
